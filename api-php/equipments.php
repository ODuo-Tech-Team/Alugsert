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
    require_once 'config/config.php';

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

// Check for method override (for file uploads with PUT/DELETE)
if ($method === 'POST' && isset($_POST['_method'])) {
    $method = strtoupper($_POST['_method']);
}

// Helper function to create slug
function createSlug($title, $db = null, $currentId = null) {
    $slug = strtolower($title);
    $slug = preg_replace('/[^a-z0-9\s-]/', '', $slug);
    $slug = preg_replace('/\s+/', '-', $slug);
    $slug = preg_replace('/-+/', '-', $slug);
    $slug = trim($slug, '-');

    // If no database connection provided, just return the slug
    if ($db === null) {
        return $slug;
    }

    // Check if slug exists (excluding current equipment if updating)
    $originalSlug = $slug;
    $counter = 1;

    while (true) {
        $query = "SELECT id FROM equipments WHERE slug = :slug";
        $params = [':slug' => $slug];

        // Exclude current equipment when updating
        if ($currentId !== null) {
            $query .= " AND id != :id";
            $params[':id'] = $currentId;
        }

        $stmt = $db->prepare($query);
        $stmt->execute($params);

        // If slug doesn't exist, use it
        if ($stmt->rowCount() === 0) {
            return $slug;
        }

        // Try next variation
        $slug = $originalSlug . '-' . $counter;
        $counter++;

        // Safety limit to prevent infinite loop
        if ($counter > 1000) {
            $slug = $originalSlug . '-' . uniqid();
            return $slug;
        }
    }
}

// GET - List all equipments or get by slug
if ($method === 'GET') {
    if (isset($_GET['slug'])) {
        // Get single equipment by slug
        $query = "SELECT e.*, c.name as category_name, c.slug as category_slug
                  FROM equipments e
                  LEFT JOIN categories c ON e.category_id = c.id
                  WHERE e.slug = :slug";

        $stmt = $db->prepare($query);
        $stmt->bindParam(':slug', $_GET['slug']);
        $stmt->execute();

        $equipment = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($equipment) {
            // Decode JSON specifications
            if ($equipment['specifications']) {
                $equipment['specifications'] = json_decode($equipment['specifications'], true);
            }
            echo json_encode($equipment);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Equipamento não encontrado']);
        }
    } else {
        // List all equipments with filters
        $query = "SELECT e.*, c.name as category_name, c.slug as category_slug
                  FROM equipments e
                  LEFT JOIN categories c ON e.category_id = c.id
                  WHERE 1=1";

        $params = [];

        // Filter by category
        if (isset($_GET['category'])) {
            $query .= " AND c.slug = :category";
            $params[':category'] = $_GET['category'];
        }

        // Filter by featured
        if (isset($_GET['featured']) && $_GET['featured'] === 'true') {
            $query .= " AND e.featured = 1";
        }

        // Filter by available
        if (isset($_GET['available']) && $_GET['available'] === 'true') {
            $query .= " AND e.available = 1";
        }

        // Filter by business_type (exact match: 'rental', 'sale', or 'both')
        if (isset($_GET['business_type'])) {
            $query .= " AND e.business_type = :business_type";
            $params[':business_type'] = $_GET['business_type'];
        }

        // Filter for rental items (includes 'rental' and 'both')
        if (isset($_GET['for_rental']) && $_GET['for_rental'] === 'true') {
            $query .= " AND (e.business_type = 'rental' OR e.business_type = 'both')";
        }

        // Filter for sale items (includes 'sale' and 'both')
        if (isset($_GET['for_sale']) && $_GET['for_sale'] === 'true') {
            $query .= " AND (e.business_type = 'sale' OR e.business_type = 'both')";
        }

        // Search
        if (isset($_GET['search']) && !empty($_GET['search'])) {
            $query .= " AND (e.title LIKE :search OR e.description LIKE :search2)";
            $searchTerm = '%' . $_GET['search'] . '%';
            $params[':search'] = $searchTerm;
            $params[':search2'] = $searchTerm;
        }

        $query .= " ORDER BY e.created_at DESC";

        $stmt = $db->prepare($query);

        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }

        $stmt->execute();
        $equipments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['data' => $equipments]);
    }
    exit();
}

