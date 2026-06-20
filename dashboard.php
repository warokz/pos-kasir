<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_login();
$user = current_user();

$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) AS trx, COALESCE(SUM(total),0) AS omzet FROM transactions WHERE DATE(created_at) = ?");
$stmt->execute([$today]);
$summaryToday = $stmt->fetch();

$totalProducts = $pdo->query("SELECT COUNT(*) AS total FROM products WHERE status = 'aktif'")->fetch()['total'] ?? 0;
$totalUsers = $pdo->query("SELECT COUNT(*) AS total FROM users WHERE status = 'aktif'")->fetch()['total'] ?? 0;

$latest = $pdo->query("SELECT t.*, u.name AS cashier_name FROM transactions t LEFT JOIN users u ON t.user_id = u.id ORDER BY t.id DESC LIMIT 8")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p>Ringkasan aktivitas kasir warkop hari ini.</p>
    </div>
    <a href="cashier.php" class="btn primary">Buka Kasir</a>
</section>

<div class="cards">
    <div class="card stat"><span>Transaksi Hari Ini</span><strong><?= (int)$summaryToday['trx'] ?></strong></div>
    <div class="card stat"><span>Omzet Hari Ini</span><strong><?= rupiah($summaryToday['omzet']) ?></strong></div>
    <div class="card stat"><span>Produk Aktif</span><strong><?= (int)$totalProducts ?></strong></div>
    <?php if ($user['role'] === 'admin'): ?>
    <div class="card stat"><span>User Aktif</span><strong><?= (int)$totalUsers ?></strong></div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-title">
        <h2>Transaksi Terbaru</h2>
        <?php if ($user['role'] === 'admin'): ?><a href="reports.php">Lihat laporan</a><?php endif; ?>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Invoice</th><th>Kasir</th><th>Total</th><th>Metode</th><th>Tanggal</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($latest as $row): ?>
                <tr>
                    <td><?= e($row['invoice_no']) ?></td>
                    <td><?= e($row['cashier_name'] ?? '-') ?></td>
                    <td><?= rupiah($row['total']) ?></td>
                    <td><?= e($row['payment_method']) ?></td>
                    <td><?= date('d/m/Y H:i', strtotime($row['created_at'])) ?></td>
                    <td><a class="btn small" target="_blank" href="receipt.php?id=<?= (int)$row['id'] ?>">Struk</a></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$latest): ?><tr><td colspan="6" class="empty">Belum ada transaksi.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
