<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_role(['admin']);

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $category_id = ($_POST['category_id'] ?? '') !== '' ? (int)$_POST['category_id'] : null;
    $price = (float)($_POST['price'] ?? 0);
    $stock = (int)($_POST['stock'] ?? 0);
    $status = $_POST['status'] ?? 'aktif';

    if ($name !== '' && $price >= 0) {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE products SET category_id=?, name=?, price=?, stock=?, status=? WHERE id=?');
            $stmt->execute([$category_id, $name, $price, $stock, $status, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO products (category_id, name, price, stock, status) VALUES (?,?,?,?,?)');
            $stmt->execute([$category_id, $name, $price, $stock, $status]);
        }
    }
    header('Location: products.php');
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("UPDATE products SET status='nonaktif' WHERE id=?");
    $stmt->execute([(int)$_GET['delete']]);
    header('Location: products.php');
    exit;
}

$categories = $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll();
$rows = $pdo->query('SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div><h1>Produk/Menu</h1><p>Kelola menu, harga, stok, dan status produk.</p></div></section>
<div class="grid two">
    <div class="card">
        <h2><?= $editing ? 'Edit Produk' : 'Tambah Produk' ?></h2>
        <form method="post" class="form">
            <input type="hidden" name="id" value="<?= e($editing['id'] ?? 0) ?>">
            <label>Nama Produk</label>
            <input name="name" value="<?= e($editing['name'] ?? '') ?>" required>
            <label>Kategori</label>
            <select name="category_id">
                <option value="">Tanpa kategori</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= (($editing['category_id'] ?? '') == $cat['id']) ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="grid two tight">
                <div>
                    <label>Harga</label>
                    <input type="number" name="price" min="0" value="<?= e($editing['price'] ?? '') ?>" required>
                </div>
                <div>
                    <label>Stok</label>
                    <input type="number" name="stock" min="0" value="<?= e($editing['stock'] ?? 0) ?>" required>
                </div>
            </div>
            <label>Status</label>
            <select name="status">
                <option value="aktif" <?= (($editing['status'] ?? 'aktif') === 'aktif') ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= (($editing['status'] ?? '') === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <button class="btn primary" type="submit">Simpan</button>
            <?php if ($editing): ?><a class="btn" href="products.php">Batal</a><?php endif; ?>
        </form>
    </div>
    <div class="card wide-card">
        <h2>Daftar Produk</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Produk</th><th>Kategori</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['name']) ?></td>
                        <td><?= e($row['category_name'] ?? '-') ?></td>
                        <td><?= rupiah($row['price']) ?></td>
                        <td><?= (int)$row['stock'] ?></td>
                        <td><span class="badge <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                        <td>
                            <a class="btn small" href="products.php?edit=<?= (int)$row['id'] ?>">Edit</a>
                            <a class="btn small danger" onclick="return confirm('Nonaktifkan produk ini?')" href="products.php?delete=<?= (int)$row['id'] ?>">Nonaktif</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
