export async function saveRows(rows, save) {
    rows.forEach(async (row) => {
        await save(row);
    });

    return 'Сохранено';
}
