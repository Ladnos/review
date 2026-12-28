SELECT id, created_at
FROM orders
WHERE (created_at, id) < (timestamp '2026-04-15 11:00', 7)
ORDER BY created_at DESC, id DESC
LIMIT 3;
