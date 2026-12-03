
<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Please log in again.']);
    exit;
}

require_once __DIR__ . '/db_connect.php';

$product_name = trim($_GET['product_name'] ?? '');
$brand = trim($_GET['brand'] ?? '');
$category = trim($_GET['category'] ?? '');

$sql = "SELECT * FROM products WHERE 1=1";
$params = [];

if ($product_name !== '') {
    $sql .= " AND product_name LIKE ?";
    $params[] = "%$product_name%";
}

if ($brand !== '') {
    $sql .= " AND brand LIKE ?";
    $params[] = "%$brand%";
}

if ($category !== '') {
    $sql .= " AND category LIKE ?";
    $params[] = "%$category%";
}

$sql .= " ORDER BY id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode($products);
exit;
?>
