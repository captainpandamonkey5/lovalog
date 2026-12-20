<?php
require_once 'bootstrap.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}
requireValidCsrfToken();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$id) {
    $_SESSION['error'] = 'The product could not be identified.';
} else {
    $conn->begin_transaction();
    $oldStmt = $conn->prepare('SELECT product_name, product_price, quantity FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
    $oldStmt->bind_param('i', $id);
    $oldStmt->execute();
    $product = $oldStmt->get_result()->fetch_assoc();
    $oldStmt->close();
    $stmt = $conn->prepare('UPDATE products SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL');
    $stmt->bind_param('i', $id);
    $deleted = $product && $stmt->execute() && $stmt->affected_rows === 1;
    $logged = $deleted && recordProductActivity($conn, $id, $product['product_name'], 'deleted', (int)$_SESSION['user_id'], (float)$product['product_price'], null, (int)$product['quantity'], null);
    if ($logged) {
        $conn->commit();
        $_SESSION['success'] = 'deleted';
    } else {
        $conn->rollback();
        error_log('Product delete failed or product not found: ' . $stmt->error);
        $_SESSION['error'] = 'Product could not be deleted. Please refresh and try again.';
    }
    $stmt->close();
}

header('Location: index.php');
exit();
