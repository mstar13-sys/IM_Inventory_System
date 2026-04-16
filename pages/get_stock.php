<?php
header('Content-Type: application/json');

require_once '../connection/database.php'; // adjust path if needed

$db = new Database();
$conn = $db->conn;

try {
    $stmt = $conn->prepare("SELECT name, stock FROM products ORDER BY id ASC");
    $stmt->execute();

    $labels = [];
    $data = [];

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $labels[] = $row['name'];
        $data[] = $row['stock'];
    }

    echo json_encode([
        "labels" => $labels,
        "data" => $data
    ]);

} catch (PDOException $e) {
    echo json_encode(["error" => $e->getMessage()]);
}