export function createLoader(fetchSeller) {
    const state = { data: null, error: null, loading: false };
    let current = null;

    async function load(id) {
        current?.abort();
        const controller = new AbortController();
        current = controller;
        state.loading = true;
        state.error = null;

        try {
            const data = await fetchSeller(id, controller.signal);
            if (controller === current) state.data = data;
        } catch (e) {
            if (controller === current) state.error = e;
        } finally {
            if (controller === current) state.loading = false;
        }
    }

    return { state, load };
}
