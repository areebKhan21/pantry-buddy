<?php
require_once __DIR__ . '/../includes/auth.php';
$userId = requireLogin();
require __DIR__ . '/../includes/index-db.php';
 
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validFormToken()) {
    flashAndRedirect('danger', 'The form expired. Please try again.');
}
 
[$errors, $data] = validateItemInput($_POST);
if ($errors) {
    flashAndRedirect('danger', implode(' ', $errors));
}
 
try {
    require __DIR__ . '/../includes/connect-db.php';
    addItem($db, $userId, $data);
} catch (InvalidArgumentException $e) {
    flashAndRedirect('danger', $e->getMessage());
} catch (RuntimeException $e) {
    error_log('Pantry Buddy add item error: ' . $e->getMessage());
    flashAndRedirect('danger', 'Could not add the item. Please try again.');
}
 
flashAndRedirect('success', 'Item added.');
