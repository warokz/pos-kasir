<?php
require_once __DIR__ . '/config/printer.php';
require_role(['admin']);

$settings = get_app_settings($pdo);
$alert = '';
$alertType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values = [
        'store_name' => trim($_POST['store_name'] ?? 'WARKOP KITA'),
        'store_address' => trim($_POST['store_address'] ?? ''),
        'store_phone' => trim($_POST['store_phone'] ?? ''),
        'receipt_footer' => trim($_POST['receipt_footer'] ?? 'Terima kasih sudah berbelanja.'),
        'printer_mode' => in_array(($_POST['printer_mode'] ?? 'browser'), ['browser', 'network'], true) ? $_POST['printer_mode'] : 'browser',
        'printer_paper_width' => in_array(($_POST['printer_paper_width'] ?? '58'), ['58', '80'], true) ? $_POST['printer_paper_width'] : '58',
        'printer_ip' => trim($_POST['printer_ip'] ?? ''),
        'printer_port' => (string)max(1, min(65535, (int)($_POST['printer_port'] ?? 9100))),
        'print_auto_after_checkout' => isset($_POST['print_auto_after_checkout']) ? '1' : '0',
    ];

    try {
        save_app_settings($pdo, $values);
        $settings = get_app_settings($pdo);
        $alert = 'Pengaturan printer berhasil disimpan.';
    } catch (Throwable $e) {
        $alertType = 'danger';
        $alert = 'Gagal menyimpan pengaturan: ' . $e->getMessage();
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="page-head">
    <div>
        <h1>Pengaturan Printer</h1>
        <p>Atur cetak struk thermal untuk printer Bluetooth atau printer jaringan nirkabel.</p>
    </div>
</section>

<?php if ($alert): ?><div class="alert <?= e($alertType) ?>"><?= e($alert) ?></div><?php endif; ?>

<div class="grid two">
    <div class="card">
        <h2>Identitas Struk</h2>
        <form method="post" class="form" id="printer-form">
            <label>Nama Warkop</label>
            <input name="store_name" value="<?= e($settings['store_name']) ?>" required>

            <label>Alamat</label>
            <textarea name="store_address" rows="3"><?= e($settings['store_address']) ?></textarea>

            <label>No. Telepon/WA</label>
            <input name="store_phone" value="<?= e($settings['store_phone']) ?>">

            <label>Kalimat Footer Struk</label>
            <input name="receipt_footer" value="<?= e($settings['receipt_footer']) ?>">

            <hr>
            <h2>Metode Cetak</h2>

            <label>Mode Printer</label>
            <select name="printer_mode" id="printer-mode">
                <option value="browser" <?= $settings['printer_mode'] === 'browser' ? 'selected' : '' ?>>Bluetooth/USB/WiFi via dialog cetak browser</option>
                <option value="network" <?= $settings['printer_mode'] === 'network' ? 'selected' : '' ?>>Printer jaringan nirkabel ESC-POS via IP</option>
            </select>

            <label>Lebar Kertas Thermal</label>
            <select name="printer_paper_width">
                <option value="58" <?= $settings['printer_paper_width'] === '58' ? 'selected' : '' ?>>58 mm</option>
                <option value="80" <?= $settings['printer_paper_width'] === '80' ? 'selected' : '' ?>>80 mm</option>
            </select>

            <div class="network-fields">
                <label>IP Printer Jaringan</label>
                <input name="printer_ip" placeholder="Contoh: 192.168.1.100" value="<?= e($settings['printer_ip']) ?>">

                <label>Port Printer</label>
                <input type="number" name="printer_port" value="<?= e($settings['printer_port']) ?>" min="1" max="65535">
                <small class="hint">Umumnya printer thermal LAN/WiFi memakai port 9100.</small>
            </div>

            <label class="check-row">
                <input type="checkbox" name="print_auto_after_checkout" value="1" <?= $settings['print_auto_after_checkout'] === '1' ? 'checked' : '' ?>>
                Cetak otomatis setelah checkout
            </label>

            <button class="btn primary" type="submit">Simpan Pengaturan</button>
        </form>
    </div>

    <div class="card">
        <h2>Cara Pakai Printer</h2>
        <div class="note-box">
            <strong>Mode Bluetooth/USB/WiFi via browser</strong>
            <p>Gunakan mode ini untuk printer Bluetooth yang sudah dipasangkan ke HP/Windows. Saat struk dibuka, pilih printer dari dialog cetak browser.</p>
        </div>
        <div class="note-box">
            <strong>Mode Printer Jaringan IP</strong>
            <p>Gunakan mode ini untuk printer thermal WiFi/LAN ESC-POS yang punya IP sendiri. Komputer/server aplikasi harus berada di jaringan yang sama dengan printer.</p>
        </div>
        <div class="note-box warning">
            <strong>Catatan hosting/cPanel</strong>
            <p>Jika aplikasi di-upload ke hosting online, server biasanya tidak satu WiFi dengan printer warkop. Untuk cetak langsung LAN/IP, jalankan aplikasi di komputer lokal/XAMPP atau gunakan print bridge lokal.</p>
        </div>
        <button class="btn" type="button" id="test-network-printer">Test Printer Jaringan</button>
        <p class="hint" id="test-printer-result"></p>
    </div>
</div>

<script>
(function () {
    const mode = document.getElementById('printer-mode');
    const networkFields = document.querySelector('.network-fields');
    const result = document.getElementById('test-printer-result');
    const testBtn = document.getElementById('test-network-printer');

    function toggleNetworkFields() {
        if (!mode || !networkFields) return;
        networkFields.style.display = mode.value === 'network' ? 'grid' : 'none';
    }
    toggleNetworkFields();
    if (mode) mode.addEventListener('change', toggleNetworkFields);

    if (testBtn) {
        testBtn.addEventListener('click', function () {
            result.textContent = 'Mengirim test print...';
            fetch('test_printer.php', { method: 'POST' })
                .then(response => response.json())
                .then(data => { result.textContent = data.message || 'Selesai.'; })
                .catch(() => { result.textContent = 'Gagal melakukan test print.'; });
        });
    }
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
