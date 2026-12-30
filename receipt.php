
<?php
require_once __DIR__ . '/lib.php';
require_login();

/* FORMAT RUPIAH */
if (!function_exists('rupiah')) {
    function rupiah($nominal) {
        return 'Rp' . number_format(
            (float)$nominal, 0, ',', '.'
        );
    }
}

/* AMBIL TRANSAKSI */
$id = $_GET['id'] ?? '';
$order = null;

foreach (read_json(ORDERS_FILE) as $o) {
    if (($o['id'] ?? '') === $id) {
        $order = $o;
        break;
    }
}

if (!$order) {
    http_response_code(404);
    exit('Struk tidak ditemukan.');
}

/* LOKASI QRIS */
$qrisFile = __DIR__ . '/assets/qris-coffdes.webp';

$baseUrl = rtrim(
    dirname($_SERVER['SCRIPT_NAME']),
    '/\\'
);

$qrisUrl = $baseUrl . '/assets/qris-coffdes.webp';

/* TAMPILAN STRUK */
layout_start('Struk');

echo '<div class="receipt mx-auto">';

/* HEADER */
echo '
<div class="text-center">
    <h3 class="fw-bold mb-0">CoffDes</h3>
    <div class="mt-2">REVIEW PEMBELIAN</div>
</div>
<hr>
';

/* INFORMASI TRANSAKSI */
echo '
<div class="small">
    No: ' . h($order['id']) . '<br>

    Nama Pembeli:<br>
    <strong style="font-size:14px;">'
        . h($order['buyer_name'] ?? 'Belum diisi') .
    '</strong><br>

    ' . h(date(
        'd/m/Y H:i',
        strtotime($order['created_at'] ?? 'now')
    )) . '<br>

    Kasir: ' . h($order['cashier'] ?? '-') . '
</div>
<hr>
';

/* DETAIL PESANAN */
foreach ($order['items'] as $it) {
    echo '
    <div class="d-flex justify-content-between small mb-2">
        <span>
            ' . h($it['name']) . ' × ' . (int)$it['qty'] . '<br>
            ' . rupiah($it['price']) . '
        </span>

        <b>' . rupiah($it['subtotal']) . '</b>
    </div>
    ';
}

/* TOTAL */
echo '
<hr>
<div class="d-flex justify-content-between fw-bold">
    <span>TOTAL</span>
    <span>' . rupiah($order['total']) . '</span>
</div>
';

/* QRIS PEMBAYARAN */
echo '<hr>';

echo '
<div class="text-center mt-3">
';
echo '
<h6>COFFDES BY FIDA</h6>
';
if (is_file($qrisFile)) {
    echo '
    <img
        src="' . h($qrisUrl) . '?v=1"
        alt="QRIS CoffDes by Fida"
        class="qris-receipt"
    >
    ';
} else {
    echo '
    <p class="small text-danger">
        Gambar QRIS tidak ditemukan.
        Periksa folder assets.
    </p>
    ';
}

echo '
</div>
';

/* UCAPAN PENUTUP */
echo '
<hr>
<div class="text-center small mt-3">
    Terima kasih telah menikmati racikan CoffDes.
</div>
';

/* TOMBOL */
echo '
<button
    class="btn btn-success w-100 mt-3 no-print"
    onclick="window.print()">
    Cetak Struk 58 mm
</button>

<a
    href="cashier.php"
    class="btn btn-outline-secondary w-100 mt-2 no-print">
    Kembali
</a>

</div>
';

layout_end();
