<?php
require_once 'bootstrap.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: activity.php');
    exit();
}
requireValidCsrfToken();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    $_SESSION['error'] = 'The product could not be identified.';
    header('Location: activity.php');
    exit();
}

$conn->begin_transaction();
$stmt = $conn->prepare('SELECT product_name, product_price, quantity FROM products WHERE id = ? AND deleted_at IS NOT NULL FOR UPDATE');
$stmt->bind_param('i', $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

$stmt = $conn->prepare('UPDATE products SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL');
$stmt->bind_param('i', $id);
$restored = $product && $stmt->execute() && $stmt->affected_rows === 1;
$logged = $restored && recordProductActivity($conn, $id, $product['product_name'], 'restored', (int)$_SESSION['user_id'], null, (float)$product['product_price'], null, (int)$product['quantity']);
$stmt->close();

if ($logged) {
    $conn->commit();
    $_SESSION['success'] = 'restored';
} else {
    $conn->rollback();
    $_SESSION['error'] = 'Product could not be restored. It may already be active.';
}
header('Location: activity.php');
exit();
