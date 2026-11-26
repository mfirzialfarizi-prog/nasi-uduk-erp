<?php
// menu_detail.php — detail satu menu untuk pelanggan online: foto, harga, rating, dan ulasan.
require_once 'config/koneksi.php';
require_once 'includes/functions.php';

// Nama pengulas ditampilkan ringkas demi privasi: "Budi S." (nama depan + inisial nama berikutnya).
function ulasan_nama_tampil($nama) {
    $nama = trim((string)$nama);
    if ($nama === '' || stripos($nama, 'Pelanggan Terhapus') === 0) return 'Pelanggan';
    $bagian = preg_split('/\s+/u', $nama);
    if (count($bagian) > 1) return $bagian[0] . ' ' . mb_strtoupper(mb_substr($bagian[1], 0, 1, 'UTF-8'), 'UTF-8') . '.';
    return $bagian[0];
}
function bintang_html($nilai) {
    $n = max(0, min(5, (int)round($nilai)));
    return '<span class="md-stars" aria-hidden="true">' . str_repeat('★', $n) . str_repeat('☆', 5 - $n) . '</span>';
}

$id = (int)($_GET['id'] ?? 0);
$st = $conn->prepare("SELECT m.*, k.nama_kategori FROM menu m JOIN kategori k ON k.id=m.kategori_id WHERE m.id=? AND m.status='tersedia' LIMIT 1");
$st->bind_param('i', $id);
$st->execute();
$m = $st->get_result()->fetch_assoc();
if (!$m) redirect('index.php?page=menu');

// Harga (mengikuti promo yang sedang aktif, sama seperti katalog dan keranjang).
$hargaTampil = harga_menu_pelanggan($conn, $m);
$adaPromo = $hargaTampil < (float)$m['harga_jual'];
$promoCfg = $adaPromo ? promo_jumat_config($conn) : null;
$promoNama = $adaPromo ? promo_nama_tampil($promoCfg['judul'] ?? 'Promo Jumat', $promoCfg['hari_promo'] ?? 'Jumat') : '';
$promoDiskon = $adaPromo ? (float)($promoCfg['diskon'] ?? 0) : 0;

// Ringkasan rating.
$rt = rating_menu($conn, $id);
$sebaran = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
$st = $conn->prepare("SELECT rating, COUNT(*) j FROM ulasan_menu WHERE menu_id=? GROUP BY rating");
$st->bind_param('i', $id);
$st->execute();
foreach ($st->get_result()->fetch_all(MYSQLI_ASSOC) as $r) {
    if (isset($sebaran[(int)$r['rating']])) $sebaran[(int)$r['rating']] = (int)$r['j'];
}

