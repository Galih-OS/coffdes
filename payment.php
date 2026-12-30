
<?php
require_once __DIR__ . '/lib.php';
require_login();

$id = $_GET['id'] ?? '';
$orders = read_json(ORDERS_FILE);
$order = null;

foreach ($orders as $candidate) {
    if (($candidate['id'] ?? '') === $id) {
        $order = $candidate;
        break;
    }
}

if (!$order) {
    http_response_code(404);
    exit('Transaksi tidak ditemukan.');
}

layout_start('Pembayaran QRIS');

echo '
<div class="row justify-content-center">
    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-body p-3 p-md-4 text-center">

                <h3 class="mb-1">Pembayaran CoffDes</h3>

                <div class="text-secondary small">
                    ' . h($order['id']) . '
                </div>

                <div class="mt-3 mb-2">
                    <div class="small text-secondary">NAMA PEMBELI</div>
                    <div class="fs-4 fw-bold text-primary">
                        ' . h($order['buyer_name'] ?? 'Belum diisi') . '
                    </div>
                </div>

                <div class="display-6 fw-bold text-success my-3">
                    ' . rupiah((int)$order['total']) . '
                </div>
';

if (($order['status'] ?? '') === 'paid') {

    echo '
        <div class="alert alert-success">
            Pembayaran sudah dikonfirmasi. Pesanan dapat diproses.
        </div>

        <a class="btn btn-success w-100"
            href="receipt.php?id=' . rawurlencode($order['id']) . '">
            Cetak struk 58 mm
        </a>
    ';

} else {

    echo '
        <span class="badge text-bg-warning mb-3">
            Menunggu pembayaran
        </span>

        <p class="fw-semibold mb-2">Scan QRIS CoffDes</p>

        <img
            src="assets/qris-coffdes.webp"
            class="img-fluid qris-image"
            alt="QRIS merchant CoffDes"
        >

        <div class="alert alert-info text-start mt-3">
            <b>Petunjuk pembayaran</b>
            <ol class="mb-0 mt-2">
                <li>Pembeli scan QRIS di atas dengan aplikasi bank/dompet digital.</li>
                <li>Bayar tepat sebesar <b>' . rupiah((int)$order['total']) . '</b>.</li>
                <li>Selesaikan pembayaran pada aplikasi pembayaran.</li>
                <li>Kasir memeriksa dana masuk dan nominal pada aplikasi merchant/bank.</li>
            </ol>
        </div>

        <div class="alert alert-warning small text-start">
            QRIS ini adalah QRIS statis. Nominal tidak tertanam otomatis di barcode.
            POS tidak menerima notifikasi pembayaran otomatis, jadi jangan konfirmasi
            hanya berdasarkan screenshot pembeli.
        </div>

        <form method="post" action="confirm_payment.php"
            onsubmit="return confirm(\'Pastikan dana benar-benar masuk dan nominal sesuai pada aplikasi merchant/bank. Konfirmasi sekarang?\')">

            <input type="hidden" name="csrf" value="' . h(csrf_token()) . '">
            <input type="hidden" name="id" value="' . h($order['id']) . '">

            <button class="btn btn-success btn-lg w-100">
                Dana sudah masuk — konfirmasi pembayaran
            </button>
        </form>

        <a class="btn btn-outline-secondary w-100 mt-2"
            href="cashier.php">
            Kembali ke kasir
        </a>
    ';
}

echo '
            </div>
        </div>
    </div>
</div>
';

layout_end();
