<?php
require_once 'bootstrap.php';
requireAuth();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}
requireValidCsrfToken();

$input = validateProductInput($_POST);
$product_name = $input['product_name'];
$product_category = $input['product_category'];
$price_input = $input['product_price'];
$quantity_input = $input['quantity'];

if ($input['valid']) {
    $price = $input['price'];
    $quantity = $input['quantity_value'];
    $conn->begin_transaction();
    $stmt = $conn->prepare('INSERT INTO products (product_name, product_category, product_price, quantity) VALUES (?, ?, ?, ?)');
    $stmt->bind_param('ssdi', $product_name, $product_category, $price, $quantity);
    if ($stmt->execute() && recordProductActivity($conn, (int)$stmt->insert_id, $product_name, 'created', (int)$_SESSION['user_id'], null, $price, null, $quantity)) {
        $conn->commit();
        $_SESSION['success'] = 'added';
    } else {
        $conn->rollback();
        error_log('Product insert failed: ' . $stmt->error);
        $_SESSION['error'] = 'Product could not be added. Please try again.';
        $_SESSION['form_values'] = ['mode' => 'add', 'product_name' => $product_name, 'product_category' => $product_category, 'product_price' => $price_input, 'quantity' => $quantity_input];
    }
    $stmt->close();
} else {
    $_SESSION['error'] = $input['error'];
    $_SESSION['form_values'] = ['mode' => 'add', 'product_name' => $product_name, 'product_category' => $product_category, 'product_price' => $price_input, 'quantity' => $quantity_input];
}

header('Location: index.php');
exit();
