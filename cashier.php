
<?php
require_once __DIR__ . '/lib.php';
require_login();

$menus = read_json(MENU_FILE);

if (!is_array($menus)) {
    $menus = [];
}

$menus = array_values(array_filter(
    $menus,
    fn($m) => is_array($m) && !empty($m['active'])
));

layout_start('Kasir');

// Data menu aman untuk JavaScript.
$menuJson = json_encode(
    $menus,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT |
    JSON_HEX_AMP | JSON_UNESCAPED_UNICODE
);

if ($menuJson === false) {
    $menuJson = '[]';
}
?>

<style>
.cashier {
    max-width: 1100px;
    margin: auto;
}

.cashier-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin-bottom: 18px;
    flex-wrap: wrap;
}

.cashier-header h2 {
    margin: 0;
    font-size: 22px;
    font-weight: 750;
}

.cashier-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.5fr) minmax(280px, .85fr);
    gap: 18px;
    align-items: start;
}

.cashier-title {
    font-size: 15px;
    font-weight: 700;
    margin-bottom: 12px;
}

.menu-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 9px;
}

.menu-item {
    display: flex;
    flex-direction: column;
    text-align: left;
    gap: 5px;
    padding: 13px;
    min-width: 0;
    background: var(--bs-body-bg, #fff);
    border: 1px solid var(--bs-border-color, #e5e5e5);
    border-radius: 11px;
    color: var(--bs-body-color, #333);
    cursor: pointer;
    transition: border-color .15s, background .15s;
}

.menu-item:hover {
    border-color: #39845a;
    background: rgba(57,132,90,.05);
}

.menu-name {
    font-weight: 700;
    font-size: 14px;
    overflow-wrap: anywhere;
}

.menu-category {
    font-size: 11px;
    color: var(--bs-secondary-color, #888);
}

.menu-price {
    font-size: 13px;
    color: #39845a;
    font-weight: 750;
}

.cart-panel {
    background: var(--bs-body-bg, #fff);
    border: 1px solid var(--bs-border-color, #e5e5e5);
    border-radius: 13px;
    padding: 16px;
}

.cart-empty {
    color: var(--bs-secondary-color, #888);
    font-size: 13px;
    text-align: center;
    padding: 25px 5px;
}

.cart-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    padding: 11px 0;
    border-bottom: 1px solid var(--bs-border-color, #eee);
}

.cart-item-info {
    min-width: 0;
}

.cart-item-name {
    font-size: 13px;
    font-weight: 650;
    overflow-wrap: anywhere;
}

.cart-item-price {
    font-size: 11px;
    color: var(--bs-secondary-color, #888);
    margin-top: 3px;
}

.cart-controls {
    display: flex;
    align-items: center;
    gap: 5px;
    flex-shrink: 0;
}

.cart-controls button {
    width: 29px;
    height: 29px;
    padding: 0;
    border: 1px solid var(--bs-border-color, #ddd);
    background: transparent;
    color: inherit;
    border-radius: 7px;
    font-weight: 700;
}

.cart-controls button:hover {
    background: rgba(57,132,90,.1);
}

.cart-qty {
    font-size: 12px;
    min-width: 17px;
    text-align: center;
    font-weight: 700;
}

.cart-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 18px;
    font-weight: 800;
    margin-top: 15px;
}

.cashier-note {
    font-size: 11px;
    color: var(--bs-secondary-color, #888);
    line-height: 1.5;
    margin-top: 10px;
}

@media(max-width: 760px) {
    .cashier-layout {
        grid-template-columns: 1fr;
    }

    .cart-panel {
        order: -1;
    }
}

@media(max-width: 420px) {
    .menu-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 7px;
    }

    .menu-item {
        padding: 10px;
    }

    .menu-name {
        font-size: 12px;
    }

    .cashier-header h2 {
        font-size: 19px;
    }

    .cart-panel {
        padding: 13px;
    }
}

.search-box {
    margin-bottom: 12px;
}

.search-box input {
    width: 100%;
    padding: 12px 14px;
    border: 1px solid #ddd;
    border-radius: 10px;
    font-size: 14px;
    outline: none;
    box-sizing: border-box;
}

.search-box input:focus {
    border-color: #16a34a;
    box-shadow: 0 0 0 2px rgba(22,163,74,.12);
}



</style>

<div class="cashier">

    <div class="cashier-header">
        <div>
            <h2>☕ Kasir CoffDes</h2>
            <div class="text-secondary small">
                Pilih menu untuk membuat pesanan.
            </div>
        </div>

        <a href="index.php" class="btn btn-sm btn-outline-secondary">
            Dashboard
        </a>
    </div>

    <div class="cashier-layout">


    
        <!-- DAFTAR MENU -->

        <section>
<div class="search-box">
    <input
        type="search"
        id="menuSearch"
        placeholder="Cari nama minuman..."
        autocomplete="off"
    >
</div>

            <div class="cashier-title">
                Pilih Menu
                <span class="text-secondary fw-normal">
                    (<?= count($menus) ?>)
                </span>
            </div>

            <?php if (empty($menus)): ?>

                <div class="alert alert-light border small">
                    Belum ada menu aktif.
                </div>

            <?php else: ?>

                <div class="menu-grid">

                    <?php foreach ($menus as $index => $m): ?>

                        <button
                            type="button"
                            class="menu-item"
                            data-menu-index="<?= $index ?>"
                        >
                            <span class="menu-name">
                                <?= h($m['name'] ?? 'Menu') ?>
                            </span>

                            <span class="menu-category">
                                <?= h($m['category'] ?? 'CoffDes') ?>
                            </span>

                            <span class="menu-price">
                                <?= rupiah($m['price'] ?? 0) ?>
                            </span>
                        </button>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>
        </section>

        <!-- KERANJANG -->

        <section class="cart-panel">

            <div class="cashier-title">
                Keranjang Pesanan
            </div>

            <div class="mb-3">
                <label for="buyer_name" class="form-label small fw-semibold">
                    Nama Pembeli *
                </label>

                <input
                    type="text"
                    id="buyer_name"
                    class="form-control"
                    placeholder="Nama pembeli"
                    maxlength="60"
                    autocomplete="off"
                    required
                >
            </div>

            <div id="cart" aria-live="polite">
                <div class="cart-empty">
                    Belum ada pesanan.
                </div>
            </div>

            <div class="cart-total">
                <span>Total</span>
                <span id="total">Rp0</span>
            </div>

            <button
                type="button"
                class="btn btn-success w-100 mt-3"
                id="checkout"
                disabled
            >
                Buat Pesanan & QRIS
            </button>

            <div class="cashier-note">
                Pesanan diteruskan ke penyajian setelah pembayaran diverifikasi.
            </div>

        </section>

    </div>
</div>

<script type="application/json" id="menu-data"><?= $menuJson ?></script>

<script>
'use strict';

const menus = JSON.parse(
    document.getElementById('menu-data').textContent
);

const csrfToken = <?= json_encode(
    csrf_token(),
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

let cart = [];

const cartElement = document.getElementById('cart');
const totalElement = document.getElementById('total');
const nameElement = document.getElementById('buyer_name');
const checkoutButton = document.getElementById('checkout');

function money(value) {
    return 'Rp' + Number(value).toLocaleString('id-ID');
}

function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, char => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    })[char]);
}

// Tambah menu.
document.querySelectorAll('[data-menu-index]').forEach(button => {
    button.addEventListener('click', () => {
        const index = Number(button.dataset.menuIndex);
        const menu = menus[index];

        if (!menu || !menu.id) return;

        const existing = cart.find(
            item => String(item.id) === String(menu.id)
        );

        if (existing) {
            existing.qty++;
        } else {
            cart.push({
                id: menu.id,
                name: String(menu.name || 'Menu'),
                price: Math.max(0, Number(menu.price) || 0),
                qty: 1
            });
        }

        renderCart();
    });
});

// Ubah jumlah item.
cartElement.addEventListener('click', event => {
    const button = event.target.closest('[data-action]');

    if (!button) return;

    const index = Number(button.dataset.index);
    const action = button.dataset.action;

    if (!Number.isInteger(index) || !cart[index]) return;

    if (action === 'plus') {
        cart[index].qty++;
    } else if (action === 'minus') {
        cart[index].qty--;

        if (cart[index].qty <= 0) {
            cart.splice(index, 1);
        }
    }

    renderCart();
});

// Tampilkan keranjang.
function renderCart() {
    if (!cart.length) {
        cartElement.innerHTML =
            '<div class="cart-empty">Belum ada pesanan.</div>';
    } else {
        cartElement.innerHTML = cart.map((item, index) => `
            <div class="cart-item">
                <div class="cart-item-info">
                    <div class="cart-item-name">
                        ${escapeHtml(item.name)}
                    </div>
                    <div class="cart-item-price">
                        ${money(item.price)} × ${item.qty}
                    </div>
                </div>

                <div class="cart-controls">
                    <button type="button"
                        data-action="minus"
                        data-index="${index}"
                        aria-label="Kurangi">−</button>

                    <span class="cart-qty">${item.qty}</span>

                    <button type="button"
                        data-action="plus"
                        data-index="${index}"
                        aria-label="Tambah">+</button>
                </div>
            </div>
        `).join('');
    }

    const total = cart.reduce(
        (sum, item) => sum + item.price * item.qty,
        0
    );

    totalElement.textContent = money(total);

    updateCheckout();
}

// Validasi nama pembeli.
function updateCheckout() {
    checkoutButton.disabled =
        !cart.length || !nameElement.value.trim();
}

nameElement.addEventListener('input', updateCheckout);

// Buat pesanan.
checkoutButton.addEventListener('click', async () => {
    const buyerName = nameElement.value.trim();

    if (!buyerName || !cart.length) return;

    if (buyerName.length > 60) {
        alert('Nama pembeli maksimal 60 karakter.');
        return;
    }

    checkoutButton.disabled = true;
    checkoutButton.textContent = 'Memproses...';

    try {
        const response = await fetch('create_order.php', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken
            },
            body: JSON.stringify({
                buyer_name: buyerName,
                items: cart.map(item => ({
                    id: item.id,
                    qty: item.qty
                }))
            })
        });

        const result = await response.json();

        if (!response.ok) {
            throw new Error(
                result.error || 'Gagal membuat pesanan.'
            );
        }

        if (!result.id) {
            throw new Error('Nomor pesanan tidak ditemukan.');
        }

        window.location.href =
            'payment.php?id=' + encodeURIComponent(result.id);

    } catch (error) {
        alert(error.message || 'Terjadi kesalahan.');

        checkoutButton.disabled = false;
        checkoutButton.textContent = 'Buat Pesanan & QRIS';
    }
});

renderCart();

const menuSearch = document.getElementById('menuSearch');

menuSearch.addEventListener('input', function () {
    const keyword = this.value.toLowerCase().trim();

    document.querySelectorAll('[data-menu-index]').forEach(button => {
        const index = Number(button.dataset.menuIndex);
        const menu = menus[index];

        const name = String(menu.name || '').toLowerCase();
        const category = String(menu.category || '').toLowerCase();

        button.style.display =
            name.includes(keyword) || category.includes(keyword)
                ? ''
                : 'none';
    });
});


</script>

<?php layout_end(); ?>
