<?php
require __DIR__ . '/../includes/auth.php';
$userId = requireLogin();
require __DIR__ . '/../includes/index-db.php';
 
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validFormToken()) {
    flashAndRedirect('danger', 'The form expired. Please try again.');
}
 
$itemId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($itemId === false || $itemId < 1) {
    flashAndRedirect('danger', 'Invalid item.');
}
 
try {
    require __DIR__ . '/../includes/connect-db.php';
    $deleted = deleteItem($db, $userId, $itemId);
} catch (RuntimeException $e) {
    error_log('Pantry Buddy delete item error: ' . $e->getMessage());
    flashAndRedirect('danger', 'Could not delete the item. Please try again.');
}
 
if (!$deleted) {
    flashAndRedirect('danger', 'Item not found.');
}
 
flashAndRedirect('success', 'Item deleted.');
 