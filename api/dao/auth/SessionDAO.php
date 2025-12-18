<?php

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

require_once __DIR__ . "/../BaseDao.php";
require_once __DIR__ . "/UserDAO.php";
require_once __DIR__ . "/TwoFactorDAO.php";

class SessionDAO extends BaseDao
{
    private $userDAO;
    private $twoFactorDAO;
    public function __construct()
    {
        parent::__construct('sessions');
        $this->userDAO = new UserDAO();
        $this->twoFactorDAO = new TwoFactorDAO();
    }

    public function generateToken($user)
    {
        $payload = [
            'user' => $user,
            'iat' => time(),
            'exp' => time() + 3600
        ];

        $token = JWT::encode(
            $payload,
            JWT_SECRET,
            'HS256'
        );

        return $token;
    }

    public function createSession($userId, $sessionType = 'long')
    {
        try {
            $user = $this->userDAO->getById($userId);
            Flight::set('user', $user);

            unset($user['password']);
            $user['2fa_enabled'] = $this->twoFactorDAO->isEnabled();
            $user['session_type'] = $sessionType;

            $token = $this->generateToken($user);

            $tokenParts = explode('.', $token);
            $signature = $tokenParts[2];

            $query = "INSERT INTO sessions (token, ip_address, user_agent, created_at, expires_at) 
                      VALUES (:token, :ip_address, :user_agent, :current_time, :expires_at)";
            $params = [
                ':token' => $signature,
                ':ip_address' => $_SERVER['REMOTE_ADDR'],
                ':user_agent' => $_SERVER['HTTP_USER_AGENT'],
                ':current_time' => date('Y-m-d H:i:s'),
                ':expires_at' => date('Y-m-d H:i:s', time() + ($sessionType === 'long' ? 3600 : 3600 / 2))
            ];

            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);

            return $token;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error creating session: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function validateSession($token)
    {
        try {
            if (empty($token)) {
                return false;
            }

            try {
                $decoded_token = JWT::decode($token, new Key(JWT_SECRET, 'HS256'));
            } catch (\Exception $e) {
                return false;
            }

            $tokenParts = explode('.', $token);
            if (count($tokenParts) !== 3) {
                return false;
            }

            $signature = $tokenParts[2];

            $query = "SELECT * FROM sessions WHERE token = :token AND expires_at > :current_time AND valid = 1";
            $params = [':token' => $signature, ':current_time' => date('Y-m-d H:i:s')];
            $result = $this->query_unique($query, $params);

            if (!$result) {
                return false;
            }
            $userArray = json_decode(json_encode($decoded_token->user), true);
            Flight::set('user', $userArray);
            Flight::set('jwt_token', $token);
            return $userArray;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error validating session: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function invalidateSession($token)
    {
        try {
            $tokenParts = explode('.', $token);
            if (count($tokenParts) != 3) {
                throw new \Exception("Invalid token format");
            }
            $signature = $tokenParts[2];

            $query = "UPDATE sessions SET valid = 0 WHERE token = :token";
            $params = [':token' => $signature];
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);

            return true;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error invalidating session: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }
}
