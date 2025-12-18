<?php

use OTPHP\TOTP;
use PHPMailer\PHPMailer\Exception;

/**
 * @OA\Tag(
 *     name="Two-Factor",
 *     description="Two-factor authentication endpoints"
 * )
 */

class TwoFactorController
{
    private $twoFactorDAO;
    private $userDao;
    private $userController;

    public function __construct()
    {
        $this->twoFactorDAO = new TwoFactorDAO();
        $this->userDao = new UserDAO();
        $this->userController = new UserController();
    }

    /**
     * @OA\Post(
     *     path="/setup-2fa",
     *     summary="Set up two-factor authentication",
     *     description="Configures two-factor authentication for a user",
     *     operationId="setupTwoFactor",
     *     tags={"Two-Factor"},
     *     security={{
     *         "bearerAuth": {}
     *     }},
     *     @OA\RequestBody(
     *         required=true,
     *         description="2FA setup data",
     *         @OA\JsonContent(
     *             required={"method"},
     *             @OA\Property(property="method", type="string", description="2FA method (totp, sms, email, none)"),
     *             @OA\Property(property="phone_number", type="string", description="Phone number"),
     *             @OA\Property(property="region", type="string", description="Phone region")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="2FA setup successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Two-factor authentication set up successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error setting up 2FA")
     *         )
     *     )
     * )
     */
    public function setupTwoFactor()
    {
        $request = Flight::request()->data->getData();

        $userMethods = $this->twoFactorDAO->countActiveMethods();
        $user = Flight::get('user');

        if (!isset($request['method']) || empty($request['method'])) {
            Flight::json([
                'status' => 'error',
                'message' => '2FA method is required'
            ], 400);
            return;
        }

        $method = $request['method'];

        $phoneExistsInRequest = isset($request['phone_number']) && !empty($request['phone_number']);
        $regionExistsInRequest = isset($request['region']) && !empty($request['region']);

        if ($method == 'sms') {
            if (!$phoneExistsInRequest || !$regionExistsInRequest) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Phone number and region are required',
                ], 400);
                return;
            }
        }

        if (is_object($user)) {
            $session_type = isset($user->session_type) ? $user->session_type : 'temp';
        } else if (is_array($user)) {
            $session_type = isset($user['session_type']) ? $user['session_type'] : 'temp';
        }

        if ($session_type !== 'long' && $userMethods > 0) {
            Flight::json([
                'status' => 'error',
                'message' => 'Please login again to modify your 2FA settings'
            ], 400);
            return;
        }

        try {
            $existingMethod = $this->twoFactorDAO->checkIfMethodExists($method);

            if ($existingMethod) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Method already exists, please disable it first'
                ], 400);
                return;
            }

            if ($method === 'recovery_code') {
                $activeMethodsCount = $this->twoFactorDAO->countActiveMethods();
                if ($activeMethodsCount < 1) {
                    Flight::json([
                        'status' => 'error',
                        'message' => 'You need to set up at least one other 2FA method before enabling recovery codes'
                    ], 400);
                    return;
                }
            }

            $this->twoFactorDAO->setTwoFactorMethod($method);

            $response = [
                'status' => 'success',
                'message' => 'Two-factor authentication set up successfully'
            ];

            switch ($method) {
                case 'totp':
                    $totp = TOTP::create();
                    $totp->setLabel('IBU-SSSD');
                    $secret = $totp->getSecret();

                    $this->twoFactorDAO->saveOTPSecret($secret);

                    $qrData = urlencode($totp->getProvisioningUri());
                    $qrCodeUrl = "https://api.qrserver.com/v1/create-qr-code/?data={$qrData}&size=300x300&ecc=M";

                    $response['data'] = [
                        'secret' => $secret,
                        'qr_code_url' => $qrCodeUrl
                    ];
                    break;

                case 'sms':
                    $code = $this->twoFactorDAO->generate2FACode('sms');
                    $phoneNumber = $request['phone_number'];
                    $region = $request['region'];
                    $phoneError = false;
                    if ($user['phone_number'] != $phoneNumber) {
                        $phoneError = $this->userController->validatePhoneNumber($phoneNumber, $region);
                    }

                    if ($phoneError) {
                        Flight::json([
                            'status' => 'error',
                            'message' => $phoneError
                        ], 400);
                        return;
                    }

                    SMSUtils::sendVerificationCode($phoneNumber, $code);
                    break;

                case 'email':
                    $code = $this->twoFactorDAO->generate2FACode('email');
                    $user = Flight::get('user');
                    $email = is_object($user) ? $user->email : $user['email'];
                    $userName = is_object($user) ? $user->name : $user['name'];
                    $subject = 'Your Two-Factor Authentication Code';

                    $htmlBody = '<!DOCTYPE html>
                    <html>
                    <head>
                        <style>
                            body {
                                font-family: Arial, sans-serif;
                                line-height: 1.6;
                                color: #333;
                                max-width: 600px;
                                margin: 0 auto;
                            }
                            .container {
                                border: 1px solid #ddd;
                                border-radius: 5px;
                                padding: 20px;
                                margin: 20px 0;
                            }
                            .header {
                                background-color: #4a69bd;
                                color: white;
                                padding: 10px;
                                text-align: center;
                                border-radius: 5px 5px 0 0;
                            }
                            .code {
                                font-size: 24px;
                                font-weight: bold;
                                text-align: center;
                                padding: 15px;
                                margin: 20px 0;
                                background-color: #f8f9fa;
                                border-radius: 5px;
                                letter-spacing: 5px;
                            }
                            .footer {
                                font-size: 12px;
                                color: #666;
                                text-align: center;
                                margin-top: 20px;
                                border-top: 1px solid #ddd;
                                padding-top: 10px;
                            }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <div class="header">
                                <h2>Two-Factor Authentication</h2>
                            </div>
                            <p>Hello ' . $userName . ',</p>
                            <p>You have requested to set up email-based two-factor authentication for your account. Please use the following verification code to complete the setup:</p>
                            <div class="code">' . $code . '</div>
                            <p>This code will expire in 5 minutes.</p>
                            <p>If you did not request this code, please ignore this email and consider changing your password immediately.</p>
                            <div class="footer">
                                <p>This is an automated message, please do not reply to this email.</p>
                                <p>&copy; ' . date('Y') . ' SSSD Application. All rights reserved.</p>
                            </div>
                        </div>
                    </body>
                    </html>';

                    $textBody = "Hello {$userName},\n\n" .
                        "Your verification code for two-factor authentication is: {$code}\n\n" .
                        "This code will expire in 5 minutes.\n\n" .
                        "If you did not request this code, please ignore this email and consider changing your password immediately.\n\n" .
                        "SSSD Application";

                    EmailUtils::sendEmail($email, $userName, $subject, $htmlBody, $textBody);
                    break;

                case 'recovery_code':
                    $recoveryCodes = $this->twoFactorDAO->generateRecoveryCodes();
                    $response['data'] = [
                        'recovery_codes' => $recoveryCodes
                    ];
                    break;
            }

            Flight::json($response);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error setting up 2FA: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal server error'
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/validate-otp",
     *     summary="Validate verification code",
     *     description="Validates a verification code for 2FA setup or login",
     *     operationId="validateOTP",
     *     security={{
     *         "bearerAuth": {}
     *     }},
     *     tags={"Two-Factor"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Verification code validation data",
     *         @OA\JsonContent(
     *             required={"code", "method"},
     *             @OA\Property(property="phone_number", type="string", description="Phone number (optional, used during login flow)", example="1234567890"),
     *             @OA\Property(property="region", type="string", description="Phone number region (optional, used during login flow)", example="1234567890"),
     *             @OA\Property(property="code", type="string", description="Verification code to validate"),
     *             @OA\Property(property="method", type="string", description="Verification method (totp, sms, email, recovery_code)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Verification successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Verification successful"),
     *             @OA\Property(property="token", type="string", description="JWT token", example="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Missing parameters",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Verification code and method are required.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Invalid verification code",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Invalid or expired verification code")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error validating code")
     *         )
     *     )
     * )
     */
    public function validateOTP()
    {
        $request = Flight::request()->data->getData();
        $userId = Flight::get('user')['id'];

        $code = $request['code'] ?? null;
        if (!isset($request['method']) || empty($request['method'])) {
            Flight::json([
                'status' => 'error',
                'message' => '2FA method is required'
            ], 400);
            return;
        }

        $method = $request['method'];

        $phoneExistsInRequest = isset($request['phone_number']) && !empty($request['phone_number']);
        $regionExistsInRequest = isset($request['region']) && !empty($request['region']);

        if ($method == 'sms') {
            if (!$phoneExistsInRequest || !$regionExistsInRequest) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Phone number and region are required',
                ], 400);
                return;
            }
        }

        if (!$code) {
            Flight::json([
                'status' => 'error',
                'message' => 'Verification code is required.'
            ], 400);
            return;
        }

        if (!$method) {
            Flight::json([
                'status' => 'error',
                'message' => 'Verification method is required.'
            ], 400);
            return;
        }

        if ($userId && !Flight::get('user')) {
            require_once __DIR__ . '/../dao/auth/UserDAO.php';
            $userDAO = new UserDAO();
            $user = $userDAO->getById($userId);

            if (!$user) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Invalid user ID'
                ], 400);
                return;
            }

            Flight::set('user', $user);
        }

        try {
            $isValid = false;

            switch ($method) {
                case 'totp':
                    $secret = $this->twoFactorDAO->getOTPSecret();
                    if (!$secret) {
                        Flight::json([
                            'status' => 'error',
                            'message' => 'No OTP secret found for this user.'
                        ], 404);
                        return;
                    }

                    $totp = TOTP::createFromSecret($secret);
                    $isValid = $totp->verify($code);

                    if ($isValid) {
                        $this->twoFactorDAO->verify2FACode($code, $method);
                    }
                    break;

                case 'sms':
                case 'email':
                    $isValid = $this->twoFactorDAO->verify2FACode($code, $method);
                    break;

                case 'recovery_code':
                    $isValid = $this->twoFactorDAO->verifyBackupCode($code);
                    break;

                default:
                    Flight::json([
                        'status' => 'error',
                        'message' => 'Invalid verification method.'
                    ], 400);
                    return;
            }

            if ($isValid) {
                if ($method == 'sms') {
                    $this->userDao->updatePhoneNumber(
                        $userId,
                        $request['phone_number'],
                        $request['region']
                    );
                }

                $sessionDAO = new SessionDAO();
                $tokenType = 'long';
                $token = $sessionDAO->createSession(Flight::get('user')['id'], $tokenType);

                $user = Flight::get('user');

                if (is_object($user)) {
                    $email = $user->email ?? '';
                    $userName = $user->name ?? 'User';
                    $userId = $user->id ?? $userId;
                } else if (is_array($user)) {
                    $email = $user['email'] ?? '';
                    $userName = $user['name'] ?? 'User';
                    $userId = $user['id'] ?? $userId;
                } else {
                    $email = '';
                    $userName = 'User';
                }

                if (empty($email)) {
                    Flight::json([
                        'status' => 'success',
                        'message' => 'Verification successful',
                        'session_token' => $token,
                        'token_type' => $tokenType
                    ]);
                    return;
                }

                $subject = 'Login Notification';
                $htmlBody = '<!DOCTYPE html>
                <html>
                <head>
                    <style>
                        body {
                            font-family: Arial, sans-serif;
                            line-height: 1.6;
                            color: #333;
                        }
                        .container {
                            max-width: 600px;
                            margin: 0 auto;
                            padding: 20px;
                            border: 1px solid #ddd;
                            border-radius: 5px;
                        }
                        .header {
                            background-color: #4a69bd;
                            color: white;
                            padding: 10px;
                            text-align: center;
                            border-radius: 5px 5px 0 0;
                        }
                        .footer {
                            font-size: 12px;
                            color: #666;
                            text-align: center;
                            margin-top: 20px;
                            border-top: 1px solid #ddd;
                            padding-top: 10px;
                        }
                    </style>
                </head>
                <body>
                    <div class="container">
                        <div class="header">
                            <h2>Login Notification</h2>
                        </div>
                        <p>Hello ' . $userName . ',</p>
                        <p>You have successfully logged in to your account.</p>
                        <p>If this was not you, please contact support immediately.</p>
                        <div class="footer">
                            <p>This is an automated message, please do not reply to this email.</p>
                            <p>&copy; ' . date('Y') . ' SSSD Application. All rights reserved.</p>
                        </div>
                    </div>
                </body>
                </html>';

                $textBody = "Hello {$userName},\n\n" .
                    "You have successfully logged in to your account.\n\n" .
                    "If this was not you, please contact support immediately.\n\n" .
                    "SSSD Application";

                EmailUtils::sendEmail($email, $userName, $subject, $htmlBody, $textBody);

                Flight::json([
                    'status' => 'success',
                    'message' => 'Verification successful',
                    'session_token' => $token,
                    'token_type' => $tokenType
                ]);
                return;
            }

            Flight::json([
                'status' => 'error',
                'message' => 'Invalid or expired verification code'
            ], 401);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error validating code: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal Server Error'
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/two-factor/methods",
     *     summary="Get user's 2FA methods",
     *     description="Retrieves all configured two-factor authentication methods for the current user",
     *     operationId="getTwoFactorMethods",
     *     security={{
     *         "bearerAuth": {}
     *     }},
     *     tags={"Two-Factor"},
     *     @OA\Response(
     *         response=200,
     *         description="List of 2FA methods",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="methods", type="array", @OA\Items(
     *                 @OA\Property(property="id", type="integer"),
     *                 @OA\Property(property="method", type="string", example="totp"),
     *                 @OA\Property(property="active", type="boolean"),
     *                 @OA\Property(property="created_at", type="string", format="date-time"),
     *                 @OA\Property(property="method_name", type="string", example="Authenticator App")
     *             ))
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized access")
     *         )
     *     )
     * )
     */
    public function getTwoFactorMethods()
    {
        try {
            $methods = $this->twoFactorDAO->getUserMethods();

            Flight::json([
                'status' => 'success',
                'methods' => $methods
            ]);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error retrieving 2FA methods: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal Server Error'
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/request-otp",
     *     summary="Request a verification code",
     *     description="Generates and sends a verification code via the specified method",
     *     operationId="requestOTP",
     *     security={{
     *         "bearerAuth": {}
     *     }},
     *     tags={"Two-Factor"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="OTP request data",
     *         @OA\JsonContent(
     *             required={"method"},
     *             @OA\Property(property="method", type="string", description="Verification method (totp, sms, email)"),
     *             @OA\Property(property="phone_number", type="string", description="Phone number")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="OTP sent successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Verification code sent successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid parameters",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Invalid method or user ID")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error generating verification code")
     *         )
     *     )
     * )
     */
    public function requestOTP()
    {
        $request = Flight::request()->data->getData();
        $user = Flight::get('user');
        $tokenType = isset($user->token_type) ? $user->token_type : 'temp';
        $method = $request['method'] ?? null;
        $phoneNumber = $user->phone_number ?? null;
        $region = $request['region'] ?? 'BA';
        if ($tokenType != 'temp' && $method === 'sms') {
            $phoneError = false;
            if ($phoneNumber != $request['phone_number']) {
                $phoneError = $this->userController->validatePhoneNumber($request['phone_number'], $region);
            }
            if ($phoneError) {
                Flight::json([
                    'status' => 'error',
                    'message' => $phoneError
                ], 400);
                return;
            }
            $phoneNumber = $request['phone_number'] ?? null;
        }

        if (!$method || !in_array($method, ['totp', 'sms', 'email', 'recovery_code'])) {
            Flight::json([
                'status' => 'error',
                'message' => 'Valid verification method is required (totp, sms, email, recovery_code).'
            ], 400);
            return;
        }

        try {
            if (!$user) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Invalid user ID'
                ], 400);
                return;
            }

            $methodEnabled = $this->twoFactorDAO->isMethodEnabled($user['id'], $method);

            if (!$methodEnabled) {
                Flight::json([
                    'status' => 'error',
                    'message' => "The {$method} verification method is not enabled for this user."
                ], 400);
                return;
            }

            $response = [
                'status' => 'success',
                'message' => 'Verification code sent successfully'
            ];

            switch ($method) {
                case 'totp':
                    $response['message'] = 'Please use your authenticator app to generate a verification code.';
                    break;

                case 'sms':
                    $code = $this->twoFactorDAO->generate2FACode('sms');

                    $smsResult = SMSUtils::sendVerificationCode($phoneNumber, $code);

                    if (!$smsResult['success']) {
                        Flight::json([
                            'status' => 'error',
                            'message' => 'Failed to send SMS verification code: ' . ($smsResult['error'] ?? 'Unknown error')
                        ], 500);
                        return;
                    }
                    break;

                case 'email':
                    $code = $this->twoFactorDAO->generate2FACode('email');
                    $email = is_object($user) ? $user->email : $user['email'];
                    $userName = is_object($user) ? $user->name : $user['name'];

                    $subject = 'Your Two-Factor Authentication Code';

                    $htmlBody = '<!DOCTYPE html>
                    <html>
                    <head>
                        <style>
                            body {
                                font-family: Arial, sans-serif;
                                line-height: 1.6;
                                color: #333;
                                max-width: 600px;
                                margin: 0 auto;
                            }
                            .container {
                                border: 1px solid #ddd;
                                border-radius: 5px;
                                padding: 20px;
                                margin: 20px 0;
                            }
                            .header {
                                background-color: #4a69bd;
                                color: white;
                                padding: 10px;
                                text-align: center;
                                border-radius: 5px 5px 0 0;
                            }
                            .code {
                                font-size: 24px;
                                font-weight: bold;
                                text-align: center;
                                padding: 15px;
                                margin: 20px 0;
                                background-color: #f8f9fa;
                                border-radius: 5px;
                                letter-spacing: 5px;
                            }
                            .footer {
                                font-size: 12px;
                                color: #666;
                                text-align: center;
                                margin-top: 20px;
                                border-top: 1px solid #ddd;
                                padding-top: 10px;
                            }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <div class="header">
                                <h2>Two-Factor Authentication</h2>
                            </div>
                            <p>Hello ' . $userName . ',</p>
                            <p>You have requested a verification code for two-factor authentication. Please use the following code to complete your login:</p>
                            <div class="code">' . $code . '</div>
                            <p>This code will expire in 5 minutes.</p>
                            <p>If you did not request this code, please ignore this email and consider changing your password immediately.</p>
                            <div class="footer">
                                <p>This is an automated message, please do not reply to this email.</p>
                                <p>&copy; ' . date('Y') . ' SSSD Application. All rights reserved.</p>
                            </div>
                        </div>
                    </body>
                    </html>';

                    $textBody = "Hello {$userName},\n\n" .
                        "Your verification code for two-factor authentication is: {$code}\n\n" .
                        "This code will expire in 5 minutes.\n\n" .
                        "If you did not request this code, please ignore this email and consider changing your password immediately.\n\n" .
                        "SSSD Application";

                    EmailUtils::sendEmail($email, $userName, $subject, $htmlBody, $textBody);
                    break;
            }

            Flight::json($response);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error generating verification code: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal Server Error'
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/disable-method",
     *     summary="Disable a 2FA method",
     *     description="Disables a specific 2FA method while ensuring at least one method remains active",
     *     operationId="disableMethod",
     *     tags={"Two-Factor"},
     *     security={{
     *         "bearerAuth": {}
     *     }},
     *     @OA\RequestBody(
     *         required=true,
     *         description="2FA method to disable",
     *         @OA\JsonContent(
     *             required={"method"},
     *             @OA\Property(property="method", type="string", description="2FA method to disable (totp, sms, email)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="2FA method disabled successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="2FA method disabled successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Bad request",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Cannot disable the only active 2FA method")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error disabling 2FA method")
     *         )
     *     )
     * )
     */
    public function disableMethod()
    {
        $request = Flight::request()->data->getData();

        if (!isset($request['method']) || empty($request['method'])) {
            Flight::json([
                'status' => 'error',
                'message' => '2FA method is required'
            ], 400);
            return;
        }

        $method = $request['method'];
        $userId = $this->twoFactorDAO->getUserId();

        if (!$userId) {
            Flight::json([
                'status' => 'error',
                'message' => 'User not authenticated'
            ], 401);
            return;
        }

        try {
            $validMethods = ['sms', 'totp', 'email', 'recovery_code'];
            if (!in_array($method, $validMethods)) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Invalid 2FA method'
                ], 400);
                return;
            }

            if (!$this->twoFactorDAO->isMethodEnabled($userId, $method)) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'This 2FA method is not enabled for your account'
                ], 400);
                return;
            }
            $isEnabled = $this->twoFactorDAO->isMethodEnabled($userId, $method);

            if (!$isEnabled) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'This 2FA method is not enabled for your account'
                ], 400);
                return;
            }

            $activeMethodsCount = $this->twoFactorDAO->countActiveMethods();

            if ($activeMethodsCount <= 1) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Cannot disable the only active 2FA method. Please set up another method first.'
                ], 400);
                return;
            }

            $result = $this->twoFactorDAO->disableMethod($method);

            if ($result) {
                Flight::json([
                    'status' => 'success',
                    'message' => '2FA method disabled successfully'
                ]);
            } else {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Failed to disable 2FA method'
                ], 500);
            }
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error disabling 2FA method: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal Server Error'
            ], 500);
        }
    }
}
