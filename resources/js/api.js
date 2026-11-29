async function request(method, url, body) {
    const res = await fetch(url, {
        method,
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: body ? JSON.stringify(body) : undefined,
    });
    if (!res.ok) throw new Error(`${method} ${url}: ${res.status}`);
    return res.json();
}

export const api = {
    load: () => request('GET', '/api/questions'),
    setLearned: (id, learned) => request('PATCH', `/api/questions/${id}/learned`, { learned }),
    resetLearned: () => request('POST', '/api/questions/reset-learned'),
};
