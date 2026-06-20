<?php
require_once __DIR__ . '/config/printer.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['ok' => false, 'message' => 'ID transaksi tidak valid.']);
    exit;
}

$stmt = $pdo->prepare('SELECT t.*, u.name AS cashier_name FROM transactions t LEFT JOIN users u ON t.user_id = u.id WHERE t.id = ?');
$stmt->execute([$id]);
$trx = $stmt->fetch();
if (!$trx) {
    echo json_encode(['ok' => false, 'message' => 'Transaksi tidak ditemukan.']);
    exit;
}

$stmt = $pdo->prepare('SELECT * FROM transaction_items WHERE transaction_id = ?');
$stmt->execute([$id]);
$items = $stmt->fetchAll();

$settings = get_app_settings($pdo);
$payload = build_escpos_receipt($trx, $items, $settings);
$result = send_to_network_printer($payload, $settings['printer_ip'], (int)$settings['printer_port']);

echo json_encode($result);
