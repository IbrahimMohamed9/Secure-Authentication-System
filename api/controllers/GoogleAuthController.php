<?php

use Google\Service\Oauth2;

/**
 * @OA\Tag(
 *     name="Google Authentication",
 *     description="Google SSO authentication endpoints"
 * )
 */
class GoogleAuthController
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
     *     path="/google-login",
     *     summary="Get Google authentication URL",
     *     description="Returns the Google OAuth URL for user redirection",
     *     operationId="googleLogin",
     *     tags={"Google Authentication"},
     *     @OA\Response(
     *         response=200,
     *         description="Auth URL generated successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="authUrl", type="string", example="https://accounts.google.com/o/oauth2/auth?...")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Error generating auth URL",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Unable to create auth URL")
     *         )
     *     )
     * )
     */
    public function getAuthUrl()
    {
        try {
            $client = GoogleUtils::getGoogleClient();
            $authUrl = $client->createAuthUrl();

            if ($authUrl) {
                Flight::json(['authUrl' => $authUrl]);
            } else {
                Flight::json(['error' => 'Unable to create auth URL'], 500);
            }
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error generating Google auth URL: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json(['error' => 'Internal server error'], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/google-callback",
     *     summary="Google OAuth callback handler",
     *     description="Processes the callback from Google OAuth and performs user login or registration",
     *     operationId="googleCallback",
     *     tags={"Google Authentication"},
     *     @OA\Parameter(
     *         name="code",
     *         in="query",
     *         description="Authorization code from Google",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Login successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Login with Google successful"),
     *             @OA\Property(property="user_id", type="integer", example=1),
     *             @OA\Property(property="session_token", type="string", example="abcdef1234567890")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid or missing authorization code",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Authorization code not provided")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="error", type="string", example="Error processing Google authentication")
     *         )
     *     )
     * )
     */
    public function handleCallback()
    {
        try {
            $client = GoogleUtils::getGoogleClient();

            if (!isset(Flight::request()->query['code'])) {
                Flight::json(['error' => 'Authorization code not provided'], 400);
                return;
            }

            $authCode = Flight::request()->query['code'];
            $token = $client->fetchAccessTokenWithAuthCode($authCode);

            if (isset($token['error'])) {
                Flight::json(['error' => $token['error_description'] ?? 'Error fetching access token'], 400);
                return;
            }

            $client->setAccessToken($token['access_token']);
            $oauth2 = new Oauth2($client);
            $googleUserInfo = $oauth2->userinfo->get();

            $email = $googleUserInfo->email;
            $firstName = $googleUserInfo->givenName;
            $lastName = $googleUserInfo->familyName;

            $user = $this->userDAO->getUserByEmail($email);

            if (!$user) {
                $username = $this->generateUsername($firstName, $lastName);
                $password = $this->generateRandomPassword();

                $userData = [
                    'email' => $email,
                    'username' => $username,
                    'name' => $firstName,
                    'surname' => $lastName,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'phoneNumber' => null,
                    'region' => 'BA',
                ];

                $userId = $this->userDAO->registerUser($userData);
                if (!$userId) {
                    Flight::json(['error' => 'Failed to create user account'], 500);
                    return;
                }

                $user = $this->userDAO->getById($userId);
            }
            if (!$user['is_email_verified']) {
                $this->userDAO->updateUserVerificationStatus($user['id'], 1);
            }

            $has_2fa = false;
            $sessionToken = '';
            $token_type = '';

            $isFirstSuccessfulLogin = $this->userDAO->isFirstSuccessfulLogin($user['email'], $user['username']);
            if ($isFirstSuccessfulLogin) {
                $sessionToken = $this->sessionDAO->createSession($user['id'], 'first');
                $this->userDAO->logLoginAttempt($user['email'], 'success');
                $has_2fa = false;
            }

            $twoFactorEnabled = $this->twoFactorDAO->isEnabled($user['id']);
            if ($twoFactorEnabled) {
                $token_type = 'long';
                $sessionToken = $this->sessionDAO->createSession($user['id'], 'long');
                $has_2fa = true;
            } else {
                $token_type = 'temp';
                $sessionToken = $this->sessionDAO->createSession($user['id'], 'temp');
                $has_2fa = false;
            }

            unset($user['password']);

            Flight::json([
                'status' => 'success',
                'message' => 'Login with Google successful',
                'has_2fa' => $has_2fa,
                'token_type' => $token_type,
                'user_id' => $user['id'],
                'session_token' => $sessionToken,
                'user' => $user
            ]);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error processing Google authentication: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json(['error' => 'Internal server error'], 500);
        }
    }

    private function generateUsername($firstName, $lastName)
    {
        $baseUsername = strtolower($firstName . $lastName);
        $baseUsername = preg_replace('/[^a-z0-9]/', '', $baseUsername);

        $username = $baseUsername;
        $counter = 1;

        while ($this->userDAO->getUserByUsername($username)) {
            $username = $baseUsername . $counter;
            $counter++;
        }

        return $username;
    }

    private function generateRandomPassword($length = 16)
    {
        $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_=+';
        $password = '';

        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[rand(0, strlen($chars) - 1)];
        }

        return $password;
    }
}
