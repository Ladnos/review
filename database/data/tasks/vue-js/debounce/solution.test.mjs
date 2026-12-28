import assert from 'node:assert/strict';
import { mock, test } from 'node:test';
import { debounce, throttle } from './solution.mjs';

test('debounce вызывает один раз с последними аргументами', () => {
    mock.timers.enable({ apis: ['setTimeout'] });
    const calls = [];
    const target = { name: 'x', run: debounce(function (value) { calls.push([this.name, value]); }, 100) };
    target.run(1);
    mock.timers.tick(99);
    target.run(2);
    mock.timers.tick(99);
    assert.deepEqual(calls, []);
    mock.timers.tick(1);
    assert.deepEqual(calls, [['x', 2]]);
    target.run(3);
    target.run.cancel();
    mock.timers.tick(1000);
    assert.equal(calls.length, 1);
    mock.timers.reset();
});

test('throttle пропускает вызовы внутри паузы', () => {
    mock.timers.enable({ apis: ['setTimeout'] });
    const calls = [];
    const run = throttle((value) => calls.push(value), 100);
    run(1);
    run(2);
    mock.timers.tick(100);
    run(3);
    assert.deepEqual(calls, [1, 3]);
    mock.timers.reset();
});
