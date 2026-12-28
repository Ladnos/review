export function topPrices(prices) {
    return prices.toSorted((a, b) => b - a).slice(0, 3);
}
