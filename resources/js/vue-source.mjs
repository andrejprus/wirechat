// What the checks read of a .vue file: check-views.mjs and check-classes.mjs.
import { parseAst } from 'vite';
import { babelParse, parse } from 'vue/compiler-sfc';

const ELEMENT = 1;
const COMMENT = 3;
const INTERPOLATION = 5;
export const ATTRIBUTE = 6;
export const DIRECTIVE = 7;

const typed = { sourceType: 'module', plugins: ['typescript'] };

// A template expression is a value, the statements of a handler, or the names a slot or a loop takes.
const readings = [code => `(${code}\n)`, code => code, code => `(${code}\n) => 0`];

function commentsIn(code, file) {
    for (const reading of readings) {
        try {
            return babelParse(reading(code), typed).comments;
        } catch {
            continue;
        }
    }
    throw new Error(`${file} has an expression that does not parse: ${code}`);
}

// What the directives of an element hold as code. That of "v-for" is two, around "in" or "of".
function codeOf(element) {
    return element.props.filter(prop => prop.type === DIRECTIVE).flatMap(({ name, arg, exp }) => {
        const argument = arg && !arg.isStatic ? [arg.content] : [];
        if (!exp) return argument;
        const loop = name === 'for' && exp.content.match(/^([\s\S]*?)\s+(?:in|of)\s+(\S[\s\S]*)$/);
        return [...argument, ...loop ? [loop[1].replace(/^\(([\s\S]*)\)$/, '$1'), loop[2]] : [exp.content]];
    });
}

/** The blocks of a component, the elements of its template, and the comments of its template and scripts. */
export function readComponent(source, file) {
    const { descriptor, errors } = parse(source, { filename: file });
    if (errors.length) throw new Error(`${file} does not parse. ${errors[0].message}`);

    const elements = [];
    const comments = [];
    const visit = node => {
        if (node.type === COMMENT) comments.push(node);
        if (node.type === INTERPOLATION) comments.push(...commentsIn(node.content.content, file));
        if (node.type === ELEMENT) {
            elements.push(node);
            comments.push(...codeOf(node).flatMap(code => commentsIn(code, file)));
        }
        for (const child of node.children ?? []) visit(child);
    };
    if (descriptor.template?.ast) visit(descriptor.template.ast);
    // Parsed, not matched: "//" also stands in an address.
    for (const block of [descriptor.script, descriptor.scriptSetup]) {
        if (block) comments.push(...babelParse(block.content, typed).comments);
    }

    return { descriptor, elements, comments };
}

/** The syntax tree of a template expression, TypeScript included. */
export function expressionOf(code) {
    return parseAst('(' + code + '\n)', { lang: 'ts' }).body[0].expression;
}

// The strings that can end up as class names. A part that an expression completes becomes "\0".
function literals(node) {
    switch (node.type) {
        case 'Literal':
            return typeof node.value === 'string' ? [node.value] : [];
        case 'TemplateLiteral':
            return [node.quasis.map(quasi => quasi.value.cooked).join('\0')];
        case 'BinaryExpression': {
            // Anything else compares: its strings are conditions.
            if (node.operator !== '+') return [];
            const parts = part => part.type === 'BinaryExpression' && part.operator === '+'
                ? [...parts(part.left), ...parts(part.right)] : [part];
            return [parts(node).map(part => typeof part.value === 'string' ? part.value : '\0').join('')];
        }
        case 'ConditionalExpression':
            return [...literals(node.consequent), ...literals(node.alternate)];
        case 'LogicalExpression':
            return node.operator === '&&' ? literals(node.right) : [...literals(node.left), ...literals(node.right)];
        case 'ArrayExpression':
            return node.elements.filter(Boolean).flatMap(literals);
        case 'ObjectExpression':
            return node.properties.filter(property => property.type === 'Property').flatMap(property => {
                if (property.computed) return literals(property.key);
                return [property.key.name ?? String(property.key.value)];
            });
        case 'ParenthesizedExpression':
        case 'TSAsExpression':
        case 'TSNonNullExpression':
        case 'TSSatisfiesExpression':
            return literals(node.expression);
        default:
            return [];
    }
}

/** Class attributes of an element, transition classes included, and the literals of a bound class. */
export function classesOf(element) {
    const lists = [];
    for (const prop of element.props) {
        if (prop.type === ATTRIBUTE && /^(?:class|(?:enter|leave|appear)(?:-(?:from|active|to))?-class|move-class)$/.test(prop.name)) {
            lists.push(prop.value?.content ?? '');
        } else if (prop.type === DIRECTIVE && prop.name === 'bind' && prop.arg?.content === 'class' && prop.exp) {
            lists.push(...literals(expressionOf(prop.exp.content)));
        }
    }
    return lists.flatMap(list => list.split(/\s+/)).filter(name => name && !name.includes('\0'));
}
