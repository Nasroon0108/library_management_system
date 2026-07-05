# Library Management System

A PHP and MySQL library management system for managing books, members, borrowing, and reservations.

## Requirements

- PHP 8+ with `mysqli` enabled
- MySQL or MariaDB
- Apache or another PHP-enabled web server
- A browser

The app loads Bootstrap, Bootstrap Icons, jQuery, and Bootstrap JS from CDNs, so no frontend build step is required.

## Local Setup

### 1. Copy the project into your web server root

Place this folder inside your local web server directory. For XAMPP, WAMP, or Laragon, the project should usually live at:

- `htdocs/library-management-system`
- or the equivalent document root for your setup

The project uses `/library-management-system` in its links, so keeping that folder name helps avoid broken routes.

### 2. Start Apache and MySQL

Make sure your local web server and database server are running before opening the app.

### 3. Confirm database credentials

Open `config/database.php` and verify these values match your local MySQL setup:

- Host: `localhost`
- Username: `root`
- Password: empty
- Database: `library_management`

If your local MySQL user or password is different, update the file accordingly.

### 4. Open the project in the browser

Visit the project through your local web server, for example:

- `http://localhost/library-management-system/`

## Database Setup

You do not need to create tables manually. The first request that loads `config/database.php` will:

- create the `library_management` database if it does not exist
- create the required tables
- create a default admin account if one is missing

Default admin credentials:

- Username: `admin`
- Password: `admin123`

After logging in, the admin dashboard is available at `/admin/dashboard.php`.

## Features

- User registration and login
- Book browsing and search
- Borrowing and returning books
- Reservations for unavailable books
- Member dashboard
- Admin dashboard for managing books, loans, and members

## Notes

- If you move the project into a different folder name, update the hardcoded `/library-management-system` paths in the PHP files.
- The app depends on MySQL being available when the site is first opened so the database bootstrap can run.

## Troubleshooting

- If you see a database connection error, confirm MySQL is running and the credentials in `config/database.php` are correct.
- If links open the wrong path, make sure the project folder is named `library-management-system` and is located in your web server document root.
- If styles or scripts do not load, confirm your machine has internet access because the UI assets are loaded from public CDNs.
