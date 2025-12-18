<?php

use PHPMailer\PHPMailer\Exception;

/**
 * @OA\Tag(
 *     name="Password",
 *     description="Password management endpoints"
 * )
 */

class PasswordController
{
    private $userDAO;
    private $passwordResetDAO;

    public function __construct()
    {
        $this->userDAO = new UserDAO();
        $this->passwordResetDAO = new PasswordResetDAO();
    }

    /**
     * @OA\Post(
     *     path="/forgot-password",
     *     summary="Request password reset",
     *     description="Sends a password reset link to the user's email",
     *     operationId="forgotPassword",
     *     tags={"Password"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Password reset request",
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", description="User's email address"),
     *             @OA\Property(property="captcha", type="string", description="Captcha response (required after 2 failed attempts)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Password reset link sent",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Password reset link sent to your email"),
     *             @OA\Property(property="requireCaptcha", type="boolean", example=false)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid email or missing parameters",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Email address not found"),
     *             @OA\Property(property="requireCaptcha", type="boolean", example=false)
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error sending password reset")
     *         )
     *     )
     * )
     */
    public function forgotPassword()
    {
        $request = Flight::request()->data->getData();

        if (!isset($request['email']) || empty($request['email'])) {
            Flight::json([
                'status' => 'error',
                'message' => 'Email address is required'
            ], 400);
            return;
        }

        try {
            $user = $this->userDAO->getUserByEmail($request['email']);

            if (!$user) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Email address not found'
                ], 400);
                return;
            }

            if (!$user['is_email_verified']) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Your account email is not verified. Please verify your email before resetting your password.'
                ], 400);
                return;
            }

            $attemptCount = $this->passwordResetDAO->getResetAttemptCount($request['email']);

            if ($attemptCount >= 2) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Too many password reset attempts. Please try again later.',
                ], 400);
                return;
            }

            $isCaptcharequired = $attemptCount >= 1;
            $isCaptchaSet = isset($request['captcha']) || !empty($request['captcha']);
            if ($isCaptcharequired && !$isCaptchaSet) {
                Flight::json([
                    'status' => 'error',
                    'requireCaptcha' => $isCaptcharequired,
                    'message' => 'Captcha response is required'
                ], 400);
                return;
            }

            if ($isCaptcharequired) {
                $isCaptchaValid = CaptchaUtils::verifyCaptcha($request['captcha']);
                if (!$isCaptchaValid) {
                    Flight::json([
                        'status' => 'error',
                        'requireCaptcha' => $isCaptcharequired,
                        'message' => 'Invalid captcha response'
                    ], 400);
                    return;
                }
            }

            $this->passwordResetDAO->invalidateExistingTokens($request['email']);

            $token = $this->passwordResetDAO->createPasswordReset($request['email']);

            $resetUrl = BASE_FRONTEND_URL . "/auth/resetPassword/{$token}";
            EmailUtils::sendEmail(
                $request['email'],
                $user['name'] . ' ' . $user['surname'],
                'Reset Your Password',
                "<h1>Password Reset</h1>
                <p>You requested a password reset. Please click the link below to reset your password:</p>
                <p><a href='{$resetUrl}'>{$resetUrl}</a></p>
                <p>This link will expire in 5 minutes and can only be used once.</p>
                <p>If you did not request a password reset, please ignore this email.</p>",
                "Reset your password by visiting: {$resetUrl}"
            );

            Flight::json([
                'status' => 'success',
                'requireCaptcha' => $isCaptcharequired,
                'message' => 'Password reset link sent to your email'
            ]);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error sending password reset: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'requireCaptcha' => $isCaptcharequired,
                'message' => 'Internal server error'
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/reset-password",
     *     summary="Reset password",
     *     description="Resets a user's password using a valid token",
     *     security={{ "bearerAuth": {} }},
     *     operationId="resetPassword",
     *     tags={"Password"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Password reset data",
     *         @OA\JsonContent(
     *             required={"password"},
     *             @OA\Property(property="password", type="string", format="password", description="New password")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Password reset successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Password reset successfully.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid token or password",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Invalid or expired reset token")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error resetting password")
     *         )
     *     )
     * )
     */
    public function resetPassword()
    {
        $user = Flight::get('user');
        $request = Flight::request()->data->getData();
        $tokenType =  $user['session_type'];

        if ($tokenType != 'long') {
            Flight::json([
                'status' => 'error',
                'message' => 'Please finish 2fa authentication and verify your account first'
            ], 400);
            return;
        }

        if (!isset($request['password']) || empty($request['password'])) {
            Flight::json([
                'status' => 'error',
                'message' => 'New password is required'
            ], 400);
            return;
        }

        if (strlen($request['password']) < 8) {
            Flight::json([
                'status' => 'error',
                'message' => 'Password must be at least 8 characters long'
            ], 400);
            return;
        }

        if ($this->checkPasswordPwnd($request['password'])) {
            Flight::json([
                'status' => 'error',
                'message' => 'This password has been found in data breaches. Please choose a more secure password.'
            ], 400);
            return;
        }

        try {
            $hashedPassword = password_hash($request['password'], PASSWORD_DEFAULT);
            $this->userDAO->updatePassword($user['id'], $hashedPassword);

            $this->sendPasswordChangeConfirmation($user);

            Flight::json([
                'status' => 'success',
                'message' => 'Password reset successfully.'
            ]);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error resetting password: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal server error'
            ], 500);
        }
    }

    /**
     * @OA\Post(
     *     path="/reset-password/{resetToken}",
     *     summary="Reset password",
     *     description="Resets a user's password using a valid token",
     *     operationId="resetPasswordWithToken",
     *     tags={"Password"},
     *     @OA\Parameter(
     *         name="resetToken",
     *         in="path",
     *         required=true,
     *         description="Reset token",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         description="Password reset data",
     *         @OA\JsonContent(
     *             required={"password"},
     *             @OA\Property(property="password", type="string", format="password", description="New password")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Password reset successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Password reset successfully.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid token or password",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Invalid or expired reset token")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error resetting password")
     *         )
     *     )
     * )
     */
    public function resetPasswordWithToken($resetToken)
    {
        $request = Flight::request()->data->getData();

        if (!isset($request['password']) || empty($request['password'])) {
            Flight::json([
                'status' => 'error',
                'message' => 'New password is required'
            ], 400);
            return;
        }

        if (strlen($request['password']) < 8) {
            Flight::json([
                'status' => 'error',
                'message' => 'Password must be at least 8 characters long'
            ], 400);
            return;
        }

        if ($this->checkPasswordPwnd($request['password'])) {
            Flight::json([
                'status' => 'error',
                'message' => 'This password has been found in data breaches. Please choose a more secure password.'
            ], 400);
            return;
        }


        try {
            $email = $this->passwordResetDAO->getUserEmailByToken($resetToken);
            $user = $this->userDAO->getUserByEmail($email);

            if (!$user) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'User not found'
                ], 404);
                return;
            }

            if (!$user['is_email_verified']) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Please verify your email first'
                ], 400);
                return;
            }

            $hashedPassword = password_hash($request['password'], PASSWORD_DEFAULT);
            $this->userDAO->updatePassword($user['id'], $hashedPassword);

            $this->sendPasswordChangeConfirmation($user);

            Flight::json([
                'status' => 'success',
                'message' => 'Password reset successfully.'
            ]);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error resetting password: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal server error'
            ], 500);
        }
    }

    private function sendPasswordChangeConfirmation($user)
    {
        try {
            $subject = 'Password Change Confirmation';
            $htmlBody = "<h1>Password Change Confirmation</h1>
                <p>Hello {$user['name']} {$user['surname']},</p>
                <p>Your password has been successfully changed.</p>
                <p>If you did not make this change, please contact our support team immediately.</p>";
            $textBody = "Password Change Confirmation\n\n" .
                "Hello {$user['name']} {$user['surname']},\n" .
                "Your password has been successfully changed.\n" .
                "If you did not make this change, please contact our support team immediately.";

            EmailUtils::sendEmail(
                $user['email'],
                $user['name'] . ' ' . $user['surname'],
                $subject,
                $htmlBody,
                $textBody
            );

            return true;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error sending password change confirmation: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            return false;
        }
    }

    private function checkPasswordPwnd($password)
    {
        $hash = strtoupper(sha1($password));
        $first5 = substr($hash, 0, 5);
        $remaining = substr($hash, 5);
        $url = 'https://api.pwnedpasswords.com/range/' . $first5;
        $response = file_get_contents($url);
        if (str_contains($response, $remaining)) {
            return true;
        }

        return false;
    }

    /**
     * @OA\Get(
     *     path="/password/validate-token/{token}",
     *     summary="Validate password reset token",
     *     description="Checks if a password reset token is valid without actually resetting the password",
     *     operationId="validateResetToken",
     *     tags={"Password"},
     *     @OA\Parameter(
     *         name="token",
     *         in="path",
     *         required=true,
     *         description="Password reset token to validate",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Token validation result",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Token is valid"),
     *             @OA\Property(property="valid", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid token",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Invalid or expired token"),
     *             @OA\Property(property="valid", type="boolean", example=false)
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error validating token")
     *         )
     *     )
     * )
     */
    public function validateToken($token)
    {
        if (!$token) {
            Flight::json([
                'status' => 'error',
                'message' => 'Token is required',
                'valid' => false
            ], 400);
            return;
        }

        try {
            $reset = $this->passwordResetDAO->verifyToken($token);

            if (!$reset) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Invalid or expired token',
                    'valid' => false
                ], 400);
                return;
            }

            Flight::json([
                'status' => 'success',
                'message' => 'Token is valid',
                'valid' => true
            ]);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error validating token: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal server error',
                'valid' => false
            ], 500);
        }
    }
}
