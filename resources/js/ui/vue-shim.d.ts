// What the TypeScript 7 check knows of a component; vue-tsc reads the files themselves.
declare module '*.vue' {
    import type { DefineComponent } from 'vue';

    const component: DefineComponent;
    export default component;
}
