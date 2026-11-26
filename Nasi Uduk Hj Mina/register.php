<?php
require_once 'config/koneksi.php';require_once 'includes/functions.php';
if(is_login()) redirect('account.php');$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 require_valid_csrf();
 $nama=trim($_POST['nama']);$email=trim($_POST['email']);$pw=$_POST['password'];$telp=trim($_POST['no_telp']);
 if(strlen($pw)<6)$error='Password minimal 6 karakter.';
 else{$hash=password_hash($pw,PASSWORD_DEFAULT);$st=$conn->prepare("INSERT INTO pengguna(nama_lengkap,email,kata_sandi,no_telp,peran) VALUES(?,?,?,?, 'pelanggan')");$st->bind_param('ssss',$nama,$email,$hash,$telp);if($st->execute()){session_regenerate_id(true);$_SESSION['user']=['id'=>$conn->insert_id,'nama_lengkap'=>$nama,'email'=>$email,'peran'=>'pelanggan'];redirect('account.php');}else $error='Email sudah digunakan atau data tidak valid.';}
}
$title='Register - Nasi Uduk Hj. Mina';include 'includes/header.php';?>
<section class="section"><div class="login-box card"><div class="auth-logo"><img class="brand-logo brand-logo-auth" src="assets/img/logo.png" alt="Logo Nasi Uduk Hj. Mina" width="72" height="72"><h2>Daftar Akun</h2></div><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post" class="form"><?=csrf_field()?> <label>Nama Lengkap<input name="nama" required></label><label>Email<input type="email" name="email" required></label><label>No. Telepon<input name="no_telp"></label><label>Password<input type="password" name="password" minlength="6" required></label><button class="btn">Daftar</button></form></div></section>
<?php include 'includes/footer.php';?>
