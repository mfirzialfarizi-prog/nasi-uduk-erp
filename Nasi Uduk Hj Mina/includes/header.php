<?php
require_once __DIR__.'/../config/koneksi.php';
require_once __DIR__.'/functions.php';
$page = $_GET['page'] ?? 'home';
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Nasi Uduk Hj. Mina') ?></title>
<link rel="icon" href="data:,">
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="site-header">
  <div class="topbar"><div class="container topbar-inner"><span>☀ Buka setiap hari 06.00 - 22.00 WIB</span><span>📞 0812-3456-7890</span></div></div>
  <nav class="navbar container">
    <a class="brand" href="index.php"><img class="brand-logo" src="assets/img/logo.png" alt="Logo Nasi Uduk Hj. Mina" width="52" height="52"><span><b>Nasi Uduk Hj. Mina</b><small>Hangat • Gurih • Nikmat</small></span></a>
    <button class="menu-toggle" onclick="document.body.classList.toggle('nav-open')">☰</button>
    <div class="nav-links">
      <a class="<?= $page==='home'?'active':'' ?>" href="index.php">Beranda</a>
      <a href="index.php?page=menu">Menu</a>
      <a href="index.php?page=promo">Promo</a>
      <a href="track.php">Lacak Pesanan</a>
      <a href="index.php?page=contact">Kontak</a>
      <a href="cart.php" class="cart-link">🛒 Keranjang <span><?= cart_count() ?></span></a>
      <?php if(is_login()): ?>
        <a href="account.php">Akun</a>
        <?php if(is_admin()): ?><a href="admin/index.php">ERP Admin</a><?php endif; ?>
        <a href="logout.php">Keluar</a>
      <?php else: ?><a class="btn btn-sm" href="login.php">Login</a><?php endif; ?>
    </div>
  </nav>
</header>
<main>
