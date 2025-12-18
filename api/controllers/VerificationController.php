<?php

class VerificationController
{
    private $userDAO;
    private $emailVerificationDAO;

    public function __construct()
    {
        $this->userDAO = new UserDAO();
        $this->emailVerificationDAO = new EmailVerificationDAO();
    }

    /**
     * @OA\Get(
     *     path="/verify-email",
     *     summary="Verify email address",
     *     description="Verifies a user's email address using a token",
     *     operationId="verifyEmail",
     *     tags={"Authentication"},
     *     @OA\Parameter(
     *         name="token",
     *         in="query",
     *         description="Email verification token",
     *         required=true,
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Email verification successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Email verified successfully. You can now log in.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid or missing token",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Invalid or expired verification token")
     *         )
     *     ),
     *     @OA\Response(
     *         response=500,
     *         description="Server error",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Error verifying email")
     *         )
     *     )
     * )
     */
    public function verifyEmail()
    {
        $token = Flight::request()->query->token;
        if (!$token) {
            Flight::json([
                'status' => 'error',
                'message' => 'Verification token is required'
            ], 400);
            return;
        }

        try {
            $verification = $this->emailVerificationDAO->verifyEmail($token);

            if ($verification) {
                $this->userDAO->updateUserVerificationStatus($verification['user_id'], 1);

                Flight::json([
                    'status' => 'success',
                    'message' => 'Email verified successfully. You can now log in.'
                ]);
            } else {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Invalid or expired verification token'
                ], 400);
            }
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error verifying email: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal Server Error'
            ], 500);
        }
    }
}
