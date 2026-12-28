import assert from 'node:assert/strict';
import { test } from 'node:test';
import { saveRows } from './solution.mjs';

const wait = () => new Promise((resolve) => { setTimeout(resolve, 5); });

test('сообщает об успехе после сохранения всех строк', async () => {
    const saved = [];
    await saveRows([1, 2, 3], async (row) => {
        await wait();
        saved.push(row);
    });
    assert.equal(saved.length, 3);
});

test('ошибка сохранения доходит до вызывающего кода', async () => {
    // Не даём необработанному отказу из заготовки уронить весь процесс.
    const ignore = () => {};
    process.on('unhandledRejection', ignore);
    await assert.rejects(saveRows([1], async () => {
        await wait();
        throw new Error('500');
    }), /500/);
    process.off('unhandledRejection', ignore);
});
