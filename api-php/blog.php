<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

require_once 'config/database.php';
require_once 'config/jwt.php';
require_once 'config/config.php';

$database = new Database();
$db = $database->getConnection();

$method = $_SERVER['REQUEST_METHOD'];

function createSlug($title) {
    $slug = strtolower($title);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/\s+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    return trim($slug, '-');
}

// GET - List all posts or get by slug
if ($method === 'GET') {
    if (isset($_GET['slug'])) {
        $query = "SELECT b.*, c.name as category_name, c.slug as category_slug
                  FROM blog_posts b
                  LEFT JOIN categories c ON b.category_id = c.id
                  WHERE b.slug = :slug";

        $stmt = $db->prepare($query);
        $stmt->bindParam(':slug', $_GET['slug']);
        $stmt->execute();

        $post = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($post) {
            // Increment views
            $updateViews = $db->prepare("UPDATE blog_posts SET views = views + 1 WHERE id = :id");
            $updateViews->bindParam(':id', $post['id']);
            $updateViews->execute();

            // Convert 'image' field to 'image_url' for frontend compatibility
            if (isset($post['image'])) {
                $post['image_url'] = $post['image'];
            }

            echo json_encode(['data' => $post]);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Post não encontrado']);
        }
    } else {
        $query = "SELECT b.*, c.name as category_name, c.slug as category_slug
                  FROM blog_posts b
                  LEFT JOIN categories c ON b.category_id = c.id
                  WHERE 1=1";

        $params = [];

        if (isset($_GET['category'])) {
            $query .= " AND c.slug = :category";
            $params[':category'] = $_GET['category'];
        }

        if (isset($_GET['featured']) && $_GET['featured'] === 'true') {
            $query .= " AND b.featured = 1";
        }

        if (isset($_GET['published']) && $_GET['published'] === 'true') {
            $query .= " AND b.published = 1";
        }

        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $query .= " AND (b.title LIKE :search OR b.excerpt LIKE :search2 OR b.content LIKE :search3)";
            $searchTerm = '%' . $_GET['search'] . '%';
            $params[':search'] = $searchTerm;
            $params[':search2'] = $searchTerm;
            $params[':search3'] = $searchTerm;
        }

        $query .= " ORDER BY b.created_at DESC";

        $stmt = $db->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        $posts = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Convert 'image' field to 'image_url' for frontend compatibility
        $posts = array_map(function($post) {
            if (isset($post['image'])) {
                $post['image_url'] = $post['image'];
            }
            return $post;
        }, $posts);

        echo json_encode(['data' => $posts]);
    }
    exit();
}

