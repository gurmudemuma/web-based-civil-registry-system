# Authentication System Documentation

## Overview

The Civil and Vital Event Registration System (CVRS) uses a comprehensive authentication system that provides secure user authentication, session management, and access control. This document provides detailed information about the authentication system, including the login page, session management, and security features.

## Login Page

The login page (`login_page.php`) is the entry point for users to authenticate and access the system. It has been designed with modern UI/UX principles and includes several security features.

### Features

1. **Modern Design**:
   - Clean, responsive layout that works on all devices
   - Gradient background with subtle animations
   - Floating logo animation
   - Properly spaced form elements with clear labels

2. **Security Features**:
   - CSRF token protection for form submissions
   - Password field with visibility toggle
   - Remember Me functionality with secure token storage
   - Session fingerprinting to prevent session hijacking
   - Brute force protection with login attempt limits

3. **User Experience**:
   - Clear error messages for invalid credentials
   - Visual feedback for form interactions
   - Responsive design for all screen sizes
   - Development account information (in development environment only)

### Technical Implementation

The login page uses the following components:

- **HTML5/CSS3**: Modern markup and styling with responsive design
- **Bootstrap 4**: For grid layout and form styling
- **Font Awesome**: For icons in form fields and buttons
- **JavaScript**: For password visibility toggle and other interactive features
- **PHP**: For server-side processing and authentication

## Authentication Process

The authentication process follows these steps:

1. **Form Submission**:
   - User enters username and password
   - Form is submitted with CSRF token for validation

2. **CSRF Validation**:
   - The system verifies the CSRF token to prevent cross-site request forgery attacks
   - If the token is invalid, the login is rejected

3. **Login Attempt Check**:
   - The system checks if the user has exceeded the maximum number of login attempts
   - If too many attempts have been made, the login is temporarily blocked

4. **Credential Verification**:
   - The system retrieves the user record from the database
   - The password is verified against the stored hash
   - Multiple hash methods are supported for backward compatibility

5. **Session Creation**:
   - If credentials are valid, a new session is created
   - Session data includes user ID, username, user type, and other relevant information
   - A session fingerprint is created to prevent session hijacking

6. **Remember Me (Optional)**:
   - If the "Remember Me" option is selected, a secure token is generated
   - The token is stored in the database with an expiration date
   - A cookie is set with the token for automatic login on future visits

7. **Redirection**:
   - The user is redirected to the appropriate dashboard based on their role

## Session Management

The system uses an enhanced session management system that provides security and flexibility.

### Features

1. **Secure Session Configuration**:
   - HTTP-only cookies to prevent JavaScript access
   - Secure cookies for HTTPS connections
   - Strict same-site policy to prevent CSRF attacks
   - Session timeout for inactive users

2. **Session Validation**:
   - Session fingerprinting to prevent session hijacking
   - Regular session ID regeneration for security
   - Session expiration for inactive users

3. **Database Session Storage**:
   - Sessions are stored in the database for better security and persistence
   - Session data can be managed and monitored by administrators
   - Multiple sessions per user can be tracked and managed

4. **Remember Me Functionality**:
   - Secure token generation and storage
   - Token rotation on each login for security
   - Automatic cleanup of expired tokens

### Technical Implementation

The session management system uses the following components:

- **SessionManager Class**: Handles session creation, validation, and destruction
- **DatabaseSessionHandler Class**: Implements the SessionHandlerInterface for database session storage
- **SecurityManager Class**: Provides security features like CSRF protection and password hashing

## User Roles and Access Control

The system supports multiple user roles with different access levels:

1. **Admin**: System administrators with full access to all features
2. **Town Admin**: Administrators responsible for managing kebeles within a town
3. **Kebele Admin**: Administrators responsible for verifying registrations and issuing certificates
4. **Resident**: End users who can submit registration requests and request certificates

Access control is implemented through role-based checks in each page and feature.

## Security Features

The authentication system includes several security features:

1. **Password Security**:
   - Secure password hashing using bcrypt
   - Password strength validation
   - Support for password reset with secure tokens

2. **CSRF Protection**:
   - Token-based CSRF protection for all forms
   - Token validation on form submission

3. **Brute Force Protection**:
   - Login attempt limiting
   - Temporary account lockout after too many failed attempts
   - IP-based tracking of login attempts

4. **Session Security**:
   - Session fingerprinting
   - Regular session ID regeneration
   - Session timeout for inactive users
   - Database session storage

5. **Audit Logging**:
   - Logging of all login attempts (successful and failed)
   - Logging of security events
   - User activity tracking

## Configuration

The authentication system can be configured through the `config.php` file, which includes the following settings:

- **SESSION_LIFETIME**: Duration of session in seconds (default: 1800 seconds / 30 minutes)
- **SESSION_NAME**: Name of the session cookie (default: CVRS_SESSION)
- **COOKIE_LIFETIME**: Duration of "Remember Me" cookie in seconds (default: 86400 seconds / 24 hours)
- **HASH_COST**: Cost parameter for bcrypt password hashing (default: 12)
- **TOKEN_LIFETIME**: Duration of reset tokens in seconds (default: 3600 seconds / 1 hour)
- **MAX_LOGIN_ATTEMPTS**: Maximum number of failed login attempts before lockout (default: 5)
- **LOGIN_TIMEOUT**: Duration of login attempt tracking in seconds (default: 1800 seconds / 30 minutes)
- **CSRF_TOKEN_NAME**: Name of the CSRF token in session (default: csrf_token)
- **CSRF_VALIDATION_ENABLED**: Whether CSRF validation is enabled (default: true)

## Troubleshooting

Common issues and their solutions:

1. **"Invalid form submission" error**:
   - This usually indicates a CSRF token mismatch
   - Ensure that sessions are working correctly
   - Check if CSRF_VALIDATION_ENABLED is set to true in config.php

2. **"Too many failed login attempts" error**:
   - Wait for the lockout period to expire (default: 30 minutes)
   - Contact an administrator to reset the login attempts

3. **Session expires too quickly**:
   - Increase SESSION_LIFETIME in config.php
   - Check for session conflicts with other applications

4. **Remember Me functionality not working**:
   - Ensure that cookies are enabled in the browser
   - Check if the remember_tokens table exists in the database
   - Verify that COOKIE_LIFETIME is set correctly in config.php

## Best Practices

1. **Password Security**:
   - Use strong passwords with a mix of uppercase, lowercase, numbers, and special characters
   - Change passwords regularly
   - Do not share passwords with others

2. **Session Security**:
   - Always log out when finished using the system
   - Do not use the system on public computers
   - Do not share session cookies or tokens

3. **Access Control**:
   - Follow the principle of least privilege
   - Only grant users the permissions they need
   - Regularly review user roles and permissions

## Future Improvements

Planned improvements for the authentication system:

1. **Two-Factor Authentication (2FA)**:
   - Add support for SMS or app-based 2FA
   - Implement backup codes for account recovery

2. **OAuth Integration**:
   - Add support for authentication with external providers
   - Implement single sign-on (SSO) for enterprise environments

3. **Enhanced Password Policies**:
   - Password expiration and history
   - Customizable password strength requirements
   - Password breach detection

4. **Advanced Session Management**:
   - Device fingerprinting for suspicious login detection
   - Geolocation-based access control
   - Concurrent session limiting
