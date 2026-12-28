CREATE DATABASE IF NOT EXISTS studyorbit CHARACTER SET utf8mb4;
USE studyorbit;
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','admin') NOT NULL DEFAULT 'student',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE courses (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, name VARCHAR(150) NOT NULL,
  exam_date DATE NOT NULL, daily_hours DECIMAL(4,2) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id, exam_date),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);
CREATE TABLE topics (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, name VARCHAR(150) NOT NULL,
  difficulty ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
  estimated_hours DECIMAL(5,2) NOT NULL, is_completed TINYINT(1) NOT NULL DEFAULT 0,
  completed_at DATETIME NULL, last_touched_at DATETIME NULL,
  INDEX (course_id, is_completed),
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
);
CREATE TABLE schedule (
  id INT AUTO_INCREMENT PRIMARY KEY, course_id INT NOT NULL, topic_id INT NOT NULL,
  scheduled_date DATE NOT NULL, allocated_hours DECIMAL(4,2) NOT NULL,
  is_done TINYINT(1) NOT NULL DEFAULT 0,
  INDEX (course_id, scheduled_date), INDEX (topic_id),
  FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
  FOREIGN KEY (topic_id) REFERENCES topics(id) ON DELETE CASCADE
);
CREATE TABLE template_courses (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL
);
CREATE TABLE template_topics (
  id INT AUTO_INCREMENT PRIMARY KEY, template_course_id INT NOT NULL, name VARCHAR(150) NOT NULL,
  difficulty ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
  estimated_hours DECIMAL(5,2) NOT NULL,
  FOREIGN KEY (template_course_id) REFERENCES template_courses(id) ON DELETE CASCADE
);
-- Seed data. Admin login: admin@studyorbit.local / Admin@123
INSERT INTO users (id,name,email,password_hash,role) VALUES (1,'Admin','admin@studyorbit.local','$2y$12$1syGd3ytcEj6Bjr9nKOlie.lSVzPlnGLd/BDR08Gcbz9qvyp9iYD.','admin');
INSERT INTO courses (id,user_id,name,exam_date,daily_hours) VALUES
 (1,1,'Software Project Management',CURDATE()+INTERVAL 14 DAY,2),
 (2,1,'Database Systems',CURDATE()+INTERVAL 21 DAY,1.5);
INSERT INTO topics (course_id,name,difficulty,estimated_hours) VALUES
 (1,'Critical path method','hard',4),(1,'Risk management','medium',3),(1,'Agile and Scrum','easy',2),
 (2,'Normalisation','hard',4),(2,'SQL joins','medium',2);
INSERT INTO template_courses (id,name) VALUES (1,'Software Project Management');
INSERT INTO template_topics (template_course_id,name,difficulty,estimated_hours) VALUES
 (1,'Work breakdown structure','medium',2),(1,'Earned value analysis','hard',4);
