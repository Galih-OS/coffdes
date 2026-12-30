
<?php
require_once __DIR__ . '/lib.php';
require_admin();

$menus = read_json(MENU_FILE);
if (!is_array($menus)) $menus = [];

$msg = '';

/* SIMPAN / EDIT / HAPUS MENU */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = trim($_POST['id'] ?? '');
        $name = trim($_POST['name'] ?? '');
        $cat = trim($_POST['category'] ?? 'Minuman');
        $price = money_int($_POST['price'] ?? 0);

        if ($name !== '' && $price > 0) {
            $found = false;

            foreach ($menus as &$m) {
                if (($m['id'] ?? '') === $id && $id !== '') {
                    $m['name'] = $name;
                    $m['category'] = $cat;
                    $m['price'] = $price;
                    $m['active'] = isset($_POST['active']);
                    $found = true;
                    break;
                }
            }
            unset($m);

            if (!$found) {
                $menus[] = [
                    'id' => new_id('M'),
                    'name' => $name,
                    'category' => $cat,
                    'price' => $price,
                    'active' => isset($_POST['active'])
                ];
            }

            write_json(MENU_FILE, $menus);
            redirect('admin_menu.php?saved=1');
        } else {
            $msg = 'Nama menu dan harga wajib diisi.';
        }
    }

    if ($action === 'delete') {
        $deleteId = $_POST['id'] ?? '';

        $menus = array_values(array_filter(
            $menus,
            fn($m) => ($m['id'] ?? '') !== $deleteId
        ));

        write_json(MENU_FILE, $menus);
        redirect('admin_menu.php?deleted=1');
    }
}

/* MENU YANG SEDANG DIEDIT */
$edit = null;

foreach ($menus as $m) {
    if (($m['id'] ?? '') === ($_GET['edit'] ?? '')) {
        $edit = $m;
        break;
    }
}

layout_start('Kelola Menu');

echo '
<style>
.menu-search {
    width:100%;
    max-width:400px;
    padding:11px 14px;
    border:1px solid #ddd;
    border-radius:10px;
    outline:none;
    font-size:14px;
}
.menu-search:focus {
    border-color:#16a34a;
    box-shadow:0 0 0 2px rgba(22,163,74,.12);
}
.menu-form .form-control,
.menu-form .form-select {
    min-height:43px;
}
.menu-action {
    white-space:nowrap;
}
@media(max-width:576px) {
    .menu-search { max-width:100%; }
}
</style>

<div class="d-flex justify-content-between align-items-center gap-2 mb-3">
    <h2 class="mb-0">Kelola Menu</h2>
    <a href="index.php" class="btn btn-outline-secondary">Dashboard</a>
</div>
';

if (isset($_GET['saved'])) {
    echo '<div class="alert alert-success py-2">Menu berhasil disimpan.</div>';
}

if (isset($_GET['deleted'])) {
    echo '<div class="alert alert-success py-2">Menu berhasil dihapus.</div>';
}

if ($msg) {
    echo '<div class="alert alert-danger py-2">' . h($msg) . '</div>';
}

