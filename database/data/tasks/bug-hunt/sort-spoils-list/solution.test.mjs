import assert from 'node:assert/strict';
import { test } from 'node:test';
import { topPrices } from './solution.mjs';

test('сравнивает числа, а не строки', () => {
    assert.deepEqual(topPrices([900, 10000, 50, 2000]), [10000, 2000, 900]);
});

test('не меняет исходный список', () => {
    const prices = [3, 1, 2];
    topPrices(prices);
    assert.deepEqual(prices, [3, 1, 2]);
});
