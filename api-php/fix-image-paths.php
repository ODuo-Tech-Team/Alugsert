<?php
/**
 * Script para corrigir caminhos de imagens no banco de dados
 *
 * Este script atualiza os caminhos das imagens dos equipamentos
 * para incluir o prefixo 'uploads/equipments/' se necessário
 */

require_once 'config/database.php';

try {
    $database = new Database();
    $db = $database->getConnection();

    if ($db === null) {
        throw new Exception('Falha na conexão com o banco de dados');
    }

    echo "Conectado ao banco de dados com sucesso!\n\n";

    // Buscar todos os equipamentos com imagens
    $query = "SELECT id, title, image FROM equipments WHERE image IS NOT NULL AND image != ''";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $equipments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Total de equipamentos com imagem: " . count($equipments) . "\n\n";

    $updatedCount = 0;
    $alreadyCorrect = 0;
    $errors = 0;

    foreach ($equipments as $equipment) {
        $currentPath = $equipment['image'];
        $id = $equipment['id'];
        $title = $equipment['title'];

        echo "ID: {$id} | Título: {$title}\n";
        echo "  Caminho atual: {$currentPath}\n";

        // Se o caminho já começa com 'uploads/', está correto
        if (strpos($currentPath, 'uploads/') === 0) {
            echo "  ✓ Caminho já está correto\n\n";
            $alreadyCorrect++;
            continue;
        }

        // Se o caminho não começa com 'uploads/', precisamos corrigi-lo
        $newPath = null;

        // Caso 1: Caminho relativo apenas com o nome do arquivo
        if (strpos($currentPath, '/') === false) {
            // Apenas o nome do arquivo, adicionar prefixo completo
            $newPath = 'uploads/equipments/' . $currentPath;
        }
        // Caso 2: Caminho começa com '/' (absoluto)
        elseif (strpos($currentPath, '/uploads/') !== false) {
            // Remove a barra inicial se existir
            $newPath = ltrim($currentPath, '/');
        }
        // Caso 3: Caminho relativo com subpasta
        elseif (strpos($currentPath, 'uploads/') !== false) {
            // Já tem 'uploads/' mas não no início
            $parts = explode('uploads/', $currentPath);
            $newPath = 'uploads/' . end($parts);
        }
        // Caso 4: Verificar se o arquivo existe na pasta equipments
        else {
            // Tentar encontrar o arquivo na pasta uploads/equipments
            $fileName = basename($currentPath);
            $possiblePath = __DIR__ . '/../uploads/equipments/' . $fileName;

            if (file_exists($possiblePath)) {
                $newPath = 'uploads/equipments/' . $fileName;
            } else {
                echo "  ✗ ERRO: Arquivo não encontrado em uploads/equipments/\n\n";
                $errors++;
                continue;
            }
        }

        if ($newPath) {
            // Atualizar no banco de dados
            $updateQuery = "UPDATE equipments SET image = :new_path WHERE id = :id";
            $updateStmt = $db->prepare($updateQuery);
            $updateStmt->bindParam(':new_path', $newPath);
            $updateStmt->bindParam(':id', $id);

            if ($updateStmt->execute()) {
                echo "  ✓ Atualizado para: {$newPath}\n\n";
                $updatedCount++;
            } else {
                echo "  ✗ ERRO ao atualizar no banco\n\n";
                $errors++;
            }
        }
    }

    echo "\n========== RESUMO ==========\n";
    echo "Total processado: " . count($equipments) . "\n";
    echo "Já corretos: {$alreadyCorrect}\n";
    echo "Atualizados: {$updatedCount}\n";
    echo "Erros: {$errors}\n";
    echo "============================\n";

} catch (Exception $e) {
    echo "ERRO: " . $e->getMessage() . "\n";
    exit(1);
}
?>
