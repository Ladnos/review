DELETE FROM users duplicate
USING users original
WHERE lower(duplicate.email) = lower(original.email)
  AND duplicate.id > original.id;

CREATE UNIQUE INDEX users_email_lower_unique ON users (lower(email));

SELECT id, email FROM users ORDER BY id;
