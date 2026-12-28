SELECT COALESCE(u.city, 'Не указан') AS city,
       COUNT(DISTINCT u.id)          AS users,
       COALESCE(SUM(o.amount), 0)    AS revenue
FROM users u
LEFT JOIN orders o ON o.user_id = u.id AND o.status = 'paid'
GROUP BY COALESCE(u.city, 'Не указан')
ORDER BY revenue DESC;
