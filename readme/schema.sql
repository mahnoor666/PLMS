-- Personal Library Management System (PLMS) Database Schema

CREATE DATABASE IF NOT EXISTS plms_db;
USE plms_db;

-- 1. Roles Table
CREATE TABLE IF NOT EXISTS sys_roles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 2. Pages Table (Dynamic Menu & RBAC)
CREATE TABLE IF NOT EXISTS sys_pages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    page_title VARCHAR(100) NOT NULL,
    file_path VARCHAR(255) NOT NULL, -- e.g., 'modules/books/manage.php'
    parent_id INT DEFAULT 0,         -- For menu hierarchy
    icon VARCHAR(50) DEFAULT 'far fa-circle', -- FontAwesome icon
    is_menu TINYINT(1) DEFAULT 1,    -- Show in sidebar?
    sort_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 3. Role Access Table (Permissions)
CREATE TABLE IF NOT EXISTS role_access (
    id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    page_id INT NOT NULL,
    can_view TINYINT(1) DEFAULT 1,
    FOREIGN KEY (role_id) REFERENCES sys_roles(id) ON DELETE CASCADE,
    FOREIGN KEY (page_id) REFERENCES sys_pages(id) ON DELETE CASCADE
);

-- 4. Users Table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    email VARCHAR(100) UNIQUE,
    role_id INT NOT NULL,
    status ENUM('Active', 'Suspended') DEFAULT 'Active',
    last_login DATETIME,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES sys_roles(id)
);

-- 5. Categories Table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 6. Books Table
CREATE TABLE IF NOT EXISTS books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    author VARCHAR(100),
    category_id INT,
    isbn VARCHAR(20) UNIQUE,
    publish_year INT,
    total_quantity INT DEFAULT 0,
    available_quantity INT DEFAULT 0,
    cover_image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- 7. Members Table
CREATE TABLE IF NOT EXISTS members (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    identity_no VARCHAR(50) UNIQUE, -- ID Card or similar
    registration_no VARCHAR(50) UNIQUE, -- Student Reg No
    status ENUM('Active', 'Suspended') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 8. Issued Books Table
CREATE TABLE IF NOT EXISTS issued_books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    book_id INT NOT NULL,
    member_id INT NOT NULL,
    issue_date DATE NOT NULL,
    due_date DATE NOT NULL,
    return_date DATE, -- NULL if not yet returned
    status ENUM('Issued', 'Returned', 'Overdue') DEFAULT 'Issued',
    issued_by INT, -- User ID who issued
    fine_amount DECIMAL(10, 2) DEFAULT 0.00,
    FOREIGN KEY (book_id) REFERENCES books(id),
    FOREIGN KEY (member_id) REFERENCES members(id),
    FOREIGN KEY (issued_by) REFERENCES users(id)
);

-- Initial Data
INSERT INTO sys_roles (role_name, description) VALUES 
('Super Admin', 'Full system control'),
('Administrator', 'Manage users, books, members'),
('Librarian', 'Add books, issue/receive books'),
('Student', 'View/search books'),
('Suspended', 'No access');

-- Default Pages
INSERT INTO sys_pages (page_title, file_path, icon, sort_order, is_menu) VALUES 
('Dashboard', 'index.php', 'fas fa-tachometer-alt', 1, 1),
('Books', 'books.php', 'fas fa-book', 2, 1),
('Categories', 'categories.php', 'fas fa-list', 3, 1),
('Members', 'members.php', 'fas fa-users', 4, 1),
('Issue Book', 'issue_book.php', 'fas fa-hand-holding', 5, 1),
('Return Book', 'return_book.php', 'fas fa-undo', 6, 1),
('Reports', 'reports.php', 'fas fa-chart-line', 7, 1),
('Manage Users', 'users.php', 'fas fa-user-shield', 8, 1),
('Manage Pages', 'pages.php', 'fas fa-cog', 9, 1),
('Manage Roles', 'roles.php', 'fas fa-users-cog', 10, 1),
('Permissions', 'permissions.php', 'fas fa-key', 11, 0);

-- Grant All Access to Super Admin (Role ID: 1)
INSERT INTO role_access (role_id, page_id, can_view)
SELECT 1, id, 1 FROM sys_pages;

-- Default Super Admin (password: admin123)
-- In production, passwords should be hashed.
INSERT INTO users (username, password, full_name, email, role_id) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Super Admin', 'admin@example.com', 1);
