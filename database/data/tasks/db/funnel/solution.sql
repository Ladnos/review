WITH viewed AS (
    SELECT user_id, MIN(created_at) AS viewed_at
    FROM events
    WHERE type = 'view'
    GROUP BY user_id
), added AS (
    SELECT v.user_id, MIN(e.created_at) AS added_at
    FROM viewed v
    JOIN events e ON e.user_id = v.user_id AND e.type = 'cart' AND e.created_at > v.viewed_at
    GROUP BY v.user_id
), purchased AS (
    SELECT DISTINCT a.user_id
    FROM added a
    JOIN events e ON e.user_id = a.user_id AND e.type = 'purchase' AND e.created_at > a.added_at
)
SELECT (SELECT COUNT(*) FROM viewed) AS viewed,
       (SELECT COUNT(*) FROM added) AS added,
       (SELECT COUNT(*) FROM purchased) AS purchased;
