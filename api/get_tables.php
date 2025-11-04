<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

try {
    $stmt = $pdo->prepare("
        SELECT id, table_number, table_name, is_active 
        FROM tables 
        WHERE is_active = 1 
        ORDER BY CAST(table_number AS UNSIGNED), table_number
    ");
    $stmt->execute();
    $tables = $stmt->fetchAll();

    jsonResponse([
        'success' => true,
        'tables' => $tables
    ]);

} catch (PDOException $e) {
    jsonResponse([
        'success' => false,
        'message' => 'Veritabanı hatası'
    ], 500);
}
?>