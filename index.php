
<?php
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/lib.php';

$u = require_login();

/*
|--------------------------------------------------------------------------
| PENGATURAN DASHBOARD
|--------------------------------------------------------------------------
*/

$orders = read_json(ORDERS_FILE);

if (!is_array($orders)) {
    $orders = [];
}

$today = new DateTimeImmutable('today');
$todayKey = $today->format('Y-m-d');

$period = $_GET['period'] ?? 'week';
$allowedPeriods = ['week', 'month', 'year'];

if (!in_array($period, $allowedPeriods, true)) {
    $period = 'week';
}

function coffdes_money($amount)
{
    return 'Rp' . number_format((float)$amount, 0, ',', '.');
}

function coffdes_number($number)
{
    return number_format((int)$number, 0, ',', '.');
}

/*
|--------------------------------------------------------------------------
| INISIALISASI DATA
|--------------------------------------------------------------------------
*/

$todayRevenue = 0;
$todayTransactions = 0;
$todayProducts = 0;

$paidCount = 0;
$pendingCount = 0;

$periodRevenue = 0;
$periodTransactions = 0;
$periodProducts = 0;

$chart = [];

/*
|--------------------------------------------------------------------------
| PERIODE GRAFIK
|--------------------------------------------------------------------------
*/

if ($period === 'week') {
    $start = $today->modify('monday this week');

    for ($i = 0; $i < 7; $i++) {
        $date = $start->modify("+{$i} days");
        $key = $date->format('Y-m-d');

        $chart[$key] = [
            'label' => $date->format('D'),
            'value' => 0
        ];
    }

    $periodTitle = 'Minggu Ini';
    $periodRange = $start->format('d/m') . ' – ' .
        $start->modify('+6 days')->format('d/m/Y');

} elseif ($period === 'month') {
    $start = $today->modify('first day of this month');
    $days = (int)$today->format('t');

    // Grafik bulanan dikelompokkan menjadi 5 pekan.
    for ($i = 1; $i <= 5; $i++) {
        $chart['week_' . $i] = [
            'label' => 'Pekan ' . $i,
            'value' => 0
        ];
    }

    $periodTitle = 'Bulan Ini';
    $periodRange = $today->format('F Y');

} else {
    $start = $today->setDate(
        (int)$today->format('Y'),
        1,
        1
    );

    for ($i = 1; $i <= 12; $i++) {
        $date = $start->setDate(
            (int)$today->format('Y'),
            $i,
            1
        );

        $key = $date->format('Y-m');

        $chart[$key] = [
            'label' => $date->format('M'),
            'value' => 0
        ];
    }

    $periodTitle = 'Tahun Ini';
    $periodRange = $today->format('Y');
}

/*
|--------------------------------------------------------------------------
| BACA TRANSAKSI SEKALI
|--------------------------------------------------------------------------
*/

foreach ($orders as $order) {

    if (!is_array($order)) {
        continue;
    }

    $status = $order['status'] ?? '';

    // Pesanan menunggu pembayaran.
    if ($status === 'awaiting_payment') {
        $pendingCount++;
    }

    // Hanya transaksi lunas yang masuk omzet.
    if ($status !== 'paid') {
        continue;
    }

    $paidCount++;

    $rawDate = $order['created_at'] ?? '';

    if (!is_string($rawDate) || $rawDate === '') {
        continue;
    }

    try {
        $orderDate = new DateTimeImmutable($rawDate);
    } catch (Throwable $e) {
        continue;
    }

    $dateKey = $orderDate->format('Y-m-d');
    $monthKey = $orderDate->format('Y-m');

    $total = max(0, (int)($order['total'] ?? 0));

    $qtyTotal = 0;

    foreach (($order['items'] ?? []) as $item) {
        if (!is_array($item)) {
            continue;
        }

        $qtyTotal += max(0, (int)($item['qty'] ?? 0));
    }

    /*
    |----------------------------------------------------------------------
    | REKAP HARI INI
    |----------------------------------------------------------------------
    */

    if ($dateKey === $todayKey) {
        $todayRevenue += $total;
        $todayTransactions++;
        $todayProducts += $qtyTotal;
    }

    /*
    |----------------------------------------------------------------------
    | REKAP MINGGUAN
    |----------------------------------------------------------------------
    */

    if ($period === 'week') {
        $periodStart = $today->modify('monday this week');
        $periodEnd = $periodStart->modify('+7 days');

        if ($orderDate >= $periodStart && $orderDate < $periodEnd) {
            $periodRevenue += $total;
            $periodTransactions++;
            $periodProducts += $qtyTotal;

            if (isset($chart[$dateKey])) {
                $chart[$dateKey]['value'] += $total;
            }
        }
    }

    /*
    |----------------------------------------------------------------------
    | REKAP BULANAN
    |----------------------------------------------------------------------
    */

    if ($period === 'month') {
        $monthStart = $today->modify('first day of this month');
        $monthEnd = $monthStart->modify('+1 month');

        if ($orderDate >= $monthStart && $orderDate < $monthEnd) {
            $periodRevenue += $total;
            $periodTransactions++;
            $periodProducts += $qtyTotal;

            $weekNumber = (int)ceil(
                (int)$orderDate->format('j') / 7
            );

            $chart['week_' . $weekNumber]['value'] += $total;
        }
    }

    /*
    |----------------------------------------------------------------------
    | REKAP TAHUNAN
    |----------------------------------------------------------------------
    */

    if ($period === 'year') {
        if ($orderDate->format('Y') === $today->format('Y')) {
            $periodRevenue += $total;
            $periodTransactions++;
            $periodProducts += $qtyTotal;

            if (isset($chart[$monthKey])) {
                $chart[$monthKey]['value'] += $total;
            }
        }
    }
}

