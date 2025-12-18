<?php


require_once __DIR__ . "/../BaseDao.php";

class TwoFactorDAO extends BaseDao
{
    public function __construct()
    {
        parent::__construct('two_factor_auth');
    }

    public function getUserId()
    {
        $user = Flight::get('user');
        if (is_object($user)) {
            return $user->id;
        } else if (is_array($user)) {
            return $user['id'];
        }
        return null;
    }

    public function checkIfMethodExists($method, $active = 1)
    {
        $checkQuery = "SELECT id FROM two_factor_auth WHERE user_id = :user_id AND method = :method AND (active = 1 OR active = :active)";
        $checkParams = [
            ':user_id' => $this->getUserId(),
            ':method' => $method,
            ':active' => $active
        ];
        $checkStmt = $this->connection->prepare($checkQuery);
        $checkStmt->execute($checkParams);
        $existingMethod = $checkStmt->fetch(\PDO::FETCH_ASSOC);
        return $existingMethod;
    }

    public function setTwoFactorMethod($method)
    {
        $userId = $this->getUserId();
        try {
            $validMethods = ['sms', 'totp', 'email', 'recovery_code'];
            if (!in_array($method, $validMethods)) {
                throw new \Exception("Invalid 2FA method");
            }

            $active = 0;
            if ($method === 'recovery_code') {
                $active = 1;
            }

            $existingMethod = $this->checkIfMethodExists($method, 0);

            if ($existingMethod) {
                $updateQuery = "UPDATE two_factor_auth SET active = :active WHERE id = :id";
                $updateParams = [
                    ':id' => $existingMethod['id'],
                    ':active' => $active,
                ];
                $stmt = $this->connection->prepare($updateQuery);
                $stmt->execute($updateParams);
            } else {
                $insertQuery = "INSERT INTO two_factor_auth (user_id, method, active, created_at) VALUES (:user_id, :method, :active, :current_time)";
                $insertParams = [
                    ':user_id' => $userId,
                    ':method' => $method,
                    ':active' => $active,
                    ':current_time' => date('Y-m-d H:i:s')
                ];
                $stmt = $this->connection->prepare($insertQuery);
                $stmt->execute($insertParams);
            }

            return true;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error setting 2FA method: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function saveOTPSecret($secret)
    {
        $userId = $this->getUserId();
        try {
            $query = "SELECT id FROM two_factor_auth WHERE user_id = :user_id AND method = 'totp'";
            $params = [':user_id' => $userId];
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
            $existingRecord = $stmt->fetch(\PDO::FETCH_ASSOC);

            if ($existingRecord) {
                $updateQuery = "UPDATE two_factor_auth SET code = :secret, active = 0, created_at = :current_time WHERE id = :id";
                $updateParams = [
                    ':secret' => $secret,
                    ':id' => $existingRecord['id'],
                    ':current_time' => date('Y-m-d H:i:s')
                ];
                $updateStmt = $this->connection->prepare($updateQuery);
                $updateStmt->execute($updateParams);
            } else {
                $insertQuery = "INSERT INTO two_factor_auth (user_id, method, code, active, created_at) VALUES (:user_id, 'totp', :secret, 0, :current_time)";
                $insertParams = [
                    ':user_id' => $userId,
                    ':secret' => $secret,
                    ':current_time' => date('Y-m-d H:i:s')
                ];
                $stmt = $this->connection->prepare($insertQuery);
                $stmt->execute($insertParams);
            }
            return true;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error saving OTP secret: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function getOTPSecret()
    {
        $userId = $this->getUserId();
        $active = $this->getActive();

        try {
            $query = "SELECT code FROM two_factor_auth WHERE user_id = :user_id AND method = 'totp' AND (active = :active OR active = 1 OR created_at > DATE_SUB(:current_time, INTERVAL 5 MINUTE))";
            $params = [':user_id' => $userId, ':active' => $active, ':current_time' => date('Y-m-d H:i:s')];
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);

            if (!$result || empty($result['code'])) {
                return false;
            }

            return $result['code'];
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error getting OTP secret: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function generateRecoveryCodes($count = 10)
    {
        $userId = $this->getUserId();
        try {
            $deleteQuery = "DELETE FROM recovery_codes WHERE user_id = :user_id";
            $deleteParams = [':user_id' => $userId];
            $deleteStmt = $this->connection->prepare($deleteQuery);
            $deleteStmt->execute($deleteParams);

            $codes = [];
            for ($i = 0; $i < $count; $i++) {
                $codes[] = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
            }
            $insertQuery = "INSERT INTO recovery_codes (user_id, code, used, created_at) VALUES (:user_id, :code, 0, :current_time)";
            $insertStmt = $this->connection->prepare($insertQuery);

            foreach ($codes as $code) {
                $hashedCode = password_hash($code, PASSWORD_DEFAULT);
                $insertParams = [
                    ':user_id' => $userId,
                    ':code' => $hashedCode,
                    ':current_time' => date('Y-m-d H:i:s')
                ];
                $insertStmt->execute($insertParams);
            }

            return $codes;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error generating recovery codes: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function generate2FACode($method)
    {
        $userId = $this->getUserId();

        try {
            $code = sprintf('%06d', mt_rand(0, 999999));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+5 minutes'));

            if ($method === 'sms' || $method === 'email') {
                $query = "INSERT INTO two_factor_auth_logs (user_id, code, method, used, created_at, expires_at) 
                          VALUES (:user_id, :code, :method, 0, :current_time, :expires_at)";
                $params = [
                    ':user_id' => $userId,
                    ':code' => $code,
                    ':method' => $method,
                    ':current_time' => date('Y-m-d H:i:s'),
                    ':expires_at' => $expiresAt
                ];

                $stmt = $this->connection->prepare($query);
                $stmt->execute($params);
            }

            return $code;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error generating 2FA code: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function verify2FACode($code, $method)
    {
        $userId = $this->getUserId();
        try {
            $query = "SELECT * FROM two_factor_auth_logs 
                      WHERE user_id = :user_id AND code = :code AND method = :method 
                      AND expires_at > :current_time AND used = 0
                      ORDER BY created_at DESC LIMIT 1";
            $params = [
                ':user_id' => $userId,
                ':code' => $code,
                ':method' => $method,
                ':current_time' => date('Y-m-d H:i:s')
            ];
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
            $verification = $stmt->fetch(\PDO::FETCH_ASSOC);

            if ($method != 'totp') {
                if (!$verification) {
                    $this->logTwoFactorAttempt($userId, $method, false);
                    return false;
                }

                $updateQuery = "UPDATE two_factor_auth_logs SET used = 1 WHERE id = :id";
                $updateParams = [':id' => $verification['id']];
                $updateStmt = $this->connection->prepare($updateQuery);
                $updateStmt->execute($updateParams);
            }

            $updateQuery = "UPDATE two_factor_auth SET active = 1 WHERE user_id = :user_id AND method = :method";
            $updateParams = [':user_id' => $userId, ':method' => $method];
            $updateStmt = $this->connection->prepare($updateQuery);
            $updateStmt->execute($updateParams);

            $this->logTwoFactorAttempt($userId, $method, true);

            return true;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error verifying 2FA code: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function disableMethod($method)
    {
        $userId = $this->getUserId();
        try {
            $validMethods = ['sms', 'totp', 'email', 'recovery_code'];
            if (!in_array($method, $validMethods)) {
                throw new \Exception("Invalid 2FA method");
            }

            $query = "UPDATE two_factor_auth SET active = 0 WHERE user_id = :user_id AND method = :method";
            $params = [
                ':user_id' => $userId,
                ':method' => $method
            ];

            $stmt = $this->connection->prepare($query);
            $result = $stmt->execute($params);

            return $result;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error disabling 2FA method: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function isEnabled($userId = null)
    {
        if ($userId === null) {
            $userId = $this->getUserId();
            if ($userId === null) {
                return false;
            }
        }

        try {
            $query = "SELECT * FROM two_factor_auth 
                      WHERE user_id = :user_id AND active = 1 
                      LIMIT 1";
            $params = [':user_id' => $userId];
            $result = $this->query_unique($query, $params);

            return $result ? true : false;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function getMethod($userId = null)
    {
        $userId = $userId ?? $this->getUserId();
        try {
            $query = "SELECT method FROM two_factor_auth 
                      WHERE user_id = :user_id AND active = 1 
                      LIMIT 1";
            $params = [':user_id' => $userId];
            $result = $this->query_unique($query, $params);

            return $result ? $result['method'] : null;
        } catch (\Exception $e) {
            return null;
        }
    }

    public function verifyBackupCode($code)
    {
        $userId = $this->getUserId();

        try {
            $query = "SELECT id, code FROM recovery_codes WHERE user_id = :user_id AND used = 0";
            $params = [':user_id' => $userId];
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
            $recoveryCodes = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            if (empty($recoveryCodes)) {
                $this->logTwoFactorAttempt($userId, 'recovery_code', false);
                return false;
            }

            foreach ($recoveryCodes as $recoveryCode) {
                if (password_verify($code, $recoveryCode['code'])) {
                    $updateQuery = "UPDATE recovery_codes SET used = 1 WHERE id = :id";
                    $updateParams = [':id' => $recoveryCode['id']];
                    $updateStmt = $this->connection->prepare($updateQuery);
                    $updateStmt->execute($updateParams);
                    $this->logTwoFactorAttempt($userId, 'recovery_code', true);

                    return true;
                }
            }

            $this->logTwoFactorAttempt($userId, 'recovery_code', false);
            return false;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function isMethodEnabled($userId, $method)
    {
        $active = $this->getActive();
        try {
            $query = "SELECT COUNT(*) as count FROM two_factor_auth WHERE user_id = :user_id AND method = :method AND (active = 1 OR (active = :active AND created_at > DATE_SUB(:current_time, INTERVAL 5 MINUTE)))";
            $params = [
                ':user_id' => $userId,
                ':method' => $method,
                ':active' => $active,
                ':current_time' => date('Y-m-d H:i:s')
            ];
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);

            return $result['count'] > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    public function countActiveMethods()
    {
        $userId = $this->getUserId() ?? 0;
        try {
            $query = "SELECT COUNT(*) as count FROM two_factor_auth 
                      WHERE user_id = :user_id AND active = 1";
            $params = [':user_id' => $userId];
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
            $result = $stmt->fetch(\PDO::FETCH_ASSOC);

            return (int)$result['count'];
        } catch (\Exception $e) {
            return 0;
        }
    }

    public function getUserMethods()
    {
        $userId = $this->getUserId();

        try {
            $query = "SELECT method, active FROM two_factor_auth 
                      WHERE user_id = :user_id AND active = 1
                      ORDER BY active DESC";
            $params = [':user_id' => $userId];
            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
            $methods = $stmt->fetchAll(\PDO::FETCH_ASSOC);

            $formattedMethods = [];
            foreach ($methods as $method) {
                $formattedMethods[] = [
                    'method' => $method['method'],
                    'active' => (bool)$method['active'],
                ];
            }

            return $formattedMethods;
        } catch (\Exception $e) {
            return [];
        }
    }

    private function getActive()
    {
        $user = Flight::get('user');

        if (is_object($user)) {
            $sessionType = $user->session_type;
        } else {
            $sessionType = $user['session_type'];
        }
        return $sessionType != 'first';
    }

    private function logTwoFactorAttempt($userId, $method, $success)
    {
        try {
            $query = "INSERT INTO two_factor_auth_logs (user_id, method, success, ip_address, created_at) 
                      VALUES (:user_id, :method, :success, :ip_address, :current_time)";
            $params = [
                ':user_id' => $userId,
                ':method' => $method,
                ':success' => $success ? 1 : 0,
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0',
                ':current_time' => date('Y-m-d H:i:s')
            ];

            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);
        } catch (\Exception $e) {
        }
    }
}
