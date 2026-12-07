<?php
require_once __DIR__ . '/../includes/auth.php';
$userId = requireLogin();
require __DIR__ . '/../includes/index-db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validFormToken()) {
    flashAndRedirect('danger', 'The form expired. Please try again.');
}

$itemId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($itemId === false || $itemId < 1) {
    flashAndRedirect('danger', 'Invalid item.');
}

[$errors, $data] = validateItemInput($_POST);
if ($errors) {
    flashAndRedirect('danger', implode(' ', $errors));
}

try {
    require __DIR__ . '/../includes/connect-db.php';
    $updated = updateItem($db, $userId, $itemId, $data);
} catch (InvalidArgumentException $e) {
    flashAndRedirect('danger', $e->getMessage());
} catch (RuntimeException $e) {
    error_log('Pantry Buddy edit item error: ' . $e->getMessage());
    flashAndRedirect('danger', 'Could not save changes. Please try again.');
}

if (!$updated) {
    flashAndRedirect('danger', 'Item not found.');
}

flashAndRedirect('success', 'Changes saved.');
