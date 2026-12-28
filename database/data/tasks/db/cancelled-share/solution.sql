SELECT to_char(created_at, 'YYYY-MM') AS month,
       COUNT(*) AS total,
       ROUND(100.0 * COUNT(*) FILTER (WHERE status = 'cancelled') / COUNT(*), 1) AS cancelled_percent
FROM orders
GROUP BY month
ORDER BY month;
