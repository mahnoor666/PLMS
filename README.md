
Personal Library Management System (PLMS) - Implementation Guide
===============================================================

1. Project Overview
------------------
PLMS is built on a Universal Skeleton Architecture using Core PHP (PDO), MySQL, Bootstrap 5, and AdminLTE v4.
Skeleton features:
- Dynamic RBAC
- Dynamic menu generation
- Page titles & breadcrumbs from DB
- User and role management
- Page permission system

PLMS extends this skeleton to a library application.

2. Technology Stack
------------------
Frontend: Bootstrap 5, AdminLTE v4
Backend: Core PHP (PDO)
Database: MySQL / MariaDB
Server: XAMPP (Apache + MySQL)
Architecture: Modular Skeleton Framework

3. System Architecture
---------------------
Two layers:
Layer 1: Universal Skeleton (generic features)
Layer 2: Library Application (specific modules)

Structure:
Universal Skeleton
  - Authentication
  - Role Management
  - User Management
  - Dynamic Navigation
  - Page Permissions
  - System Settings
Library Application
  - Book Management
  - Category Management
  - Member Management
  - Issue Book
  - Return Book
  - Reports

4. Role Based Access Control (RBAC)
----------------------------------
Roles (from sys_roles table):
- Super Admin: Full system control
- Administrator: Manage users, books, members
- Librarian: Add books, issue/receive books
- Student: View/search books
- Suspended: No access

Permissions are granted per page via role_access table.

5. System Modules
-----------------
5.1 Dashboard
- Overview stats: Total books, members, issued books, overdue books

5.2 Book Management
- Add/Edit/Delete books
- View/Search books
- Attributes: Title, Author, Category, ISBN, Year, Quantity, Available

5.3 Category Management
- Create/Edit/Delete categories
- Assign category to books

5.4 Member Management
- Register/Edit member
- View member history
- Attributes: Name, Email, Identity No, Registration No, Status

5.5 Issue Book Module
- Select member, book, record issue date & due date
- Reduce available copies

5.6 Return Book Module
- Confirm return
- Update available copies
- Calculate fines (optional)

5.7 Reports Module
- Issued Books Report
- Returned Books Report
- Overdue Books Report
- Inventory Report

6. Menu Structure (Dynamic via sys_pages)
-----------------------------------------
Dashboard
Library Management
  - Books
  - Categories
  - Members
  - Issue Book
  - Return Book
Reports
  - Issued Books
  - Returned Books
  - Overdue Books
System Management
  - Manage Users
  - Manage Roles
  - Manage Pages

7. Page Structure
-----------------
Each page includes:
Header
Sidebar
Main Content
Footer

Layout:
page.php
  - header.php
  - sidebar.php
  - main content
  - footer.php

8. Access Control Rules
----------------------
- User logs in
- System determines role
- Check role_access table
- Load allowed pages only
- Deny unauthorized access

9. UI Guidelines
----------------
- Strictly use AdminLTE & Bootstrap utility classes
- No custom CSS files
- Support Dark Mode
- Use AdminLTE cards: card card-primary card-outline

10. Future Improvements (Optional)
---------------------------------
- Book cover upload
- Barcode scanning
- Automated overdue notifications
- Fine payment tracking
- Advanced search system

11. Development Strategy
-----------------------
Step 1: Configure database
Step 2: Verify skeleton login
Step 3: Create library menus in sys_pages
Step 4: Implement Category module
Step 5: Implement Book module
Step 6: Implement Member module
Step 7: Implement Issue/Return module
Step 8: Implement Reports module

12. Expected System Outcome
--------------------------
- Dynamic menu generation
- Role-based permissions
- Reusable skeleton architecture
- Modular library application
