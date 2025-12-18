<?php

$authController = new AuthController();
$userController = new UserController();
$verificationController = new VerificationController();
$passwordController = new PasswordController();
$twoFactorController = new TwoFactorController();
$googleAuthController = new GoogleAuthController();

// Authentication routes
Flight::route('POST /api/login', [$authController, 'login']);
Flight::route('POST /api/logout', [$authController, 'logout']);
Flight::route('GET /api/is-logged-in', [$authController, 'isLoggedIn']);
Flight::route('GET /api/is-email-verified', [$authController, 'isEmailVerified']);
Flight::route('GET /api/is-2fa-enabled', [$authController, 'is2FAEnabled']);

// User routes
Flight::route('POST /api/register', [$userController, 'register']);
Flight::route('POST /api/send-verification-email', [$userController, 'sendVerificationEmail']);
Flight::route('GET /api/my-info', [$userController, 'getMyInfo']);

// Verification routes
Flight::route('GET /api/verify-email', [$verificationController, 'verifyEmail']);
Flight::route('POST /api/send-verify-email', [$verificationController, 'sendVerifyEmail']);

// Password routes
Flight::route('POST /api/forgot-password', [$passwordController, 'forgotPassword']);
Flight::route('POST /api/reset-password', [$passwordController, 'resetPassword']);
Flight::route('GET /api/password/validate-token/@token', [$passwordController, 'validateToken']);
Flight::route('POST /api/reset-password/@token', [$passwordController, 'resetPasswordWithToken']);

// Two-Factor routes
Flight::route('POST /api/setup-2fa', [$twoFactorController, 'setupTwoFactor']);
Flight::route('POST /api/validate-otp', [$twoFactorController, 'validateOTP']);
Flight::route('POST /api/request-otp', [$twoFactorController, 'requestOTP']);
Flight::route('GET /api/two-factor/methods', [$twoFactorController, 'getTwoFactorMethods']);
Flight::route('POST /api/disable-method', [$twoFactorController, 'disableMethod']);

// Google authentication routes
Flight::route('GET /api/google-login', [$googleAuthController, 'getAuthUrl']);
Flight::route('GET /api/google-callback', [$googleAuthController, 'handleCallback']);
