<?php
require_once 'config/koneksi.php';
require_once 'includes/functions.php';
$no=trim($_GET['no']??'');
if($no==='') redirect('index.php?page=menu');
$st=$conn->prepare("SELECT p.*,pl.nama,pl.email,pl.no_telp,l.jenis_layanan,mp.metode_pembayaran,(SELECT x.status FROM pembayaran x WHERE x.pesanan_id=p.id ORDER BY x.id DESC LIMIT 1) pembayaran_status
 FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id
 LEFT JOIN layanan l ON l.id=p.layanan_id
 LEFT JOIN metode_pembayaran mp ON mp.id=p.metode_bayar_id
 WHERE p.no_pesanan=? LIMIT 1");
$st->bind_param('s',$no);$st->execute();$order=$st->get_result()->fetch_assoc();
if(!$order) redirect('track.php?no='.urlencode($no));
// Struk hanya untuk pemilik pesanan atau staf admin; pesanan yang diarsipkan hanya terlihat oleh staf.
if(!order_access_allowed($order) || (!empty($order['deleted_at']) && !is_admin())) redirect('track.php?no='.urlencode($no));
$st=$conn->prepare("SELECT d.*,m.nama_menu FROM detail_pesanan d JOIN menu m ON m.id=d.menu_id WHERE d.pesanan_id=? ORDER BY d.id");
$st->bind_param('i',$order['id']);$st->execute();$items=$st->get_result();
$title='Struk Transaksi - Nasi Uduk Hj. Mina';include 'includes/header.php';
?>
<section class="section"><div class="container"><div class="card receipt" style="max-width:650px;margin:0 auto">
<div style="text-align:center"><img class="brand-logo" src="assets/img/logo.png" alt="Logo" width="64" height="64" style="margin:0 auto 8px"><h2>Nasi Uduk Hj. Mina</h2><p class="muted">STRUK TRANSAKSI</p></div>
<hr>
<p><b>No. Transaksi:</b> <?=e($order['no_pesanan'])?><br>
<b>Tanggal:</b> <?=e(date('d-m-Y H:i',strtotime($order['tanggal'])))?><br>
<b>Nama Pelanggan:</b> <?=e($order['nama'])?><br>
<b>Metode Pembayaran:</b> <?=e($order['metode_pembayaran']??'-')?><br>
<b>Status Pembayaran:</b> <?=e(payment_status_label($order['pembayaran_status']??'Menunggu Pembayaran'))?></p>
<div class="table-wrap"><table class="table"><tr><th>Produk</th><th>Jumlah</th><th>Harga</th><th>Subtotal</th></tr>
<?php while($it=$items->fetch_assoc()):?><tr><td><?=e($it['nama_menu'])?></td><td><?=$it['jumlah']?></td><td><?=rupiah($it['harga'])?></td><td><?=rupiah($it['subtotal'])?></td></tr><?php endwhile;?>
<tr><th colspan="3">TOTAL PEMBAYARAN</th><th><?=rupiah($order['total'])?></th></tr></table></div>
<p style="text-align:center;margin-top:20px">Terima kasih telah memesan di Nasi Uduk Hj. Mina.</p>
<div class="action-row" style="justify-content:center"><button class="btn" onclick="window.print()">🖨️ Cetak / Simpan PDF</button><?php if(str_starts_with($order['no_pesanan'],'WEB-')):?><a class="btn btn-outline" href="track.php?no=<?=urlencode($no)?>">Lacak Pesanan</a><?php endif;?></div>
</div></div></section>
<?php include 'includes/footer.php';?>
