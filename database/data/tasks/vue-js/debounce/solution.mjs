export function debounce(fn, ms) {
    let timer;
    function debounced(...args) {
        clearTimeout(timer);
        timer = setTimeout(() => fn.apply(this, args), ms);
    }
    debounced.cancel = () => clearTimeout(timer);
    return debounced;
}

export function throttle(fn, ms) {
    let blocked = false;
    return function (...args) {
        if (blocked) return;
        blocked = true;
        setTimeout(() => { blocked = false; }, ms);
        fn.apply(this, args);
    };
}