/*
|--------------------------------------------------------------------------
| GRAFIK
|--------------------------------------------------------------------------
*/

$maxChartValue = 0;

foreach ($chart as $item) {
    $maxChartValue = max(
        $maxChartValue,
        (int)$item['value']
    );
}

layout_start('Dashboard');
?>

<style>
/* Dashboard CoffDes - Responsive */

.coff-dashboard {
    width: 100%;
    max-width: 1100px;
    margin: 0 auto;
    display: flex;
    flex-direction: column;
    gap: 18px;
    box-sizing: border-box;
}

.coff-dashboard * {
    box-sizing: border-box;
}

.coff-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.coff-heading h2 {
    margin: 0;
    font-size: 22px;
}

.coff-muted {
    color: #858585;
    font-size: 12px;
    margin-top: 4px;
}

/* Omzet utama */

.coff-main {
    background: #edf5ef;
    border: 1px solid #dcebe0;
    border-radius: 15px;
    padding: 20px;
    color: #17452f;
}

.coff-main-label {
    font-size: 13px;
    color: #557460;
}

.coff-main-value {
    font-size: clamp(25px, 5vw, 34px);
    font-weight: 800;
    letter-spacing: -1px;
    margin: 7px 0;
    overflow-wrap: anywhere;
}

.coff-main-info {
    font-size: 12px;
    color: #557460;
}

/* Statistik kecil */

.coff-stats {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
}

