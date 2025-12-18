<?php


require_once __DIR__ . "/../BaseDao.php";

class PasswordResetDAO extends BaseDao
{
    public function __construct()
    {
        parent::__construct('password_resets');
    }

    public function createPasswordReset($email)
    {
        try {
            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));

            $query = "INSERT INTO password_resets (email, token, created_at, expires_at) 
                      VALUES (:email, :token, :current_time, :expires_at)";
            $params = [
                ':email' => $email,
                ':token' => $token,
                ':current_time' => date('Y-m-d H:i:s'),
                ':expires_at' => $expiresAt
            ];

            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);

            return $token;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error creating password reset: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function verifyToken($token)
    {
        try {
            $query = "SELECT * FROM password_resets 
                        WHERE token = :token AND expires_at > :current_time AND used = 0";
            $params = [':token' => $token, ':current_time' => date('Y-m-d H:i:s')];
            $reset = $this->query_unique($query, $params);

            $reset['current_time'] = date('Y-m-d H:i:s');

            // \Flight::halt(200, json_encode($reset));

            return $reset ? $reset : false;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error verifying reset token: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function markTokenAsUsed($id)
    {
        try {
            $updateQuery = "UPDATE password_resets SET used = 1 WHERE id = :id";
            $updateParams = [':id' => $id];
            $stmt = $this->connection->prepare($updateQuery);
            $stmt->execute($updateParams);

            return true;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error marking token as used: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function getResetAttemptCount($email)
    {
        try {
            $query = "SELECT COUNT(*) as count FROM password_resets 
                      WHERE email = :email AND created_at > DATE_SUB(:current_time, INTERVAL 10 MINUTE)";
            $params = [':email' => $email, ':current_time' => date('Y-m-d H:i:s')];
            $result = $this->query_unique($query, $params);

            return $result ? $result['count'] : 0;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error counting reset attempts: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function invalidateExistingTokens($email)
    {
        try {
            $query = "UPDATE password_resets SET used = 1 
                      WHERE email = :email AND used = 0";
            $params = [':email' => $email];
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);

            return true;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error invalidating existing tokens: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function getUserEmailByToken($token)
    {
        try {
            $query = "SELECT email FROM password_resets WHERE token = :token";
            $params = [':token' => $token];
            $result = $this->query_unique($query, $params);

            if (!$result)
                Flight::halt(404, json_encode([
                    "message" => "reset token not found",
                ]));

            return $result['email'];
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error getting user by token: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }
}
