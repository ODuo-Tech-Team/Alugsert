<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'config/database.php';
require_once 'config/jwt.php';
require_once 'config/config.php';

$database = new Database();
$db = $database->getConnection();

// Check if database connection was successful
if ($db === null) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Erro de conexão com o banco de dados',
        'message' => 'Verifique se o MySQL está rodando e se o banco "alugsert" existe'
    ]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

// Get input data - support both JSON and form-data
$input = json_decode(file_get_contents('php://input'), true);
if (!$input) {
    // If JSON decode fails, try to get from $_POST
    $input = $_POST;
}

// LOGIN
if ($method === 'POST' && (!isset($_GET['action']) || $_GET['action'] === 'login')) {
    if (empty($input['username']) || empty($input['password'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Username e password são obrigatórios']);
        exit();
    }

    // SECURITY: Rate limiting - 5 attempts per IP per hour
    $clientIp = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (!checkRateLimit('login_' . $clientIp, 5, 3600)) {
        http_response_code(429);
        echo json_encode(['error' => 'Muitas tentativas de login. Tente novamente mais tarde.']);
        logSecurityEvent('rate_limit_exceeded', ['ip' => $clientIp, 'endpoint' => 'login']);
        exit();
    }

    $query = "SELECT * FROM users WHERE username = :username LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $input['username']);
    $stmt->execute();

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($input['password'], $user['password'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Credenciais inválidas']);
        exit();
    }

    // Update last login timestamp
    $updateLoginQuery = "UPDATE users SET last_login = NOW() WHERE id = :id";
    $updateStmt = $db->prepare($updateLoginQuery);
    $updateStmt->bindParam(':id', $user['id']);
    $updateStmt->execute();

    // Generate token
    $token = JWT::encode([
        'id' => $user['id'],
        'username' => $user['username']
    ]);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'username' => $user['username'],
            'email' => $user['email']
        ]
    ]);
    exit();
}

// CHANGE PASSWORD
if ($method === 'POST' && isset($_GET['action']) && $_GET['action'] === 'change-password') {
    $user = checkAuth();

    if (!isset($input['currentPassword']) || !isset($input['newPassword'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Senhas são obrigatórias']);
        exit();
    }

    $query = "SELECT password FROM users WHERE id = :id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':id', $user['id']);
    $stmt->execute();
    $userData = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!password_verify($input['currentPassword'], $userData['password'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Senha atual incorreta']);
        exit();
    }

    $newPasswordHash = password_hash($input['newPassword'], PASSWORD_DEFAULT);

    $updateQuery = "UPDATE users SET password = :password WHERE id = :id";
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->bindParam(':password', $newPasswordHash);
    $updateStmt->bindParam(':id', $user['id']);

    if ($updateStmt->execute()) {
        echo json_encode(['success' => true, 'message' => 'Senha alterada com sucesso']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar senha']);
    }
    exit();
}

// VERIFY TOKEN
if ($method === 'GET' && isset($_GET['action']) && $_GET['action'] === 'verify') {
    $user = checkAuth();
    echo json_encode(['success' => true, 'user' => $user]);
    exit();
}

http_response_code(404);
echo json_encode(['error' => 'Endpoint não encontrado']);
?>
