WITH months AS (
    SELECT generate_series(timestamp '2026-01-01', timestamp '2026-06-01', interval '1 month') AS month
), revenue AS (
    SELECT m.month, COALESCE(SUM(o.amount), 0) AS revenue
    FROM months m
    LEFT JOIN orders o ON o.status = 'paid'
        AND o.created_at >= m.month
        AND o.created_at < m.month + interval '1 month'
    GROUP BY m.month
)
SELECT to_char(month, 'YYYY-MM') AS month,
       revenue,
       revenue - LAG(revenue) OVER (ORDER BY revenue.month) AS change
FROM revenue
ORDER BY revenue.month;
