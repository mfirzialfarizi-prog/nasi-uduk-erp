<?php
require_once 'config/koneksi.php';
require_once 'includes/functions.php';

/** Ambil pesanan ONLINE (WEB-) yang belum diarsipkan beserta data pelanggan & status pembayaran terbaru. */
function find_online_order($conn, $no) {
    $st = $conn->prepare("SELECT p.*,pl.nama,pl.email,pl.no_telp,pl.alamat,l.jenis_layanan,mp.metode_pembayaran,
        (SELECT b.status FROM pembayaran b WHERE b.pesanan_id=p.id ORDER BY b.id DESC LIMIT 1) pembayaran_status
        FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id
        LEFT JOIN layanan l ON l.id=p.layanan_id LEFT JOIN metode_pembayaran mp ON mp.id=p.metode_bayar_id
        WHERE p.no_pesanan=? AND p.no_pesanan LIKE 'WEB-%' AND p.deleted_at IS NULL LIMIT 1");
    $st->bind_param('s', $no); $st->execute();
    return $st->get_result()->fetch_assoc() ?: null;
}

$notFound = 'Pesanan tidak ditemukan. Periksa kembali nomor pesanan Anda.';
$error = ''; $msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? 'lookup';
    $postNo = trim($_POST['no'] ?? '');
    $o = $postNo !== '' ? find_online_order($conn, $postNo) : null;

    if ($action === 'submit_review') {
        $reviewOwner = $o && (!empty($_SESSION['orders_owned'][$postNo]) || ($_SESSION['last_order'] ?? '') === $postNo ||
            (is_login() && !empty($o['email']) && strcasecmp(trim((string)($_SESSION['user']['email'] ?? '')), trim((string)$o['email'])) === 0));
        if (!$o || !$reviewOwner || $o['status'] !== 'Selesai' || ($o['pembayaran_status'] ?? '') !== 'Lunas' || empty($o['dikonfirmasi_pada'])) {
            flash('trk_err', 'Penilaian hanya dapat diberikan untuk pesanan online yang sudah lunas dan dikonfirmasi diterima.');
        } else {
            $detailId=(int)($_POST['detail_id']??0); $rating=(int)($_POST['rating']??0); $review=trim($_POST['ulasan']??'');
            $st=$conn->prepare("SELECT d.id,d.menu_id FROM detail_pesanan d WHERE d.id=? AND d.pesanan_id=? LIMIT 1");
            $st->bind_param('ii',$detailId,$o['id']);$st->execute();$detail=$st->get_result()->fetch_assoc();
            if(!$detail || $rating<1 || $rating>5 || mb_strlen($review)>2000) {
                flash('trk_err','Data penilaian tidak valid. Pilih rating 1–5 dan ulasan maksimal 2.000 karakter.');
            } else {
                $st=$conn->prepare("INSERT INTO ulasan_menu(pesanan_id,detail_pesanan_id,menu_id,pelanggan_id,rating,ulasan) VALUES(?,?,?,?,?,?)");
                $st->bind_param('iiiiis',$o['id'],$detailId,$detail['menu_id'],$o['pelanggan_id'],$rating,$review);
                if($st->execute()) flash('trk_ok','Terima kasih! Penilaian makanan berhasil disimpan.');
                else flash('trk_err', $conn->errno===1062?'Menu pada pesanan ini sudah pernah Anda nilai.':'Penilaian gagal disimpan.');
            }
        }
        redirect('track.php?no='.urlencode($postNo));
    }

    if ($action === 'confirm_received') {
        // Hanya pemilik pesanan (bukan staf) yang boleh mengonfirmasi.
        if (!$o || !order_access_allowed($o, true)) {
            flash('trk_err', $notFound);
        } else {
            $actor = 'Pelanggan: ' . $o['nama'];
            [$ok, $m] = customer_confirm_received($conn, (int)$o['id'], $actor);
            flash($ok ? 'trk_ok' : 'trk_err', $m);
        }
        redirect('track.php?no=' . urlencode($postNo));
    }

    // Nomor pesanan menjadi kunci pencarian; hanya pesanan online dengan nomor persis yang cocok ditampilkan.
    if ($o) {
        $_SESSION['track_ok'][$o['no_pesanan']] = true;
        redirect('track.php?no=' . urlencode($o['no_pesanan']));
    }
    $error = $notFound;
}

