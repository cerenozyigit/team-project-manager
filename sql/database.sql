-- Tandem - project tables and sample data
-- Run login.sql first (it creates the database and users table)

USE tandem_db;

DROP TABLE IF EXISTS report_items;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS expenses;
DROP TABLE IF EXISTS budget_categories;
DROP TABLE IF EXISTS submission_versions;
DROP TABLE IF EXISTS submissions;
DROP TABLE IF EXISTS task_comments;
DROP TABLE IF EXISTS blockers;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS date_requests;
DROP TABLE IF EXISTS milestones;
DROP TABLE IF EXISTS phases;
DROP TABLE IF EXISTS project_members;
DROP TABLE IF EXISTS projects;

-- ---------- Common ----------

CREATE TABLE projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT,
    start_date DATE,
    end_date DATE,
    manager_id INT NOT NULL,
    total_budget DECIMAL(10,2) DEFAULT 0,
    plan_approved TINYINT(1) DEFAULT 0,
    FOREIGN KEY (manager_id) REFERENCES users(id)
);

CREATE TABLE project_members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    user_id INT NOT NULL,
    weekly_capacity INT DEFAULT 20,
    UNIQUE (project_id, user_id),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ---------- Module 1: Planning ----------

CREATE TABLE phases (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

CREATE TABLE milestones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phase_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    original_date DATE,
    target_date DATE NOT NULL,
    is_done TINYINT(1) DEFAULT 0,
    FOREIGN KEY (phase_id) REFERENCES phases(id) ON DELETE CASCADE
);

CREATE TABLE date_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    milestone_id INT NOT NULL,
    user_id INT NOT NULL,
    old_date DATE NOT NULL,
    new_date DATE NOT NULL,
    reason TEXT NOT NULL,
    status ENUM('pending','approved','rejected') DEFAULT 'pending',
    manager_note TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    decided_at DATETIME,
    FOREIGN KEY (milestone_id) REFERENCES milestones(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ---------- Module 2: Tasks ----------

CREATE TABLE tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    phase_id INT,
    title VARCHAR(150) NOT NULL,
    description TEXT,
    assigned_to INT,
    due_date DATE,
    est_hours INT DEFAULT 0,
    status ENUM('todo','in_progress','completed') DEFAULT 'todo',
    completed_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (phase_id) REFERENCES phases(id) ON DELETE SET NULL,
    FOREIGN KEY (assigned_to) REFERENCES users(id)
);

CREATE TABLE blockers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    reported_by INT NOT NULL,
    description TEXT NOT NULL,
    is_open TINYINT(1) DEFAULT 1,
    solution TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    closed_at DATETIME,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (reported_by) REFERENCES users(id)
);

CREATE TABLE task_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ---------- Module 3: Deliverables ----------

CREATE TABLE submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    task_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    created_by INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (task_id) REFERENCES tasks(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE submission_versions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    submission_id INT NOT NULL,
    version_no INT NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    original_name VARCHAR(255),
    note TEXT,
    uploaded_by INT NOT NULL,
    uploaded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    decision ENUM('pending','approved','returned') DEFAULT 'pending',
    feedback TEXT,
    reviewed_by INT,
    reviewed_at DATETIME,
    FOREIGN KEY (submission_id) REFERENCES submissions(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by) REFERENCES users(id),
    FOREIGN KEY (reviewed_by) REFERENCES users(id)
);

-- ---------- Module 4: Budget ----------

CREATE TABLE budget_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    limit_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
);

CREATE TABLE expenses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    category_id INT NOT NULL,
    user_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL,
    expense_date DATE NOT NULL,
    reason TEXT NOT NULL,
    receipt_path VARCHAR(255),
    status ENUM('pending','approved','rejected','correction') DEFAULT 'pending',
    manager_note TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    decided_at DATETIME,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES budget_categories(id),
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ---------- Module 5: Weekly reports ----------

