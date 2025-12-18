<?php

//database connection
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'your_db_username');
define('DB_PASSWORD', 'your_db_password');
define('DB_NAME', 'your_database_name');
define('DB_PORT', '3306');


//text messages
define('TEXT_MESSAGE_API_KEY', 'your-text-message-api-key');
define('TEXT_MESSAGE_SECRET', '');


//email
define('SMTP_HOST', 'smtp.eu.mailgun.org');
define('SMTP_ENCRYPTION', 'tls');
define('SMTP_PORT', '587');
define('SMTP_USERNAME', 'test@ibrahemmohamed.me');
define('SMTP_PASSWORD', 'test');

//hcaptcha
define('HCAPTCHA_SERVER_SECRET', 'ES_abcdef12341231231234123345123456');
define('HCAPTCHA_SITE_KEY', '12345678-1234-1234-1234-123456789123');

// google
define("GOOGLE_CLIENT_ID", 'your-google-client-id');
define("GOOGLE_CLIENT_SECRET", 'your-google-client-secret');
define("GOOGLE_REDIRECT_URI", 'http://localhost:3000/auth/google-callback');

define('JWT_SECRET', 'your-secret-key');

//application
define('BASE_FRONTEND_URL', 'http://localhost:3000');
define('BASE_API_URL', 'http://localhost/sssd-2025-22004031/api');
