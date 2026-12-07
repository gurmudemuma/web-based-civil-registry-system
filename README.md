# Civil and Vital Event Registration System (CVRS)

A comprehensive system for managing birth, death, marriage, and divorce registrations in Ethiopia.

## System Overview

The Civil and Vital Event Registration System (CVRS) is designed to help Town and Kebele administrators manage civil registrations including births, deaths, marriages, and divorces. The system allows for the generation of certificates, comprehensive reporting, and provides role-based access control, secure authentication, and comprehensive logging.

For a detailed explanation of the system workflow, please refer to the [WORKFLOW.md](WORKFLOW.md) file.

## Features

- **Birth Registration Management**: Register and manage birth records
- **Death Registration Management**: Register and manage death records
- **Marriage Registration Management**: Register and manage marriage records
- **Divorce Registration Management**: Register and manage divorce records
- **Certificate Generation**: Generate and print official certificates
- **Person Information Management**: Store and manage personal information
- **Comprehensive Reporting**: Generate reports on vital events
- **User Management**: Manage users with role-based access control
- **Security**: Secure authentication, session management, and data validation

## System Architecture

The system is built using the following technologies:

- **Frontend**: HTML, CSS, JavaScript, Bootstrap
- **Backend**: PHP
- **Database**: MySQL
- **Server**: Apache

The system follows a modular architecture with the following components:

- **Database Layer**: Handles database connections and operations
- **Security Layer**: Handles authentication, authorization, and data validation
- **Session Layer**: Manages user sessions and access control
- **Business Logic Layer**: Implements the core functionality of the system
- **Presentation Layer**: Handles the user interface and user experience

## Directory Structure

```
/
├── css/                  # CSS files
├── db/                   # Database scripts and connection files
├── font-awesome/         # Font Awesome icons
├── images/               # Image files
├── includes/             # PHP include files
│   ├── config.php        # Configuration settings
│   ├── enhanced_connection.php  # Enhanced database connection
│   ├── enhanced_error_handler.php  # Enhanced error handler
│   ├── enhanced_security.php  # Enhanced security module
│   ├── enhanced_session.php  # Enhanced session management
│   ├── init.php          # System initialization
│   ├── security.php      # Security functions
│   ├── session.php       # Session management
│   └── utilities.php     # Utility functions
├── js/                   # JavaScript files
├── logs/                 # Log files
├── templates/            # Template files
│   ├── header.php        # Header template
│   └── footer.php        # Footer template
├── uploads/              # Uploaded files
├── db_rebuild.php        # Database rebuild script
├── enhanced_index.php    # Enhanced home page
├── enhanced_login.php    # Enhanced login page
├── enhanced_logout.php   # Enhanced logout page
├── enhanced_session_check.php  # Enhanced session check
├── index.php             # Home page
├── login_page.php        # Login page
├── logout.php            # Logout page
├── session_check.php     # Session check
└── system_test.php       # System test page
```

## Installation

1. Clone the repository to your web server directory
2. Create a MySQL database named `cvrs_db`
3. Import the canonical database schema from `db/updated_rebuild_database.sql`, then `db/create_missing_tables.sql` (system settings / sessions). The old `db/rebuild_database.sql` file held an unrelated vehicle/traffic schema with no vital-event tables and has been removed — do not recreate it.
4. Configure the database connection in `includes/config.php`
5. Ensure the web server has write permissions to the `logs` and `uploads` directories
6. Access the system through your web browser

## Configuration

The system configuration is stored in `includes/config.php`. You can modify the following settings:

- Database connection parameters
- Session settings
- Security settings
- File upload settings
- Error reporting settings
- Time zone settings

## User Roles

The system supports the following user roles:

- **Admin**: Full access to all system features
- **Town Admin**: Access to town-level features
- **Kebele Admin**: Access to kebele-level features
- **Resident**: Limited access to personal information

## Database Schema

The system uses the following database tables:

- **account**: Stores user account information
- **login_attempts**: Tracks login attempts for security
- **user_activity_log**: Logs user activities
- **audit_log**: Tracks changes to data
- **password_reset_tokens**: Manages password reset requests
- **contact_messages**: Stores contact form submissions
- **persons**: Stores personal information
- **birth_records**: Stores birth registration information
- **death_records**: Stores death registration information
- **marriage_records**: Stores marriage registration information
- **divorce_records**: Stores divorce registration information
- **certificates**: Tracks certificate generation and issuance

## Security Features

The system includes the following security features:

- Secure password hashing using bcrypt
- Protection against SQL injection using prepared statements
- Protection against cross-site scripting (XSS) using input sanitization
- Protection against cross-site request forgery (CSRF) using tokens
- Protection against session hijacking using fingerprinting
- Protection against brute force attacks using login attempt tracking
- Comprehensive logging of security events

## Error Handling

The system includes a comprehensive error handling system that:

- Logs errors to a file
- Displays user-friendly error messages
- Handles exceptions gracefully
- Provides detailed error information for debugging

## Logging

The system logs the following information:

- **Error Log**: System errors and exceptions
- **Security Log**: Security events such as login attempts and unauthorized access
- **User Activity Log**: User activities such as login, logout, and data modifications
- **Audit Log**: Changes to data including old and new values

## Maintenance

Regular maintenance tasks include:

- Backing up the database
- Checking log files for errors and security issues
- Updating the system to the latest version
- Cleaning up temporary files

## Troubleshooting

If you encounter issues with the system, check the following:

- Database connection: Ensure the database server is running and the connection parameters are correct
- File permissions: Ensure the web server has write permissions to the `logs` and `uploads` directories
- Error logs: Check the error logs for detailed information about the issue
- System test: Run the system test page to check the status of system components

## Credits

This system was developed by [Gurmu Demuma and the team] at Gambella university for final year project [graduation].

## License

This project is licensed under the MIT License - see the LICENSE file for details.