CREATE TABLE reports (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    week_start DATE NOT NULL,
    week_end DATE NOT NULL,
    total_expense DECIMAL(10,2) DEFAULT 0,
    spent_to_date DECIMAL(10,2) DEFAULT 0,
    problems TEXT,
    priorities TEXT,
    published_by INT NOT NULL,
    published_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (project_id, week_start),
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (published_by) REFERENCES users(id)
);

CREATE TABLE report_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    report_id INT NOT NULL,
    type ENUM('completed','overdue','expense') NOT NULL,
    text VARCHAR(255) NOT NULL,
    amount DECIMAL(10,2),
    FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE
);

-- ---------- Sample data ----------
-- users: 1 Ahmet (manager), 2 Fatma (manager), 3 Ceren, 4 Rana, 5 Murat, 6 Deniz (members)

INSERT INTO projects (id, name, description, start_date, end_date, manager_id, total_budget, plan_approved) VALUES
(1, 'Online Store Launch', 'Design and publish a small online store for a local shop.', '2026-11-02', '2027-01-29', 1, 5000.00, 1),
(2, 'Campus Event App', 'A simple website that lists campus events.', '2026-11-16', '2027-02-26', 2, 2500.00, 0);

INSERT INTO project_members (project_id, user_id, weekly_capacity) VALUES
(1, 1, 20), (1, 3, 15), (1, 4, 15), (1, 5, 10),
(2, 2, 20), (2, 3, 10), (2, 6, 15);

INSERT INTO phases (id, project_id, name) VALUES
(1, 1, 'Design'),
(2, 1, 'Product Catalogue'),
(3, 1, 'Publishing'),
(4, 2, 'Planning'),
(5, 2, 'Development');

INSERT INTO milestones (id, phase_id, title, original_date, target_date, is_done) VALUES
(1, 1, 'Design completed', '2026-11-27', '2026-11-27', 1),
(2, 2, 'Product catalogue added', '2026-12-18', '2026-12-23', 0),
(3, 3, 'Site published', '2027-01-29', '2027-01-29', 0),
(4, 4, 'Requirements ready', NULL, '2026-12-04', 0),
(5, 5, 'First version online', NULL, '2027-02-12', 0);

INSERT INTO date_requests (milestone_id, user_id, old_date, new_date, reason, status, manager_note, created_at, decided_at) VALUES
(2, 4, '2026-12-18', '2026-12-23', 'Product photos arrived late from the shop.', 'approved', 'OK, five extra days.', '2026-12-01 10:15:00', '2026-12-01 16:40:00'),
(3, 5, '2027-01-29', '2027-02-05', 'Hosting setup may take longer than planned.', 'pending', NULL, '2026-12-04 09:30:00', NULL);

INSERT INTO tasks (id, project_id, phase_id, title, description, assigned_to, due_date, est_hours, status, completed_at, created_at) VALUES
(1, 1, 1, 'Create homepage mockup', 'Draw the homepage layout in Figma.', 3, '2026-11-20', 8, 'completed', '2026-11-19 15:00:00', '2026-11-03 09:00:00'),
(2, 1, 1, 'Choose colour palette', 'Pick colours that match the shop logo.', 4, '2026-11-24', 3, 'completed', '2026-11-23 11:00:00', '2026-11-03 09:10:00'),
(3, 1, 2, 'Write product descriptions', 'Short descriptions for 40 products.', 4, '2026-12-08', 10, 'in_progress', NULL, '2026-11-25 10:00:00'),
(4, 1, 2, 'Take product photos', 'Photograph all products on a white background.', 5, '2026-12-02', 6, 'in_progress', NULL, '2026-11-25 10:05:00'),
(5, 1, 2, 'Add products to the database', 'Enter name, price and photo for each product.', 3, '2026-12-10', 12, 'todo', NULL, '2026-11-26 14:00:00'),
(6, 1, 3, 'Set up hosting', 'Compare hosting plans and open an account.', 5, '2027-01-15', 4, 'todo', NULL, '2026-11-26 14:10:00'),
(7, 2, 4, 'List event categories', 'Sports, music, clubs and so on.', 6, '2026-12-03', 3, 'completed', '2026-12-02 17:00:00', '2026-11-17 09:00:00'),
(8, 2, 5, 'Build event list page', 'Show events sorted by date.', 3, '2026-12-11', 8, 'todo', NULL, '2026-11-20 09:00:00');

