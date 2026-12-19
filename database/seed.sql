USE skill_tree_portal;

START TRANSACTION;


INSERT INTO semesters
(id, title, academic_year)
VALUES

(1, 'Semester 1', '2026-2027'),
(2, 'Semester 2', '2026-2027');


INSERT INTO courses
(id, semester_id, title, description)
VALUES

(1, 1, 'Web Development Fundamentals',
 'Learn the fundamentals of modern web development.'),

(2, 1, 'Database Fundamentals',
 'Understand relational databases and SQL.'),

(3, 2, 'PHP Backend Development',
 'Learn backend development using PHP and MySQL.');


INSERT INTO skills
(
    id,
    course_id,
    title,
    description,
    skill_type,
    instructions,
    video_url,
    position
)
VALUES



(1, 1, 'How the Web Works',
 'Understand browsers, servers and HTTP.',
 'lesson',
 'Learn how browsers communicate with servers.',
 NULL,
 1),

(2, 1, 'HTML Fundamentals',
 'Learn HTML structure and elements.',
 'lesson',
 'Create your first HTML webpage.',
 NULL,
 2),

(3, 1, 'CSS Fundamentals',
 'Learn styling and page layouts.',
 'lesson',
 'Style your HTML webpage using CSS.',
 NULL,
 3),

(4, 1, 'Bootstrap',
 'Build responsive interfaces.',
 'lesson',
 'Create a responsive page using Bootstrap.',
 NULL,
 4),



(5, 2, 'Database Concepts',
 'Understand tables and relationships.',
 'lesson',
 'Study relational database concepts.',
 NULL,
 1),

(6, 2, 'SQL SELECT',
 'Retrieve information from databases.',
 'lesson',
 'Practice SELECT queries.',
 NULL,
 2),

(7, 2, 'Primary and Foreign Keys',
 'Understand database relationships.',
 'lesson',
 'Create relationships between tables.',
 NULL,
 3),


(8, 3, 'PHP Fundamentals',
 'Learn PHP syntax and variables.',
 'lesson',
 'Practice basic PHP programming.',
 NULL,
 1),

(9, 3, 'PHP and MySQL',
 'Connect PHP with MySQL.',
 'lesson',
 'Create a database connection.',
 NULL,
 2),

(10, 3, 'Prepared Statements',
 'Write secure database queries.',
 'lesson',
 'Practice PDO prepared statements.',
 NULL,
 3);



INSERT INTO skill_dependencies
(skill_id, prerequisite_skill_id)
VALUES

(2, 1),
(3, 2),
(4, 3),

(6, 5),
(7, 6),

(9, 8),
(10, 9);


INSERT INTO resources
(skill_id, title, url, resource_type)
VALUES

(1,
 'MDN Web Introduction',
 'https://developer.mozilla.org/en-US/docs/Learn_web_development/Getting_started/What_is_the_Internet',
 'article'),

(2,
 'HTML Documentation',
 'https://developer.mozilla.org/en-US/docs/Web/HTML',
 'documentation'),

(3,
 'CSS Documentation',
 'https://developer.mozilla.org/en-US/docs/Web/CSS',
 'documentation'),

(4,
 'Bootstrap Documentation',
 'https://getbootstrap.com/docs/5.3/',
 'documentation'),

(5,
 'MySQL Documentation',
 'https://dev.mysql.com/doc/',
 'documentation'),

(6,
 'SQL SELECT Documentation',
 'https://dev.mysql.com/doc/refman/8.0/en/select.html',
 'documentation'),

(7,
 'MySQL Constraints',
 'https://dev.mysql.com/doc/refman/8.0/en/constraints.html',
 'documentation'),

(8,
 'PHP Documentation',
 'https://www.php.net/manual/en/',
 'documentation'),

(9,
 'PHP PDO Documentation',
 'https://www.php.net/manual/en/book.pdo.php',
 'documentation'),

(10,
 'PDO Prepared Statements',
 'https://www.php.net/manual/en/pdo.prepared-statements.php',
 'documentation');


COMMIT;