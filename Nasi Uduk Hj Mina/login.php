<?php
require_once 'config/koneksi.php';require_once 'includes/functions.php';
if(is_login()) redirect('index.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_valid_csrf();
 $email=trim($_POST['email']);$pw=$_POST['password'];
 $st=$conn->prepare("SELECT * FROM pengguna WHERE email=? AND status_aktif=1 LIMIT 1");$st->bind_param('s',$email);$st->execute();$u=$st->get_result()->fetch_assoc();
 if($u && password_verify($pw,$u['kata_sandi'])){session_regenerate_id(true);$_SESSION['user']=$u;redirect(is_admin()?'admin/index.php':'account.php');}
 $error='Email atau password tidak sesuai.';
}
$title='Login - Nasi Uduk Hj. Mina';include 'includes/header.php';?>
<section class="section"><div class="login-box card"><div class="auth-logo"><img class="brand-logo brand-logo-auth" src="assets/img/logo.png" alt="Logo Nasi Uduk Hj. Mina" width="72" height="72"><h2>Login Nasi Uduk Hj. Mina</h2><p class="muted">Masuk sebagai pelanggan atau pengguna ERP.</p></div><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post" class="form"><?=csrf_field()?> <label>Email<input type="email" name="email" required></label><label>Password<input type="password" name="password" minlength="6" required></label><button class="btn">Login</button></form><p class="center muted">Belum punya akun? <a style="color:var(--brown)" href="register.php">Daftar</a></p><div class="notice">Gunakan akun karyawan yang diberikan oleh administrator sistem.</div></div></section>
<?php include 'includes/footer.php';?>
