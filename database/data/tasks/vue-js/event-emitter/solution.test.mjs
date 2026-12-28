import assert from 'node:assert/strict';
import { test } from 'node:test';
import { EventEmitter } from './solution.mjs';

test('подписка, аргументы и отписка', () => {
    const emitter = new EventEmitter();
    const calls = [];
    const stop = emitter.on('a', (x, y) => calls.push(x + y));
    assert.equal(emitter.emit('a', 1, 2), true);
    stop();
    assert.equal(emitter.emit('a', 1, 2), false);
    assert.equal(emitter.emit('нет такого'), false);
    assert.deepEqual(calls, [3]);
});

test('once срабатывает один раз и снимается через off', () => {
    const emitter = new EventEmitter();
    let count = 0;
    const fn = () => count++;
    emitter.once('a', fn);
    emitter.emit('a');
    emitter.emit('a');
    emitter.once('a', fn);
    emitter.off('a', fn);
    emitter.emit('a');
    assert.equal(count, 1);
});

test('отписка во время emit не пропускает соседей', () => {
    const emitter = new EventEmitter();
    const calls = [];
    const stop = emitter.on('a', () => { calls.push(1); stop(); });
    emitter.on('a', () => calls.push(2));
    emitter.emit('a');
    emitter.emit('a');
    assert.deepEqual(calls, [1, 2, 2]);
});
