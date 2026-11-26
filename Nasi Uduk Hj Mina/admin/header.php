<?php
require_once __DIR__.'/../config/koneksi.php';require_once __DIR__.'/../includes/functions.php';require_admin();
$apage=$_GET['page']??'dashboard';$user=$_SESSION['user'];
// Semua aksi perubahan data pada panel admin wajib membawa token CSRF.
if ($_SERVER['REQUEST_METHOD'] === 'POST') require_valid_csrf();
ob_start();
if (!can_access_admin_page($apage)) { $apage='dashboard'; }
function aurl($p){return 'index.php?page='.urlencode($p);}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title??'ERP Admin')?> - Nasi Uduk Hj. Mina</title><link rel="icon" href="data:,"><link rel="stylesheet" href="../assets/css/style.css"><style>
.side-section-title{display:flex;align-items:center;justify-content:space-between;width:100%;border:0;background:none;color:inherit;font:inherit;font-size:12px;font-weight:800;letter-spacing:.04em;padding:10px 12px 6px;text-align:left;cursor:pointer;text-transform:uppercase;opacity:.85}
.side-section-title .chevron{font-size:14px;transition:transform .2s}.side-section-title.open .chevron{transform:rotate(90deg)}
.side-group{margin:0 0 3px}.side-group-items{display:none}.side-group-items.open{display:block}.side-group-items .side-link{padding-left:27px;font-size:14px}
.management-section{margin-top:14px;padding-top:10px;border-top:1px solid rgba(255,255,255,.12)}.management-heading{display:flex;align-items:center;gap:9px;margin:0 12px 5px;padding:10px 12px;border-radius:10px;background:rgba(255,255,255,.07);color:#fff;font-size:13px;font-weight:900;letter-spacing:.04em;text-transform:uppercase}.management-heading .management-icon{width:28px;height:28px;display:flex;align-items:center;justify-content:center;border-radius:8px;background:rgba(255,255,255,.12);font-size:16px}
</style></head><body>
<div class="admin-layout"><aside class="sidebar"><div class="side-brand"><img class="brand-logo brand-logo-side" src="../assets/img/logo.png" alt="Logo" width="44" height="44"><b>Nasi Uduk Hj. Mina</b><small>ERP UMKM</small></div>
<?php if (can_access_admin_page('dashboard')): ?>
<a class="side-link <?=$apage==='dashboard'?'active':''?>" href="<?=aurl('dashboard')?>"> Dashboard</a>
<?php endif; ?>
<?php if (can_access_admin_page('dinein')): ?><a class="side-link <?=$apage==='dinein'?'active':''?>" href="<?=aurl('dinein')?>"> Kasir / POS Offline</a><?php endif; ?>
<?php if (can_access_admin_page('pesanan')): ?><a class="side-link <?=$apage==='pesanan'?'active':''?>" href="<?=aurl('pesanan')?>"> Pesanan <span class="nbadge nb-red" data-nb="pesanan_baru" data-suffix=" baru" title="Pesanan online baru" hidden></span><span class="nbadge nb-amber" data-nb="bukti_menunggu" data-suffix=" bukti" title="Bukti bayar menunggu verifikasi" hidden></span></a><?php endif; ?>
<?php if (can_access_admin_page('pelanggan')): ?><a class="side-link <?=$apage==='pelanggan'?'active':''?>" href="<?=aurl('pelanggan')?>"> Pelanggan</a><?php endif; ?>
<div class="management-section"><div class="management-heading"><span class="management-icon"></span><span>Manajemen</span></div><div class="side-group">
<button type="button" class="side-section-title" data-target="produk-menu">MANAJEMEN PRODUK <span class="chevron">›</span></button>
<div id="produk-menu" class="side-group-items">
<?php if (can_access_admin_page('menu')): ?><a class="side-link <?=$apage==='menu'?'active':''?>" href="<?=aurl('menu')?>"> Data Menu</a><?php endif; ?>
<?php if (can_access_admin_page('promo')): ?><a class="side-link <?=$apage==='promo'?'active':''?>" href="<?=aurl('promo')?>"> Promo</a><?php endif; ?>
<?php if (can_access_admin_page('ulasan')): ?><a class="side-link <?=$apage==='ulasan'?'active':''?>" href="<?=aurl('ulasan')?>"> Penilaian &amp; Ulasan</a><?php endif; ?>
<?php if (can_access_admin_page('kategori')): ?><a class="side-link <?=$apage==='kategori'?'active':''?>" href="<?=aurl('kategori')?>"> Kategori</a><?php endif; ?>
</div></div>
<div class="side-group">
<button type="button" class="side-section-title" data-target="stok-menu">MANAJEMEN STOK <span class="chevron">›</span></button>
<div id="stok-menu" class="side-group-items">
<?php if (can_access_admin_page('bahan')): ?><a class="side-link <?=$apage==='bahan'?'active':''?>" href="<?=aurl('bahan')?>"> Bahan Baku</a><?php endif; ?>
<?php if (can_access_admin_page('stok')): ?><a class="side-link <?=$apage==='stok'?'active':''?>" href="<?=aurl('stok')?>"> Mutasi Stok</a><?php endif; ?>
</div></div>
<div class="side-group">
<button type="button" class="side-section-title" data-target="keuangan-menu">MANAJEMEN KEUANGAN <span class="chevron">›</span></button>
<div id="keuangan-menu" class="side-group-items">

<?php if (can_access_admin_page('pengeluaran')): ?><a class="side-link <?=$apage==='pengeluaran'?'active':''?>" href="<?=aurl('pengeluaran')?>"> Pengeluaran</a><?php endif; ?>
<?php if (can_access_admin_page('laporan')): ?><a class="side-link <?=$apage==='laporan'?'active':''?>" href="<?=aurl('laporan')?>"> Laporan</a><?php endif; ?>
<?php if (can_access_admin_page('keuangan')): ?><a class="side-link <?=$apage==='keuangan'?'active':''?>" href="<?=aurl('keuangan')?>"> Keuangan</a><?php endif; ?>
<?php if (can_access_admin_page('arsip')): ?><a class="side-link <?=$apage==='arsip'?'active':''?>" href="<?=aurl('arsip')?>"> Kelola Data &amp; Arsip</a><?php endif; ?>
</div></div>
</div>

<?php if (can_access_admin_page('pengguna')): ?>
<a class="side-link <?=$apage==='pengguna'?'active':''?>" href="<?=aurl('pengguna')?>"> Pengguna</a>
<?php endif; ?>
<?php if (can_access_admin_page('crm')): ?>
<a class="side-link <?=$apage==='crm'?'active':''?>" href="<?=aurl('crm')?>"> CRM</a>
<?php endif; ?>
<?php if (can_access_admin_page('settings')): ?>
<a class="side-link <?=$apage==='settings'?'active':''?>" href="<?=aurl('settings')?>"> Pengaturan</a>
<?php endif; ?>
<a class="side-link" href="../index.php" target="_blank"> Lihat Website</a>
<a class="side-link" href="../logout.php"> Keluar</a></aside><script>
document.querySelectorAll('.side-section-title[data-target]').forEach(function(btn){
  var box=document.getElementById(btn.dataset.target);
  if(!box)return;
  btn.addEventListener('click',function(){
    var open=box.classList.toggle('open'); btn.classList.toggle('open',open);
  });
});
(function(){
  var current=document.querySelector('.side-group-items .side-link.active');
  if(current){var box=current.closest('.side-group-items'), btn=document.querySelector('[data-target="'+box.id+'"]'); if(box){box.classList.add('open');} if(btn){btn.classList.add('open');}}
})();
</script><div class="sidebar-backdrop" id="sidebarBackdrop"></div><script>document.addEventListener("DOMContentLoaded",function(){var b=document.body,btn=document.getElementById("adminMenuBtn"),bd=document.getElementById("sidebarBackdrop");function set(o){b.classList.toggle("sidebar-open",o);if(btn)btn.setAttribute("aria-expanded",o?"true":"false")}if(btn)btn.addEventListener("click",function(){set(!b.classList.contains("sidebar-open"))});if(bd)bd.addEventListener("click",function(){set(false)});document.addEventListener("keydown",function(e){if(e.key==="Escape")set(false)});var sb=document.querySelector(".sidebar");if(sb)sb.addEventListener("click",function(e){if(e.target.closest("a.side-link"))set(false)});window.addEventListener("resize",function(){if(window.innerWidth>900)set(false)})});</script><div class="admin-main"><header class="admin-top"><span class="admin-top-title"><button type="button" class="admin-menu-btn" id="adminMenuBtn" aria-label="Buka menu" aria-expanded="false">&#9776;</button><img class="brand-logo brand-logo-top" src="../assets/img/logo.png" alt="Logo" width="34" height="34"><b>Panel ERP / <?=e(ucfirst($apage))?></b></span><span class="admin-top-right"><span class="nbtop-wrap"><?php if (can_access_admin_page('pesanan')): ?><a class="nbtop nbtop-red" data-nb="pesanan_baru" href="<?=aurl('pesanan').'&jenis=online'?>" title="Pesanan online baru" hidden><span class="nb-ico">🛎</span> <b>0</b><span class="nb-lbl"> pesanan baru</span></a><a class="nbtop nbtop-amber" data-nb="bukti_menunggu" href="<?=aurl('pesanan').'&jenis=online'?>" title="Bukti bayar menunggu verifikasi" hidden><span class="nb-ico">💳</span> <b>0</b><span class="nb-lbl"> bukti bayar</span></a><?php endif; ?><button type="button" id="nbSound" class="nbsound" aria-pressed="true" title="Suara notifikasi">🔊</button></span><span class="admin-user"><?=e($user['nama_lengkap'])?> • <?=e($user['peran'])?></span></span></header><div class="admin-content">
