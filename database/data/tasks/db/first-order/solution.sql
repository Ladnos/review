SELECT DISTINCT ON (o.user_id)
       o.user_id, o.id AS order_id, o.amount,
       o.created_at::date - u.created_at::date AS days
FROM orders o
JOIN users u ON u.id = o.user_id
WHERE o.status = 'paid'
ORDER BY o.user_id, o.created_at, o.id;
