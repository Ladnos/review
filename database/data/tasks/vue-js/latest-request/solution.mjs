export function createLatest(request, { onData, onError, onLoading }) {
    let current;

    return async function load(...args) {
        current?.abort();
        const controller = new AbortController();
        current = controller;
        onLoading(true);

        try {
            const data = await request(...args, { signal: controller.signal });
            if (!controller.signal.aborted) onData(data);
        } catch (error) {
            if (!controller.signal.aborted) onError(error);
        } finally {
            if (current === controller) onLoading(false);
        }
    };
}
