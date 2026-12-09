-- Учебные записи. Пароль в отчёт не входит: в таблице лежит только хеш.

INSERT INTO groups (id, number) VALUES
  (1, '4ИСИП-1023'),
  (2, '4ИСИП-1024');

INSERT INTO users (id, login, password, role, last_name, first_name, group_id) VALUES
  (1, 'admin', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'admin', 'Админов', 'Админ', NULL),
  (2, 'teacher', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'teacher', 'Петров', 'Иван', NULL),
  (3, 'teacher2', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'teacher', 'Сидорова', 'Ольга', NULL),
  (4, 's1', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'student', 'Иванов', 'Пётр', 1),
  (5, 's2', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'student', 'Козлов', 'Андрей', 1),
  (6, 's3', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'student', 'Смирнова', 'Анна', 1),
  (7, 's4', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'student', 'Орлова', 'Мария', 1),
  (8, 's5', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'student', 'Новиков', 'Олег', 1),
  (9, 's6', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'student', 'Морозов', 'Кирилл', 1),
  (10, 's7', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'student', 'Попов', 'Игорь', 2),
  (11, 's8', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'student', 'Васильев', 'Роман', 2),
  (12, 's9', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'student', 'Николаев', 'Артём', 2),
  (13, 's10', '$2y$10$OEAuSr9yNjAwAyDUUfmB.eZgakpMA4o.GVT8lo55QYYaypUKhC9Se', 'student', 'Зайцева', 'Ольга', 2);

INSERT INTO lessons (id, group_id, teacher_id, day, topic) VALUES
  (1, 1, 2, '2026-10-24', 'Введение в веб-разработку'),
  (2, 1, 2, '2026-10-25', 'Базы данных и SQL'),
  (3, 1, 2, '2026-10-26', 'Авторизация и роли'),
  (4, 1, 2, '2026-10-27', 'Формы и валидация'),
  (5, 2, 3, '2026-10-27', 'Верстка страниц');

INSERT INTO attendance (lesson_id, student_id, status, grade) VALUES
  (1, 4, 'P', '5'), (1, 5, 'P', '4'), (1, 6, 'N', ''), (1, 7, 'P', '3'), (1, 8, 'U', ''), (1, 9, 'P', '5'),
  (2, 4, 'P', '4'), (2, 5, 'N', ''), (2, 6, 'P', '5'), (2, 7, 'P', '4'), (2, 8, 'P', '3'), (2, 9, 'U', ''),
  (3, 4, 'N', ''), (3, 5, 'P', '5'), (3, 6, 'P', '4'), (3, 7, 'U', ''), (3, 8, 'P', '4'), (3, 9, 'P', '3'),
  (4, 4, 'P', '5'), (4, 5, 'P', '3'), (4, 6, 'P', '4'), (4, 7, 'N', ''), (4, 8, 'P', '5'), (4, 9, 'P', '4'),
  (5, 10, 'P', '5'), (5, 11, 'N', ''), (5, 12, 'P', '4'), (5, 13, 'U', '');
