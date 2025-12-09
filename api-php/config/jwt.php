<?php
// JWT Configuration and Helper Functions
class JWT {
    private static $secret_key = "alugsert_secret_key_change_in_production_2024";
    private static $encrypt = 'HS256';
    private static $token_expiration = 86400; // 24 hours

    // Generate JWT token
    public static function encode($payload) {
        $header = json_encode(['typ' => 'JWT', 'alg' => self::$encrypt]);
        $header = self::base64url_encode($header);

        $payload['exp'] = time() + self::$token_expiration;
        $payload = json_encode($payload);
        $payload = self::base64url_encode($payload);

        $signature = hash_hmac('sha256', "$header.$payload", self::$secret_key, true);
        $signature = self::base64url_encode($signature);

        return "$header.$payload.$signature";
    }

    // Decode and verify JWT token
    public static function decode($token) {
        try {
            $tokenParts = explode('.', $token);

            if (count($tokenParts) !== 3) {
                return false;
            }

            $header = base64_decode($tokenParts[0]);
            $payload = base64_decode($tokenParts[1]);
            $signatureProvided = $tokenParts[2];

            // Verify signature
            $base64UrlHeader = self::base64url_encode($header);
            $base64UrlPayload = self::base64url_encode($payload);
            $signature = hash_hmac('sha256', "$base64UrlHeader.$base64UrlPayload", self::$secret_key, true);
            $base64UrlSignature = self::base64url_encode($signature);

            if ($base64UrlSignature !== $signatureProvided) {
                return false;
            }

            $payload = json_decode($payload, true);

            // Check expiration
            if (isset($payload['exp']) && $payload['exp'] < time()) {
                return false;
            }

            return $payload;
        } catch (Exception $e) {
            return false;
        }
    }

    private static function base64url_encode($data) {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}

// Auth Middleware
function checkAuth() {
    $headers = getallheaders();
    $token = null;

    if (isset($headers['Authorization'])) {
        $auth = $headers['Authorization'];
        $token = str_replace('Bearer ', '', $auth);
    }

    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'Token não fornecido']);
        exit();
    }

    $decoded = JWT::decode($token);

    if (!$decoded) {
        http_response_code(401);
        echo json_encode(['error' => 'Token inválido ou expirado']);
        exit();
    }

    return $decoded;
}
?>
