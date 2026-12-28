import assert from 'node:assert/strict';
import { test } from 'node:test';
import { setTimeout as sleep } from 'node:timers/promises';
import { promiseAll, runLimited } from './solution.mjs';

test('promiseAll сохраняет порядок', async () => {
    assert.deepEqual(await promiseAll([sleep(20, 'a'), 'b', sleep(5, 'c')]), ['a', 'b', 'c']);
    assert.deepEqual(await promiseAll([]), []);
});

test('promiseAll отклоняется при первой ошибке', async () => {
    await assert.rejects(promiseAll([sleep(5), Promise.reject(new Error('boom'))]), /boom/);
});

test('runLimited соблюдает лимит и порядок', async () => {
    let active = 0;
    let peak = 0;
    const started = [];
    const tasks = [30, 5, 5, 5].map((ms, index) => async () => {
        started.push(index);
        active += 1;
        peak = Math.max(peak, active);
        await sleep(ms);
        active -= 1;
        return index;
    });
    assert.deepEqual(await runLimited(tasks, 2), [0, 1, 2, 3]);
    assert.equal(peak, 2);
    assert.deepEqual(started, [0, 1, 2, 3]);
    assert.deepEqual(await runLimited([], 3), []);
});