// Daftar ulasan (terbaru dulu), 10 per halaman.
$perHal = 10;
$totalHal = max(1, (int)ceil($rt['jumlah'] / $perHal));
$hal = min($totalHal, max(1, (int)($_GET['hal'] ?? 1)));
$offset = ($hal - 1) * $perHal;
$st = $conn->prepare("SELECT u.rating, u.ulasan, u.dibuat_pada, pl.nama
                      FROM ulasan_menu u JOIN pelanggan pl ON pl.id=u.pelanggan_id
                      WHERE u.menu_id=? ORDER BY u.dibuat_pada DESC, u.id DESC LIMIT ? OFFSET ?");
$st->bind_param('iii', $id, $perHal, $offset);
$st->execute();
$ulasanList = $st->get_result()->fetch_all(MYSQLI_ASSOC);

$deskripsi = menu_desc($m);
$title = $m['nama_menu'] . ' - Nasi Uduk Hj. Mina';
include 'includes/header.php';
?>
<style>
.md-back{display:inline-block;margin-bottom:16px;color:var(--brown);font-weight:700}
.md-wrap{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:24px;align-items:start}
.md-img{background:#f7f3ef;border-radius:10px;min-height:280px;display:flex;align-items:center;justify-content:center;padding:14px;font-size:96px;overflow:hidden}
.md-img img{max-width:100%;max-height:420px;width:auto;height:auto;object-fit:contain;border-radius:6px}
.md-info h2{margin:10px 0 6px;font-size:28px;color:var(--ink)}
.md-stars{color:#d58a00;letter-spacing:1px}
.md-rate-line{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:4px 0 14px}
.md-desc{margin:0 0 18px;color:#555;line-height:1.6}
.md-price-old{display:block;font-size:14px;color:#8a8a8a;text-decoration:line-through}
.md-price{font-size:28px;font-weight:800;color:var(--brown)}
.md-promo-note{display:inline-block;margin:8px 0 0;background:#fff0e7;color:var(--brown);border-radius:30px;padding:4px 10px;font-size:12px;font-weight:700}
.md-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:18px}
.md-btn-outline{background:#fff;color:var(--brown);border:1px solid var(--brown)}
.md-reviews{margin-top:28px}
.md-reviews h3{margin:0 0 14px;font-size:22px}
.md-summary{display:grid;grid-template-columns:200px minmax(0,1fr);gap:24px;align-items:center;margin-bottom:8px}
.md-avg{text-align:center}
.md-avg b{display:block;font-size:46px;line-height:1;color:var(--brown)}
.md-bar-row{display:flex;align-items:center;gap:10px;font-size:13px;margin:5px 0}
.md-bar-row span.lbl{width:34px;white-space:nowrap}
.md-bar{flex:1;height:9px;background:#eee7e1;border-radius:9px;overflow:hidden}
.md-bar i{display:block;height:100%;background:#d58a00}
.md-bar-row span.cnt{width:28px;text-align:right;color:var(--muted)}
.md-review{padding:14px 0;border-top:1px solid var(--line)}
.md-review-head{display:flex;align-items:center;gap:10px;flex-wrap:wrap;margin-bottom:4px}
.md-review p{margin:4px 0 0;line-height:1.6;word-break:break-word}
.md-pager{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:14px;flex-wrap:wrap}
@media(max-width:760px){.md-wrap,.md-summary{grid-template-columns:1fr}.md-info h2{font-size:23px}}
@media(max-width:560px){.md-price{font-size:21px}.md-reviews{margin-top:16px}.md-reviews h3,.card h3{font-size:15px}.md-info h2{font-size:18px;margin:6px 0 4px}.md-img{min-height:0;padding:8px;font-size:60px}.md-img img{max-height:220px}.md-wrap{grid-template-columns:1fr;gap:12px}.md-desc{font-size:13px;margin:0 0 12px}.md-back{margin-bottom:10px;font-size:13px}}
</style>
<div class="page-title"><div class="container"><h1>Detail Menu</h1></div></div>
<section class="section"><div class="container">
  <a class="md-back" href="index.php?page=menu">← Kembali ke daftar menu</a>
  <div class="card md-wrap">
    <div class="md-img"><?php if (!empty($m['gambar'])): ?><img src="uploads/menu/<?= e(basename($m['gambar'])) ?>" alt="<?= e($m['nama_menu']) ?>"><?php else: ?>🍛<?php endif; ?></div>
    <div class="md-info">
      <span class="badge"><?= e($m['nama_kategori']) ?></span>
      <h2><?= e($m['nama_menu']) ?></h2>
      <div class="md-rate-line">
        <?php if ($rt['jumlah'] > 0): ?>
          <?= bintang_html($rt['rata']) ?> <strong><?= number_format($rt['rata'], 1) ?></strong> <span class="muted">(<?= (int)$rt['jumlah'] ?> ulasan)</span>
        <?php else: ?>
          <span class="muted">Belum ada ulasan untuk menu ini.</span>
        <?php endif; ?>
      </div>
      <?php if ($deskripsi !== ''): ?><p class="md-desc"><?= nl2br(e($deskripsi)) ?></p><?php endif; ?>
      <?php if ($adaPromo): ?>
        <span class="md-price-old"><?= rupiah($m['harga_jual']) ?></span>
        <span class="md-price"><?= rupiah($hargaTampil) ?></span><br>
        <span class="md-promo-note"><?= e($promoNama) ?> • Diskon <?= e($promoDiskon) ?>%</span>
      <?php else: ?>
        <span class="md-price"><?= rupiah($m['harga_jual']) ?></span>
      <?php endif; ?>
      <div class="md-actions">
        <a class="btn" href="cart.php?action=add&amp;id=<?= (int)$m['id'] ?>">+ Keranjang</a>
        <a class="btn md-btn-outline" href="index.php?page=menu">Lihat Menu Lain</a>
      </div>
    </div>
  </div>

  <div class="card md-reviews" id="ulasan">
    <h3>Rating &amp; Ulasan</h3>
    <?php if ($rt['jumlah'] > 0): ?>
      <div class="md-summary">
        <div class="md-avg"><b><?= number_format($rt['rata'], 1) ?></b><?= bintang_html($rt['rata']) ?><div class="muted"><?= (int)$rt['jumlah'] ?> ulasan</div></div>
        <div>
          <?php foreach ($sebaran as $bintang => $jml): $persen = $rt['jumlah'] > 0 ? round($jml / $rt['jumlah'] * 100) : 0; ?>
            <div class="md-bar-row"><span class="lbl"><?= $bintang ?> ★</span><span class="md-bar"><i style="width:<?= (int)$persen ?>%"></i></span><span class="cnt"><?= (int)$jml ?></span></div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php foreach ($ulasanList as $u): ?>
        <div class="md-review">
          <div class="md-review-head"><strong><?= e(ulasan_nama_tampil($u['nama'])) ?></strong><?= bintang_html($u['rating']) ?><small class="muted"><?= e(date('d-m-Y', strtotime($u['dibuat_pada']))) ?></small></div>
          <p><?= trim((string)$u['ulasan']) !== '' ? nl2br(e($u['ulasan'])) : '<span class="muted">Tanpa komentar.</span>' ?></p>
        </div>
      <?php endforeach; ?>
      <?php if ($totalHal > 1): ?>
        <div class="md-pager">
          <?php if ($hal > 1): ?><a class="btn btn-sm md-btn-outline" href="menu_detail.php?id=<?= (int)$m['id'] ?>&amp;hal=<?= $hal - 1 ?>#ulasan">← Ulasan Lebih Baru</a><?php else: ?><span></span><?php endif; ?>
          <span class="muted">Halaman <?= $hal ?> dari <?= $totalHal ?></span>
          <?php if ($hal < $totalHal): ?><a class="btn btn-sm md-btn-outline" href="menu_detail.php?id=<?= (int)$m['id'] ?>&amp;hal=<?= $hal + 1 ?>#ulasan">Ulasan Lebih Lama →</a><?php else: ?><span></span><?php endif; ?>
        </div>
      <?php endif; ?>
    <?php else: ?>
      <p class="muted" style="margin:0">Belum ada ulasan. Ulasan dapat ditulis oleh pelanggan setelah pesanan online selesai dan diterima.</p>
    <?php endif; ?>
  </div>
</div></section>
<?php include 'includes/footer.php'; ?>
