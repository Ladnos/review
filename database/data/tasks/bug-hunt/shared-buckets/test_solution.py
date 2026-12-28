from solution import assign


def test_each_courier_gets_only_own_orders():
    assert assign(["Аня", "Борис", "Вера"], [(1, "Аня"), (2, "Борис"), (3, "Аня")]) == {"Аня": [1, 3], "Борис": [2], "Вера": []}
