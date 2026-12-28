def discounts(percents):
    calculators = {}
    for percent in percents:
        calculators[percent] = lambda price: price * (100 - percent) // 100
    return calculators
