<?php

use PHPMailer\PHPMailer\Exception;

/**
 * @OA\Tag(
 *     name="Authentication",
 *     description="Authentication endpoints"
 * )
 */

class AuthController
{
    private $userDAO;
    private $sessionDAO;
    private $twoFactorDAO;

    public function __construct()
    {
        $this->userDAO = new UserDAO();
        $this->sessionDAO = new SessionDAO();
        $this->twoFactorDAO = new TwoFactorDAO();
    }

    /**
     * @OA\Get(
     *     path="/is-logged-in",
     *     summary="Check if user is logged in",
     *     description="Checks if the current user is authenticated",
     *     operationId="isLoggedIn",
     *     tags={"Authentication"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="Authentication status",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="isLoggedIn", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     )
     * )
     */
    public function isLoggedIn()
    {
        $authHeader = Flight::request()->getHeader("Authentication");

        if (!$authHeader) {
            Flight::json([
                'status' => 'success',
                'isLoggedIn' => false,
                'message' => 'Authentication header is missing'
            ]);
            return;
        }

        if (empty($authHeader)) {
            Flight::json([
                'status' => 'success',
                'isLoggedIn' => false,
                'message' => 'Token is missing'
            ]);
            return;
        }

        try {
            $sessionDAO = new SessionDAO();
            $result = $sessionDAO->validateSession($authHeader);

            if (!$result) {
                Flight::json([
                    'status' => 'success',
                    'isLoggedIn' => false,
                    'message' => 'Token is invalid or expired'
                ]);
                return;
            }

            $user = Flight::get('user');

            if (!$user) {
                Flight::json([
                    'status' => 'success',
                    'isLoggedIn' => false,
                    'message' => 'User not found'
                ]);
                return;
            }

            Flight::json([
                'status' => 'success',
                'isLoggedIn' => true
            ]);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error validating token: ' . $e . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'isLoggedIn' => false,
                'message' => 'internal server error'
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/is-email-verified",
     *     summary="Check if user's email is verified",
     *     description="Checks if the current user's email is verified",
     *     operationId="isEmailVerified",
     *     tags={"Authentication"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="Email verification status",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="isEmailVerified", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     )
     * )
     */
    public function isEmailVerified()
    {
        $user = Flight::get('user');

        if (!$user) {
            Flight::json([
                'status' => 'error',
                'message' => 'User not authenticated'
            ], 401);
            return;
        }

        $userId = $user['id'];
        $userData = $this->userDAO->getById($userId);

        if (!$userData) {
            Flight::json([
                'status' => 'error',
                'message' => 'User not found'
            ], 404);
            return;
        }

        Flight::json([
            'status' => 'success',
            'isEmailVerified' => $userData['is_email_verified']
        ]);
    }

    /**
     * @OA\Get(
     *     path="/is-2fa-enabled",
     *     summary="Check if user has 2FA enabled",
     *     description="Checks if the current user has two-factor authentication enabled",
     *     operationId="is2FAEnabled",
     *     tags={"Authentication"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="2FA status",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="is2FAEnabled", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Unauthorized",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Unauthorized")
     *         )
     *     )
     * )
     */
    public function is2FAEnabled()
    {
        $user = Flight::get('user');

        if (!$user) {
            Flight::json([
                'status' => 'error',
                'message' => 'User not authenticated'
            ], 401);
            return;
        }

        $is2FAEnabled = $this->twoFactorDAO->isEnabled($user['id']);

        Flight::json([
            'status' => 'success',
            'is2FAEnabled' => $is2FAEnabled
        ]);
    }

    /**
     * @OA\Post(
     *     path="/login",
     *     summary="User login",
     *     description="Authenticates a user and returns a session token",
     *     operationId="login",
     *     tags={"Authentication"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Login credentials",
     *         @OA\JsonContent(
     *             required={"login", "password"},
     *             @OA\Property(property="login", type="string", description="Username or email"),
     *             @OA\Property(property="password", type="string", format="password", description="User password"),
     *             @OA\Property(property="captcha", type="string", description="CAPTCHA response (required after multiple failed attempts)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Login successful"),
     *             @OA\Property(property="requires_2fa", type="boolean", example=false),
     *             @OA\Property(property="user_id", type="integer", example=1),
     *             @OA\Property(property="session_token", type="string", example="abcdef1234567890"),
     *             @OA\Property(
     *                 property="user",
     *                 type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John"),
     *                 @OA\Property(property="surname", type="string", example="Doe"),
     *                 @OA\Property(property="email", type="string", example="john.doe@example.com"),
     *                 @OA\Property(property="username", type="string", example="johndoe")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid credentials or account not verified",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Invalid username or password"),
     *             @OA\Property(property="requires_captcha", type="boolean", example=false)
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error during login")
     *         )
     *     )
     * )
     */
    public function login()
    {
        $request = Flight::request()->data->getData();

        if (!isset($request['login']) || empty($request['login'])) {
            Flight::json([
                'status' => 'error',
                'message' => 'Username or email is required'
            ], 400);
            return;
        }

        if (!isset($request['password']) || empty($request['password'])) {
            Flight::json([
                'status' => 'error',
                'message' => 'Password is required'
            ], 400);
            return;
        }

        try {
            $needsCaptcha = $this->userDAO->needsCaptcha($request['login']);

            if ($needsCaptcha && (!isset($request['captchaToken']) || empty($request['captchaToken']))) {
                $this->userDAO->logLoginAttempt($request['login'], 'failed');

                Flight::json([
                    'status' => 'error',
                    'message' => 'CAPTCHA is required due to multiple failed login attempts',
                    'requires_captcha' => true
                ], 400);
                return;
            }

            if ($needsCaptcha) {
                $captchaValid = CaptchaUtils::verifyCaptcha($request['captchaToken']);

                if (!$captchaValid) {
                    $this->userDAO->logLoginAttempt($request['login'], 'failed');
                    Flight::json([
                        'status' => 'error',
                        'message' => 'Invalid CAPTCHA',
                        'requires_captcha' => true
                    ], 400);
                    return;
                }
            }

            $user = $this->userDAO->authenticateUser($request['login'], $request['password']);

            if (!$user) {
                $this->userDAO->logLoginAttempt($request['login'], 'failed');

                Flight::json([
                    'status' => 'error',
                    'message' => 'Invalid username or password',
                    'requires_captcha' => $this->userDAO->needsCaptcha($request['login'])
                ], 400);
                return;
            }

            if (!$user['is_email_verified']) {
                $this->userDAO->logLoginAttempt($request['login'], 'failed');

                Flight::json([
                    'status' => 'error',
                    'message' => 'Please verify your email address before logging in'
                ], 400);
                return;
            }

            $isFirstSuccessfulLogin = $this->userDAO->isFirstSuccessfulLogin($user['email'], $user['username']);

            $this->userDAO->logLoginAttempt($request['login'], 'success');
            Flight::set('user', $user);

            $twoFactorEnabled = $this->twoFactorDAO->isEnabled($user['id']);

            if ($twoFactorEnabled) {
                $twoFactorMethod = $this->twoFactorDAO->getMethod($user['id']);

                switch ($twoFactorMethod) {
                    case 'sms':
                        $code = $this->twoFactorDAO->generate2FACode('sms');
                        break;

                    case 'email':
                        $code = $this->twoFactorDAO->generate2FACode('email');
                        EmailUtils::sendEmail(
                            $user['email'],
                            $user['name'] . ' ' . $user['surname'],
                            'Your Login Verification Code',
                            "<h1>Login Verification</h1>
                            <p>Your verification code is: <strong>{$code}</strong></p>
                            <p>This code will expire in 5 minutes.</p>",
                            "Your verification code is: {$code}. This code will expire in 5 minutes."
                        );
                        break;

                    case 'totp':
                        break;
                }

                $tokenType = 'temp';
                $sessionToken = $this->sessionDAO->createSession($user['id'], $tokenType);

                Flight::json([
                    'status' => 'success',
                    'message' => 'Two-factor authentication required',
                    'requires_2fa' => true,
                    'token_type' => $tokenType,
                    'two_factor_method' => $twoFactorMethod,
                    'user_id' => $user['id'],
                    'session_token' => $sessionToken
                ]);
            } else {
                $tokenType = 'temp';

                $sessionToken = $this->sessionDAO->createSession($user['id'], $tokenType);

                if ($isFirstSuccessfulLogin) {
                    $tokenType = 'first';
                    $sessionToken = $this->sessionDAO->createSession($user['id'], $tokenType);
                    $this->userDAO->logLoginAttempt($request['login'], 'success');
                }
                unset($user['password']);

                Flight::json([
                    'status' => 'success',
                    'message' => 'Login successful',
                    'requires_2fa' => false,
                    'user_id' => $user['id'],
                    'session_token' => $sessionToken,
                    'token_type' => $tokenType,
                    'user' => $user
                ]);
            }
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error during login: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal server error'
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/logout",
     *     summary="Logout the user",
     *     description="Invalidates the user's session",
     *     tags={"Authentication"},
     *     security={{
     *         "bearerAuth": {}
     *     }},
     *     @OA\Response(
     *         response=200,
     *         description="Logout successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Logged out successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Missing token",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Authentication token is required")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error logging out")
     *         )
     *     )
     * )
     */
    public function logout()
    {
        try {
            $token = Flight::request()->getHeader("Authentication");

            if (!$token) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Authentication token is required'
                ], 400);
                return;
            }

            $this->sessionDAO->invalidateSession($token);

            Flight::json([
                'status' => 'success',
                'message' => 'Logged out successfully'
            ]);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error logging out: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal server error'
            ], 500);
        }
    }
}