// POST - Create post (requires auth)
if ($method === 'POST') {
    $user = checkAuth();

    $data = $_POST;

    if (!isset($data['title']) || empty($data['title']) || !isset($data['content']) || empty($data['content'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Título e conteúdo são obrigatórios']);
        exit();
    }

    $slug = createSlug($data['title']);

    // Handle image upload with validation
    $imagePath = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // SECURITY: Validate image upload
        $errors = validateImageUpload($_FILES['image']);

        if (!empty($errors)) {
            http_response_code(400);
            echo json_encode(['error' => implode(', ', $errors)]);
            exit();
        }

        $uploadDir = __DIR__ . '/../uploads/blog/';

        // Create directory if it doesn't exist
        if (!file_exists($uploadDir)) {
            if (!mkdir($uploadDir, 0750, true)) {
                http_response_code(500);
                echo json_encode(['error' => 'Não foi possível criar o diretório de uploads. Verifique as permissões.']);
                exit();
            }
        }

        // Check if directory is writable
        if (!is_writable($uploadDir)) {
            http_response_code(500);
            echo json_encode(['error' => 'Diretório de uploads não tem permissão de escrita. Entre em contato com o administrador.']);
            exit();
        }

        $fileExt = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid() . '_' . time() . '.' . $fileExt;
        $uploadPath = $uploadDir . $fileName;

        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
            $imagePath = '/uploads/blog/' . $fileName;
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao fazer upload da imagem. Verifique as permissões do servidor.']);
            exit();
        }
    } elseif (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
        // Handle other upload errors
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE => 'O arquivo excede o tamanho máximo permitido pelo servidor (upload_max_filesize).',
            UPLOAD_ERR_FORM_SIZE => 'O arquivo excede o tamanho máximo permitido.',
            UPLOAD_ERR_PARTIAL => 'O upload do arquivo foi feito parcialmente.',
            UPLOAD_ERR_NO_FILE => 'Nenhum arquivo foi enviado.',
            UPLOAD_ERR_NO_TMP_DIR => 'Pasta temporária ausente no servidor.',
            UPLOAD_ERR_CANT_WRITE => 'Falha ao escrever o arquivo no disco.',
            UPLOAD_ERR_EXTENSION => 'Uma extensão PHP parou o upload do arquivo.',
        ];

        $errorMessage = $uploadErrors[$_FILES['image']['error']] ?? 'Erro desconhecido no upload.';
        http_response_code(400);
        echo json_encode(['error' => $errorMessage]);
        exit();
    }

    $query = "INSERT INTO blog_posts
              (title, slug, excerpt, content, category_id, image, author, published, featured)
              VALUES
              (:title, :slug, :excerpt, :content, :category_id, :image, :author, :published, :featured)";

    $stmt = $db->prepare($query);

    // SECURITY: Sanitize text inputs
    $title = sanitizeInput($data['title']);
    $excerpt = !empty($data['excerpt']) ? sanitizeInput($data['excerpt']) : null;
    $content = sanitizeInput($data['content']);
    $category_id = !empty($data['category_id']) ? intval($data['category_id']) : null;
    $author = !empty($data['author']) ? sanitizeInput($data['author']) : 'Admin';

    $stmt->bindParam(':title', $title);
    $stmt->bindParam(':slug', $slug);
    $stmt->bindParam(':excerpt', $excerpt);
    $stmt->bindParam(':content', $content);
    $stmt->bindParam(':category_id', $category_id);
    $stmt->bindParam(':image', $imagePath);
    $stmt->bindParam(':author', $author);

    // Convert to boolean - check for '1', 1, 'true', or true
    $published = (isset($data['published']) && ($data['published'] === '1' || $data['published'] === 1 || $data['published'] === 'true' || $data['published'] === true)) ? 1 : 0;
    $featured = (isset($data['featured']) && ($data['featured'] === '1' || $data['featured'] === 1 || $data['featured'] === 'true' || $data['featured'] === true)) ? 1 : 0;

    $stmt->bindParam(':published', $published);
    $stmt->bindParam(':featured', $featured);

    try {
        if ($stmt->execute()) {
            http_response_code(201);
            echo json_encode([
                'success' => true,
                'id' => $db->lastInsertId(),
                'message' => 'Post criado com sucesso'
            ]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao criar post']);
        }
    } catch (PDOException $e) {
        // SECURITY: Log detailed error but don't expose to user
        error_log('Blog post creation error: ' . $e->getMessage());

        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            http_response_code(400);
            echo json_encode(['error' => 'Já existe um post com este título']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao criar post']);
        }
    }
    exit();
}

// PATCH - Update post image only (requires auth)
if ($method === 'PATCH') {
    $user = checkAuth();

    // DEBUG: Log what we're receiving
    error_log('PATCH Request - Method: ' . $_SERVER['REQUEST_METHOD']);
    error_log('PATCH Request - Content-Type: ' . ($_SERVER['CONTENT_TYPE'] ?? 'not set'));
    error_log('PATCH Request - $_FILES: ' . print_r($_FILES, true));
    error_log('PATCH Request - $_POST: ' . print_r($_POST, true));

    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID é obrigatório']);
        exit();
    }

    $id = $_GET['id'];

    // Check if post exists
    $checkQuery = "SELECT id, image FROM blog_posts WHERE id = :id";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':id', $id);
    $checkStmt->execute();
    $existingPost = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$existingPost) {
        http_response_code(404);
        echo json_encode(['error' => 'Post não encontrado']);
        exit();
    }

    // Handle image upload
    if (!isset($_FILES['image']) || $_FILES['image']['error'] === UPLOAD_ERR_NO_FILE) {
        http_response_code(400);
        echo json_encode([
            'error' => 'Nenhuma imagem foi enviada',
            'debug' => [
                'files_set' => isset($_FILES['image']),
                'files_error' => $_FILES['image']['error'] ?? 'no file key',
                'content_type' => $_SERVER['CONTENT_TYPE'] ?? 'not set'
            ]
        ]);
        exit();
    }

    // Validate image
    $errors = validateImageUpload($_FILES['image']);
    if (!empty($errors)) {
        http_response_code(400);
        echo json_encode(['error' => implode(', ', $errors)]);
        exit();
    }

    $uploadDir = __DIR__ . '/../uploads/blog/';

    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        if (!mkdir($uploadDir, 0750, true)) {
            http_response_code(500);
            echo json_encode(['error' => 'Não foi possível criar o diretório de uploads. Verifique as permissões.']);
            exit();
        }
    }

    // Check if directory is writable
    if (!is_writable($uploadDir)) {
        http_response_code(500);
        echo json_encode(['error' => 'Diretório de uploads não tem permissão de escrita.']);
        exit();
    }

    $fileExt = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
    $fileName = uniqid() . '_' . time() . '.' . $fileExt;
    $uploadPath = $uploadDir . $fileName;

    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
        $imagePath = '/uploads/blog/' . $fileName;

        // Delete old image if exists
        if ($existingPost['image']) {
            $oldImagePath = __DIR__ . '/..' . $existingPost['image'];
            $realPath = realpath($oldImagePath);
            $uploadDirReal = realpath(__DIR__ . '/../uploads/');

            if ($realPath && $uploadDirReal && strpos($realPath, $uploadDirReal) === 0 && file_exists($realPath)) {
                unlink($realPath);
            }
        }

        // Update image in database
        $updateQuery = "UPDATE blog_posts SET image = :image WHERE id = :id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(':image', $imagePath);
        $updateStmt->bindParam(':id', $id);

        if ($updateStmt->execute()) {
            echo json_encode(['success' => true, 'message' => 'Imagem atualizada com sucesso', 'image_url' => $imagePath]);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao atualizar imagem no banco de dados']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao fazer upload da imagem. Verifique as permissões do servidor.']);
    }
    exit();
}

