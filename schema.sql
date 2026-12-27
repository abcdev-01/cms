-- Active: 1796749479226@@127.0.0.1@5432@cms_db
-- Create database (if needed)
-- CREATE DATABASE taskflow_db;

-- Users table
CREATE TABLE users (
    user_id SERIAL PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Projects
CREATE TABLE projects (
    project_id SERIAL PRIMARY KEY,
    project_name VARCHAR(100) NOT NULL,
    description TEXT,
    start_date DATE,
    end_date DATE,
    created_by INT REFERENCES users (user_id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Categories (task types)
CREATE TABLE categories (
    category_id SERIAL PRIMARY KEY,
    category_name VARCHAR(50) NOT NULL,
    color VARCHAR(7) DEFAULT '#6c757d'
);

-- Tasks
CREATE TABLE tasks (
    task_id SERIAL PRIMARY KEY,
    task_title VARCHAR(200) NOT NULL,
    description TEXT,
    project_id INT REFERENCES projects (project_id) ON DELETE CASCADE,
    category_id INT REFERENCES categories (category_id) ON DELETE SET NULL,
    assigned_to INT REFERENCES users (user_id) ON DELETE SET NULL,
    priority VARCHAR(20) DEFAULT 'Medium',
    status VARCHAR(20) DEFAULT 'Pending', -- Pending, In Progress, Completed, Blocked
    due_date DATE,
    created_by INT REFERENCES users (user_id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Task progress (history of status changes)
CREATE TABLE task_progress (
    progress_id SERIAL PRIMARY KEY,
    task_id INT REFERENCES tasks (task_id) ON DELETE CASCADE,
    status VARCHAR(20) NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT
);

-- Insert default admin user (password: admin123)
INSERT INTO
    users (full_name, email, password)
VALUES (
        'Administrator',
        'admin@example.com',
        '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
    );

-- Insert default categories
INSERT INTO
    categories (category_name, color)
VALUES ('Bug', '#dc3545'),
    ('Feature', '#0d6efd'),
    ('Improvement', '#198754'),
    ('Task', '#6c757d');
-- 1. Add role to users
ALTER TABLE users ADD COLUMN role VARCHAR(20) DEFAULT 'Worker';
-- 2. Make your main account the IT Admin
UPDATE users SET role = 'IT' WHERE email = 'admin@example.com';
-- 3. Create the reports table
CREATE TABLE reports (
    report_id SERIAL PRIMARY KEY,
    user_id INT REFERENCES users (user_id) ON DELETE SET NULL,
    target_role VARCHAR(20) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'Open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

ALTER TABLE reports ADD COLUMN attachment VARCHAR(255) DEFAULT NULL;

CREATE TABLE activity_logs (
    log_id SERIAL PRIMARY KEY,
    user_id INT REFERENCES users (user_id) ON DELETE SET NULL,
    action VARCHAR(255) NOT NULL,
    details TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- Check if activity_logs table exists
SELECT table_name
FROM information_schema.tables
WHERE
    table_name = 'activity_logs';

-- Check if reports has attachment column
SELECT column_name
FROM information_schema.columns
WHERE
    table_name = 'reports'
    AND column_name = 'attachment';

ALTER TABLE users ADD COLUMN avatar VARCHAR(255) DEFAULT NULL;

ALTER TABLE users ADD COLUMN theme VARCHAR(10) DEFAULT 'light';

SELECT column_name, column_default
FROM information_schema.columns
WHERE
    table_name = 'users'
    AND column_name = 'theme';

ALTER TABLE tasks
ADD COLUMN IF NOT EXISTS is_recurring BOOLEAN DEFAULT FALSE;

ALTER TABLE tasks
ADD COLUMN IF NOT EXISTS recurrence_type VARCHAR(20);

ALTER TABLE tasks
ADD COLUMN IF NOT EXISTS recurrence_interval INT DEFAULT 1;

ALTER TABLE tasks ADD COLUMN IF NOT EXISTS recurrence_end_date DATE;

ALTER TABLE tasks ADD COLUMN IF NOT EXISTS next_recurrence_date DATE;

ALTER TABLE tasks
ADD COLUMN IF NOT EXISTS parent_task_id INT REFERENCES tasks (task_id) ON DELETE SET NULL;

CREATE TABLE task_comments (
    comment_id SERIAL PRIMARY KEY,
    task_id INT NOT NULL REFERENCES tasks (task_id) ON DELETE CASCADE,
    user_id INT REFERENCES users (user_id) ON DELETE SET NULL,
    comment_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_task_comments_task ON task_comments (task_id);

CREATE TABLE task_attachments (
    attachment_id SERIAL PRIMARY KEY,
    task_id INT NOT NULL REFERENCES tasks (task_id) ON DELETE CASCADE,
    user_id INT REFERENCES users (user_id) ON DELETE SET NULL,
    filename VARCHAR(255) NOT NULL,
    original_name VARCHAR(255) NOT NULL,
    file_size INT DEFAULT 0,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_task_attachments_task ON task_attachments (task_id);

CREATE TABLE notifications (
    notification_id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users (user_id) ON DELETE CASCADE,
    type VARCHAR(50) NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT,
    link VARCHAR(255),
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_notifications_user_unread ON notifications (user_id, is_read);

CREATE TABLE password_resets (
    reset_id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users (user_id) ON DELETE CASCADE,
    token_hash VARCHAR(255) NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    used_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX idx_password_resets_token ON password_resets (token_hash);

CREATE INDEX idx_password_resets_user ON password_resets (user_id);