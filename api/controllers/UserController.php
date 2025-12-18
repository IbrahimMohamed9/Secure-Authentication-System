<?php


/**
 * @OA\Tag(
 *     name="Authentication"
 * )
 */

class UserController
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
     *     path="/my-info",
     *     summary="Get current user information",
     *     description="Retrieves information about the currently authenticated user",
     *     operationId="getMyInfo",
     *     tags={"User"},
     *     security={{ "bearerAuth": {} }},
     *     @OA\Response(
     *         response=200,
     *         description="User information retrieved successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="user", type="object",
     *                 @OA\Property(property="id", type="integer", example=1),
     *                 @OA\Property(property="name", type="string", example="John"),
     *                 @OA\Property(property="surname", type="string", example="Doe"),
     *                 @OA\Property(property="email", type="string", example="john.doe@example.com"),
     *                 @OA\Property(property="username", type="string", example="johndoe"),
     *                 @OA\Property(property="email_verified", type="boolean", example=true),
     *                 @OA\Property(property="created_at", type="string", format="date-time")
     *             ),
     *             @OA\Property(property="greeting", type="string", example="Welcome back, John!")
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
    public function getMyInfo()
    {
        // Get the current user ID from the JWT token
        $user_id = Flight::get('user')['id'];

        if (!$user_id) {
            Flight::json([
                'status' => 'error',
                'message' => 'User not authenticated'
            ], 401);
            return;
        }

        try {
            $user = $this->userDAO->getById($user_id);

            if (!$user) {
                Flight::json([
                    'status' => 'error',
                    'message' => 'User not found'
                ], 404);
                return;
            }

            $hour = (int)date('H');
            $greeting = '';

            if ($hour >= 5 && $hour < 12) {
                $greeting = 'Good morning';
            } elseif ($hour >= 12 && $hour < 18) {
                $greeting = 'Good afternoon';
            } else {
                $greeting = 'Good evening';
            }

            $greeting .= ', ' . $user['name'] . '!';

            unset($user['password']);

            Flight::json([
                'status' => 'success',
                'user' => $user,
                'greeting' => $greeting
            ]);
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error retrieving user information: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal Server Error'
            ], 500);
        }
    }



    /**
     * @OA\Post(
     *     path="/register",
     *     summary="Register a new user",
     *     description="Creates a new user account and sends verification email",
     *     operationId="register",
     *     tags={"Authentication"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="User registration data",
     *         @OA\JsonContent(
     *             required={"name", "surname", "email", "username", "password", "phoneNumber"},
     *             @OA\Property(property="name", type="string", description="User's first name"),
     *             @OA\Property(property="surname", type="string", description="User's last name"),
     *             @OA\Property(property="email", type="string", format="email", description="User's email address"),
     *             @OA\Property(property="username", type="string", description="Unique username"),
     *             @OA\Property(property="password", type="string", format="password", description="User password"),
     *             @OA\Property(property="phoneNumber", type="string", description="User's phone number"),
     *             @OA\Property(property="region", type="string", description="User's region code", example="BA")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Registration successful",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Registration successful. Please check your email to verify your account."),
     *             @OA\Property(
     *                 property="data",
     *                 type="object",
     *                 @OA\Property(property="userId", type="integer", example=1),
     *                 @OA\Property(property="email", type="string", example="john.doe@example.com")
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Validation errors",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(
     *                 property="errors",
     *                 type="object",
     *                 @OA\Property(property="name", type="string", example="Name is required"),
     *                 @OA\Property(property="email", type="string", example="Email is already registered")
     *             )
     *         )
     *     )
     * )
     */
    public function register()
    {
        $request = Flight::request()->data->getData();
        $errors = $this->validateRegisterRequest($request);

        if (!empty($errors)) {
            Flight::json([
                'status' => 'error',
                'errors' => $errors
            ], 400);
            return;
        }

        try {
            $hashedPassword = password_hash($request['password'], PASSWORD_DEFAULT);

            $userData = [
                'name' => $request['name'],
                'surname' => $request['surname'],
                'email' => $request['email'],
                'username' => $request['username'],
                'password' => $hashedPassword,
                'phoneNumber' => $request['phoneNumber'],
                'region' => $request['region'] ?? 'BA'
            ];

            $userId = $this->userDAO->registerUser($userData);

            if ($userId) {
                $this->sendVerifyEmail($request['email']);

                Flight::json([
                    'status' => 'success',
                    'message' => 'Registration successful. Please check your email to verify your account.',
                    'data' => [
                        'userId' => $userId,
                        'email' => $request['email']
                    ]
                ]);
            } else {
                Flight::json([
                    'status' => 'error',
                    'message' => 'Error registering user'
                ], 500);
            }
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error during registration: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::json([
                'status' => 'error',
                'message' => 'Internal server error'
            ], 500);
        }
    }


    /**
     * @OA\Post(
     *     path="/send-verification-email",
     *     summary="Send verification email",
     *     description="Sends a verification email to the user's email address",
     *     operationId="sendVerificationEmail",
     *     tags={"Authentication"},
     *     @OA\RequestBody(
     *         required=true,
     *         description="Email address to send verification to",
     *         @OA\JsonContent(
     *             required={"email"},
     *             @OA\Property(property="email", type="string", format="email", description="User's email address")
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Verification email sent successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="success"),
     *             @OA\Property(property="message", type="string", example="Verification email sent successfully.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=400,
     *         description="Invalid email address",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="Invalid email address.")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found",
     *         @OA\JsonContent(
     *             @OA\Property(property="status", type="string", example="error"),
     *             @OA\Property(property="message", type="string", example="User with this email address not found.")
     *         )
     *     )
     * )
     */
    public function sendVerificationEmail()
    {
        $request = Flight::request()->data->getData();

        if (empty($request['email'])) {
            Flight::json([
                'status' => 'error',
                'message' => 'Email address is required'
            ], 400);
            return;
        }

        try {
            $result = $this->sendVerifyEmail($request['email']);

            Flight::json([
                'status' => 'success',
                'message' => $result['message'] ?? 'A verification email has been sent if the email exists in our system.'
            ], 200);
        } catch (\Exception $e) {
            Flight::json([
                'status' => 'success',
                'message' => 'A verification email has been sent if the email exists in our system.'
            ], 200);
        }
    }

    private function sendVerifyEmail($email)
    {
        $emailInfo = $this->emailVerificationDAO->createEmailVerification($email);

        if (isset($emailInfo['already_verified']) && $emailInfo['already_verified']) {
            return ["message" => "A verification email has been sent if the email exists in our system."];
        }

        if (
            (isset($emailInfo['email_not_found']) && $emailInfo['email_not_found'])
            || (isset($emailInfo['error']) && $emailInfo['error'])
        ) {
            return ["message" => "A verification email has been sent if the email exists in our system."];
        }

        try {
            $verificationUrl = BASE_FRONTEND_URL . "/auth/verifyEmail/{$emailInfo['token']}";
            EmailUtils::sendEmail(
                $email,
                $emailInfo['name'] . ' ' . $emailInfo['surname'],
                'Verify Your Email Address',
                "<h1>Email Verification</h1>
                <p>Thank you for registering. Please click the link below to verify your email address:</p>
                <p><a href='{$verificationUrl}'>{$verificationUrl}</a></p>
                <p>This link will expire in 24 hours.</p>",
                "Verify your email address by visiting: {$verificationUrl}"
            );

            return ["message" => "A verification email has been sent if the email exists in our system."];
        } catch (\Exception $e) {
            // Even if email sending fails, return success
            return ["message" => "A verification email has been sent if the email exists in our system."];
        }
    }

    private function validateRegisterRequest($request)
    {
        $errors = [];

        // Validate name
        if (empty($request['name'])) {
            $errors['name'] = 'Name is required';
        } elseif (strlen($request['name']) < 2) {
            $errors['name'] = 'Name must be at least 2 characters long';
        } elseif (!preg_match('/^[a-zA-Z]+$/', $request['name'])) {
            $errors['name'] = 'Name must contain only letters';
        }

        // Validate surname
        if (empty($request['surname'])) {
            $errors['surname'] = 'Surname is required';
        } elseif (strlen($request['surname']) < 2) {
            $errors['surname'] = 'Surname must be at least 2 characters long';
        } elseif (!preg_match('/^[a-zA-Z]+$/', $request['surname'])) {
            $errors['surname'] = 'Surname must contain only letters';
        }

        // Validate email
        $emailError = $this->validateEmail($request['email']);
        if ($emailError) {
            $errors['email'] = $emailError;
        }

        // Validate username
        $usernameError = $this->validateUserName($request['username']);
        if ($usernameError) {
            $errors['username'] = $usernameError;
        }

        // Validate password
        $passwordError = $this->validatePassword($request['password']);
        if ($passwordError) {
            $errors['password'] = $passwordError;
        }

        // Validate phone number
        $phoneNumberError = $this->validatePhoneNumber($request['phoneNumber'], $request['region'] ?? 'BA');
        if ($phoneNumberError) {
            $errors['phoneNumber'] = $phoneNumberError;
        }

        return $errors;
    }

    private function validateUserName($username)
    {
        if (empty($username)) {
            return 'Username is required';
        } elseif (strlen($username) < 3) {
            return 'Username must be at least 3 characters long';
        } elseif (!$this->userDAO->isValidUsername($username)) {
            return 'Username must contain only alphanumeric characters';
        } elseif ($this->userDAO->isUsernameReserved($username)) {
            return 'This username is reserved and cannot be used';
        } elseif ($this->userDAO->getUserByUsername($username)) {
            return 'Username is already taken';
        }

        return null;
    }

    private function validatePassword($password)
    {
        if (empty($password)) {
            return 'Password is required';
        } elseif (strlen($password) < 8) {
            return 'Password must be at least 8 characters';
        } elseif (!preg_match('/[A-Z]/', $password)) {
            return 'Password must contain at least one uppercase letter';
        } elseif (!preg_match('/[a-z]/', $password)) {
            return 'Password must contain at least one lowercase letter';
        } elseif (!preg_match('/[0-9]/', $password)) {
            return 'Password must contain at least one number';
        } elseif ($this->checkPasswordPwnd($password)) {
            return 'This password has been found in data breaches. Please choose a more secure password.';
        }

        return null;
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

    private function validateEmail($email)
    {
        if (empty($email)) {
            return 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Invalid email format';
        } elseif (!$this->isValidEmailTLD($email)) {
            return 'Invalid email TLD';
        } elseif (!$this->hasMXRecord($email)) {
            return 'Email domain does not have valid MX records';
        } elseif ($this->userDAO->getUserByEmail($email)) {
            return 'Email is already registered';
        }

        return null;
    }

    public function validatePhoneNumber($phoneNumber, $region = 'BA')
    {
        if (empty($phoneNumber)) {
            return 'Phone number is required';
        } elseif (!$this->validatePhoneNumberByRegion($phoneNumber, $region)) {
            return 'Invalid phone number format';
        } elseif ($this->userDAO->isPhoneNumberTaken($phoneNumber)) {
            return 'Phone number is already registered';
        }

        return null;
    }

    private function validatePhoneNumberByRegion($phoneNumber, $region = 'BA')
    {
        $region = strtoupper($region);

        $phone_util = \libphonenumber\PhoneNumberUtil::getInstance();
        try {
            $number_proto = $phone_util->parse($phoneNumber, $region);
            return $phone_util->isValidNumber($number_proto) &&
                $phone_util->getNumberType($number_proto) === \libphonenumber\PhoneNumberType::MOBILE;
        } catch (\libphonenumber\NumberParseException $e) {
            return false;
        }
    }

    private function isValidEmailTLD($email)
    {
        $tldListUrl = 'https://data.iana.org/TLD/tlds-alpha-by-domain.txt';
        $tldData = file_get_contents($tldListUrl);
        if ($tldData === false) {
            return false;
        }

        $lines = explode("\n", $tldData);
        $validTlds = array_map('trim', array_slice($lines, 1));

        // Extract and uppercase the TLD from the email
        $parts = explode('.', $email);
        $tld = strtoupper(end($parts));

        return in_array($tld, $validTlds);
    }

    private function hasMXRecord($email)
    {
        $domain = substr(strrchr($email, "@"), 1);
        return getmxrr($domain, $mx_records);
    }
}