$no = trim($_GET['no'] ?? ($_POST['no'] ?? ''));
$order = null; $items = null; $stepTimes = [];
$msg = flash('trk_ok'); $flashErr = flash('trk_err'); if ($flashErr) $error = $flashErr;

if ($no !== '' && $_SERVER['REQUEST_METHOD'] === 'GET') {
    $cand = find_online_order($conn, $no);
    if ($cand && order_access_allowed($cand)) $order = $cand;
    elseif (!$error && !empty($_SESSION['track_ok'][$no]) && $cand) $order = $cand;
    elseif (!$error) $error = $notFound;
}
if ($order) {
    $st = $conn->prepare("SELECT d.*,m.nama_menu FROM detail_pesanan d JOIN menu m ON m.id=d.menu_id WHERE d.pesanan_id=? ORDER BY d.id");
    $st->bind_param('i', $order['id']); $st->execute(); $items = $st->get_result();
    $st = $conn->prepare("SELECT ke,MAX(dibuat_pada) waktu FROM status_log WHERE pesanan_id=? AND jenis='tracking' GROUP BY ke");
    $st->bind_param('i', $order['id']); $st->execute();
    foreach ($st->get_result() as $r) $stepTimes[$r['ke']] = $r['waktu'];
    $reviewItems=null;
    $reviewOwner = (!empty($_SESSION['orders_owned'][$order['no_pesanan']]) || ($_SESSION['last_order'] ?? '') === $order['no_pesanan'] ||
        (is_login() && !empty($order['email']) && strcasecmp(trim((string)($_SESSION['user']['email'] ?? '')), trim((string)$order['email'])) === 0));
    if ($order['status']==='Selesai' && ($order['pembayaran_status']??'')==='Lunas' && !empty($order['dikonfirmasi_pada']) && $reviewOwner) {
        $st=$conn->prepare("SELECT d.id detail_id,d.menu_id,m.nama_menu,u.id ulasan_id,u.rating,u.ulasan FROM detail_pesanan d JOIN menu m ON m.id=d.menu_id LEFT JOIN ulasan_menu u ON u.detail_pesanan_id=d.id AND u.pelanggan_id=? WHERE d.pesanan_id=? ORDER BY d.id");
        $st->bind_param('ii',$order['pelanggan_id'],$order['id']);$st->execute();$reviewItems=$st->get_result();
    }
}

