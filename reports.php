<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_role(['admin']);

$start = $_GET['start'] ?? date('Y-m-01');
$end = $_GET['end'] ?? date('Y-m-d');
$method = $_GET['method'] ?? '';

$where = 'WHERE DATE(t.created_at) BETWEEN ? AND ?';
$params = [$start, $end];
if ($method !== '') {
    $where .= ' AND t.payment_method = ?';
    $params[] = $method;
}

$stmt = $pdo->prepare("SELECT t.*, u.name AS cashier_name FROM transactions t LEFT JOIN users u ON t.user_id = u.id $where ORDER BY t.created_at DESC");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT COUNT(*) AS trx, COALESCE(SUM(t.subtotal),0) AS subtotal, COALESCE(SUM(t.discount),0) AS discount, COALESCE(SUM(t.total),0) AS total FROM transactions t $where");
$stmt->execute($params);
$summary = $stmt->fetch();

$stmt = $pdo->prepare("SELECT ti.product_name, SUM(ti.qty) AS qty, SUM(ti.total) AS total FROM transaction_items ti JOIN transactions t ON ti.transaction_id = t.id $where GROUP BY ti.product_name ORDER BY qty DESC LIMIT 10");
$stmt->execute($params);
$topProducts = $stmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div><h1>Laporan Penjualan</h1><p>Rekap transaksi untuk pemilik/admin.</p></div></section>
<div class="card">
    <form method="get" class="filter-form">
        <div>
            <label>Dari</label>
            <input type="date" name="start" value="<?= e($start) ?>">
        </div>
        <div>
            <label>Sampai</label>
            <input type="date" name="end" value="<?= e($end) ?>">
        </div>
        <div>
            <label>Metode</label>
            <select name="method">
                <option value="">Semua</option>
                <option value="Tunai" <?= $method === 'Tunai' ? 'selected' : '' ?>>Tunai</option>
                <option value="QRIS" <?= $method === 'QRIS' ? 'selected' : '' ?>>QRIS</option>
                <option value="Transfer" <?= $method === 'Transfer' ? 'selected' : '' ?>>Transfer</option>
            </select>
        </div>
        <button class="btn primary" type="submit">Tampilkan</button>
        <button class="btn" type="button" onclick="window.print()">Print</button>
    </form>
</div>

<div class="cards">
    <div class="card stat"><span>Total Transaksi</span><strong><?= (int)$summary['trx'] ?></strong></div>
    <div class="card stat"><span>Subtotal</span><strong><?= rupiah($summary['subtotal']) ?></strong></div>
    <div class="card stat"><span>Diskon</span><strong><?= rupiah($summary['discount']) ?></strong></div>
    <div class="card stat"><span>Omzet Bersih</span><strong><?= rupiah($summary['total']) ?></strong></div>
</div>

<div class="grid two">
    <div class="card">
        <h2>Produk Terlaris</h2>
        <table>
            <thead><tr><th>Produk</th><th>Qty</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($topProducts as $item): ?>
                <tr><td><?= e($item['product_name']) ?></td><td><?= (int)$item['qty'] ?></td><td><?= rupiah($item['total']) ?></td></tr>
            <?php endforeach; ?>
            <?php if (!$topProducts): ?><tr><td colspan="3" class="empty">Belum ada data.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card wide-card">
        <h2>Detail Transaksi</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Invoice</th><th>Kasir</th><th>Pelanggan</th><th>Total</th><th>Metode</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['invoice_no']) ?></td>
                        <td><?= e($row['cashier_name'] ?? '-') ?></td>
                        <td><?= e($row['customer_name'] ?: 'Umum') ?></td>
                        <td><?= rupiah($row['total']) ?></td>
                        <td><?= e($row['payment_method']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                        <td><a class="btn small" target="_blank" href="receipt.php?id=<?= (int)$row['id'] ?>">Struk</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$rows): ?><tr><td colspan="7" class="empty">Tidak ada transaksi.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
