SELECT u.created_at::date AS cohort,
       COUNT(DISTINCT u.id) AS users,
       COUNT(DISTINCT e.user_id) AS returned,
       ROUND(100.0 * COUNT(DISTINCT e.user_id) / COUNT(DISTINCT u.id), 1) AS percent
FROM users u
LEFT JOIN events e ON e.user_id = u.id
    AND e.type = 'login'
    AND e.created_at::date = u.created_at::date + 7
GROUP BY cohort
ORDER BY cohort;
