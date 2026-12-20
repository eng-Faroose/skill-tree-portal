-- Owner: Mohamed Al shaer (branch: data-layer)
-- Demo accounts: admin@portal.test / admin123 and student@portal.test / student123.
-- They are NOT inserted here: passwords must be bcrypt hashes from password_hash(),
-- which plain SQL cannot produce. Create them with the command in README step 3.
-- Users are never deleted here, so re-importing keeps registered accounts.

USE skill_tree_portal;

START TRANSACTION;

DELETE FROM skill_completions;
DELETE FROM resources;
DELETE FROM skill_dependencies;
DELETE FROM skills;
DELETE FROM courses;
DELETE FROM semesters;

INSERT INTO semesters (id, title, academic_year, semester_number) VALUES
(1, 'Semester 1', '2026-2027', 1),
(2, 'Semester 2', '2026-2027', 2);

INSERT INTO courses (id, semester_id, title, description) VALUES
(1, 1, 'Web Development Fundamentals', 'Learn the fundamentals of modern web development.'),
(2, 1, 'Database Fundamentals', 'Understand relational databases and SQL.'),
(3, 2, 'PHP Backend Development', 'Learn backend development using PHP and MySQL.');

INSERT INTO skills (id, course_id, title, description, skill_type, instructions, position) VALUES
(1, 1, 'How the Web Works', 'Understand browsers, servers and HTTP.', 'lesson', 'Read how browsers talk to servers: request, response, status codes. Then write five lines explaining what happens after you press Enter in the address bar.', 1),
(2, 1, 'HTML Fundamentals', 'Learn HTML structure and elements.', 'lesson', 'Build one page with a heading, a paragraph, a list and a link. Validate it in the browser.', 2),
(3, 1, 'CSS Fundamentals', 'Learn styling and page layouts.', 'exercise', 'Style the HTML page from the previous skill: one colour, one font and one layout rule.', 3),
(4, 1, 'Bootstrap', 'Build responsive interfaces.', 'project', 'Rebuild the page with Bootstrap cards and a navbar. Resize the window to check it.', 4),
(5, 2, 'Database Concepts', 'Understand tables and relationships.', 'lesson', 'Draw three tables on paper and mark the primary key of each.', 1),
(6, 2, 'SQL SELECT', 'Retrieve information from databases.', 'lesson', 'Write SELECT queries with WHERE and ORDER BY against the demo tables.', 2),
(7, 2, 'Primary and Foreign Keys', 'Understand database relationships.', 'exercise', 'Explain in writing why a foreign key must match the referenced column type.', 3),
(8, 3, 'PHP Fundamentals', 'Learn PHP syntax and variables.', 'lesson', 'Write a script that prints a greeting, a loop and an array.', 1),
(9, 3, 'PHP and MySQL', 'Connect PHP with MySQL.', 'lesson', 'Open a PDO connection and read one row from the users table.', 2),
(10, 3, 'Prepared Statements', 'Write secure database queries.', 'project', 'Rewrite one query with a prepared statement and a bound parameter.', 3);

INSERT INTO skill_dependencies (skill_id, prerequisite_skill_id) VALUES
(2, 1), (3, 2), (4, 3),
(6, 5), (7, 6),
(9, 8), (10, 9);

INSERT INTO resources (skill_id, title, url, resource_type) VALUES
(1, 'MDN: An overview of HTTP', 'https://developer.mozilla.org/en-US/docs/Web/HTTP/Overview', 'article'),
(2, 'MDN: HTML', 'https://developer.mozilla.org/en-US/docs/Web/HTML', 'documentation'),
(3, 'MDN: CSS', 'https://developer.mozilla.org/en-US/docs/Web/CSS', 'documentation'),
(4, 'Bootstrap 5.3 docs', 'https://getbootstrap.com/docs/5.3/', 'documentation'),
(5, 'MySQL docs', 'https://dev.mysql.com/doc/', 'documentation'),
(6, 'MySQL: SELECT', 'https://dev.mysql.com/doc/refman/8.0/en/select.html', 'documentation'),
(7, 'MySQL: constraints', 'https://dev.mysql.com/doc/refman/8.0/en/constraints.html', 'documentation'),
(8, 'PHP manual', 'https://www.php.net/manual/en/', 'documentation'),
(9, 'PHP: PDO', 'https://www.php.net/manual/en/book.pdo.php', 'documentation'),
(10, 'PHP: prepared statements', 'https://www.php.net/manual/en/pdo.prepared-statements.php', 'documentation');

COMMIT;
