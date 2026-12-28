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
            state.data = await fetchSeller(id, controller.signal);
        } catch (e) {
            if (e.name !== 'AbortError') state.error = e;
        } finally {
            state.loading = false;
        }
    }

    return { state, load };
}