.coff-stat {
    background: var(--surface, #fff);
    border: 1px solid var(--border, #e8e8e8);
    border-radius: 12px;
    padding: 14px;
    min-width: 0;
}

.coff-stat-label {
    color: var(--text-secondary, #888);
    font-size: 12px;
}

.coff-stat-value {
    font-size: 19px;
    font-weight: 750;
    margin-top: 7px;
    overflow-wrap: anywhere;
}

/* Grafik */

.coff-panel {
    background: var(--surface, #fff);
    border: 1px solid var(--border, #e8e8e8);
    border-radius: 14px;
    padding: 17px;
    min-width: 0;
}

.coff-panel-title {
    font-size: 16px;
    font-weight: 750;
    margin: 0;
}

.coff-panel-sub {
    font-size: 12px;
    color: var(--text-secondary, #888);
    margin-top: 4px;
}

.coff-periods {
    display: flex;
    gap: 7px;
    margin: 15px 0 18px;
    flex-wrap: wrap;
}

.coff-periods a {
    text-decoration: none;
    border: 1px solid var(--border, #ddd);
    border-radius: 8px;
    padding: 8px 15px;
    font-size: 12px;
    color: var(--text, #444);
}

.coff-periods a.active {
    background: #1d6845;
    color: #fff;
    border-color: #1d6845;
}

.coff-chart {
    display: flex;
    flex-direction: column;
    gap: 13px;
}

.coff-chart-row {
    display: grid;
    grid-template-columns: 55px minmax(0, 1fr) auto;
    gap: 10px;
    align-items: center;
}

.coff-chart-label {
    font-size: 12px;
    color: var(--text-secondary, #888);
}

.coff-chart-track {
    width: 100%;
    height: 11px;
    background: var(--surface-tertiary, #eee);
    border-radius: 20px;
    overflow: hidden;
}

.coff-chart-bar {
    height: 100%;
    background: #39845a;
    border-radius: 20px;
    min-width: 0;
}

.coff-chart-value {
    font-size: 11px;
    font-weight: 650;
    white-space: nowrap;
}

/* Status */

.coff-status {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 14px;
}

.coff-status-item {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    color: var(--text-secondary, #777);
}

.coff-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
}

.coff-dot-paid {
    background: #39845a;
}

.coff-dot-pending {
    background: #e3a33b;
}

/* Menu navigasi */

.coff-menu {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 10px;
}

.coff-menu a {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 13px 8px;
    text-decoration: none;
    color: var(--text, #333);
    background: var(--surface, #fff);
    border: 1px solid var(--border, #e8e8e8);
    border-radius: 11px;
    font-size: 13px;
    font-weight: 650;
}

.coff-menu a:hover {
    border-color: #39845a;
    color: #39845a;
}

/* Responsif */

@media (max-width: 600px) {
    .coff-dashboard {
        gap: 13px;
    }

    .coff-heading h2 {
        font-size: 19px;
    }

    .coff-main {
        padding: 17px;
    }

    .coff-stats {
        gap: 7px;
    }

    .coff-stat {
        padding: 11px;
    }

    .coff-stat-value {
        font-size: 16px;
    }

    .coff-panel {
        padding: 14px;
    }

    .coff-chart-row {
        grid-template-columns: 45px minmax(0, 1fr) auto;
        gap: 7px;
    }

    .coff-chart-value {
        font-size: 10px;
    }

    .coff-menu a {
        font-size: 12px;
        padding: 12px 5px;
    }
}

@media (max-width: 360px) {
    .coff-stats {
        grid-template-columns: 1fr 1fr;
    }

    .coff-chart-row {
        grid-template-columns: 40px minmax(0, 1fr);
    }

    .coff-chart-value {
        display: none;
    }
}
</style>

<div class="coff-dashboard">

    <div class="coff-heading">
        <div>
            <h2>☕ CoffDes</h2>
            <div class="coff-muted">Ringkasan penjualan</div>
        </div>

        <div class="coff-muted">
            <?= htmlspecialchars(
                $today->format('d/m/Y'),
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </div>
    </div>

    <!-- NAVIGASI -->

    <nav class="coff-menu">
        <a href="cashier.php">
            ☕ Kasir / Penjualan
        </a>

        <a href="admin_orders.php">
            🧾 Pesanan / Riwayat
        </a>

        <?php if (($u['role'] ?? '') === 'admin'): ?>
            <a href="admin_menu.php">
                📋 Menu
            </a>
        <?php endif; ?>

    </nav>

    <!-- STATUS PESANAN -->

    <section class="coff-panel">

        <h3 class="coff-panel-title">Status Pembayaran</h3>

        <div class="coff-status">

            <div class="coff-status-item">
                <span class="coff-dot coff-dot-paid"></span>
                Lunas hari ini:
                <strong><?= coffdes_number($todayTransactions) ?></strong>
            </div>

            <div class="coff-status-item">
                <span class="coff-dot coff-dot-pending"></span>
                Menunggu:
                <strong><?= coffdes_number($pendingCount) ?></strong>
            </div>

        </div>

    </section>    

    <!-- GRAFIK PENJUALAN -->

    <section class="coff-panel">

        <h3 class="coff-panel-title">Grafik Penjualan</h3>

        <div class="coff-panel-sub">
            <?= htmlspecialchars($periodRange, ENT_QUOTES, 'UTF-8') ?>
        </div>

        <nav class="coff-periods" aria-label="Periode laporan">

            <a href="?period=week"
               class="<?= $period === 'week' ? 'active' : '' ?>">
                Minggu
            </a>

            <a href="?period=month"
               class="<?= $period === 'month' ? 'active' : '' ?>">
                Bulan
            </a>

            <a href="?period=year"
               class="<?= $period === 'year' ? 'active' : '' ?>">
                Tahun
            </a>

        </nav>

        <div style="font-size:23px;font-weight:800;margin-bottom:17px;overflow-wrap:anywhere;">
            <?= coffdes_money($periodRevenue) ?>
        </div>

        <div class="coff-chart">

            <?php foreach ($chart as $item): ?>

                <?php
                    $value = (int)$item['value'];

                    $width = $maxChartValue > 0
                        ? ($value / $maxChartValue) * 100
                        : 0;
                ?>

                <div class="coff-chart-row">

                    <div class="coff-chart-label">
                        <?= htmlspecialchars(
                            $item['label'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </div>

                    <div class="coff-chart-track">
                        <div
                            class="coff-chart-bar"
                            style="width:<?= number_format($width, 2, '.', '') ?>%"
                        ></div>
                    </div>

                    <div class="coff-chart-value">
                        <?= $value > 0
                            ? coffdes_money($value)
                            : '–' ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

        <div class="coff-muted" style="margin-top:17px;">
            <?= coffdes_number($periodTransactions) ?> transaksi
            ·
            <?= coffdes_number($periodProducts) ?> produk terjual
        </div>

    </section>

    <div class="coff-muted" style="text-align:center;">
        CoffDes · Penjualan dihitung dari transaksi yang sudah lunas.
    </div>

</div>

<?php layout_end(); ?>