// POST - Create equipment (requires auth)
if ($method === 'POST') {
    $user = checkAuth();

    // Handle multipart/form-data (with file upload)
    $data = $_POST;

    // DEBUG LOG
    error_log("POST REQUEST - Method: POST, _method: " . ($_POST['_method'] ?? 'not set'));
    error_log("POST REQUEST - Files: " . json_encode($_FILES));

    if (!isset($data['title']) || empty($data['title'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Título é obrigatório']);
        exit();
    }

    $slug = createSlug($data['title'], $db);

    // Handle image upload with validation
    $imagePath = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        error_log("IMAGE UPLOAD - Starting upload process");

        // SECURITY: Validate image upload
        $errors = validateImageUpload($_FILES['image']);

        if (!empty($errors)) {
            error_log("IMAGE UPLOAD - Validation errors: " . json_encode($errors));
            http_response_code(400);
            echo json_encode(['error' => implode(', ', $errors)]);
            exit();
        }

        $uploadDir = __DIR__ . '/../uploads/equipments/';

        // Create directory if it doesn't exist
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0750, true);
            error_log("IMAGE UPLOAD - Created directory: " . $uploadDir);
        }

        $fileExt = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid() . '_' . time() . '.' . $fileExt;
        $uploadPath = $uploadDir . $fileName;

        error_log("IMAGE UPLOAD - Attempting to move file to: " . $uploadPath);

        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
            // Use relative path (without leading slash) for portability across environments
            $imagePath = 'uploads/equipments/' . $fileName;
            error_log("IMAGE UPLOAD - Success! Path: " . $imagePath);
        } else {
            error_log("IMAGE UPLOAD - FAILED to move file!");
        }
    } else {
        if (isset($_FILES['image'])) {
            error_log("IMAGE UPLOAD - File error code: " . $_FILES['image']['error']);
        } else {
            error_log("IMAGE UPLOAD - No file in request");
        }
    }

    $query = "INSERT INTO equipments
              (title, slug, description, content, category_id, business_type, image, price_daily, price_weekly, price_monthly, price_sale, available, featured)
              VALUES
              (:title, :slug, :description, :content, :category_id, :business_type, :image, :price_daily, :price_weekly, :price_monthly, :price_sale, :available, :featured)";

    $stmt = $db->prepare($query);

    // SECURITY: Sanitize text inputs
    $title = sanitizeInput($data['title']);
    $description = !empty($data['description']) ? sanitizeInput($data['description']) : null;
    $content = !empty($data['content']) ? sanitizeInput($data['content']) : null;
    $category_id = !empty($data['category_id']) ? intval($data['category_id']) : null;

    // Business type - default to 'rental' if not specified
    $business_type = isset($data['business_type']) ? $data['business_type'] : 'rental';

    // Prices
    $price_daily = !empty($data['price_daily']) ? floatval($data['price_daily']) : null;
    $price_weekly = !empty($data['price_weekly']) ? floatval($data['price_weekly']) : null;
    $price_monthly = !empty($data['price_monthly']) ? floatval($data['price_monthly']) : null;
    $price_sale = !empty($data['price_sale']) ? floatval($data['price_sale']) : null;

    $stmt->bindParam(':title', $title);
    $stmt->bindParam(':slug', $slug);
    $stmt->bindParam(':description', $description);
    $stmt->bindParam(':content', $content);
    $stmt->bindParam(':category_id', $category_id);
    $stmt->bindParam(':business_type', $business_type);
    $stmt->bindParam(':image', $imagePath);
    $stmt->bindParam(':price_daily', $price_daily);
    $stmt->bindParam(':price_weekly', $price_weekly);
    $stmt->bindParam(':price_monthly', $price_monthly);
    $stmt->bindParam(':price_sale', $price_sale);

    // Convert to boolean - check for '1', 1, 'true', or true
    $available = (isset($data['available']) && ($data['available'] === '1' || $data['available'] === 1 || $data['available'] === 'true' || $data['available'] === true)) ? 1 : 0;
    $featured = (isset($data['featured']) && ($data['featured'] === '1' || $data['featured'] === 1 || $data['featured'] === 'true' || $data['featured'] === true)) ? 1 : 0;

    $stmt->bindParam(':available', $available);
    $stmt->bindParam(':featured', $featured);

    // DEBUG LOG
    error_log("POST REQUEST - Saving to DB with image: " . ($imagePath ?? 'NULL'));

    try {
        if ($stmt->execute()) {
            $newId = $db->lastInsertId();
            error_log("POST REQUEST - Equipment created successfully with ID: " . $newId);

            http_response_code(201);
            echo json_encode([
                'success' => true,
                'id' => $newId,
                'image' => $imagePath,
                'message' => 'Equipamento criado com sucesso'
            ]);
        } else {
            error_log("POST REQUEST - Execute failed!");
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao criar equipamento']);
        }
    } catch (PDOException $e) {
        // SECURITY: Log detailed error but don't expose to user
        error_log('Equipment creation error: ' . $e->getMessage());

        if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
            http_response_code(400);
            echo json_encode(['error' => 'Já existe um equipamento com este título']);
        } else {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao criar equipamento']);
        }
    }
    exit();
}

