<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/printer.php';
require_login();

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

$alert = '';
$cart =& $_SESSION['cart'];

function cart_total(array $cart): float
{
    $total = 0;
    foreach ($cart as $item) {
        $total += $item['price'] * $item['qty'];
    }
    return $total;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $product_id = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND status = 'aktif' LIMIT 1");
        $stmt->execute([$product_id]);
        $product = $stmt->fetch();

        if ($product && $product['stock'] >= $qty) {
            if (isset($cart[$product_id])) {
                $newQty = $cart[$product_id]['qty'] + $qty;
                if ($newQty <= (int)$product['stock']) {
                    $cart[$product_id]['qty'] = $newQty;
                } else {
                    $alert = 'Stok tidak cukup untuk menambah produk.';
                }
            } else {
                $cart[$product_id] = [
                    'id' => $product['id'],
                    'name' => $product['name'],
                    'price' => (float)$product['price'],
                    'qty' => $qty,
                    'stock' => (int)$product['stock']
                ];
            }
        } else {
            $alert = 'Produk tidak tersedia atau stok habis.';
        }
    }

    if ($action === 'update') {
        foreach (($_POST['qty'] ?? []) as $id => $qty) {
            $id = (int)$id;
            $qty = (int)$qty;
            if (isset($cart[$id])) {
                if ($qty <= 0) {
                    unset($cart[$id]);
                } else {
                    $cart[$id]['qty'] = min($qty, (int)$cart[$id]['stock']);
                }
            }
        }
    }

    if ($action === 'remove') {
        $id = (int)($_POST['id'] ?? 0);
        unset($cart[$id]);
    }

    if ($action === 'clear') {
        $cart = [];
        $_SESSION['cart'] = [];
    }

    if ($action === 'checkout') {
        if (!$cart) {
            $alert = 'Keranjang masih kosong.';
        } else {
            $subtotal = cart_total($cart);
            $discount = max(0, (float)($_POST['discount'] ?? 0));
            $total = max(0, $subtotal - $discount);
            $paid = (float)($_POST['paid'] ?? 0);
            $payment_method = $_POST['payment_method'] ?? 'Tunai';
            $customer_name = trim($_POST['customer_name'] ?? 'Umum');
            $note = trim($_POST['note'] ?? '');

            if ($paid < $total && $payment_method === 'Tunai') {
                $alert = 'Uang bayar kurang dari total belanja.';
            } else {
                try {
                    $pdo->beginTransaction();
                    foreach ($cart as $item) {
                        $stmt = $pdo->prepare('SELECT stock FROM products WHERE id=? FOR UPDATE');
                        $stmt->execute([(int)$item['id']]);
                        $stock = (int)($stmt->fetch()['stock'] ?? 0);
                        if ($stock < (int)$item['qty']) {
                            throw new Exception('Stok produk ' . $item['name'] . ' tidak cukup.');
                        }
                    }

                    $invoice = 'INV' . date('YmdHis') . rand(10, 99);
                    $change = $payment_method === 'Tunai' ? max(0, $paid - $total) : 0;
                    if ($payment_method !== 'Tunai') {
                        $paid = $total;
                    }

                    $stmt = $pdo->prepare('INSERT INTO transactions (invoice_no, user_id, customer_name, subtotal, discount, total, paid, change_amount, payment_method, note) VALUES (?,?,?,?,?,?,?,?,?,?)');
                    $stmt->execute([
                        $invoice,
                        current_user()['id'],
                        $customer_name,
                        $subtotal,
                        $discount,
                        $total,
                        $paid,
                        $change,
                        $payment_method,
                        $note
                    ]);
                    $transactionId = (int)$pdo->lastInsertId();

                    foreach ($cart as $item) {
                        $itemTotal = $item['price'] * $item['qty'];
                        $stmt = $pdo->prepare('INSERT INTO transaction_items (transaction_id, product_id, product_name, price, qty, total) VALUES (?,?,?,?,?,?)');
                        $stmt->execute([$transactionId, $item['id'], $item['name'], $item['price'], $item['qty'], $itemTotal]);

                        $stmt = $pdo->prepare('UPDATE products SET stock = stock - ? WHERE id = ?');
                        $stmt->execute([$item['qty'], $item['id']]);
                    }

                    $pdo->commit();
                    $_SESSION['cart'] = [];
                    $settings = get_app_settings($pdo);
                    $autoPrint = ($settings['print_auto_after_checkout'] ?? '1') === '1' ? '&auto=1' : '';
                    header('Location: receipt.php?id=' . $transactionId . $autoPrint);
                    exit;
                } catch (Exception $e) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $alert = 'Checkout gagal: ' . $e->getMessage();
                }
            }
        }
    }
}

