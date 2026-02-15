# Employee Attendance Management System

A comprehensive web-based employee attendance management system built with PHP and MySQL.

## Features

- **Multi-Role Authentication**: Admin, Manager, and Employee roles with different permissions
- **Attendance Management**: Bulk attendance marking by admins, self check-in/out for employees
- **Leave Management**: Request, approve/reject leave with email notifications
- **Real-time Dashboard**: Live statistics and updates
- **Comprehensive Reports**: Multiple report types with export functionality
- **Security**: CSRF protection, XSS prevention, SQL injection prevention, password hashing
- **Responsive Design**: Mobile-friendly interface using TailwindCSS and Bootstrap

## Requirements

- PHP 8.0 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Composer (optional, for dependencies)

## Installation

1. **Clone the repository** or extract the files to your web server directory.

2. **Create the database**:
   ```bash
   mysql -u root -p
   source database/schema.sql
   ```

3. **Configure the application**:
   - Copy `config/environment.php` to `config/.env` (or modify directly)
   - Update database credentials and other settings

4. **Set permissions**:
   ```bash
   chmod 755 -R assets/uploads/
   chmod 755 -R logs/
   ```

5. **Access the application**:
   - Open your browser and navigate to `http://localhost/employee_attendance_mgt_sys/`
   - Default login: admin / Admin@123

## Default Login Credentials

| Username | Password | Role |
|----------|----------|------|
| admin | Admin@123 | Admin |
| sarah.johnson | Employee@123 | Manager |
| michael.brown | Employee@123 | Employee |

## Directory Structure

```
├── admin/                  # Admin/Manager pages
├── ajax/                   # AJAX endpoints
├── assets/                 # Static assets
│   ├── css/               # Stylesheets
│   ├── js/                # JavaScript files
│   └── uploads/           # File uploads
├── auth/                   # Authentication pages
├── config/                 # Configuration files
├── database/               # SQL schemas
├── employee/               # Employee pages
├── includes/               # Common includes
├── logs/                   # Log files
├── index.php              # Entry point
└── .htaccess              # Apache configuration
```

## Security Features

- CSRF token protection for all forms
- XSS filtering on all outputs
- Prepared statements for database queries (SQL injection prevention)
- Password hashing with bcrypt
- Session security with regeneration
- Rate limiting on login attempts
- Secure file upload validation
- Activity logging

## Browser Support

- Chrome 80+
- Firefox 75+
- Safari 13+
- Edge 80+

## License

This project is licensed under the MIT License.

## Support

For support, please contact your system administrator.
