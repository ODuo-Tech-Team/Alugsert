<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once 'config/database.php';
require_once 'config/jwt.php';
require_once 'config/config.php';

// Verify JWT token
// Get headers in a compatible way
$headers = array();
if (function_exists('getallheaders')) {
    $headers = getallheaders();
} elseif (function_exists('apache_request_headers')) {
    $headers = apache_request_headers();
} else {
    // Fallback to $_SERVER
    foreach ($_SERVER as $key => $value) {
        if (substr($key, 0, 5) == 'HTTP_') {
            $header = str_replace(' ', '-', ucwords(str_replace('_', ' ', strtolower(substr($key, 5)))));
            $headers[$header] = $value;
        }
    }
}

$authHeader = '';
if (isset($headers['Authorization'])) {
    $authHeader = $headers['Authorization'];
} elseif (isset($headers['authorization'])) {
    $authHeader = $headers['authorization'];
} elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'];
}

if (empty($authHeader) || !preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    http_response_code(401);
    echo json_encode(['error' => 'Token não fornecido']);
    exit();
}

$jwt = $matches[1];
$decoded = JWT::decode($jwt);

if (!$decoded) {
    http_response_code(401);
    echo json_encode(['error' => 'Token inválido ou expirado']);
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Support method override for FormData (POST with _method=PUT/DELETE)
$method = $_SERVER['REQUEST_METHOD'];

// Read raw input ONCE and store it (php://input can only be read once!)
$rawInput = file_get_contents('php://input');

// Check for _method override in POST/GET first (FormData populates $_POST)
$methodOverride = $_POST['_method'] ?? $_GET['_method'] ?? null;

// If not found in $_POST, try parsing raw input (for JSON/url-encoded)
if (!$methodOverride && !empty($rawInput)) {
    // Try JSON decode first
    $jsonData = json_decode($rawInput, true);
    if ($jsonData && isset($jsonData['_method'])) {
        $methodOverride = $jsonData['_method'];
    } else {
        // Try URL-encoded
        parse_str($rawInput, $parsedData);
        if (isset($parsedData['_method'])) {
            $methodOverride = $parsedData['_method'];
        }
    }
}

if ($methodOverride) {
    $method = strtoupper($methodOverride);
}

// DEBUG LOG (remover depois)
error_log("USERS.PHP DEBUG - Original Method: {$_SERVER['REQUEST_METHOD']}, Final Method: $method, Override: $methodOverride, POST: " . json_encode($_POST));

$id = isset($_GET['id']) ? intval($_GET['id']) : null;

try {
    switch($method) {
        case 'GET':
            if ($id) {
                // Get single user
                $stmt = $db->prepare("SELECT id, username, email, created_at, last_login FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    echo json_encode(['data' => $user]);
                } else {
                    http_response_code(404);
                    echo json_encode(['error' => 'Usuário não encontrado']);
                }
            } else {
                // Get all users
                $stmt = $db->query("SELECT id, username, email, created_at, last_login FROM users ORDER BY id ASC");
                $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                echo json_encode(['data' => $users]);
            }
            break;

        case 'POST':
            // Create user
            $username = sanitizeInput($_POST['username'] ?? '');
            $email = sanitizeInput($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';

            if (empty($username) || empty($password)) {
                http_response_code(400);
                echo json_encode(['error' => 'Nome de usuário e senha são obrigatórios']);
                exit();
            }

            if (strlen($password) < 6) {
                http_response_code(400);
                echo json_encode(['error' => 'A senha deve ter pelo menos 6 caracteres']);
                exit();
            }

            // Check if username already exists
            $stmt = $db->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                http_response_code(400);
                echo json_encode(['error' => 'Nome de usuário já existe']);
                exit();
            }

            $passwordHash = password_hash($password, PASSWORD_BCRYPT);

            $stmt = $db->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
            $stmt->execute([$username, $email ?: null, $passwordHash]);

            echo json_encode([
                'message' => 'Usuário criado com sucesso',
                'data' => [
                    'id' => $db->lastInsertId(),
                    'username' => $username,
                    'email' => $email
                ]
            ]);
            break;

        case 'PUT':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'ID do usuário é obrigatório']);
                exit();
            }

            // Parse PUT data - support both JSON and FormData
            // Use stored $rawInput instead of reading php://input again
            $_PUT = [];
            $contentType = $_SERVER['CONTENT_TYPE'] ?? '';

            if (strpos($contentType, 'application/json') !== false) {
                // JSON data
                $_PUT = json_decode($rawInput, true) ?? [];
            } elseif (!empty($_POST)) {
                // FormData (sent as POST but with PUT intent)
                $_PUT = $_POST;
            } else {
                // URL-encoded data
                parse_str($rawInput, $_PUT);
            }

            // Check if user exists
            $stmt = $db->prepare("SELECT id FROM users WHERE id = ?");
            $stmt->execute([$id]);
            if (!$stmt->fetch()) {
                http_response_code(404);
                echo json_encode(['error' => 'Usuário não encontrado']);
                exit();
            }

            $updates = [];
            $params = [];

            if (isset($_PUT['username'])) {
                $username = sanitizeInput($_PUT['username']);
                if (!empty($username)) {
                    // Check if new username already exists
                    $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
                    $stmt->execute([$username, $id]);
                    if ($stmt->fetch()) {
                        http_response_code(400);
                        echo json_encode(['error' => 'Nome de usuário já existe']);
                        exit();
                    }
                    $updates[] = "username = ?";
                    $params[] = $username;
                }
            }

            if (isset($_PUT['email'])) {
                $email = sanitizeInput($_PUT['email']);
                $updates[] = "email = ?";
                $params[] = $email ?: null;
            }

            if (isset($_PUT['password']) && !empty($_PUT['password'])) {
                $password = $_PUT['password'];
                if (strlen($password) < 6) {
                    http_response_code(400);
                    echo json_encode(['error' => 'A senha deve ter pelo menos 6 caracteres']);
                    exit();
                }
                $updates[] = "password = ?";
                $params[] = password_hash($password, PASSWORD_BCRYPT);
            }

            if (empty($updates)) {
                http_response_code(400);
                echo json_encode(['error' => 'Nenhum campo para atualizar']);
                exit();
            }

            $params[] = $id;
            $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id = ?";
            $stmt = $db->prepare($sql);
            $stmt->execute($params);

            echo json_encode(['message' => 'Usuário atualizado com sucesso']);
            break;

        case 'DELETE':
            if (!$id) {
                http_response_code(400);
                echo json_encode(['error' => 'ID do usuário é obrigatório']);
                exit();
            }

            // Don't allow deleting user ID 1 (admin)
            if ($id === 1) {
                http_response_code(403);
                echo json_encode(['error' => 'Não é possível deletar o usuário administrador padrão']);
                exit();
            }

            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);

            if ($stmt->rowCount() > 0) {
                echo json_encode(['message' => 'Usuário deletado com sucesso']);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Usuário não encontrado']);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método não permitido']);
    }

} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro no banco de dados: ' . $e->getMessage()]);
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro: ' . $e->getMessage()]);
}
?>
