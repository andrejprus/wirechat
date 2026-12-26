<?php

// Lists test()/it() closures without any assertion call, and commented-out test code. Run from the repository root.
$files = new RegexIterator(new RecursiveIteratorIterator(new RecursiveDirectoryIterator('tests')), '/Test\.php$/');
$total = 0;
$none = [];
foreach ($files as $f) {
    $tokens = PhpToken::tokenize(file_get_contents((string) $f));
    $n = count($tokens);
    for ($i = 0; $i < $n; $i++) {
        $t = $tokens[$i];
        if (! $t->is(T_STRING) || ! in_array($t->text, ['it', 'test'], true)) {
            continue;
        }
        $j = $i + 1;
        while ($tokens[$j]->is(T_WHITESPACE)) {
            $j++;
        }
        if ($tokens[$j]->text !== '(') {
            continue;
        }
        $a = $j + 1;
        while ($tokens[$a]->is(T_WHITESPACE)) {
            $a++;
        } if (! $tokens[$a]->is(T_CONSTANT_ENCAPSED_STRING)) {
            continue;
        }
        $p = $i - 1;
        while ($p > 0 && $tokens[$p]->is(T_WHITESPACE)) {
            $p--;
        }
        if (in_array($tokens[$p]->text, ['->', '::', 'function'], true)) {
            continue;
        }
        $depth = 0;
        $body = '';
        for ($k = $j; $k < $n; $k++) {
            if ($tokens[$k]->text === '(') {
                $depth++;
            }
            if ($tokens[$k]->text === ')') {
                $depth--;
            }
            if (! $tokens[$k]->is([T_COMMENT, T_DOC_COMMENT])) {
                $body .= $tokens[$k]->text;
            }
            if ($depth === 0) {
                break;
            }
        }
        // chained modifiers after the closing parenthesis (->throws(), ->skip())
        for ($m = $k + 1; $m < $n && $tokens[$m]->text !== ';'; $m++) {
            $body .= $tokens[$m]->text;
        }
        $total++;
        if (! preg_match('/expect\(|->assert|::assert|\bassert[A-Z]\w*\(|->throws\(|shouldReceive|->expects|->to[A-Z]/', $body)) {
            $none[] = $f.':'.$t->line;
        }
        $i = $k;
    }
}
echo "closures=$total without_assertion=".count($none)."\n".implode("\n", $none)."\n";
