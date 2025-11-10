<?php
class Auth {
    private $conn;
    private $db;

    public function __construct() {
        $this->db = new Database();
        $this->conn = $this->db->getConnection();
    }

    public function authenticate() {
        $headers = getallheaders();
        $api_key = isset($headers['X-API-Key']) ? $headers['X-API-Key'] : '';

        if (empty($api_key)) {
            $this->sendError(401, "API key is required");
            return false;
        }

        $query = "SELECT * FROM api_keys WHERE api_key = :api_key AND is_active = 1";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(":api_key", $api_key);
        $stmt->execute();

        if ($stmt->rowCount() == 0) {
            $this->sendError(401, "Invalid API key");
            return false;
        }

        return true;
    }

    private function sendError($code, $message) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode([
            "status" => "error",
            "message" => $message,
            "code" => $code
        ]);
        exit();
    }
}
?>