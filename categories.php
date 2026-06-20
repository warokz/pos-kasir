<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_role(['admin']);

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM categories WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $id = (int)($_POST['id'] ?? 0);
    if ($name !== '') {
        if ($id > 0) {
            $stmt = $pdo->prepare('UPDATE categories SET name = ? WHERE id = ?');
            $stmt->execute([$name, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$name]);
        }
    }
    header('Location: categories.php');
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
    $stmt->execute([(int)$_GET['delete']]);
    header('Location: categories.php');
    exit;
}

$rows = $pdo->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div><h1>Kategori</h1><p>Kelola kategori menu warkop.</p></div></section>
<div class="grid two">
    <div class="card">
        <h2><?= $editing ? 'Edit Kategori' : 'Tambah Kategori' ?></h2>
        <form method="post" class="form">
            <input type="hidden" name="id" value="<?= e($editing['id'] ?? 0) ?>">
            <label>Nama Kategori</label>
            <input name="name" value="<?= e($editing['name'] ?? '') ?>" required>
            <button class="btn primary" type="submit">Simpan</button>
            <?php if ($editing): ?><a class="btn" href="categories.php">Batal</a><?php endif; ?>
        </form>
    </div>
    <div class="card">
        <h2>Daftar Kategori</h2>
        <table>
            <thead><tr><th>Nama</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td><?= e($row['name']) ?></td>
                    <td>
                        <a class="btn small" href="categories.php?edit=<?= (int)$row['id'] ?>">Edit</a>
                        <a class="btn small danger" onclick="return confirm('Hapus kategori ini?')" href="categories.php?delete=<?= (int)$row['id'] ?>">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
