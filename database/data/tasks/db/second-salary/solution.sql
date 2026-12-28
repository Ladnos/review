WITH ranked AS (
    SELECT DISTINCT department_id, salary,
           DENSE_RANK() OVER (PARTITION BY department_id ORDER BY salary DESC) AS place
    FROM employees
)
SELECT d.name AS department, r.salary AS second_salary
FROM departments d
LEFT JOIN ranked r ON r.department_id = d.id AND r.place = 2
ORDER BY d.id;
