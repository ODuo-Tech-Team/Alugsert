<?php
// Security Configuration

// JWT Secret - TROQUE ESTE VALOR EM PRODUÇÃO!
// Gere um valor aleatório forte: openssl rand -base64 64
define('JWT_SECRET', getenv('JWT_SECRET') ?: 'TROQUE_ESTE_VALOR_POR_UMA_CHAVE_ALEATORIA_FORTE_EM_PRODUCAO_123456789');

// JWT Expiration (24 hours)
define('JWT_EXPIRATION', 86400);

// Upload Configuration
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('ALLOWED_IMAGE_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'webp']);

// Security Headers
function setSecurityHeaders() {
    // CORS
    header("Access-Control-Allow-Origin: *");
    header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
    header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

    // Content Type
    header("Content-Type: application/json; charset=UTF-8");

    // Security Headers
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("X-XSS-Protection: 1; mode=block");
    header("Referrer-Policy: no-referrer-when-downgrade");

    // Prevent caching of API responses
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Pragma: no-cache");
}

// Input Sanitization
function sanitizeInput($data) {
    if (is_array($data)) {
        return array_map('sanitizeInput', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

// Validate Image Upload
function validateImageUpload($file) {
    $errors = [];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Erro no upload do arquivo';
        return $errors;
    }

    // Check file size
    if ($file['size'] > MAX_UPLOAD_SIZE) {
        $errors[] = 'Arquivo muito grande. Máximo: ' . (MAX_UPLOAD_SIZE / 1024 / 1024) . 'MB';
    }

    // Check MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    if (!in_array($mimeType, ALLOWED_IMAGE_TYPES)) {
        $errors[] = 'Tipo de arquivo não permitido. Use: JPG, PNG, GIF ou WEBP';
    }

    // Check file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, ALLOWED_IMAGE_EXTENSIONS)) {
        $errors[] = 'Extensão de arquivo não permitida';
    }

    // Check if it's really an image
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        $errors[] = 'O arquivo não é uma imagem válida';
    }

    return $errors;
}

// Rate Limiting (Simple implementation)
function checkRateLimit($identifier, $maxRequests = 100, $timeWindow = 3600) {
    $rateLimitFile = sys_get_temp_dir() . '/rate_limit_' . md5($identifier) . '.txt';

    $requests = [];
    if (file_exists($rateLimitFile)) {
        $content = file_get_contents($rateLimitFile);
        $requests = json_decode($content, true) ?: [];
    }

    // Clean old requests
    $now = time();
    $requests = array_filter($requests, function($timestamp) use ($now, $timeWindow) {
        return ($now - $timestamp) < $timeWindow;
    });

    // Check if limit exceeded
    if (count($requests) >= $maxRequests) {
        return false;
    }

    // Add new request
    $requests[] = $now;
    file_put_contents($rateLimitFile, json_encode($requests));

    return true;
}

// Log security events
function logSecurityEvent($event, $details = []) {
    $logFile = __DIR__ . '/../../logs/security.log';
    $logDir = dirname($logFile);

    if (!is_dir($logDir)) {
        mkdir($logDir, 0755, true);
    }

    $entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'event' => $event,
        'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        'details' => $details
    ];

    file_put_contents($logFile, json_encode($entry) . PHP_EOL, FILE_APPEND);
}

// Validate and sanitize slug
function sanitizeSlug($slug) {
    $slug = strtolower($slug);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/\s+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

// Generate secure random token
function generateSecureToken($length = 32) {
    return bin2hex(random_bytes($length));
}
?>