// PUT - Update post (requires auth)
if ($method === 'PUT') {
    $user = checkAuth();

    // Try to parse as JSON first, fallback to parse_str
    $input = file_get_contents("php://input");
    $data = json_decode($input, true);
    if (!$data) {
        parse_str($input, $data);
    }

    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID é obrigatório']);
        exit();
    }

    $id = $_GET['id'];

    // First, check if post exists
    $checkQuery = "SELECT id FROM blog_posts WHERE id = :id";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':id', $id);
    $checkStmt->execute();

    if ($checkStmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(['error' => 'Post não encontrado']);
        exit();
    }

    $updates = [];
    $params = [':id' => $id];

    if (isset($data['title'])) {
        $updates[] = "title = :title";
        $updates[] = "slug = :slug";
        $params[':title'] = $data['title'];
        $params[':slug'] = createSlug($data['title']);
    }

    if (isset($data['excerpt'])) {
        $updates[] = "excerpt = :excerpt";
        $params[':excerpt'] = $data['excerpt'];
    }

    if (isset($data['content'])) {
        $updates[] = "content = :content";
        $params[':content'] = $data['content'];
    }

    if (isset($data['category_id'])) {
        $updates[] = "category_id = :category_id";
        $params[':category_id'] = $data['category_id'];
    }

    if (isset($data['author'])) {
        $updates[] = "author = :author";
        $params[':author'] = $data['author'];
    }

    if (isset($data['published'])) {
        $updates[] = "published = :published";
        $params[':published'] = ($data['published'] === 'true' || $data['published'] === '1' || $data['published'] === 1 || $data['published'] === true) ? 1 : 0;
    }

    if (isset($data['featured'])) {
        $updates[] = "featured = :featured";
        $params[':featured'] = ($data['featured'] === 'true' || $data['featured'] === '1' || $data['featured'] === 1 || $data['featured'] === true) ? 1 : 0;
    }

    if (empty($updates)) {
        http_response_code(400);
        echo json_encode(['error' => 'Nenhum campo para atualizar']);
        exit();
    }

    $query = "UPDATE blog_posts SET " . implode(', ', $updates) . " WHERE id = :id";

    $stmt = $db->prepare($query);

    if ($stmt->execute($params)) {
        // Success - rowCount may be 0 if no values changed, but that's OK
        echo json_encode(['success' => true, 'message' => 'Post atualizado com sucesso']);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar post']);
    }
    exit();
}

// DELETE - Delete post (requires auth)
if ($method === 'DELETE') {
    $user = checkAuth();

    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID é obrigatório']);
        exit();
    }

    $id = $_GET['id'];

    $getImageQuery = "SELECT image FROM blog_posts WHERE id = :id";
    $stmt = $db->prepare($getImageQuery);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $post = $stmt->fetch(PDO::FETCH_ASSOC);

    $deleteQuery = "DELETE FROM blog_posts WHERE id = :id";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->bindParam(':id', $id);

    if ($deleteStmt->execute()) {
        if ($deleteStmt->rowCount() > 0) {
            // Delete image file - SECURE: Validate path to prevent traversal
            if ($post && $post['image']) {
                // Build absolute path
                $imagePath = __DIR__ . '/..' . $post['image'];
                $realPath = realpath($imagePath);
                $uploadDir = realpath(__DIR__ . '/../uploads/');

                // Verify the file is within uploads directory
                if ($realPath && $uploadDir && strpos($realPath, $uploadDir) === 0 && file_exists($realPath)) {
                    unlink($realPath);
                }
            }
            echo json_encode(['success' => true, 'message' => 'Post deletado com sucesso']);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Post não encontrado']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao deletar post']);
    }
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Método não permitido']);
?>
