from functools import partial


def apply_discount(percent, price):
    return price * (100 - percent) // 100


def discounts(percents):
    return {percent: partial(apply_discount, percent) for percent in percents}
