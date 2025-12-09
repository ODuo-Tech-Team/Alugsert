<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once '../config/database.php';

try {
    // Get JSON data
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);

    if (!isset($data['equipments']) || !is_array($data['equipments'])) {
        throw new Exception('Dados inválidos. Esperado um array de equipamentos.');
    }

    $equipments = $data['equipments'];
    $imported = 0;
    $skipped = 0;
    $errors = [];

    // Category mapping
    $categoryMap = [
        'CONSTRUÇÃO CIVIL' => 1,
        'INDÚSTRIA' => 2,
        'EPIS' => 3,
        'EPI\'S' => 3,
        'NR-33' => 4,
        'NR33' => 4
    ];

    $conn->beginTransaction();

    foreach ($equipments as $index => $equipment) {
        try {
            $title = trim($equipment['title'] ?? '');
            $category = strtoupper(trim($equipment['category'] ?? ''));
            $description = trim($equipment['description'] ?? '');
            $image_url = trim($equipment['image'] ?? '');
            $featured = isset($equipment['featured']) && $equipment['featured'] ? 1 : 0;

            if (empty($title)) {
                $errors[] = "Equipamento #" . ($index + 1) . ": título vazio";
                $skipped++;
                continue;
            }

            // Generate slug
            $slug = generateSlug($title);

            // Check if already exists
            $checkStmt = $conn->prepare("SELECT id FROM equipments WHERE slug = ?");
            $checkStmt->execute([$slug]);
            if ($checkStmt->fetch()) {
                $skipped++;
                continue;
            }

            // Get category ID
            $category_id = null;
            foreach ($categoryMap as $key => $value) {
                if (strpos($category, $key) !== false) {
                    $category_id = $value;
                    break;
                }
            }

            // If no category found, try to create or use default
            if ($category_id === null && !empty($category)) {
                $catSlug = generateSlug($category);
                $catStmt = $conn->prepare("SELECT id FROM categories WHERE slug = ? AND type = 'equipment'");
                $catStmt->execute([$catSlug]);
                $catResult = $catStmt->fetch(PDO::FETCH_ASSOC);

                if ($catResult) {
                    $category_id = $catResult['id'];
                } else {
                    // Create new category
                    $insertCatStmt = $conn->prepare("INSERT INTO categories (name, slug, type) VALUES (?, ?, 'equipment')");
                    $insertCatStmt->execute([$category, $catSlug]);
                    $category_id = $conn->lastInsertId();
                }
            }

            // Download and save image
            $image_path = null;
            if (!empty($image_url)) {
                $image_path = downloadAndSaveImage($image_url, $slug);
            }

            // Insert equipment
            $stmt = $conn->prepare("
                INSERT INTO equipments
                (title, slug, description, category_id, image, featured, available)
                VALUES (?, ?, ?, ?, ?, ?, 1)
            ");

            $stmt->execute([
                $title,
                $slug,
                $description,
                $category_id,
                $image_path,
                $featured
            ]);

            $imported++;

        } catch (Exception $e) {
            $errors[] = "Equipamento #" . ($index + 1) . " ({$title}): " . $e->getMessage();
            $skipped++;
        }
    }

    $conn->commit();

    echo json_encode([
        'success' => true,
        'imported' => $imported,
        'skipped' => $skipped,
        'total' => count($equipments),
        'errors' => $errors
    ]);

} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollBack();
    }

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function generateSlug($text) {
    // Convert to lowercase
    $text = strtolower($text);

    // Replace accented characters
    $unwanted = [
        'á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'ä' => 'a',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n'
    ];
    $text = strtr($text, $unwanted);

    // Replace non-alphanumeric characters with hyphens
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);

    // Remove leading/trailing hyphens
    $text = trim($text, '-');

    return $text;
}

function downloadAndSaveImage($url, $slug) {
    // Create upload directory if it doesn't exist
    $uploadDir = '../uploads/equipments/';
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // Get file extension from URL
    $ext = pathinfo(parse_url($url, PHP_URL_PATH), PATHINFO_EXTENSION);
    if (empty($ext) || !in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
        $ext = 'jpg';
    }

    // Generate unique filename
    $filename = $slug . '_' . time() . '.' . $ext;
    $filepath = $uploadDir . $filename;

    // Try to download image
    try {
        // Initialize cURL
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

        $imageData = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode == 200 && $imageData) {
            file_put_contents($filepath, $imageData);
            return '/uploads/equipments/' . $filename;
        }
    } catch (Exception $e) {
        // If download fails, return null
        error_log('Failed to download image: ' . $e->getMessage());
    }

    return null;
}
?>
