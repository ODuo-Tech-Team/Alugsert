<?php
// Error reporting for debugging (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

try {
    require_once 'config/database.php';
    require_once 'config/jwt.php';

    $database = new Database();
    $db = $database->getConnection();

    if ($db === null) {
        throw new Exception('Falha na conexão com o banco de dados');
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Erro no servidor',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

function createSlug($name) {
    $slug = strtolower($name);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/\s+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

// GET - List all categories or filter by type
if ($method === 'GET') {
    $query = "SELECT * FROM categories WHERE 1=1";
    $params = [];

    if (isset($_GET['type'])) {
        $query .= " AND type = :type";
        $params[':type'] = $_GET['type'];
    }

    $query .= " ORDER BY name ASC";

    $stmt = $db->prepare($query);

    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }

    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(['data' => $categories]);
    exit();
}

// POST - Create category (requires auth)
if ($method === 'POST') {
    $user = checkAuth();

    // Get input data - support both JSON and form-data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        $input = $_POST;
    }

    if (empty($input['name']) || empty($input['type'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Nome e tipo são obrigatórios']);
        exit();
    }

    if (!in_array($input['type'], ['equipment', 'blog'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Tipo deve ser equipment ou blog']);
        exit();
    }

    $slug = createSlug($input['name']);

    $query = "INSERT INTO categories (name, slug, type, description) VALUES (:name, :slug, :type, :description)";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':name', $input['name']);
    $stmt->bindParam(':slug', $slug);
    $stmt->bindParam(':type', $input['type']);

    $description = isset($input['description']) ? $input['description'] : null;
    $stmt->bindParam(':description', $description);

    try {
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'id' => $db->lastInsertId(),
                'message' => 'Categoria criada com sucesso'
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao criar categoria']);
        }
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            http_response_code(400);
            echo json_encode(['error' => 'Já existe uma categoria com este nome']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao criar categoria']);
        }
    }
    exit();
}

// PUT - Update category (requires auth)
if ($method === 'PUT') {
    $user = checkAuth();

    // Get input data - support both JSON and form-data
    $input = json_decode(file_get_contents('php://input'), true);
    if (!$input) {
        parse_str(file_get_contents("php://input"), $input);
    }

    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID é obrigatório']);
        exit();
    }

    $id = $_GET['id'];

    $updates = [];
    $params = [':id' => $id];

    if (isset($input['name'])) {
        $updates[] = "name = :name";
        $updates[] = "slug = :slug";
        $params[':name'] = $input['name'];
        $params[':slug'] = createSlug($input['name']);
    }

    if (isset($input['description'])) {
        $updates[] = "description = :description";
        $params[':description'] = $input['description'];
    }

    if (empty($updates)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nenhum campo para atualizar']);
        exit();
    }

    $query = "UPDATE categories SET " . implode(', ', $updates) . " WHERE id = :id";

    $stmt = $db->prepare($query);

    if ($stmt->execute($params)) {
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Categoria atualizada com sucesso']);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Categoria não encontrada']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar categoria']);
    }
    exit();
}

// DELETE - Delete category (requires auth)
if ($method === 'DELETE') {
    $user = checkAuth();

    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID é obrigatório']);
        exit();
    }

    $id = $_GET['id'];

    $deleteQuery = "DELETE FROM categories WHERE id = :id";
    $stmt = $db->prepare($deleteQuery);
    $stmt->bindParam(':id', $id);

    if ($stmt->execute()) {
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Categoria deletada com sucesso']);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Categoria não encontrada']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao deletar categoria']);
    }
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Método não permitido']);
?>
