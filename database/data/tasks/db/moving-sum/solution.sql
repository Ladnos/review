WITH daily AS (
    SELECT created_at::date AS day, SUM(amount) AS revenue
    FROM orders
    WHERE status = 'paid'
    GROUP BY created_at::date
)
SELECT day, revenue,
       SUM(revenue) OVER (ORDER BY day RANGE BETWEEN INTERVAL '6 days' PRECEDING AND CURRENT ROW) AS week_revenue
FROM daily
ORDER BY day;