/* FORM MENU */
echo '
<div class="card shadow-sm mb-4">
    <div class="card-body">

        <h5 class="mb-3">' . ($edit ? 'Edit Menu' : 'Tambah Menu Baru') . '</h5>

        <form method="post" class="row g-2 menu-form">

            <input type="hidden" name="csrf" value="' . h(csrf_token()) . '">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="id" value="' . h($edit['id'] ?? '') . '">

            <div class="col-md-5">
                <input class="form-control"
                    name="name"
                    placeholder="Nama minuman / makanan"
                    value="' . h($edit['name'] ?? '') . '"
                    required>
            </div>

            <div class="col-md-3">
                <select class="form-select" name="category">
                    <option value="Minuman" ' .
                    (($edit['category'] ?? 'Minuman') === 'Minuman' ? 'selected' : '') .
                    '>Minuman</option>
                    <option value="Makanan" ' .
                    (($edit['category'] ?? '') === 'Makanan' ? 'selected' : '') .
                    '>Makanan</option>
                </select>
            </div>

            <div class="col-md-4">
                <input class="form-control"
                    type="number"
                    min="1"
                    name="price"
                    placeholder="Harga (Rp)"
                    value="' . h((string)($edit['price'] ?? '')) . '"
                    required>
            </div>

            <div class="col-12 d-flex flex-wrap justify-content-between align-items-center gap-3 mt-3">

                <label class="d-flex align-items-center gap-2 mb-0">
                    <input class="form-check-input"
                        type="checkbox"
                        name="active"
                        id="active"
                        ' . (!isset($edit['active']) || $edit['active'] ? 'checked' : '') . '>
                    <span>Menu aktif</span>
                </label>

                <div>
                    <button class="btn btn-success">
                        ' . ($edit ? 'Simpan Perubahan' : 'Tambah Menu') . '
                    </button>

                    ' . ($edit ? '<a href="admin_menu.php" class="btn btn-outline-secondary">Batal</a>' : '') . '
                </div>

            </div>
        </form>
    </div>
</div>
';

echo '
<div class="card shadow-sm">
    <div class="card-body">

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="mb-0">Daftar Menu</h5>
            <span class="small text-secondary">' . count($menus) . ' menu</span>
        </div>

        <input type="search"
            id="menuSearch"
            class="menu-search mb-3"
            placeholder="Cari nama atau kategori menu..."
            autocomplete="off">

        <div class="table-responsive">
            <table class="table align-middle table-hover">
                <thead>
                    <tr>
                        <th width="50">No.</th>
                        <th>Nama Menu</th>
                        <th>Kategori</th>
                        <th>Harga</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody id="menuTable">
';

if (empty($menus)) {
    echo '
    <tr>
        <td colspan="6" class="text-center text-secondary py-4">
            Belum ada menu.
        </td>
    </tr>';
} else {
    $no = 1;

    foreach ($menus as $m) {
        $name = $m['name'] ?? '';
        $category = $m['category'] ?? '';
        $active = !empty($m['active']);

        $search = strtolower(
            $name . ' ' . $category . ' ' .
            ($active ? 'aktif' : 'nonaktif')
        );

        echo '
        <tr class="menu-row" data-search="' . h($search) . '">

            <td class="text-secondary">' . $no++ . '</td>

            <td class="fw-semibold">' . h($name) . '</td>

            <td>' . h($category) . '</td>

            <td>' . rupiah((int)($m['price'] ?? 0)) . '</td>

            <td>
                <span class="badge text-bg-' . ($active ? 'success' : 'secondary') . '">
                    ' . ($active ? 'Aktif' : 'Nonaktif') . '
                </span>
            </td>

            <td class="text-end menu-action">
                <a href="?edit=' . rawurlencode($m['id'] ?? '') . '"
                    class="btn btn-sm btn-outline-primary">Edit</a>

                <form method="post" class="d-inline"
                    onsubmit="return confirm(\'Hapus menu ini secara permanen?\')">

                    <input type="hidden" name="csrf" value="' . h(csrf_token()) . '">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="' . h($m['id'] ?? '') . '">

                    <button class="btn btn-sm btn-outline-danger">Hapus</button>
                </form>
            </td>

        </tr>';
    }
}

echo '
                </tbody>
            </table>

            <div id="noMenuResult" class="text-center text-secondary py-4" style="display:none">
                Menu tidak ditemukan.
            </div>
        </div>

    </div>
</div>

<script>
const menuSearch = document.getElementById("menuSearch");
const menuRows = [...document.querySelectorAll(".menu-row")];
const noMenuResult = document.getElementById("noMenuResult");

menuSearch.addEventListener("input", function() {
    const keyword = this.value.toLowerCase().trim();
    let shown = 0;

    menuRows.forEach(row => {
        const match = row.dataset.search.includes(keyword);
        row.style.display = match ? "" : "none";

        if (match) shown++;
    });

    noMenuResult.style.display = shown === 0 ? "block" : "none";
});
</script>
';

layout_end();