$keyword = trim($_GET['q'] ?? '');
if ($keyword !== '') {
    $stmt = $pdo->prepare("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.status='aktif' AND (p.name LIKE ? OR c.name LIKE ?) ORDER BY p.name");
    $stmt->execute(['%' . $keyword . '%', '%' . $keyword . '%']);
    $products = $stmt->fetchAll();
} else {
    $products = $pdo->query("SELECT p.*, c.name AS category_name FROM products p LEFT JOIN categories c ON p.category_id=c.id WHERE p.status='aktif' ORDER BY c.name, p.name")->fetchAll();
}

$subtotal = cart_total($cart);
include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div><h1>Kasir Penjualan</h1><p>Pilih produk, masukkan jumlah, lalu checkout.</p></div>
</section>
<?php if ($alert): ?><div class="alert danger"><?= e($alert) ?></div><?php endif; ?>
<div class="pos-grid">
    <div class="card">
        <div class="card-title">
            <h2>Menu Produk</h2>
            <form method="get" class="search-form">
                <input name="q" placeholder="Cari produk/kategori" value="<?= e($keyword) ?>">
                <button class="btn" type="submit">Cari</button>
            </form>
        </div>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div>
                        <strong><?= e($product['name']) ?></strong>
                        <span><?= e($product['category_name'] ?? 'Tanpa kategori') ?></span>
                        <b><?= rupiah($product['price']) ?></b>
                        <small>Stok: <?= (int)$product['stock'] ?></small>
                    </div>
                    <form method="post" class="inline-form">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= (int)$product['id'] ?>">
                        <input type="number" name="qty" value="1" min="1" max="<?= (int)$product['stock'] ?>">
                        <button class="btn primary small" type="submit" <?= (int)$product['stock'] <= 0 ? 'disabled' : '' ?>>Tambah</button>
                    </form>
                </div>
            <?php endforeach; ?>
            <?php if (!$products): ?><p class="empty">Produk tidak ditemukan.</p><?php endif; ?>
        </div>
    </div>

    <div class="card cart-card">
        <h2>Keranjang</h2>
        <form method="post">
            <input type="hidden" name="action" value="update">
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Produk</th><th>Qty</th><th>Total</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($cart as $item): ?>
                        <tr>
                            <td>
                                <strong><?= e($item['name']) ?></strong><br>
                                <small><?= rupiah($item['price']) ?></small>
                            </td>
                            <td><input class="qty-input" type="number" min="0" max="<?= (int)$item['stock'] ?>" name="qty[<?= (int)$item['id'] ?>]" value="<?= (int)$item['qty'] ?>"></td>
                            <td><?= rupiah($item['price'] * $item['qty']) ?></td>
                            <td>
                                <button form="remove-<?= (int)$item['id'] ?>" class="btn small danger" type="submit">×</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$cart): ?><tr><td colspan="4" class="empty">Keranjang kosong.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if ($cart): ?>
                <button class="btn" type="submit">Update Qty</button>
                <button form="clear-cart" class="btn danger" type="submit">Kosongkan</button>
            <?php endif; ?>
        </form>
        <?php foreach ($cart as $item): ?>
            <form method="post" id="remove-<?= (int)$item['id'] ?>" class="hidden">
                <input type="hidden" name="action" value="remove">
                <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
            </form>
        <?php endforeach; ?>
        <form method="post" id="clear-cart" class="hidden"><input type="hidden" name="action" value="clear"></form>

        <hr>
        <form method="post" class="form checkout-form">
            <input type="hidden" name="action" value="checkout">
            <label>Nama Pelanggan</label>
            <input name="customer_name" placeholder="Umum">
            <label>Subtotal</label>
            <input value="<?= rupiah($subtotal) ?>" readonly>
            <label>Diskon</label>
            <input type="number" name="discount" value="0" min="0">
            <label>Metode Pembayaran</label>
            <select name="payment_method">
                <option>Tunai</option>
                <option>QRIS</option>
                <option>Transfer</option>
            </select>
            <label>Uang Bayar / Nominal Diterima</label>
            <input type="number" name="paid" value="<?= (int)$subtotal ?>" min="0">
            <label>Catatan</label>
            <textarea name="note" rows="2" placeholder="Opsional"></textarea>
            <button class="btn primary full-btn" type="submit" <?= !$cart ? 'disabled' : '' ?>>Checkout & Cetak Struk</button>
        </form>
    </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
