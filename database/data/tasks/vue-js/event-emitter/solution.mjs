export class EventEmitter {
    #listeners = new Map();

    on(event, fn) {
        return this.#add(event, { fn, once: false });
    }

    once(event, fn) {
        return this.#add(event, { fn, once: true });
    }

    off(event, fn) {
        const list = this.#listeners.get(event) ?? [];
        const index = list.findIndex((listener) => listener.fn === fn);
        if (index !== -1) list.splice(index, 1);
    }

    emit(event, ...args) {
        const list = [...(this.#listeners.get(event) ?? [])];
        for (const { fn, once } of list) {
            if (once) this.off(event, fn);
            fn(...args);
        }
        return list.length > 0;
    }

    #add(event, listener) {
        if (!this.#listeners.has(event)) this.#listeners.set(event, []);
        this.#listeners.get(event).push(listener);
        return () => this.off(event, listener.fn);
    }
}
