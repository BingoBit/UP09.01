-- Схема учёта посещаемости. Файл не выбирает базу и ничего не удаляет.
-- Три предметные таблицы: groups, lessons, attendance.
-- users — учётные записи, в этот минимум не входят.

CREATE TABLE IF NOT EXISTS groups (
  id INT NOT NULL AUTO_INCREMENT,
  number VARCHAR(50) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_groups_number (number)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id INT NOT NULL AUTO_INCREMENT,
  login VARCHAR(50) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'student',
  last_name VARCHAR(80) NOT NULL DEFAULT '',
  first_name VARCHAR(80) NOT NULL DEFAULT '',
  email VARCHAR(100) NOT NULL DEFAULT '',
  group_id INT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_login (login),
  KEY idx_users_group (group_id),
  CONSTRAINT fk_users_group FOREIGN KEY (group_id) REFERENCES groups (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_users_role CHECK (role IN ('admin', 'teacher', 'student'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lessons (
  id INT NOT NULL AUTO_INCREMENT,
  group_id INT NOT NULL,
  teacher_id INT NOT NULL,
  day DATE NOT NULL,
  topic VARCHAR(200) NOT NULL,
  PRIMARY KEY (id),
  KEY idx_lessons_group (group_id),
  KEY idx_lessons_teacher (teacher_id),
  CONSTRAINT fk_lessons_group FOREIGN KEY (group_id) REFERENCES groups (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT fk_lessons_teacher FOREIGN KEY (teacher_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_lessons_topic CHECK (CHAR_LENGTH(topic) >= 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS attendance (
  id INT NOT NULL AUTO_INCREMENT,
  lesson_id INT NOT NULL,
  student_id INT NOT NULL,
  status ENUM('P', 'N', 'U') NOT NULL DEFAULT 'P',
  grade VARCHAR(5) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uniq_student_lesson (student_id, lesson_id),
  KEY idx_attendance_lesson (lesson_id),
  CONSTRAINT fk_attendance_lesson FOREIGN KEY (lesson_id) REFERENCES lessons (id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_attendance_student FOREIGN KEY (student_id) REFERENCES users (id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CONSTRAINT chk_attendance_grade CHECK (grade IN ('', '2', '3', '4', '5'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
