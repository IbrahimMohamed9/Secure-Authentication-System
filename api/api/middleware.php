<?php


header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Origin, X-Requested-With, Content-Type, Accept, Authorization, Authentication");
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(200);
  exit();
}

Flight::route('/*', function () {
  $noTokenNeed = [
    '/api/register',
    '/api/login',
    '/api/send-verification-email',
    '/api/forgot-password',
    '/api/is-logged-in',
    '/api/google-callback',
    '/api/google-login',
    '/api/authorized'
  ];



  $url = Flight::request()->url;

  if (
    in_array($url, $noTokenNeed)
    || preg_match('/^\/api\/verify-email\?token=/', $url)
    || preg_match('/^\/api\/password\/validate-token\//', $url)
    || preg_match('/^\/api\/google-callback\?/', $url)
    || preg_match('/^\/api\/google-login\?/', $url)
    || preg_match('/^\/api\/reset-password\//', $url)
  ) {
    return TRUE;
  }

  try {
    $token = Flight::request()->getHeader("Authentication");
    if (!$token)
      Flight::halt(401, json_encode([
        // "message" => "Unauthorized access. Token is missing"
        "message" => Flight::request()->url
      ]));

    $sessionDAO = new SessionDAO();
    $session = $sessionDAO->validateSession($token);
    if (!$session)
      Flight::halt(401, json_encode([
        "message" => "Unauthorized access. Token is invalid or expired"
      ]));

    $tempTokenEndpoints = [
      '/api/setup-2fa',
      '/api/validate-otp',
      '/api/request-otp',
      '/api/two-factor/verify',
      '/api/is-2fa-enabled',
      '/api/logout',
      '/api/two-factor/methods'
    ];

    $noFA2Need = [
      '/api/setup-2fa',
      '/api/validate-otp',
      '/api/is-email-verified',
      '/api/is-2fa-enabled',
      '/api/logout',
      '/api/two-factor/methods'
    ];

    $user = Flight::get('user');
    $tokenType = isset($user->token_type) ? $user->token_type : 'temp';
    $twoFactorEnabled = isset($user["2fa_enabled"]) ? $user["2fa_enabled"] : false;

    if ($tokenType === 'temp') {
      if (in_array($url, $tempTokenEndpoints)) {
        return TRUE;
      }
    }

    if ($twoFactorEnabled || in_array($url, $noFA2Need)) {
      return TRUE;
    }

    Flight::halt(401, json_encode([
      "message" => "Two-factor authentication is required for your account."
    ]));
  } catch (\Exception $e) {
    Flight::halt(401, json_encode([
      "message" => "unauthorized access"
    ]));
    file_put_contents('logs.txt', $e . PHP_EOL, FILE_APPEND | LOCK_EX);
  }
});

Flight::map('error', function ($e) {
  file_put_contents('logs.txt', $e . PHP_EOL, FILE_APPEND | LOCK_EX);

  Flight::halt(500, json_encode([
    "message" => "internal server error",
  ]));
  Flight::stop(500);
});
