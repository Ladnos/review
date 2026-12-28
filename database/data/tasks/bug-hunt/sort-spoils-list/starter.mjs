export function topPrices(prices) {
    return prices.sort().reverse().slice(0, 3);
}
