<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_role(['admin']);

$editing = null;
if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $editing = $stmt->fetch();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'kasir';
    $status = $_POST['status'] ?? 'aktif';

    if ($name !== '' && $email !== '') {
        if ($id > 0) {
            if ($password !== '') {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('UPDATE users SET name=?, email=?, password=?, role=?, status=? WHERE id=?');
                $stmt->execute([$name, $email, $hash, $role, $status, $id]);
            } else {
                $stmt = $pdo->prepare('UPDATE users SET name=?, email=?, role=?, status=? WHERE id=?');
                $stmt->execute([$name, $email, $role, $status, $id]);
            }
        } else {
            $hash = password_hash($password ?: '123456', PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (name, email, password, role, status) VALUES (?,?,?,?,?)');
            $stmt->execute([$name, $email, $hash, $role, $status]);
        }
    }
    header('Location: users.php');
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    if ($id !== (int)current_user()['id']) {
        $stmt = $pdo->prepare("UPDATE users SET status='nonaktif' WHERE id=?");
        $stmt->execute([$id]);
    }
    header('Location: users.php');
    exit;
}

$rows = $pdo->query('SELECT * FROM users ORDER BY id DESC')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<section class="page-head"><div><h1>User/Karyawan</h1><p>Admin dapat menambah kasir dan mengatur akses pemilik.</p></div></section>
<div class="grid two">
    <div class="card">
        <h2><?= $editing ? 'Edit User' : 'Tambah User' ?></h2>
        <form method="post" class="form">
            <input type="hidden" name="id" value="<?= e($editing['id'] ?? 0) ?>">
            <label>Nama</label>
            <input name="name" value="<?= e($editing['name'] ?? '') ?>" required>
            <label>Email/Login</label>
            <input type="email" name="email" value="<?= e($editing['email'] ?? '') ?>" required>
            <label>Password <?= $editing ? '(kosongkan jika tidak diganti)' : '' ?></label>
            <input type="password" name="password" <?= $editing ? '' : 'required' ?>>
            <label>Level Akses</label>
            <select name="role">
                <option value="kasir" <?= (($editing['role'] ?? '') === 'kasir') ? 'selected' : '' ?>>Karyawan/Kasir</option>
                <option value="admin" <?= (($editing['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin/Pemilik</option>
            </select>
            <label>Status</label>
            <select name="status">
                <option value="aktif" <?= (($editing['status'] ?? 'aktif') === 'aktif') ? 'selected' : '' ?>>Aktif</option>
                <option value="nonaktif" <?= (($editing['status'] ?? '') === 'nonaktif') ? 'selected' : '' ?>>Nonaktif</option>
            </select>
            <button class="btn primary" type="submit">Simpan</button>
            <?php if ($editing): ?><a class="btn" href="users.php">Batal</a><?php endif; ?>
        </form>
    </div>
    <div class="card wide-card">
        <h2>Daftar User</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nama</th><th>Email</th><th>Level</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td><?= e($row['name']) ?></td>
                        <td><?= e($row['email']) ?></td>
                        <td><?= e($row['role']) ?></td>
                        <td><span class="badge <?= e($row['status']) ?>"><?= e($row['status']) ?></span></td>
                        <td>
                            <a class="btn small" href="users.php?edit=<?= (int)$row['id'] ?>">Edit</a>
                            <?php if ((int)$row['id'] !== (int)current_user()['id']): ?>
                                <a class="btn small danger" onclick="return confirm('Nonaktifkan user ini?')" href="users.php?delete=<?= (int)$row['id'] ?>">Nonaktif</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
