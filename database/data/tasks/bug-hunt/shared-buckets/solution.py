def assign(couriers, orders):
    """orders — список пар (номер заказа, курьер)."""
    result = {courier: [] for courier in couriers}
    for number, courier in orders:
        result[courier].append(number)
    return result
