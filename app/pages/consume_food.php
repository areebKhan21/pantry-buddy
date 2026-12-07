<?php
require_once __DIR__ . '/../includes/auth.php';
$userId = requireLogin();
require __DIR__ . '/../includes/index-db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !validFormToken()) {
    flashAndRedirect('danger', 'The form expired. Please try again.');
}

$itemId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($itemId === false || $itemId < 1) {
    flashAndRedirect('danger', 'Choose a food from your inventory.');
}

$rawAmount = $_POST['amount'] ?? '';
$amount = is_numeric($rawAmount) ? round((float)$rawAmount, 2) : 0.0;
if ($amount <= 0) {
    flashAndRedirect('danger', 'Enter an amount greater than zero.');
}

$type = $_POST['type'] ?? '';
if (!in_array($type, ['eaten', 'wasted'], true)) {
    flashAndRedirect('danger', 'Choose eaten or wasted.');
}

try {
    require __DIR__ . '/../includes/connect-db.php';
    $result = logConsumption($db, $userId, $itemId, $amount, $type);
} catch (RuntimeException $e) {
    error_log('Pantry Buddy consumption error: ' . $e->getMessage());
    flashAndRedirect('danger', 'Could not log that. Please try again.');
}

if ($result === 'not_found') {
    flashAndRedirect('danger', 'Item not found.');
}
if ($result === 'too_much') {
    flashAndRedirect('danger', 'You do not have that much left of that item.');
}

flashAndRedirect('success', 'Consumption logged.');