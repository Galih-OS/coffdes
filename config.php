<?php
declare(strict_types=1);

const APP_NAME = 'CoffDes POS';
const DATA_DIR = __DIR__ . '/data';
const USERS_FILE = DATA_DIR . '/users.json';
const MENU_FILE = DATA_DIR . '/menu.json';
const ORDERS_FILE = DATA_DIR . '/orders.json';
const SETTINGS_FILE = DATA_DIR . '/settings.json';
const PAYMENT_MODE = 'bank_dynamic'; // bank_dynamic | manual_static
const BANK_ADAPTER = 'generic';      // Implement the selected bank's official API here.
const APP_TIMEZONE = 'Asia/Jakarta';

date_default_timezone_set(APP_TIMEZONE);
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}
