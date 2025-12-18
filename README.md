# Secure Authentication System

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/PHP-8.0+-8892BF.svg)](https://php.net/)
[![Node.js Version](https://img.shields.io/badge/Node.js-16+-339933.svg)](https://nodejs.org/)

A comprehensive secure authentication system built with PHP backend and Next.js frontend, featuring JWT token-based authentication, two-factor authentication (2FA), email verification, Google OAuth integration, and more.

## Features

- **JWT Token Authentication**: Secure stateless authentication with configurable expiration
- **Two-Factor Authentication (2FA)**: Enhanced security with TOTP-based 2FA
- **Email Verification**: Account verification via email with secure tokens
- **Password Reset**: Secure password reset functionality with email links
- **Google OAuth Integration**: Social login with Google accounts
- **Session Management**: Robust session handling with database persistence
- **Captcha Protection**: hCaptcha integration for bot prevention
- **SMS Support**: SMS utilities for additional verification methods
- **Responsive UI**: Modern, responsive frontend built with Next.js and TypeScript

## Technologies Used

### Backend

- **PHP 8.0+**: Server-side scripting
- **Composer**: Dependency management
- **MySQL**: Database for user data and sessions
- **JWT**: JSON Web Tokens for authentication

### Frontend

- **Next.js**: React framework for production
- **TypeScript**: Type-safe JavaScript
- **Tailwind CSS**: Utility-first CSS framework
- **React Context**: State management for authentication

### Additional Tools

- **hCaptcha**: Bot protection
- **Google OAuth 2.0**: Social authentication
- **PHPMailer**: Email sending utilities

## Prerequisites

Before running this project, ensure you have the following installed:

- **PHP 8.0 or higher**
- **Node.js 16 or higher**
- **npm** (comes with Node.js)
- **Composer** (PHP dependency manager)
- **MySQL 5.7 or higher**
- **Web server** (Apache/Nginx) with PHP support

## Installation

### 1. Clone the Repository

```bash
git clone https://github.com/IbrahimMohamed9/Secure-Authentication-System
cd Secure-Authentication-System
```

### 2. Database Setup

1. Create a new MySQL database
2. Import the database schema:

```bash
mysql -u your_username -p your_database_name < api/database/sssd_database.sql
```

### 3. Backend Configuration

1. Navigate to the project root directory
2. Copy and configure `config_default.php`:

```bash
cp config_default.php config_production.php
```

3. Edit `config_production.php` with your settings:

```php
<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_db_username');
define('DB_PASS', 'your_db_password');

// JWT Configuration
define('JWT_SECRET', 'your-super-secure-random-jwt-secret-key-here'); // Generate a strong secret

// URL Configuration
define('BASE_FRONTEND_URL', 'http://localhost:3000');
define('BASE_API_URL', 'http://localhost/Secure-Authentication-System/api');

// Email Configuration (for PHPMailer)
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your-email@gmail.com');
define('SMTP_PASS', 'your-app-password');

// Google OAuth Configuration
define('GOOGLE_CLIENT_ID', 'your-google-client-id');
define('GOOGLE_CLIENT_SECRET', 'your-google-client-secret');

// hCaptcha Configuration
define('HCAPTCHA_SECRET', 'your-hcaptcha-secret-key');

//application
define('BASE_FRONTEND_URL', 'http://localhost:3000');
define('BASE_API_URL', 'http://localhost/Secure-Authentication-System/api');

?>
```

4. Install PHP dependencies:

```bash
composer install
```

5. Configure your web server to serve the `api/` directory. For Apache, add a virtual host or use `.htaccess`. For Nginx, configure a server block.

### 4. Frontend Configuration

1. Navigate to the frontend directory:

```bash
cd front
```

2. Install Node.js dependencies:

```bash
npm install
```

3. Create environment file:

```bash
cp .env.example .env.local
```

4. Configure `.env.local`:

```
NEXT_PUBLIC_API_URL=http://localhost/Secure-Authentication-System/api
NEXT_PUBLIC_HCAPTCHA_SITE_KEY=your-hcaptcha-site-key
NEXT_PUBLIC_GOOGLE_CLIENT_ID=your-google-client-id
```

## Running the Application

### Development Mode

1. **Start the backend** (ensure your web server is running and pointing to the `api/` directory)

2. **Start the frontend**:

```bash
cd front
npm run dev
```

3. Open [http://localhost:3000](http://localhost:3000) in your browser

### Production Build

1. **Build the frontend**:

```bash
cd front
npm run build
npm start
```

2. **Deploy the backend** to your production web server

## API Documentation

The API provides the following main endpoints:

- `POST /api/auth/register` - User registration
- `POST /api/auth/login` - User login
- `POST /api/auth/logout` - User logout
- `POST /api/auth/verify-email` - Email verification
- `POST /api/auth/reset-password` - Password reset request
- `POST /api/auth/google` - Google OAuth login
- `POST /api/2fa/setup` - Setup 2FA
- `POST /api/2fa/verify` - Verify 2FA code

For detailed API documentation, see the OpenAPI specification in `api/OpenApi.php`.

## Project Structure

```
Secure-Authentication-System/
├── api/                          # Backend PHP API
│   ├── controllers/              # API controllers
│   ├── dao/                      # Data Access Objects
│   ├── database/                 # Database schema
│   ├── utils/                    # Utility classes
│   └── routes.php                # API routes
├── front/                        # Frontend Next.js app
│   ├── src/
│   │   ├── app/                  # Next.js app router
│   │   ├── components/           # React components
│   │   ├── context/              # React context providers
│   │   ├── services/             # API service functions
│   │   └── types/                # TypeScript type definitions
│   ├── public/                   # Static assets
│   └── package.json
├── config_default.php            # Default configuration template
├── composer.json                 # PHP dependencies
└── README.md                     # This file
```

## Security Considerations

- Always use HTTPS in production
- Generate strong, unique JWT secrets
- Regularly update dependencies
- Implement rate limiting on API endpoints
- Use prepared statements to prevent SQL injection
- Validate and sanitize all user inputs
- Store sensitive data securely (hashed passwords, encrypted tokens)

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/amazing-feature`)
3. Commit your changes (`git commit -m 'Add some amazing feature'`)
4. Push to the branch (`git push origin feature/amazing-feature`)
5. Open a Pull Request

## Testing

Run tests for the frontend:

```bash
cd front
npm test
```

## Troubleshooting

### Common Issues

1. **Database connection errors**: Check your database credentials in `more_config.php`
2. **JWT token issues**: Ensure `JWT_SECRET` is set and matches between requests
3. **Email not sending**: Verify SMTP settings and app passwords for Gmail
4. **CORS errors**: Ensure `BASE_FRONTEND_URL` and `BASE_API_URL` are correctly set
5. **Google OAuth not working**: Check Google Console credentials and redirect URIs

### Logs

Check `logs.txt` for backend error logs.

## License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## Support

For support, please open an issue on the GitHub repository or contact the maintainers.
