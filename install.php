<?php
require_once __DIR__.'/lib.php';
if (file_exists(USERS_FILE) && count(read_json(USERS_FILE)) > 0) {
    layout_start('Installer'); echo '<div class="alert alert-success">Aplikasi sudah disiapkan. Hapus atau nonaktifkan install.php demi keamanan.</div><a class="btn btn-primary" href="login.php">Ke login</a>'; layout_end(); exit;
}
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $admin=trim($_POST['admin']??''); $pass=$_POST['password']??'';
    $cashier=trim($_POST['cashier']??''); $cashpass=$_POST['cashpass']??'';
    if ($admin==='' || strlen($pass)<10 || $cashier==='' || strlen($cashpass)<10) $error='Nama pengguna wajib diisi dan kedua kata sandi minimal 10 karakter.';
    else {
        write_json(USERS_FILE, [
            ['username'=>$admin,'name'=>'Administrator','role'=>'admin','password'=>password_hash($pass,PASSWORD_DEFAULT)],
            ['username'=>$cashier,'name'=>'Kasir CoffDes','role'=>'cashier','password'=>password_hash($cashpass,PASSWORD_DEFAULT)]
        ]);
        write_json(MENU_FILE, [
            ['id'=>'M001','name'=>'Kopi Susu','category'=>'Minuman','price'=>10000,'active'=>true],
            ['id'=>'M002','name'=>'Americano','category'=>'Minuman','price'=>8000,'active'=>true],
            ['id'=>'M003','name'=>'Roti Bakar','category'=>'Makanan','price'=>12000,'active'=>true]
        ]);
        redirect('login.php?installed=1');
    }
}
layout_start('Instalasi awal');
echo '<div class="row justify-content-center"><div class="col-lg-7"><div class="card shadow-sm"><div class="card-body p-4"><h3>Instalasi CoffDes POS</h3><p class="text-secondary">Buat akun administrator dan kasir. Gunakan kata sandi unik.</p>';
if($error) echo '<div class="alert alert-danger">'.h($error).'</div>';
echo '<form method="post"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><h5>Administrator</h5><label class="form-label">Username admin</label><input class="form-control mb-2" name="admin" required><label class="form-label">Password admin (min. 10 karakter)</label><input class="form-control mb-3" type="password" name="password" minlength="10" required><hr><h5>Kasir</h5><label class="form-label">Username kasir</label><input class="form-control mb-2" name="cashier" required><label class="form-label">Password kasir (min. 10 karakter)</label><input class="form-control mb-3" type="password" name="cashpass" minlength="10" required><button class="btn btn-success w-100">Buat akun & mulai</button></form></div></div></div></div>';
layout_end();
