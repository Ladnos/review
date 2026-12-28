import assert from 'node:assert/strict';
import { test } from 'node:test';
import { createLoader } from './solution.mjs';

const fakeFetch = (id, signal) => new Promise((resolve, reject) => {
    const timer = setTimeout(() => (id === 'broken' ? reject(new Error('500')) : resolve(`seller ${id}`)), 20);
    signal.addEventListener('abort', () => {
        clearTimeout(timer);
        reject(new DOMException('Отменено', 'AbortError'));
    });
});

test('индикатор горит, пока не пришёл последний ответ', async () => {
    const { state, load } = createLoader(fakeFetch);
    const first = load('A');
    const second = load('B');
    await first;
    assert.equal(state.loading, true);
    assert.equal(state.error, null);
    await second;
    assert.deepEqual(state, { data: 'seller B', error: null, loading: false });
});

test('настоящая ошибка видна', async () => {
    const { state, load } = createLoader(fakeFetch);
    await load('broken');
    assert.equal(state.error.message, '500');
    assert.equal(state.loading, false);
});
