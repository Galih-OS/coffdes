
<?php
require_once __DIR__ . '/lib.php';
require_login();

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method tidak diizinkan']);
    exit;
}

/* VALIDASI CSRF */
$token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';

if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
    http_response_code(419);
    echo json_encode(['error' => 'Token sesi tidak valid']);
    exit;
}

/* AMBIL DATA */
$body = json_decode(file_get_contents('php://input'), true);

if (!is_array($body)) {
    http_response_code(400);
    echo json_encode(['error' => 'Data pesanan tidak valid']);
    exit;
}

$buyerName = trim($body['buyer_name'] ?? '');
$items = $body['items'] ?? [];

/* VALIDASI NAMA */
if ($buyerName === '') {
    http_response_code(422);
    echo json_encode(['error' => 'Nama pembeli wajib diisi']);
    exit;
}

if (strlen($buyerName) > 180) {
    http_response_code(422);
    echo json_encode(['error' => 'Nama pembeli maksimal 60 karakter']);
    exit;
}

/* VALIDASI KERANJANG */
if (!is_array($items) || !count($items)) {
    http_response_code(422);
    echo json_encode(['error' => 'Keranjang kosong']);
    exit;
}

/* HITUNG ULANG BERDASARKAN MENU SERVER */
$catalog = read_json(MENU_FILE);
$lines = [];
$total = 0;

foreach ($items as $it) {
    $menuId = $it['id'] ?? '';
    $qty = max(1, min(99, (int)($it['qty'] ?? 1)));

    $found = null;

    foreach ($catalog as $m) {
        if (
            ($m['id'] ?? '') === $menuId &&
            !empty($m['active'])
        ) {
            $found = $m;
            break;
        }
    }

    if (!$found) {
        http_response_code(422);
        echo json_encode([
            'error' => 'Menu tidak tersedia: ' . $menuId
        ]);
        exit;
    }

    $subtotal = (int)$found['price'] * $qty;
    $total += $subtotal;

    $lines[] = [
        'menu_id' => $menuId,
        'name' => $found['name'],
        'price' => (int)$found['price'],
        'qty' => $qty,
        'subtotal' => $subtotal
    ];
}

/* SIMPAN TRANSAKSI */
$id = new_id('CD');
$orders = read_json(ORDERS_FILE);

$order = [
    'id' => $id,
    'created_at' => date(DATE_ATOM),
    'buyer_name' => $buyerName,
    'cashier' => current_user()['username'],
    'items' => $lines,
    'total' => $total,
    'status' => 'awaiting_payment',
    'payment' => [
        'method' => 'QRIS',
        'provider' => 'bank',
        'status' => 'not_created',
        'reference' => null,
        'qr_payload' => null
    ]
];

$orders[] = $order;

write_json(ORDERS_FILE, $orders);

echo json_encode([
    'id' => $id,
    'buyer_name' => $buyerName
]);
