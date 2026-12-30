
<?php
require_once __DIR__ . '/lib.php';
require_admin();

$orders = read_json(ORDERS_FILE);
if (!is_array($orders)) $orders = [];

/* PROSES HAPUS TRANSAKSI */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    if (($_POST['action'] ?? '') === 'delete_selected') {
        $selected = $_POST['ids'] ?? [];

        if (!is_array($selected) || count($selected) === 0) {
            redirect('admin_orders.php?error=empty');
        }

        $selected = array_values(array_unique(array_filter(
            $selected,
            fn($id) => is_string($id) && $id !== ''
        )));

        $before = count($orders);

        $orders = array_values(array_filter(
            $orders,
            fn($o) => !in_array($o['id'] ?? '', $selected, true)
        ));

        $deletedCount = $before - count($orders);

        if ($deletedCount > 0) {
            write_json(ORDERS_FILE, $orders);
        }

        redirect('admin_orders.php?deleted=' . $deletedCount);
    }
}

layout_start('Riwayat Transaksi');

echo '
<style>
.order-search {
    width: 100%;
    max-width: 420px;
    padding: 11px 14px;
    border: 1px solid #ddd;
    border-radius: 10px;
    outline: none;
    font-size: 14px;
}
.order-search:focus {
    border-color: #16a34a;
    box-shadow: 0 0 0 2px rgba(22,163,74,.12);
}
#searchResult {
    font-size: 12px;
}
@media(max-width:576px) {
    .order-search { max-width: 100%; }
}
</style>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h2 class="mb-0">Riwayat Transaksi</h2>
    <a class="btn btn-outline-secondary" href="index.php">Dashboard</a>
</div>
';

if (isset($_GET['deleted'])) {
    echo '<div class="alert alert-success">Berhasil menghapus '
        . (int)$_GET['deleted'] . ' transaksi.</div>';
}

if (isset($_GET['error']) && $_GET['error'] === 'empty') {
    echo '<div class="alert alert-warning">Pilih minimal satu transaksi.</div>';
}

echo '
<form method="post" id="deleteForm" onsubmit="return confirmDelete()">

    <input type="hidden" name="csrf" value="' . h(csrf_token()) . '">
    <input type="hidden" name="action" value="delete_selected">

    <div class="card shadow-sm">
        <div class="card-body">

            <div class="mb-3">
                <input type="search"
                    id="orderSearch"
                    class="order-search"
                    placeholder="Cari nama, ID, kasir, tanggal, status..."
                    autocomplete="off">

                <div id="searchResult" class="text-secondary mt-2"></div>
            </div>

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

                <label class="d-flex align-items-center gap-2 mb-0">
                    <input type="checkbox" id="selectAll" class="form-check-input">
                    <span class="fw-semibold">Pilih semua</span>
                </label>

                <button type="submit" class="btn btn-danger"
                    id="deleteButton" disabled>
                    Hapus terpilih (<span id="selectedCount">0</span>)
                </button>

            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle" id="orderTable">
                    <thead>
                        <tr>
                            <th width="40">Pilih</th>
                            <th width="50">No.</th>
                            <th>Nomor Transaksi</th>
                            <th>Nama Pembeli</th>
                            <th>Waktu</th>
                            <th>Kasir</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Struk</th>
                        </tr>
                    </thead>
                    <tbody>
';

if (empty($orders)) {
    echo '
    <tr>
        <td colspan="9" class="text-center text-secondary py-4">
            Belum ada transaksi.
        </td>
    </tr>';
} else {
    $no = 1;

    foreach (array_reverse($orders) as $o) {
        $orderId = $o['id'] ?? '';
        $created = strtotime($o['created_at'] ?? 'now') ?: time();
        $status = $o['status'] ?? '-';
        $statusClass = $status === 'paid' ? 'success' : 'warning';

        $buyer = $o['buyer_name'] ?? 'Belum diisi';
        $cashier = $o['cashier'] ?? '-';
        $date = date('d/m/Y H:i', $created);

        $searchData = strtolower(implode(' ', [
            $orderId,
            $buyer,
            $cashier,
            $date,
            $status,
            date('Y-m-d', $created),
            date('d-m-Y', $created),
            date('d/m/Y', $created)
        ]));

        echo '
        <tr class="order-row" data-search="' . h($searchData) . '">

            <td>
                <input type="checkbox"
                    class="form-check-input orderCheck"
                    name="ids[]"
                    value="' . h($orderId) . '">
            </td>

            <td class="text-secondary">' . $no++ . '</td>

            <td class="small">' . h($orderId) . '</td>

            <td class="fw-semibold">' . h($buyer) . '</td>

            <td class="small">' . h($date) . '</td>

            <td>' . h($cashier) . '</td>

            <td class="fw-semibold">
                ' . rupiah((int)($o['total'] ?? 0)) . '
            </td>

            <td>
                <span class="badge text-bg-' . $statusClass . '">
                    ' . h(strtoupper($status)) . '
                </span>
            </td>

            <td>
                <a class="btn btn-sm btn-outline-primary"
                    href="receipt.php?id=' . rawurlencode($orderId) . '">
                    Struk
                </a>
            </td>

        </tr>';
    }
}

echo '
                    </tbody>
                </table>

                <div id="noResults" class="text-center text-secondary py-4"
                    style="display:none">
                    Transaksi tidak ditemukan.
                </div>
            </div>

            <div class="small text-secondary">
                Penghapusan transaksi bersifat permanen.
            </div>

        </div>
    </div>
</form>

<script>
const searchInput = document.getElementById("orderSearch");
const rows = [...document.querySelectorAll(".order-row")];
const noResults = document.getElementById("noResults");
const searchResult = document.getElementById("searchResult");

const selectAll = document.getElementById("selectAll");
const deleteButton = document.getElementById("deleteButton");
const selectedCount = document.getElementById("selectedCount");

function visibleChecks() {
    return rows
        .filter(row => row.style.display !== "none")
        .map(row => row.querySelector(".orderCheck"));
}

function updateSelection() {
    const visible = visibleChecks();
    const selected = document.querySelectorAll(".orderCheck:checked").length;
    const selectedVisible = visible.filter(check => check.checked).length;

    selectedCount.textContent = selected;
    deleteButton.disabled = selected === 0;

    selectAll.checked =
        visible.length > 0 && selectedVisible === visible.length;

    selectAll.indeterminate =
        selectedVisible > 0 && selectedVisible < visible.length;
}

function filterOrders() {
    const keyword = searchInput.value.toLowerCase().trim();
    let shown = 0;

    rows.forEach(row => {
        const match = row.dataset.search.includes(keyword);

        row.style.display = match ? "" : "none";
        if (match) shown++;
    });

    noResults.style.display = shown === 0 ? "block" : "none";

    searchResult.textContent = keyword
        ? shown + " transaksi ditemukan"
        : rows.length + " transaksi";

    updateSelection();
}

searchInput.addEventListener("input", filterOrders);

selectAll.addEventListener("change", function() {
    visibleChecks().forEach(check => {
        check.checked = this.checked;
    });

    updateSelection();
});

document.querySelectorAll(".orderCheck").forEach(check => {
    check.addEventListener("change", updateSelection);
});

function confirmDelete() {
    const selected = document.querySelectorAll(".orderCheck:checked").length;

    if (selected === 0) {
        alert("Pilih minimal satu transaksi.");
        return false;
    }

    return confirm(
        "Anda akan menghapus " + selected +
        " transaksi secara permanen. Lanjutkan?"
    );
}

filterOrders();
</script>
';

layout_end();
