<?php
require_once 'bootstrap.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}
requireValidCsrfToken();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$input = validateProductInput($_POST);
$product_name = $input['product_name'];
$product_category = $input['product_category'];
$price_input = $input['product_price'];
$quantity_input = $input['quantity'];
$error = !$id ? 'The product could not be identified.' : $input['error'];

if ($id && $input['valid']) {
    $price = $input['price'];
    $quantity = $input['quantity_value'];
    $conn->begin_transaction();
    $oldStmt = $conn->prepare('SELECT product_name, product_price, quantity FROM products WHERE id = ? AND deleted_at IS NULL FOR UPDATE');
    $oldStmt->bind_param('i', $id);
    $oldStmt->execute();
    $oldProduct = $oldStmt->get_result()->fetch_assoc();
    $oldStmt->close();
    $stmt = $conn->prepare('UPDATE products SET product_name = ?, product_category = ?, product_price = ?, quantity = ? WHERE id = ? AND deleted_at IS NULL');
    $stmt->bind_param('ssdii', $product_name, $product_category, $price, $quantity, $id);
    $updated = $oldProduct && $stmt->execute() && $stmt->affected_rows >= 0;
    $logged = $updated && recordProductActivity($conn, $id, $product_name, 'updated', (int)$_SESSION['user_id'], (float)$oldProduct['product_price'], $price, (int)$oldProduct['quantity'], $quantity);
    if ($logged) {
        $conn->commit();
        $_SESSION['success'] = 'updated';
    } else {
        $conn->rollback();
        error_log('Product update failed: ' . $stmt->error);
        $_SESSION['error'] = 'Product could not be updated. Please try again.';
        $_SESSION['form_values'] = ['mode' => 'edit', 'id' => $id, 'product_name' => $product_name, 'product_category' => $product_category, 'product_price' => $price_input, 'quantity' => $quantity_input];
    }
    $stmt->close();
} else {
    $_SESSION['error'] = $error;
    $_SESSION['form_values'] = ['mode' => 'edit', 'id' => $id ?: 0, 'product_name' => $product_name, 'product_category' => $product_category, 'product_price' => $price_input, 'quantity' => $quantity_input];
}

header('Location: index.php');
exit();
