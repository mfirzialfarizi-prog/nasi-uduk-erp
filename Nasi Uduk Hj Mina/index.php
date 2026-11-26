<?php
require_once 'config/koneksi.php';
require_once 'includes/functions.php';
$page = $_GET['page'] ?? 'home';

// Daftar menu promo dibaca langsung dari pengaturan admin.
$promoJumat = promo_jumat_config($conn);
$promoJumatAktif = promo_jumat_aktif($conn);
$fridayPromoIds = $promoJumat ? promo_jumat_menu_ids($conn, (int)$promoJumat['id']) : [];
$promoDiskon = (float)($promoJumat['diskon'] ?? 0);
$promoHari = $promoJumat['hari_promo'] ?? 'Jumat';
$promoNama = promo_nama_tampil($promoJumat['judul'] ?? 'Promo Jumat', $promoHari);

if ($page === 'home') {
    $title = 'Beranda - Nasi Uduk Hj. Mina';
    $menus = $conn->query("SELECT m.*, k.nama_kategori FROM menu m JOIN kategori k ON k.id = m.kategori_id WHERE m.status = 'tersedia' ORDER BY m.id LIMIT 8");

    $favMenus = $conn->query("SELECT id, kode_menu, nama_menu, harga_jual, gambar FROM menu WHERE status = 'tersedia' ORDER BY id ASC LIMIT 3");

    $fridayMenus = [];
    if (!empty($fridayPromoIds)) {
        $placeholders = implode(',', array_fill(0, count($fridayPromoIds), '?'));
        $types = str_repeat('i', count($fridayPromoIds));
        $stPromo = $conn->prepare("SELECT id, kode_menu, nama_menu, harga_jual FROM menu WHERE status = 'tersedia' AND id IN ($placeholders) ORDER BY id ASC");
        $stPromo->bind_param($types, ...$fridayPromoIds);
        $stPromo->execute();
        $resPromo = $stPromo->get_result();
        while ($row = $resPromo->fetch_assoc()) $fridayMenus[] = $row;
    }

    include 'includes/header.php';
?>
<style>
.nhm-hero-wrap{position:relative;width:100%;overflow:hidden;background:#231109}
.nhm-hero-viewport{position:relative;width:100%;overflow:hidden}
.nhm-hero-track{display:flex!important;flex-direction:row!important;flex-wrap:nowrap!important;width:100%;transition:transform .6s cubic-bezier(.22,1,.36,1);will-change:transform}
.nhm-hero-slide{flex:0 0 100%!important;width:100%!important;min-width:100%!important;min-height:480px;background-size:cover!important;background-position:center!important;background-repeat:no-repeat!important;display:flex!important;align-items:center;padding:60px 0;position:relative;color:#fff}
.nhm-hero-slide::before{content:"";position:absolute;inset:0;background:linear-gradient(90deg,rgba(15,7,3,.32) 0%,rgba(15,7,3,.10) 60%,transparent 100%);z-index:1}
.nhm-hero-inner{position:relative;z-index:2;width:min(1180px,90%);margin:0 auto;display:grid;grid-template-columns:1.35fr .65fr;gap:32px;align-items:center}
.nhm-hero-copy{max-width:650px}
.nhm-pill{display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;font-size:12px;font-weight:700;letter-spacing:.4px;text-transform:uppercase;background:rgba(255,255,255,.16);border:1px solid rgba(255,255,255,.32);color:#ffedd5}
.nhm-pill.promo{background:#f36c21;border-color:#f36c21;color:#fff}
.nhm-pill.fav{background:#d97706;border-color:#f59e0b;color:#fff}
.nhm-hero-copy h1,.nhm-hero-copy h2{color:#fff!important;font-size:clamp(28px,4vw,44px);line-height:1.15;margin:14px 0 14px;font-weight:800;text-shadow:0 3px 14px rgba(0,0,0,.35)}
.nhm-hero-copy p{color:rgba(255,248,242,.94)!important;font-size:16.5px;line-height:1.65;margin:0 0 24px}
.nhm-hero-btns{display:flex;flex-wrap:wrap;gap:12px}
.nhm-btn-ghost{display:inline-block;padding:11px 18px;border-radius:7px;font-weight:700;color:#fff!important;background:rgba(255,255,255,.12);border:1.5px solid rgba(255,255,255,.78)}
.nhm-btn-ghost:hover{background:rgba(255,255,255,.24)}
.nhm-glass-card{background:rgba(255,255,255,.11);border:1px solid rgba(255,255,255,.24);border-radius:16px;padding:22px;backdrop-filter:blur(8px);color:#fff}
.nhm-glass-card img{width:68px;height:68px;border-radius:50%;object-fit:cover;background:#fff;padding:3px;margin-bottom:10px}
.nhm-glass-card h3{margin:0 0 6px;font-size:18px;color:#fff}
.nhm-glass-card p{margin:0;font-size:13.5px;color:rgba(255,245,238,.90);line-height:1.55}
.nhm-glass-list{list-style:none;padding:0;margin:10px 0 0;display:grid;gap:8px}
.nhm-glass-list li{display:flex;justify-content:space-between;align-items:center;gap:8px;font-size:13px;padding:7px 10px;border-radius:8px;background:rgba(0,0,0,.24)}
.nhm-arrow{position:absolute;top:50%;transform:translateY(-50%);z-index:5;width:44px;height:44px;border:1px solid rgba(255,255,255,.28);border-radius:50%;background:rgba(20,10,5,.45);color:#fff;font-size:18px;cursor:pointer;display:grid;place-items:center}
.nhm-arrow:hover{background:#f36c21;border-color:#f36c21}
.nhm-arrow.prev{left:16px}.nhm-arrow.next{right:16px}
.nhm-dots{position:absolute;bottom:18px;left:50%;transform:translateX(-50%);z-index:5;display:flex;gap:9px}
.nhm-dot{width:11px;height:11px;border-radius:999px;border:0;background:rgba(255,255,255,.45);cursor:pointer;padding:0}
.nhm-dot.active{width:28px;background:#f36c21}
@media(max-width:900px){.nhm-hero-inner{grid-template-columns:1fr}.nhm-glass-card{display:block;max-width:520px}.nhm-hero-slide{min-height:390px;padding:48px 0 72px}}
@media(max-width:560px){.nhm-hero-slide{min-height:0;padding:26px 14px 62px}.nhm-arrow{top:auto;bottom:12px;transform:none;width:32px;height:32px;font-size:13px}.nhm-arrow.prev{left:12px}.nhm-arrow.next{right:12px}.nhm-hero-copy h1,.nhm-hero-copy h2{font-size:20px;margin:8px 0}.nhm-hero-copy p{font-size:14px;line-height:1.55;margin:0 0 14px}.nhm-pill{font-size:10.5px;padding:5px 11px}.nhm-hero-btns{gap:8px}.nhm-glass-card{padding:14px;border-radius:12px;margin-top:6px}.nhm-glass-card img{width:46px;height:46px;margin-bottom:6px}.nhm-glass-card h3{font-size:15px}.nhm-glass-card p{font-size:12.5px}.nhm-glass-list{gap:6px}.nhm-glass-list li{font-size:12.5px;padding:6px 9px}.nhm-dots{bottom:20px}.nhm-dot{width:9px;height:9px}.nhm-dot.active{width:22px}}

/* Foto menu khusus pelanggan online tampil penuh proporsional (tidak terpotong/zoom) */
.menu-grid .menu-card .menu-img,
.menu-carousel .menu-card .menu-img,
.menu-card .menu-img{
  width:100% !important;
  height:190px !important;
  min-height:190px !important;
  max-height:190px !important;
  padding:12px !important;
  background:#f7f3ef !important;
  display:flex !important;
  align-items:center !important;
  justify-content:center !important;
  overflow:hidden !important;
  box-sizing:border-box !important;
}
.menu-grid .menu-card .menu-img img,
.menu-carousel .menu-card .menu-img img,
.menu-card .menu-img img{
  position:static !important;
  width:auto !important;
  height:auto !important;
  min-width:0 !important;
  min-height:0 !important;
  max-width:100% !important;
  max-height:100% !important;
  object-fit:contain !important;
  object-position:center center !important;
  border-radius:6px !important;
  transform:none !important;
}

/* Harga promo bertumpuk: harga awal kecil abu-abu di atas, harga promo di bawah */
.menu-card .price-wrap{
  display:flex;
  flex-direction:column;
  align-items:flex-start;
  line-height:1.2;
  gap:2px;
}
.menu-card .price-old{
  font-size:12px;
  font-weight:500;
  color:#8a8a8a;
  text-decoration:none;
  white-space:nowrap;
}
.menu-card .price-promo{
  font-size:16px;
  font-weight:800;
  color:var(--brown);
  white-space:nowrap;
}
</style>

<section class="nhm-hero-wrap" aria-label="Sorotan Utama Nasi Uduk Hj. Mina">
    <div class="nhm-hero-viewport" id="nhmHeroViewport">
        <div class="nhm-hero-track" id="nhmHeroTrack">
            <div class="nhm-hero-slide" style="background:radial-gradient(circle at 82% 25%,rgba(243,108,33,.24) 0%,transparent 45%),radial-gradient(circle at 18% 85%,rgba(255,214,170,.14) 0%,transparent 48%),repeating-linear-gradient(45deg,rgba(255,255,255,.025) 0px,rgba(255,255,255,.025) 1px,transparent 1px,transparent 14px),linear-gradient(125deg,#2a1108 0%,#5c220e 52%,#8e3212 100%);">
                <div class="nhm-hero-inner">
                    <div class="nhm-hero-copy">
                        <span class="nhm-pill">Profil &amp; Sejarah • Sejak Resep Keluarga</span>
                        <h1>Cita Rasa Tradisional Nasi Uduk Hj. Mina</h1>
                        <p>Dimasak setiap pagi menggunakan santan kelapa segar, daun pandan, serai, dan rempah pilihan. Menghadirkan kelezatan nasi uduk rumahan lengkap dengan aneka lauk gurih dan sambal khas Hj. Mina.</p>
                        <div class="nhm-hero-btns">
                            <a class="btn" href="index.php?page=about">Baca Sejarah Kami</a>
                            <a class="nhm-btn-ghost" href="index.php?page=menu">Lihat Semua Menu</a>
                        </div>
                    </div>
                    <div class="nhm-glass-card">
                        <img src="assets/img/logo.png" alt="Logo Nasi Uduk Hj. Mina">
                        <h3>Dapur Rumahan Terpercaya</h3>
                        <p>Melayani pesanan makan di tempat (Dine-in), bungkus (Takeaway), maupun pesan antar online setiap hari pukul 06.00 – 22.00 WIB.</p>
                    </div>
                </div>
            </div>

            <div class="nhm-hero-slide" style="background:radial-gradient(circle at 85% 30%,rgba(255,237,213,.18) 0%,transparent 42%),radial-gradient(circle at 20% 80%,rgba(243,108,33,.28) 0%,transparent 50%),repeating-linear-gradient(-45deg,rgba(255,255,255,.025) 0px,rgba(255,255,255,.025) 1px,transparent 1px,transparent 16px),linear-gradient(125deg,#3b1307 0%,#7c270c 50%,#b84214 100%);">
                <div class="nhm-hero-inner">
                    <div class="nhm-hero-copy">
                        <?php if($promoJumatAktif):?><span class="nhm-pill promo"><?=e($promoNama)?> • Diskon <?=e($promoDiskon)?>%</span><?php else:?><span class="nhm-pill promo"><?=e('Promo '.$promoHari)?> sedang tidak aktif</span><?php endif;?>
                        <h1><?=e($promoNama)?> Menu Pilihan</h1>
                        <p>Penawaran spesial berlaku setiap hari <?=e($promoHari)?> untuk menu pilihan: <strong><?= !empty($fridayMenus) ? e(implode(' & ', array_column($fridayMenus, 'nama_menu'))) : 'Menu Spesial '.$promoHari ?></strong>.</p>
                        <div class="nhm-hero-btns">
                            <?php if($promoJumatAktif):?><a class="btn" href="index.php?page=menu&amp;promo=jumat">Pesan Menu <?=e($promoNama)?></a><?php endif;?>
                            <?php if (count($fridayMenus) === 1): ?>
                                <a class="nhm-btn-ghost" href="cart.php?action=add&amp;id=<?= (int)$fridayMenus[0]['id'] ?>">+ Masuk Keranjang</a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="nhm-glass-card">
                        <h3>Menu Promo Pilihan</h3>
                        <p>Hanya berlaku untuk daftar menu berikut:</p>
                        <?php if(!$promoJumatAktif && $promoDiskon>0):?><p style="font-size:12px;opacity:.9;margin:6px 0 0">Harga promo berlaku setiap hari <?=e($promoHari)?>.</p><?php endif;?>
                        <ul class="nhm-glass-list">
                            <?php foreach ($fridayMenus as $fm): ?>
                                <li><span><?= e($fm['nama_menu']) ?></span><strong><?php $fmNormal=(float)$fm['harga_jual']; $fmHarga=($promoDiskon>0)?round($fmNormal*(100-min(100,$promoDiskon))/100):$fmNormal; ?><?php if($fmHarga<$fmNormal):?><del><?=rupiah($fmNormal)?></del> <?=rupiah($fmHarga)?><?php else:?><?=rupiah($fmNormal)?><?php endif;?></strong></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="nhm-hero-slide" style="background:radial-gradient(circle at 80% 25%,rgba(245,158,11,.24) 0%,transparent 45%),radial-gradient(circle at 15% 85%,rgba(169,67,27,.25) 0%,transparent 50%),repeating-linear-gradient(90deg,rgba(255,255,255,.02) 0px,rgba(255,255,255,.02) 1px,transparent 1px,transparent 18px),linear-gradient(125deg,#1f120b 0%,#4d2210 52%,#7d3614 100%);">
                <div class="nhm-hero-inner">
                    <div class="nhm-hero-copy">
                        <span class="nhm-pill fav">Menu Favorit Pelanggan</span>
                        <h1>Hidangan Paling Digemari Hari Ini</h1>
                        <p>Pilihan menu terlaris yang selalu jadi andalan pelanggan setia Nasi Uduk Hj. Mina — gurih, hangat, dan pas di kantong.</p>
                        <div class="nhm-hero-btns">
                            <a class="btn" href="#menu-favorit">Lihat Menu Favorit</a>
                            <a class="nhm-btn-ghost" href="index.php?page=menu">Eksplorasi Katalog</a>
                        </div>
                    </div>
                    <div class="nhm-glass-card">
                        <h3>Rekomendasi Teratas</h3>
                        <ul class="nhm-glass-list">
                            <?php while ($fv = $favMenus->fetch_assoc()): ?>
                                <li><span><?= e($fv['nama_menu']) ?></span><strong><?= rupiah($fv['harga_jual']) ?></strong></li>
                            <?php endwhile; ?>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <button type="button" class="nhm-arrow prev" id="nhmPrev" aria-label="Slide sebelumnya">&#10094;</button>
        <button type="button" class="nhm-arrow next" id="nhmNext" aria-label="Slide berikutnya">&#10095;</button>
        <div class="nhm-dots" id="nhmDots">
            <button type="button" class="nhm-dot active" data-idx="0" aria-label="Slide 1"></button>
            <button type="button" class="nhm-dot" data-idx="1" aria-label="Slide 2"></button>
            <button type="button" class="nhm-dot" data-idx="2" aria-label="Slide 3"></button>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
  var track = document.getElementById('nhmHeroTrack');
  var viewport = document.getElementById('nhmHeroViewport');
  var prev = document.getElementById('nhmPrev');
  var next = document.getElementById('nhmNext');
  var dots = document.querySelectorAll('#nhmDots .nhm-dot');
  if (!track) return;

  var total = track.children.length;
  var idx = 0;
  var timer = null;

  function show(i) {
    idx = (i + total) % total;
    track.style.transform = 'translateX(-' + (idx * 100) + '%)';
    dots.forEach(function (dot, d) {
      dot.classList.toggle('active', d === idx);
    });
  }

  function start() {
    clearInterval(timer);
    timer = setInterval(function () {
      show(idx + 1);
    }, 6000);
  }

  if (prev) {
    prev.addEventListener('click', function () {
      show(idx - 1);
      start();
    });
  }

  if (next) {
    next.addEventListener('click', function () {
      show(idx + 1);
      start();
    });
  }

  dots.forEach(function (dot, t) {
    dot.addEventListener('click', function () {
      show(t);
      start();
    });
  });

  if (viewport) {
    viewport.addEventListener('mouseenter', function () {
      clearInterval(timer);
    });
    viewport.addEventListener('mouseleave', start);
  }

  show(0);
  start();
});
</script>

<section class="section" id="menu-favorit">
    <div class="container">
        <div class="section-head">
            <div><h2>Menu Favorit</h2><p class="muted">Pilihan menu yang tersedia hari ini.</p></div>
            <a class="btn btn-sm" href="index.php?page=menu">Lihat Semua</a>
        </div>
        <div class="menu-carousel" aria-label="Menu favorit" tabindex="0">
            <?php while ($m = $menus->fetch_assoc()): ?>
                <article class="card menu-card">
                    <a href="menu_detail.php?id=<?= (int)$m['id'] ?>" style="display:block" aria-label="Lihat detail <?= e($m['nama_menu']) ?>"><div class="menu-img"><?php if (!empty($m['gambar'])): ?><img src="uploads/menu/<?= e(basename($m['gambar'])) ?>" alt="<?= e($m['nama_menu']) ?>"><?php else: ?>🍽️<?php endif; ?></div></a>
                    <div class="menu-body">
                        <span class="badge"><?= e($m['nama_kategori']) ?></span>
                        <h3 class="menu-name"><a href="menu_detail.php?id=<?= (int)$m['id'] ?>"><?= e($m['nama_menu']) ?></a></h3><?php $rt=rating_menu($conn,(int)$m['id']); ?><a href="menu_detail.php?id=<?= (int)$m['id'] ?>#ulasan"><small class="muted">★ <?=number_format($rt['rata'],1)?> (<?=$rt['jumlah']?> ulasan)</small></a>
                        <p class="menu-desc"><?= e(menu_desc($m)) ?></p>
                        <div class="menu-foot">
                            <?php $hargaTampil = harga_menu_pelanggan($conn, $m); ?>
                            <?php if ($hargaTampil < (float)$m['harga_jual']): ?>
                                <div class="price-wrap">
                                    <span class="price-old"><?= rupiah($m['harga_jual']) ?></span>
                                    <span class="price-promo"><?= rupiah($hargaTampil) ?></span>
                                </div>
                            <?php else: ?>
                                <span class="price"><?= rupiah($m['harga_jual']) ?></span>
                            <?php endif; ?>
                            <a class="btn btn-sm" href="cart.php?action=add&amp;id=<?= (int)$m['id'] ?>">+ Keranjang</a>
                        </div>
                    </div>
                </article>
            <?php endwhile; ?>
        </div>
    </div>
</section>

<section class="section" style="background:#fff">
    <div class="container">
        <div class="stats">
            <div class="stat"><small>Menu tersedia</small><b><?= (int)$conn->query("SELECT COUNT(*) c FROM menu WHERE status='tersedia'")->fetch_assoc()['c'] ?></b><span class="muted">Pilihan makanan &amp; minuman</span></div>
            <div class="stat"><small>Layanan</small><b>3</b><span class="muted">Dine-in, takeaway, delivery</span></div>
            <div class="stat"><small>Jam buka</small><b>06-22</b><span class="muted">Setiap hari</span></div>
            <div class="stat"><small>Pembayaran</small><b>6</b><span class="muted">Cash, QRIS &amp; transfer</span></div>
        </div>
    </div>
</section>
<?php
    include 'includes/footer.php';
    exit;
}

$title = ucwords(str_replace('-', ' ', $page)) . ' - Nasi Uduk Hj. Mina';
include 'includes/header.php';
?>
<style>
/* Foto menu khusus pelanggan online tampil penuh proporsional (tidak terpotong/zoom) */
.menu-grid .menu-card .menu-img,
.menu-carousel .menu-card .menu-img,
.menu-card .menu-img{
  width:100% !important;
  height:190px !important;
  min-height:190px !important;
  max-height:190px !important;
  padding:12px !important;
  background:#f7f3ef !important;
  display:flex !important;
  align-items:center !important;
  justify-content:center !important;
  overflow:hidden !important;
  box-sizing:border-box !important;
}
.menu-grid .menu-card .menu-img img,
.menu-carousel .menu-card .menu-img img,
.menu-card .menu-img img{
  position:static !important;
  width:auto !important;
  height:auto !important;
  min-width:0 !important;
  min-height:0 !important;
  max-width:100% !important;
  max-height:100% !important;
  object-fit:contain !important;
  object-position:center center !important;
  border-radius:6px !important;
  transform:none !important;
}

/* Harga promo bertumpuk: harga awal kecil abu-abu di atas, harga promo di bawah */
.menu-card .price-wrap{
  display:flex;
  flex-direction:column;
  align-items:flex-start;
  line-height:1.2;
  gap:2px;
}
.menu-card .price-old{
  font-size:12px;
  font-weight:500;
  color:#8a8a8a;
  text-decoration:none;
  white-space:nowrap;
}
.menu-card .price-promo{
  font-size:16px;
  font-weight:800;
  color:var(--brown);
  white-space:nowrap;
}
</style>
<?php
if ($page === 'menu') {
    $cat = (int)($_GET['cat'] ?? 0);
    $q = trim($_GET['q'] ?? '');
    $promo = $_GET['promo'] ?? '';
    if ($promo === 'jumat' && !$promoJumatAktif) $promo = '';
    $where = "m.status='tersedia'";
    $params = [];
    $types = '';
    if ($promo === 'jumat' && empty($fridayPromoIds)) {
        $where .= " AND 1=0";
    }
    if ($promo === 'jumat' && !empty($fridayPromoIds)) {
        $placeholders = implode(',', array_fill(0, count($fridayPromoIds), '?'));
        $where .= " AND m.id IN ($placeholders)";
        $types .= str_repeat('i', count($fridayPromoIds));
        array_push($params, ...$fridayPromoIds);
    }
    if ($cat) { $where .= " AND m.kategori_id=?"; $types .= 'i'; $params[] = $cat; }
    if ($q) { $where .= " AND m.nama_menu LIKE ?"; $types .= 's'; $params[] = "%$q%"; }
    $sql = "SELECT m.*, k.nama_kategori FROM menu m JOIN kategori k ON k.id = m.kategori_id WHERE $where ORDER BY m.id";
    $st = $conn->prepare($sql);
    if ($params) { $st->bind_param($types, ...$params); }
    $st->execute();
    $menus = $st->get_result();
?>
<div class="page-title"><div class="container"><h1><?= $promo === 'jumat' ? 'Menu Promo '.e($promoHari) : 'Menu Pesanan Online' ?></h1><p class="muted"><?= $promo === 'jumat' ? 'Diskon '.e($promoDiskon).'% pada hari '.e($promoHari).'.' : 'Pilih makanan dan minuman favorit Anda, lalu tambahkan ke keranjang.' ?></p></div></div>
<section class="section"><div class="container">
    <?php if ($promo === 'jumat'): ?><div class="alert" style="margin-bottom:16px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap"><span>Mode filter <strong><?=e($promoNama)?></strong> aktif — diskon <?=e($promoDiskon)?>% pada hari <?=e($promoHari)?>.</span><a class="btn btn-sm btn-outline" href="index.php?page=menu">Tampilkan Semua Menu</a></div><?php endif; ?>
    <form class="searchbar" method="get" action="index.php"><input type="hidden" name="page" value="menu"><?php if ($promo === 'jumat'): ?><input type="hidden" name="promo" value="jumat"><?php endif; ?><?php if ($cat): ?><input type="hidden" name="cat" value="<?= $cat ?>"><?php endif; ?><input name="q" value="<?= e($q) ?>" placeholder="Cari menu, contoh: ayam goreng"><button class="btn">Cari</button></form>
    <div class="category-tabs"><a class="<?= ($cat === 0 && $promo !== 'jumat') ? 'active' : '' ?>" href="index.php?page=menu">Semua</a><?php $cs = $conn->query("SELECT * FROM kategori ORDER BY id"); while ($c = $cs->fetch_assoc()): ?><a class="<?= $cat == $c['id'] ? 'active' : '' ?>" href="index.php?page=menu&amp;cat=<?= (int)$c['id'] ?>"><?= e($c['nama_kategori']) ?></a><?php endwhile; ?></div>
    <div class="grid grid-4 menu-grid"><?php while ($m = $menus->fetch_assoc()): ?><article class="card menu-card"><a href="menu_detail.php?id=<?= (int)$m['id'] ?>" style="display:block" aria-label="Lihat detail <?= e($m['nama_menu']) ?>"><div class="menu-img"><?php if (!empty($m['gambar'])): ?><img src="uploads/menu/<?= e(basename($m['gambar'])) ?>" alt="<?= e($m['nama_menu']) ?>"><?php else: ?>🍛<?php endif; ?></div></a><div class="menu-body"><span class="badge"><?= e($m['nama_kategori']) ?></span><h3 class="menu-name"><a href="menu_detail.php?id=<?= (int)$m['id'] ?>"><?= e($m['nama_menu']) ?></a></h3><?php $rt=rating_menu($conn,(int)$m['id']); ?><a href="menu_detail.php?id=<?= (int)$m['id'] ?>#ulasan"><small class="muted">★ <?=number_format($rt['rata'],1)?> (<?=$rt['jumlah']?> ulasan)</small></a><p class="menu-desc"><?= e(menu_desc($m)) ?></p><div class="menu-foot"><?php $hargaTampil = harga_menu_pelanggan($conn, $m); ?><?php if ($hargaTampil < (float)$m['harga_jual']): ?><div class="price-wrap"><span class="price-old"><?= rupiah($m['harga_jual']) ?></span><span class="price-promo"><?= rupiah($hargaTampil) ?></span></div><?php else: ?><span class="price"><?= rupiah($m['harga_jual']) ?></span><?php endif; ?><a class="btn btn-sm" href="cart.php?action=add&amp;id=<?= (int)$m['id'] ?>">+ Keranjang</a></div></div></article><?php endwhile; ?></div>
    <?php if ($menus->num_rows === 0): ?><div class="card empty"><h3>Menu tidak ditemukan</h3><p>Coba kata kunci lain atau pilih kategori <a style="color:var(--brown)" href="index.php?page=menu">Semua</a>.</p></div><?php endif; ?>
</div></section>
<?php
} elseif ($page === 'about') {
?>
<div class="page-title"><div class="container"><h1>Tentang Kami</h1></div></div><section class="section"><div class="container grid grid-2"><div class="card"><h2>Profil &amp; Sejarah Usaha</h2><p>Nasi Uduk Hj. Mina adalah UMKM kuliner yang menyediakan nasi uduk dan menu pendamping dengan konsep makanan rumahan. Sistem website ini dibuat sebagai simulasi ERP untuk mengintegrasikan penjualan, persediaan, pembayaran, pelanggan, dan laporan.</p><h3>Visi</h3><p><?= e(setting($conn, 'visi')) ?></p><h3>Misi</h3><p><?= e(setting($conn, 'misi')) ?></p></div><div class="card"><h2>Layanan</h2><ul><li>Dine-in: makan di tempat.</li><li>Takeaway: pesanan dibungkus.</li><li>Delivery: pesanan diantar/online.</li></ul></div></div></div></section>
<?php
} elseif ($page === 'contact') {
?>
<div class="page-title"><div class="container"><h1>Kontak Kami</h1></div></div><section class="section"><div class="container"><div class="card"><h2>Hubungi Nasi Uduk Hj. Mina</h2><p>📍 <?= e(setting($conn, 'alamat')) ?></p><p>☎ 0812-3456-7890</p><p>✉ info@nasiudukhjmina.local</p><p>🕕 06.00 - 22.00 WIB</p><div class="map-embed" style="margin-top:14px"><iframe title="Lokasi Nasi Uduk Hj. Mina" width="100%" height="300" style="border:0;border-radius:8px" loading="lazy" referrerpolicy="no-referrer-when-downgrade" src="https://www.google.com/maps?q=<?=rawurlencode(setting($conn,'alamat'))?>&output=embed"></iframe><p style="margin:8px 0 0"><a class="btn btn-sm" href="<?=e(setting($conn,'google_maps_url') ?: 'https://maps.app.goo.gl/GjeKSeKdEQSrfTTMA')?>" target="_blank" rel="noopener">Buka Lokasi di Google Maps</a></p></div></div></div></section>
<?php
} elseif ($page === 'faq') {
?>
<div class="page-title"><div class="container"><h1>FAQ</h1></div></div><section class="section"><div class="container faq"><?php foreach ([['Bagaimana cara memesan?','Pilih menu, tambahkan ke keranjang, lalu checkout.'],['Apa metode pembayaran yang tersedia?','Cash, QRIS, BCA, GoFood, ShopeeFood, dan Debit BCA.'],['Apakah tersedia delivery?','Ya, layanan Delivery tersedia untuk pesanan yang diproses melalui sistem.'],['Bagaimana cara melihat pesanan?','Setelah checkout, gunakan nomor pesanan pada halaman Lacak Pesanan. Login tidak wajib untuk melakukan pemesanan.']] as $f): ?><details><summary><?= e($f[0]) ?></summary><p><?= e($f[1]) ?></p></details><?php endforeach; ?></div></section>
<?php
} elseif ($page === 'terms') {
?>
<div class="page-title"><div class="container"><h1>Syarat &amp; Ketentuan</h1></div></div><section class="section"><div class="container card"><ol><li>Data pelanggan digunakan untuk memproses pesanan.</li><li>Pelanggan wajib memberikan data kontak yang benar.</li><li>Pesanan yang telah dikonfirmasi diproses sesuai ketersediaan menu.</li><li>Harga yang tampil adalah harga menu pada sistem saat pemesanan.</li><li>Perubahan kebijakan dapat dilakukan untuk kebutuhan operasional UMKM.</li></ol></div></section>
<?php
} elseif ($page === 'privacy') {
?>
<div class="page-title"><div class="container"><h1>Kebijakan Privasi</h1></div></div><section class="section"><div class="container card"><p>Sistem menyimpan data akun, kontak, dan riwayat pesanan untuk kebutuhan layanan. Data tidak digunakan di luar tujuan operasional tanpa dasar yang sesuai. Password disimpan menggunakan hashing PHP.</p></div></section>
<?php
} elseif ($page === 'testimonials') {
    $ts = $conn->query("SELECT * FROM testimoni WHERE status='Tampil' ORDER BY id DESC");
?>
<div class="page-title"><div class="container"><h1>Testimoni Pelanggan</h1></div></div><section class="section"><div class="container grid grid-3"><?php while ($t = $ts->fetch_assoc()): ?><div class="card"><div>★★★★★</div><h3><?= e($t['nama']) ?></h3><p><?= e($t['isi']) ?></p></div><?php endwhile; ?></div></section>
<?php
} elseif ($page === 'blog') {
    $bs = $conn->query("SELECT * FROM blog WHERE status='Terbit' ORDER BY id DESC");
?>
<div class="page-title"><div class="container"><h1>Blog / Berita</h1></div></div><section class="section"><div class="container grid grid-2"><?php while ($b = $bs->fetch_assoc()): ?><article class="card"><span class="badge">Artikel</span><h2><?= e($b['judul']) ?></h2><p><?= nl2br(e($b['isi'])) ?></p></article><?php endwhile; ?></div></section>
<?php
} elseif ($page === 'promo') {
    $ps = $conn->query("SELECT * FROM promo WHERE status='Aktif' ORDER BY id DESC LIMIT 1");
?>
<div class="page-title"><div class="container"><h1>Promo &amp; Diskon</h1></div></div><section class="section"><div class="container grid grid-2"><?php while ($p = $ps->fetch_assoc()): ?><div class="card"><span class="badge">Diskon <?= e($p['diskon']) ?>%</span><h2><?= e(promo_nama_tampil($p['judul'], $p['hari_promo'] ?? 'Jumat')) ?></h2><p><?= e($p['deskripsi']) ?></p><p class="muted">Berlaku setiap hari <?= e($p['hari_promo'] ?? 'Jumat') ?> • Khusus menu paketan</p></div><?php endwhile; ?></div></section>
<?php
} else {
    echo '<section class="section"><div class="container card"><h1>Halaman belum tersedia</h1><p>Gunakan menu navigasi untuk kembali.</p></div></section>';
}
include 'includes/footer.php';
?>