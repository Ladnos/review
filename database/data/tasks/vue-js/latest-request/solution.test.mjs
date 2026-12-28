import assert from 'node:assert/strict';
import { test } from 'node:test';
import { setTimeout as sleep } from 'node:timers/promises';
import { createLatest } from './solution.mjs';

function recorder() {
    const log = [];
    return {
        log,
        onData: (data) => log.push(['data', data]),
        onError: (error) => log.push(['error', error.message]),
        onLoading: (value) => log.push(['loading', value]),
    };
}

test('медленный старый ответ игнорируется без поддержки отмены', async () => {
    const r = recorder();
    const load = createLatest(async (ms) => { await sleep(ms); return ms; }, r);
    await Promise.all([load(30), load(5)]);
    assert.deepEqual(r.log, [['loading', true], ['loading', true], ['data', 5], ['loading', false]]);
});

test('старый быстрый ответ не выключает загрузку нового', async () => {
    const r = recorder();
    const load = createLatest(async (ms) => { await sleep(ms); return ms; }, r);
    await Promise.all([load(5), load(30)]);
    assert.deepEqual(r.log, [['loading', true], ['loading', true], ['data', 30], ['loading', false]]);
});

test('отмена через signal не считается ошибкой, а настоящая ошибка видна', async () => {
    const r = recorder();
    const load = createLatest(async (ms, { signal }) => {
        await sleep(ms, undefined, { signal });
        throw new Error('500');
    }, r);
    await Promise.all([load(50), load(5)]);
    assert.deepEqual(r.log, [['loading', true], ['loading', true], ['error', '500'], ['loading', false]]);
});
