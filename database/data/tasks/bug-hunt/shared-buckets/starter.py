def assign(couriers, orders):
    """orders — список пар (номер заказа, курьер)."""
    result = dict.fromkeys(couriers, [])
    for number, courier in orders:
        result[courier].append(number)
    return result
