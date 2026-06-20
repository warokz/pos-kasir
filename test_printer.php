<?php
require_once __DIR__ . '/config/printer.php';
require_role(['admin']);

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['ok' => false, 'message' => 'Metode tidak valid.']);
    exit;
}

$settings = get_app_settings($pdo);
if (($settings['printer_mode'] ?? 'browser') !== 'network') {
    echo json_encode(['ok' => false, 'message' => 'Mode printer masih Browser/Bluetooth. Ubah ke Printer Jaringan IP untuk test koneksi langsung.']);
    exit;
}

$payload = build_escpos_test_receipt($settings);
$result = send_to_network_printer($payload, $settings['printer_ip'], (int)$settings['printer_port']);
echo json_encode($result);