INSERT INTO blockers (task_id, reported_by, description, is_open, created_at) VALUES
(4, 5, 'The camera from the media lab is booked until next week.', 1, '2026-11-30 12:00:00');

INSERT INTO task_comments (task_id, user_id, comment, created_at) VALUES
(4, 1, 'Can you use a phone camera with a lightbox instead?', '2026-11-30 13:10:00'),
(4, 5, 'I will try it tomorrow.', '2026-11-30 14:25:00');

INSERT INTO submissions (id, task_id, title, created_by, created_at) VALUES
(1, 1, 'Homepage mockup', 3, '2026-11-17 10:00:00'),
(2, 3, 'Product descriptions (first 20)', 4, '2026-12-03 16:00:00');

INSERT INTO submission_versions (submission_id, version_no, file_path, original_name, note, uploaded_by, uploaded_at, decision, feedback, reviewed_by, reviewed_at) VALUES
(1, 1, 'sample_mockup_v1.txt', 'mockup_v1.txt', 'First draft of the homepage.', 3, '2026-11-17 10:00:00', 'returned', 'Make the search bar bigger and move the cart to the right.', 1, '2026-11-18 09:00:00'),
(1, 2, 'sample_mockup_v2.txt', 'mockup_v2.txt', 'Fixed search bar and cart.', 3, '2026-11-19 14:00:00', 'approved', 'Looks good.', 1, '2026-11-19 15:00:00'),
(2, 1, 'sample_descriptions_v1.txt', 'descriptions_v1.txt', 'First 20 products are done.', 4, '2026-12-03 16:00:00', 'pending', NULL, NULL, NULL);

INSERT INTO budget_categories (id, project_id, name, limit_amount) VALUES
(1, 1, 'Software', 1500.00),
(2, 1, 'Equipment', 2000.00),
(3, 1, 'Design', 1000.00),
(4, 2, 'Software', 1000.00),
(5, 2, 'Design', 800.00);

INSERT INTO expenses (project_id, category_id, user_id, amount, expense_date, reason, status, manager_note, created_at, decided_at) VALUES
(1, 1, 3, 450.00, '2026-11-10', 'Figma yearly plan', 'approved', NULL, '2026-11-10 10:00:00', '2026-11-10 12:00:00'),
(1, 3, 4, 300.00, '2026-11-20', 'Stock icons pack', 'approved', NULL, '2026-11-20 09:00:00', '2026-11-21 10:00:00'),
(1, 2, 5, 850.00, '2026-12-01', 'Lightbox and tripod for product photos', 'pending', NULL, '2026-12-01 18:00:00', NULL),
(1, 1, 3, 120.00, '2026-12-02', 'Domain name', 'correction', 'Please attach the receipt.', '2026-12-02 11:00:00', '2026-12-03 09:00:00');

INSERT INTO reports (id, project_id, week_start, week_end, total_expense, spent_to_date, problems, priorities, published_by, published_at) VALUES
(1, 1, '2026-11-16', '2026-11-22', 300.00, 750.00, 'Mockup needed one revision.', 'Start the product catalogue.', 1, '2026-11-23 09:00:00');

INSERT INTO report_items (report_id, type, text, amount) VALUES
(1, 'completed', 'Create homepage mockup (Ceren Özyiğit)', NULL),
(1, 'expense', 'Stock icons pack - Design', 300.00);
