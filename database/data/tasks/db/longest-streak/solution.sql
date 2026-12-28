WITH days AS (
    SELECT DISTINCT user_id, created_at::date AS day
    FROM events
    WHERE type = 'login'
), islands AS (
    SELECT user_id, day - ROW_NUMBER() OVER (PARTITION BY user_id ORDER BY day)::int AS island
    FROM days
), streaks AS (
    SELECT user_id, COUNT(*) AS length
    FROM islands
    GROUP BY user_id, island
)
SELECT user_id, MAX(length) AS streak
FROM streaks
GROUP BY user_id
ORDER BY streak DESC, user_id;