// PUT - Update equipment (requires auth)
if ($method === 'PUT') {
    $user = checkAuth();

    // DEBUG LOG
    error_log("PUT REQUEST - ID: " . ($_GET['id'] ?? 'not set'));
    error_log("PUT REQUEST - Files: " . json_encode($_FILES));

    // Check if data comes from POST override (with file upload) or regular PUT
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Data comes from FormData via POST with _method=PUT
        $data = $_POST;
        error_log("PUT REQUEST - Data source: POST override");
    } else {
        // Regular PUT request
        parse_str(file_get_contents("php://input"), $data);
        error_log("PUT REQUEST - Data source: php://input");
    }

    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID é obrigatório']);
        exit();
    }

    $id = $_GET['id'];

    // Handle image upload if present
    $imagePath = null;
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        error_log("PUT IMAGE UPLOAD - Starting upload process for ID: " . $id);
        // SECURITY: Validate image upload
        $errors = validateImageUpload($_FILES['image']);

        if (!empty($errors)) {
            http_response_code(400);
            echo json_encode(['error' => implode(', ', $errors)]);
            exit();
        }

        $uploadDir = __DIR__ . '/../uploads/equipments/';

        // Create directory if it doesn't exist
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0750, true);
        }

        $fileExt = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
        $fileName = uniqid() . '_' . time() . '.' . $fileExt;
        $uploadPath = $uploadDir . $fileName;

        error_log("PUT IMAGE UPLOAD - Attempting to move file to: " . $uploadPath);

        if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
            // Use relative path (without leading slash) for portability across environments
            $imagePath = 'uploads/equipments/' . $fileName;
            error_log("PUT IMAGE UPLOAD - Success! Path: " . $imagePath);

            // Delete old image
            $getImageQuery = "SELECT image FROM equipments WHERE id = :id";
            $stmt = $db->prepare($getImageQuery);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $oldEquipment = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($oldEquipment && $oldEquipment['image']) {
                $oldImagePath = __DIR__ . '/..' . $oldEquipment['image'];
                $realPath = realpath($oldImagePath);
                $uploadDirReal = realpath(__DIR__ . '/../uploads/');

                if ($realPath && $uploadDirReal && strpos($realPath, $uploadDirReal) === 0 && file_exists($realPath)) {
                    unlink($realPath);
                    error_log("PUT IMAGE UPLOAD - Deleted old image: " . $realPath);
                }
            }
        } else {
            error_log("PUT IMAGE UPLOAD - FAILED to move file!");
        }
    } else {
        if (isset($_FILES['image'])) {
            error_log("PUT IMAGE UPLOAD - File error code: " . $_FILES['image']['error']);
        } else {
            error_log("PUT IMAGE UPLOAD - No file in request");
        }
    }

    $updates = [];
    $params = [':id' => $id];

    // Add image to updates if uploaded
    if ($imagePath !== null) {
        $updates[] = "image = :image";
        $params[':image'] = $imagePath;
    }

    if (isset($data['title'])) {
        $updates[] = "title = :title";
        $updates[] = "slug = :slug";
        $params[':title'] = $data['title'];
        $params[':slug'] = createSlug($data['title'], $db, $id);
    }

    if (isset($data['description'])) {
        $updates[] = "description = :description";
        $params[':description'] = $data['description'];
    }

    if (isset($data['content'])) {
        $updates[] = "content = :content";
        $params[':content'] = $data['content'];
    }

    if (isset($data['category_id'])) {
        $updates[] = "category_id = :category_id";
        $params[':category_id'] = $data['category_id'];
    }

    if (isset($data['business_type'])) {
        $updates[] = "business_type = :business_type";
        $params[':business_type'] = $data['business_type'];
    }

    if (isset($data['price_daily'])) {
        $updates[] = "price_daily = :price_daily";
        $params[':price_daily'] = !empty($data['price_daily']) ? floatval($data['price_daily']) : null;
    }

    if (isset($data['price_weekly'])) {
        $updates[] = "price_weekly = :price_weekly";
        $params[':price_weekly'] = !empty($data['price_weekly']) ? floatval($data['price_weekly']) : null;
    }

    if (isset($data['price_monthly'])) {
        $updates[] = "price_monthly = :price_monthly";
        $params[':price_monthly'] = !empty($data['price_monthly']) ? floatval($data['price_monthly']) : null;
    }

    if (isset($data['price_sale'])) {
        $updates[] = "price_sale = :price_sale";
        $params[':price_sale'] = !empty($data['price_sale']) ? floatval($data['price_sale']) : null;
    }

    if (isset($data['available'])) {
        $updates[] = "available = :available";
        // Handle both string '1'/'0' and boolean values
        $params[':available'] = ($data['available'] === '1' || $data['available'] === 1 || $data['available'] === 'true' || $data['available'] === true) ? 1 : 0;
    }

    if (isset($data['featured'])) {
        $updates[] = "featured = :featured";
        // Handle both string '1'/'0' and boolean values
        $params[':featured'] = ($data['featured'] === '1' || $data['featured'] === 1 || $data['featured'] === 'true' || $data['featured'] === true) ? 1 : 0;
    }

    if (empty($updates)) {
        error_log("PUT REQUEST - ERROR: No fields to update!");
        http_response_code(400);
        echo json_encode(['error' => 'Nenhum campo para atualizar']);
        exit();
    }

    $query = "UPDATE equipments SET " . implode(', ', $updates) . " WHERE id = :id";

    // DEBUG LOG
    error_log("PUT REQUEST - Updates: " . json_encode($updates));
    error_log("PUT REQUEST - Params: " . json_encode($params));
    error_log("PUT REQUEST - Query: " . $query);

    $stmt = $db->prepare($query);

    if ($stmt->execute($params)) {
        if ($stmt->rowCount() > 0) {
            error_log("PUT REQUEST - Equipment updated successfully! Rows affected: " . $stmt->rowCount());
            echo json_encode([
                'success' => true,
                'message' => 'Equipamento atualizado com sucesso',
                'image' => $imagePath
            ]);
        } else {
            error_log("PUT REQUEST - No rows affected (equipment not found or no changes)");
            http_response_code(404);
            echo json_encode(['error' => 'Equipamento não encontrado']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao atualizar equipamento']);
    }
    exit();
}

// DELETE - Delete equipment (requires auth)
if ($method === 'DELETE') {
    $user = checkAuth();

    if (!isset($_GET['id'])) {
        http_response_code(400);
        echo json_encode(['error' => 'ID é obrigatório']);
        exit();
    }

    $id = $_GET['id'];

    // Get image path before deleting
    $getImageQuery = "SELECT image FROM equipments WHERE id = :id";
    $stmt = $db->prepare($getImageQuery);
    $stmt->bindParam(':id', $id);
    $stmt->execute();
    $equipment = $stmt->fetch(PDO::FETCH_ASSOC);

    // Delete from database
    $deleteQuery = "DELETE FROM equipments WHERE id = :id";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->bindParam(':id', $id);

    if ($deleteStmt->execute()) {
        if ($deleteStmt->rowCount() > 0) {
            // Delete image file - SECURE: Validate path to prevent traversal
            if ($equipment && $equipment['image']) {
                // Build absolute path
                $imagePath = __DIR__ . '/..' . $equipment['image'];
                $realPath = realpath($imagePath);
                $uploadDir = realpath(__DIR__ . '/../uploads/');

                // Verify the file is within uploads directory
                if ($realPath && $uploadDir && strpos($realPath, $uploadDir) === 0 && file_exists($realPath)) {
                    unlink($realPath);
                }
            }
            echo json_encode(['success' => true, 'message' => 'Equipamento deletado com sucesso']);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Equipamento não encontrado']);
        }
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'Erro ao deletar equipamento']);
    }
    exit();
}

http_response_code(405);
echo json_encode(['error' => 'Método não permitido']);
?>
