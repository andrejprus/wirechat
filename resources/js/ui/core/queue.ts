/** Runs one task at a time, in the order asked, as Livewire runs the requests of one component. */
export function queue() {
    let last: Promise<unknown> = Promise.resolve();

    return <Result>(task: () => Promise<Result>): Promise<Result> => {
        const next = last.then(task);
        // A failed task reaches its caller, and the ones behind it still run.
        last = next.catch(() => {});

        return next;
    };
}
