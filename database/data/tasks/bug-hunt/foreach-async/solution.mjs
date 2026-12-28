export async function saveRows(rows, save) {
    await Promise.all(rows.map((row) => save(row)));

    return 'Сохранено';
}