// Daftar pesanan milik pelanggan yang sedang login (berdasarkan email akun).
$myOrders = null;
if (!$order && is_login() && !empty($_SESSION['user']['email'])) {
    $st = $conn->prepare("SELECT p.no_pesanan,p.tanggal,p.total,p.tracking_status,p.status,
        COALESCE((SELECT b.status FROM pembayaran b WHERE b.pesanan_id=p.id ORDER BY b.id DESC LIMIT 1),'Menunggu Pembayaran') pay
        FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id
        WHERE pl.email=? AND p.no_pesanan LIKE 'WEB-%' AND p.deleted_at IS NULL ORDER BY p.id DESC LIMIT 20");
    $st->bind_param('s', $_SESSION['user']['email']); $st->execute(); $myOrders = $st->get_result();
}

$stepDesc = [
    'Pesanan Diterima' => 'Pesanan Anda sudah kami terima.',
    'Pesanan Sedang Diproses' => 'Pesanan sedang disiapkan di dapur.',
    'Pesanan Siap Dikirim' => 'Pesanan siap diserahkan ke kurir.',
    'Pesanan Dalam Perjalanan' => 'Kurir sedang mengantar pesanan ke alamat Anda.',
    'Pesanan Telah Sampai' => 'Pesanan sudah tiba di alamat tujuan.',
    'Pesanan Selesai' => 'Pesanan sudah dikonfirmasi diterima.',
];
$title = 'Tracking Pesanan - Nasi Uduk Hj. Mina'; include 'includes/header.php';
?>
<section class="section"><div class="container">
<div class="page-title"><h1>Tracking Pesanan</h1><p class="muted">Pantau perkembangan pesanan online Anda menggunakan nomor pesanan.</p></div>
<?php if ($msg): ?><div class="alert"><?= e($msg) ?></div><?php endif; ?>
<?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>

<?php if (!$order): ?>
<div class="card"><form method="post" class="form"><?= csrf_field() ?><input type="hidden" name="action" value="lookup">
<label>Nomor Pesanan<input name="no" value="<?= e($no) ?>" placeholder="Contoh: WEB-20260101120000-12" required></label>
<button class="btn">Lacak Pesanan</button></form></div>
<?php if ($myOrders && $myOrders->num_rows): ?>
<div class="card" style="margin-top:18px"><h2>Pesanan Online Anda</h2><div class="table-wrap"><table class="table"><tr><th>No Pesanan</th><th>Tanggal</th><th>Total</th><th>Pembayaran</th><th>Status</th><th></th></tr>
<?php while ($m = $myOrders->fetch_assoc()): ?><tr><td><?= e($m['no_pesanan']) ?></td><td><?= e(date('d-m-Y H:i', strtotime($m['tanggal']))) ?></td><td><?= rupiah($m['total']) ?></td><td><?= payment_badge($m['pay']) ?></td><td><?= badge_status($m['tracking_status'] ?: 'Pesanan Diterima') ?></td><td><a class="btn btn-sm btn-outline" href="track.php?no=<?= urlencode($m['no_pesanan']) ?>">Lacak</a></td></tr><?php endwhile; ?>
</table></div></div>
<?php endif; ?>

<?php else:
 $steps = tracking_steps();
 $trk = $order['tracking_status'] ?: 'Pesanan Diterima';
 $current = array_search($trk, $steps, true); if ($current === false) $current = 0;
 $pay = $order['pembayaran_status'] ?? 'Menunggu Pembayaran';
 $confirmed = !empty($order['dikonfirmasi_pada']);
 $canConfirm = !$confirmed && $pay === 'Lunas' && $trk === 'Pesanan Telah Sampai' && order_access_allowed($order, true);
?>
<div class="grid grid-2">
<div class="card"><h2><?= e($order['no_pesanan']) ?></h2>
<p><b>Pelanggan:</b> <?= e($order['nama']) ?></p>
<p><b>Alamat:</b> <?= e($order['alamat'] ?? '—') ?></p>
<p><b>Kurir:</b> <?= e($order['kurir'] ?: 'Belum dipilih') ?></p>
<p><b>Status Pembayaran:</b> <?= payment_badge($pay) ?></p>
<p><b>Status Pesanan:</b> <?= badge_status($order['status']) ?></p>
<p><b>Progres:</b> <?= badge_status($trk) ?></p>
<?php if ($confirmed): ?><p><b>Dikonfirmasi diterima:</b> <?= e(fmt_dt($order['dikonfirmasi_pada'])) ?></p><?php endif; ?>
<hr>
<div class="table-wrap"><table class="table"><tr><th>Menu</th><th>Qty</th><th>Subtotal</th></tr>
<?php while ($i = $items->fetch_assoc()): ?><tr><td><?= e($i['nama_menu']) ?></td><td><?= (int)$i['jumlah'] ?></td><td><?= rupiah($i['subtotal']) ?></td></tr><?php endwhile; ?></table></div>
<h3>Total <?= rupiah($order['total']) ?></h3>
<div class="action-row">
<a class="btn btn-sm btn-outline" href="receipt.php?no=<?= urlencode($order['no_pesanan']) ?>">Lihat Struk</a>
<?php if ($pay !== 'Lunas' && order_access_allowed($order, true)): ?><a class="btn btn-sm" href="payment.php?no=<?= urlencode($order['no_pesanan']) ?>">Selesaikan Pembayaran</a><?php endif; ?>
<a class="btn btn-sm btn-outline" href="track.php">Lacak Pesanan Lain</a></div>
</div>

<div class="card"><h2>Progres Pesanan</h2>
<?php if ($pay !== 'Lunas'): ?><div class="notice">Pesanan akan diproses setelah pembayaran dinyatakan <b>Lunas</b> oleh admin. Status pembayaran saat ini: <b><?= e(payment_status_label($pay)) ?></b>.</div><?php endif; ?>
<div class="tracking-timeline">
<?php foreach ($steps as $idx => $step): $done = $idx <= $current; $t = $stepTimes[$step] ?? (($idx === $current && !empty($order['tracking_updated_at'])) ? $order['tracking_updated_at'] : null); ?>
<div class="tracking-step <?= $done ? 'done' : '' ?>"><span class="tracking-dot"></span><div><b><?= e($step) ?></b><?php if ($idx === $current): ?> <small class="muted">• Status saat ini</small><?php endif; ?>
<?php if ($done): ?><div class="tracking-time"><?= e($stepDesc[$step]) ?><?= $t ? ' · ' . e(fmt_dt($t)) : '' ?></div><?php endif; ?></div></div>
<?php endforeach; ?></div>

<?php if ($canConfirm): ?>
<div class="confirm-box"><h3>Pesanan sudah sampai?</h3><p>Jika pesanan sudah Anda terima dengan baik, tekan tombol di bawah untuk menyelesaikan pesanan.</p>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="confirm_received"><input type="hidden" name="no" value="<?= e($order['no_pesanan']) ?>">
<button class="btn" data-confirm="Konfirmasi bahwa pesanan sudah Anda terima? Tindakan ini tidak dapat dibatalkan.">✓ Konfirmasi Pesanan Diterima</button></form></div>
<?php elseif ($confirmed): ?><div class="confirm-box done">✓ Terima kasih, pesanan telah Anda konfirmasi diterima pada <?= e(fmt_dt($order['dikonfirmasi_pada'])) ?>.</div>
<?php elseif ($trk !== 'Pesanan Telah Sampai'): ?><p class="muted" style="margin-top:12px">Tombol konfirmasi akan muncul setelah status pesanan menjadi <b>Pesanan Telah Sampai</b>.</p><?php endif; ?>
<?php if (!empty($order['tracking_updated_at'])): ?><p class="muted" style="margin-top:15px">Pembaruan terakhir: <?= e(fmt_dt($order['tracking_updated_at'])) ?></p><?php endif; ?>
</div></div>
<?php if ($reviewItems): ?>
<div class="card" style="margin-top:18px"><h2>Penilaian Makanan</h2><p class="muted">Berikan penilaian untuk menu yang Anda pesan dan sudah diterima.</p>
<?php while($ri=$reviewItems->fetch_assoc()): ?>
<div style="padding:14px 0;border-bottom:1px solid #eee"><h3><?=e($ri['nama_menu'])?></h3>
<?php if($ri['ulasan_id']): ?><p style="color:#d58a00;font-size:20px"><?=str_repeat('★',(int)$ri['rating'])?><?=str_repeat('☆',5-(int)$ri['rating'])?></p><p><?=e($ri['ulasan']?:'Tanpa komentar.')?></p><small class="muted">Penilaian sudah dikirim.</small>
<?php else: ?><form method="post" class="form"><?=csrf_field()?><input type="hidden" name="action" value="submit_review"><input type="hidden" name="no" value="<?=e($order['no_pesanan'])?>"><input type="hidden" name="detail_id" value="<?=(int)$ri['detail_id']?>">
<label>Rating Bintang<select name="rating" required><option value="">Pilih rating</option><?php for($star=5;$star>=1;$star--):?><option value="<?=$star?>"><?=str_repeat('★',$star)?> (<?=$star?>/5)</option><?php endfor;?></select></label>
<label>Ulasan<textarea name="ulasan" rows="3" maxlength="2000" placeholder="Bagaimana rasa dan kualitas makanan yang Anda terima?"></textarea></label><button class="btn btn-sm">Kirim Penilaian</button></form><?php endif; ?>
</div><?php endwhile; ?></div>
<?php endif; ?>
<?php endif; ?>
</div></section><?php include 'includes/footer.php'; ?>
