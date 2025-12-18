<?php


require_once __DIR__ . "/../BaseDao.php";
require_once __DIR__ . "/UserDAO.php";

class EmailVerificationDAO extends BaseDao
{
    private $userDAO;

    public function __construct()
    {
        parent::__construct('email_verifications');
        $this->userDAO = new UserDAO();
    }

    public function createEmailVerification($email)
    {
        try {
            $user = $this->userDAO->getUserByEmail($email);

            if (!$user) {
                return [
                    'token' => 'dummy-token',
                    'name' => 'User',
                    'surname' => '',
                    'email_not_found' => true
                ];
            }

            if ($user['is_email_verified']) {
                return [
                    'token' => null,
                    'name' => $user['name'],
                    'surname' => $user['surname'],
                    'already_verified' => true
                ];
            }

            $token = bin2hex(random_bytes(32));
            $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

            $disableQuery = "UPDATE email_verifications SET used = 1 WHERE user_id = :user_id AND used = 0";
            $disableParams = [':user_id' => $user['id']];
            $disableStmt = $this->connection->prepare($disableQuery);
            $disableStmt->execute($disableParams);

            $query = "INSERT INTO email_verifications (user_id, token, created_at, expires_at) 
                      VALUES (:user_id, :token, :current_time, :expires_at)";
            $params = [
                ':user_id' => $user['id'],
                ':token' => $token,
                ':current_time' => date('Y-m-d H:i:s'),
                ':expires_at' => $expiresAt
            ];

            $stmt = $this->connection->prepare($query);
            $stmt->execute($params);

            return [
                'token' => $token,
                'name' => $user['name'],
                'surname' => $user['surname'],
            ];
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error creating email verification: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            return [
                'token' => 'dummy-token',
                'name' => 'User',
                'surname' => '',
                'error' => 'Internal Server Error'
            ];
        }
    }

    public function verifyEmail($token)
    {
        try {
            $query = "SELECT * FROM email_verifications 
                      WHERE token = :token AND expires_at > :current_time AND used = 0";
            $params = [':token' => $token, ':current_time' => date('Y-m-d H:i:s')];
            $verification = $this->query_unique($query, $params);

            if (!$verification) {
                return false;
            }

            $this->markTokenAsUsed($verification['id']);

            return $verification;
        } catch (\Exception $e) {
            file_put_contents('logs.txt', 'Error verifying email: ' . $e->getMessage() . PHP_EOL, FILE_APPEND | LOCK_EX);
            Flight::halt(500, json_encode([
                "message" => "internal server error",
            ]));
        }
    }

    public function markTokenAsUsed($id)
    {
        try {
            $updateQuery = "UPDATE email_verifications SET used = 1 WHERE id = :id";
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
}
