SELECT department, employee, salary, place
FROM (
    SELECT d.id AS department_id, d.name AS department, e.id AS employee_id, e.name AS employee, e.salary,
           DENSE_RANK() OVER (PARTITION BY d.id ORDER BY e.salary DESC) AS place
    FROM employees e
    JOIN departments d ON d.id = e.department_id
) ranked
WHERE place <= 3
ORDER BY department_id, place, employee_id;
