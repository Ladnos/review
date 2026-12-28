export function promiseAll(items) {
    return new Promise((resolve, reject) => {
        const results = new Array(items.length);
        let left = items.length;
        if (left === 0) {
            resolve(results);
            return;
        }
        items.forEach((item, index) => {
            Promise.resolve(item).then((value) => {
                results[index] = value;
                left -= 1;
                if (left === 0) resolve(results);
            }, reject);
        });
    });
}

export async function runLimited(tasks, limit) {
    const results = new Array(tasks.length);
    let next = 0;

    async function worker() {
        while (next < tasks.length) {
            const index = next++;
            results[index] = await tasks[index]();
        }
    }

    await Promise.all(Array.from({ length: Math.min(limit, tasks.length) }, worker));
    return results;
}
