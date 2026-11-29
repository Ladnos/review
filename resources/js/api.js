// Два режима работы:
// - обычный (Laravel): вопросы и отметки «выучено» хранятся в БД через JSON API;
// - статический (GitHub Pages, VITE_STATIC=true): вопросы берутся из questions.json,
//   а отметки хранятся в localStorage этого браузера.
const STATIC = import.meta.env.VITE_STATIC === 'true';
const LEARNED_KEY = 'prep:learned';

async function request(method, url, body) {
    const res = await fetch(url, {
        method,
        headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
        body: body ? JSON.stringify(body) : undefined,
    });
    if (!res.ok) throw new Error(`${method} ${url}: ${res.status}`);
    return res.json();
}

function readLearned() {
    try { return JSON.parse(localStorage.getItem(LEARNED_KEY)) ?? {}; } catch { return {}; }
}

function writeLearned(map) {
    localStorage.setItem(LEARNED_KEY, JSON.stringify(map));
}

const serverApi = {
    load: () => request('GET', '/api/questions'),
    setLearned: (id, learned) => request('PATCH', `/api/questions/${id}/learned`, { learned }),
    resetLearned: () => request('POST', '/api/questions/reset-learned'),
};

const staticApi = {
    async load() {
        const data = await request('GET', `${import.meta.env.BASE_URL}questions.json`);
        const learned = readLearned();
        data.questions.forEach(q => { q.learned = Boolean(learned[q.id]); });
        return data;
    },
    async setLearned(id, learned) {
        const map = readLearned();
        if (learned) map[id] = Date.now(); else delete map[id];
        writeLearned(map);
        return { id, learned };
    },
    async resetLearned() {
        writeLearned({});
        return { ok: true };
    },
};

export const isStatic = STATIC;
export const api = STATIC ? staticApi : serverApi;
