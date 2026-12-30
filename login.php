<?php
require_once __DIR__.'/lib.php';
if (current_user()) redirect('index.php');
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    csrf_check();
    $users=read_json(USERS_FILE);
    foreach($users as $u) {
        if (($u['username']??'')===trim($_POST['username']??'') && password_verify($_POST['password']??'', $u['password']??'')) {
            session_regenerate_id(true); $_SESSION['user']=['username'=>$u['username'],'name'=>$u['name'],'role'=>$u['role']];
            redirect('index.php');
        }
    }
    $error='Username atau password tidak sesuai.';
}
layout_start('Login');
echo '<div class="row justify-content-center"><div class="col-md-5"><div class="card shadow-sm"><div class="card-body p-4"><h3 class="mb-1">Selamat datang</h3><p class="text-secondary">Masuk ke CoffDes POS</p>';
if(isset($_GET['installed'])) echo '<div class="alert alert-success">Akun berhasil dibuat.</div>';
if($error) echo '<div class="alert alert-danger">'.h($error).'</div>';
echo '<form method="post"><input type="hidden" name="csrf" value="'.h(csrf_token()).'"><label class="form-label">Username</label><input class="form-control mb-3" name="username" autocomplete="username" required><label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" autocomplete="current-password" required><button class="btn btn-success w-100">Masuk</button></form></div></div></div></div>';
layout_end();
