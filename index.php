<?php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config_default.php';
require_once __DIR__ . '/api/api/middleware.php';

require_once __DIR__ . '/api/utils/CaptchaUtils.php';
require_once __DIR__ . '/api/utils/EmailUtils.php';
require_once __DIR__ . '/api/utils/GoogleUtils.php';
require_once __DIR__ . '/api/utils/SMSUtils.php';

require_once __DIR__ . '/api/dao/auth/UserDAO.php';
require_once __DIR__ . '/api/dao/auth/SessionDAO.php';
require_once __DIR__ . '/api/dao/auth/TwoFactorDAO.php';
require_once __DIR__ . '/api/dao/auth/PasswordResetDAO.php';
require_once __DIR__ . '/api/dao/auth/EmailVerificationDAO.php';

require_once __DIR__ . '/api/controllers/AuthController.php';
require_once __DIR__ . '/api/controllers/UserController.php';
require_once __DIR__ . '/api/controllers/VerificationController.php';
require_once __DIR__ . '/api/controllers/PasswordController.php';
require_once __DIR__ . '/api/controllers/TwoFactorController.php';
require_once __DIR__ . '/api/controllers/GoogleAuthController.php';

require_once __DIR__ . '/api/api/routes.php';
require_once __DIR__ . '/api/dao/BaseDao.php';

Flight::start();
