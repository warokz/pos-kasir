<?php
require_once __DIR__ . '/config/printer.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
$auto = ($_GET['auto'] ?? '') === '1';
$stmt = $pdo->prepare('SELECT t.*, u.name AS cashier_name FROM transactions t LEFT JOIN users u ON t.user_id = u.id WHERE t.id = ?');
$stmt->execute([$id]);
$trx = $stmt->fetch();
if (!$trx) {
    die('Transaksi tidak ditemukan.');
}

$stmt = $pdo->prepare('SELECT * FROM transaction_items WHERE transaction_id = ?');
$stmt->execute([$id]);
$items = $stmt->fetchAll();
$settings = get_app_settings($pdo);
$paperClass = ($settings['printer_paper_width'] ?? '58') === '80' ? 'receipt-80' : 'receipt-58';
$mode = $settings['printer_mode'] ?? 'browser';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk <?= e($trx['invoice_no']) ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="receipt-page paper-<?= e($settings['printer_paper_width'] ?? '58') ?>">
<div class="receipt <?= e($paperClass) ?>">
    <div class="receipt-head">
        <h2><?= e($settings['store_name'] ?: 'WARKOP KITA') ?></h2>
        <p><?= nl2br(e($settings['store_address'] ?: 'Jl. Contoh Alamat Warkop')) ?><br>Telp/WA: <?= e($settings['store_phone'] ?: '-') ?></p>
    </div>
    <div class="receipt-info">
        <p>No: <?= e($trx['invoice_no']) ?></p>
        <p>Tanggal: <?= date('d/m/Y H:i', strtotime($trx['created_at'])) ?></p>
        <p>Kasir: <?= e($trx['cashier_name'] ?? '-') ?></p>
        <p>Pelanggan: <?= e($trx['customer_name'] ?: 'Umum') ?></p>
    </div>
    <table class="receipt-table">
        <tbody>
        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= e($item['product_name']) ?><br><small><?= (int)$item['qty'] ?> x <?= rupiah($item['price']) ?></small></td>
                <td class="right"><?= rupiah($item['total']) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="receipt-total">
        <p><span>Subtotal</span><strong><?= rupiah($trx['subtotal']) ?></strong></p>
        <p><span>Diskon</span><strong><?= rupiah($trx['discount']) ?></strong></p>
        <p><span>Total</span><strong><?= rupiah($trx['total']) ?></strong></p>
        <p><span>Bayar</span><strong><?= rupiah($trx['paid']) ?></strong></p>
        <p><span>Kembali</span><strong><?= rupiah($trx['change_amount']) ?></strong></p>
        <p><span>Metode</span><strong><?= e($trx['payment_method']) ?></strong></p>
    </div>
    <?php if ($trx['note']): ?><p>Catatan: <?= e($trx['note']) ?></p><?php endif; ?>
    <div class="receipt-foot"><?= e($settings['receipt_footer'] ?: 'Terima kasih sudah berbelanja.') ?></div>
</div>
<div class="print-status no-print" id="print-status"></div>
<div class="receipt-actions no-print">
    <button onclick="window.print()" class="btn primary">Cetak Browser/Bluetooth</button>
    <button id="network-print" class="btn">Cetak LAN/WiFi</button>
    <a href="cashier.php" class="btn">Transaksi Baru</a>
    <a href="dashboard.php" class="btn">Dashboard</a>
</div>
<script>
(function () {
    const autoPrint = <?= $auto ? 'true' : 'false' ?>;
    const mode = <?= json_encode($mode) ?>;
    const receiptId = <?= (int)$id ?>;
    const status = document.getElementById('print-status');
    const networkBtn = document.getElementById('network-print');

    function setStatus(message, ok) {
        if (!status) return;
        status.className = 'print-status no-print alert ' + (ok ? 'success' : 'danger');
        status.textContent = message;
    }

    function printNetwork() {
        setStatus('Mengirim struk ke printer jaringan...', true);
        fetch('print_receipt_network.php?id=' + encodeURIComponent(receiptId), { method: 'POST' })
            .then(response => response.json())
            .then(data => setStatus(data.message || 'Selesai.', !!data.ok))
            .catch(() => setStatus('Gagal menghubungi printer jaringan.', false));
    }

    if (networkBtn) {
        networkBtn.addEventListener('click', printNetwork);
    }

    if (autoPrint) {
        setTimeout(function () {
            if (mode === 'network') {
                printNetwork();
            } else {
                window.print();
            }
        }, 350);
    }
})();
</script>
</body>
</html>
