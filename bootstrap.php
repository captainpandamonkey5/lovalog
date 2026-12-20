<?php
// Shared request setup. Include once at the top of pages that need app services.
require_once __DIR__ . '/check_auth.php';
require_once __DIR__ . '/database.php';

if (isAuthenticated()) {
    $userId = (int)($_SESSION['user_id'] ?? 0);
    $versionStmt = $conn->prepare('SELECT session_version FROM users WHERE id = ?');
    if (!$versionStmt) {
        error_log('Session version query preparation failed: ' . $conn->error);
        http_response_code(500);
        exit('The account session could not be verified.');
    }
    $versionStmt->bind_param('i', $userId);
    if (!$versionStmt->execute()) {
        error_log('Session version query failed: ' . $versionStmt->error);
        $versionStmt->close();
        http_response_code(500);
        exit('The account session could not be verified.');
    }
    $userSession = $versionStmt->get_result()->fetch_assoc();
    $versionStmt->close();
    if (!$userSession || !isset($_SESSION['session_version']) || (int)$_SESSION['session_version'] !== (int)$userSession['session_version']) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit();
    }
}

function recordProductActivity(mysqli $conn, ?int $productId, string $productName, string $action, int $actorId, ?float $oldPrice, ?float $newPrice, ?int $oldQuantity, ?int $newQuantity): bool
{
    $stmt = $conn->prepare('INSERT INTO product_activity (product_id, product_name, action, actor_user_id, old_price, new_price, old_quantity, new_quantity) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
    if (!$stmt) return false;
    $stmt->bind_param('issiddii', $productId, $productName, $action, $actorId, $oldPrice, $newPrice, $oldQuantity, $newQuantity);
    $ok = $stmt->execute();
    if (!$ok) error_log('Product activity insert failed: ' . $stmt->error);
    $stmt->close();
    return $ok;
}

function productCategories(): array
{
    return ['Beverages', 'Dairy', 'Snacks', 'Alcohol', 'Vegetables', 'Fruits', 'Baby Care', 'Frozen Food', 'Condiments', 'Canned Goods', 'Ready to Eat', 'Cigarettes', 'Detergents', 'Others', 'Uncategorized'];
}

function validateProductInput(array $input): array
{
    $stringField = static fn(string $key): string => is_string($input[$key] ?? null) ? trim($input[$key]) : '';
    $name = $stringField('product_name');
    $category = $stringField('product_category');
    $priceText = $stringField('product_price');
    $quantityText = $stringField('quantity');
    $values = ['product_name' => $name, 'product_category' => $category, 'product_price' => $priceText, 'quantity' => $quantityText];

    if (!preg_match('/^.{1,255}$/us', $name)) {
        return ['valid' => false, 'error' => 'Enter a product name up to 255 characters.'] + $values;
    }
    if (!in_array($category, productCategories(), true)) {
        return ['valid' => false, 'error' => 'Select a valid category.'] + $values;
    }
    if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $priceText)) {
        return ['valid' => false, 'error' => 'Enter a price from 0 to 99,999,999.99 with up to two decimal places.'] + $values;
    }
    if (!preg_match('/^\d{1,9}$/', $quantityText)) {
        return ['valid' => false, 'error' => 'Enter a non-negative whole number for stock on hand.'] + $values;
    }

    return ['valid' => true, 'error' => null, 'price' => (float)$priceText, 'quantity_value' => (int)$quantityText] + $values;
}
