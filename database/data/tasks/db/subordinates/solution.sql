WITH RECURSIVE tree AS (
    SELECT id, name, 1 AS depth
    FROM employees
    WHERE manager_id = 1

    UNION ALL

    SELECT e.id, e.name, t.depth + 1
    FROM employees e
    JOIN tree t ON e.manager_id = t.id
)
SELECT id, name, depth
FROM tree
ORDER BY depth, id;
