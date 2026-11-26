<?php
require_once 'config/koneksi.php';
require_once 'includes/functions.php';

if(empty($_SESSION['cart'])) redirect('cart.php');

if($_SERVER['REQUEST_METHOD']==='POST'){
 require_valid_csrf();
 $nama=trim($_POST['nama_penerima']??'');
 $email=trim($_POST['email']??'');
 $telp=trim($_POST['telepon']??'');
 $alamat=trim($_POST['alamat']??'');
 $lokasiMaps=trim($_POST['lokasi_maps_url']??'');
 $layanan=(int)($_POST['layanan']??0);
 $metode=(int)($_POST['metode']??0);
 $catatan=trim($_POST['catatan']??'');
 $cartItems=cart_items($conn); $total=array_sum(array_column($cartItems,'subtotal'));

 $delivery=$conn->query("SELECT id FROM layanan WHERE LOWER(jenis_layanan)='delivery' LIMIT 1")->fetch_assoc();
 $layananDelivery=(int)($delivery['id']??0);
 if($layananDelivery<=0) $error='Layanan Delivery belum tersedia di database.';
 elseif($nama==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || $telp==='' || $alamat==='' || $lokasiMaps==='' || !$metode || $total<=0){
   $error='Lengkapi nama, email, nomor telepon, alamat, titik lokasi Google Maps, dan metode pembayaran.';
 }elseif(!preg_match('~^https?://(maps\.app\.goo\.gl|www\.google\.com/maps|google\.com/maps|maps\.google\.com)/~i',$lokasiMaps)){
   $error='Masukkan link lokasi yang berasal dari Google Maps.';
 }else{
   $layanan=$layananDelivery;
   $no='WEB-'.date('YmdHis').'-'.random_int(10,99);
   $conn->begin_transaction();
   try{
    $st=$conn->prepare("SELECT id FROM pelanggan WHERE email=? AND deleted_at IS NULL ORDER BY id DESC LIMIT 1");
    $st->bind_param('s',$email);$st->execute();$existing=$st->get_result()->fetch_assoc();
    if($existing){
      $pid=(int)$existing['id'];
      $st=$conn->prepare("UPDATE pelanggan SET nama=?,no_telp=?,alamat=? WHERE id=?");
      $st->bind_param('sssi',$nama,$telp,$alamat,$pid);$st->execute();
    }else{
      $st=$conn->prepare("INSERT INTO pelanggan(nama,email,no_telp,alamat) VALUES(?,?,?,?)");
      $st->bind_param('ssss',$nama,$email,$telp,$alamat);$st->execute();$pid=$conn->insert_id;
    }

    $status='Menunggu Pembayaran';
    $meja='-';
    $lat=null;$lng=null;
    if(preg_match('/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/',$lokasiMaps,$coord) || preg_match('/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/',$lokasiMaps,$coord)){ $lat=(float)$coord[1];$lng=(float)$coord[2]; }
    $st=$conn->prepare("INSERT INTO pesanan(no_pesanan,pelanggan_id,layanan_id,meja,metode_bayar_id,total,status,tracking_status,tracking_updated_at,catatan,alamat_pengantaran,lokasi_maps_url,lokasi_latitude,lokasi_longitude) VALUES(?,?,?,?,?,?,?,'Pesanan Diterima',NOW(),?,?,?, ?,?)");
    $st->bind_param('siisidssssdd',$no,$pid,$layanan,$meja,$metode,$total,$status,$catatan,$alamat,$lokasiMaps,$lat,$lng);
    $st->execute();$oid=$conn->insert_id;

    foreach($cartItems as $it){
      $kd='WEBDET'.str_pad($oid,5,'0',STR_PAD_LEFT).$it['id'];
      $st=$conn->prepare("INSERT INTO detail_pesanan(kode_detail,pesanan_id,menu_id,jumlah,harga,subtotal) VALUES(?,?,?,?,?,?)");
      $st->bind_param('siiidd',$kd,$oid,$it['id'],$it['qty'],$it['harga_bayar'],$it['subtotal']);$st->execute();
    }

    $st=$conn->prepare("SELECT metode_pembayaran FROM metode_pembayaran WHERE id=?");
    $st->bind_param('i',$metode);$st->execute();
    $met=$st->get_result()->fetch_assoc();
    if(!$met) throw new Exception('Metode pembayaran tidak ditemukan.');
    $mn=trim($met['metode_pembayaran']);
    if(strcasecmp($mn,'Cash')===0) throw new Exception('Pembayaran Tunai hanya tersedia untuk Kasir Offline.');
    $payStatus='Menunggu Pembayaran';
    $orderStatus='Menunggu Pembayaran';
    $kp='WEBPAY'.$oid;
    $st=$conn->prepare("INSERT INTO pembayaran(kode_pembayaran,pesanan_id,total_bayar,metode,status) VALUES(?,?,?,?,?)");
    $st->bind_param('sidss',$kp,$oid,$total,$mn,$payStatus);$st->execute();
    log_status($conn,$oid,'tracking',null,'Pesanan Diterima','Pesanan dibuat','Pelanggan');
    log_status($conn,$oid,'pembayaran',null,'Belum Dibayar','Metode: '.$mn,'Pelanggan');

    $conn->commit();
    $_SESSION['cart']=[];
    $_SESSION['last_order']=$no;$_SESSION['orders_owned'][$no]=true;$_SESSION['track_ok'][$no]=true;
    redirect('payment.php?no='.urlencode($no));
   }catch(Throwable $e){
    // Batalkan seluruh perubahan jika salah satu tahap penyimpanan gagal.
    try { if ($conn->errno === 0 || $conn->ping()) { $conn->rollback(); } } catch (Throwable $rollbackError) {
      error_log('Checkout rollback gagal: '.$rollbackError->getMessage());
    }
    $detail = 'Checkout gagal: '.$e->getMessage();
    error_log($detail);

    // Pada instalasi lokal XAMPP, tampilkan penyebab asli agar mudah diperbaiki.
    // Detail teknis tetap disembunyikan pada server hosting/produksi.
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $isLocal = in_array($remote, ['127.0.0.1', '::1'], true)
      || preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host);
    $error = $isLocal
      ? 'Checkout gagal diproses. Detail penyebab: '.$e->getMessage()
      : 'Checkout gagal diproses. Periksa data dan coba kembali. Jika masalah berlanjut, hubungi pengelola.';
   }
 }
}

$items=cart_items($conn);$total=array_sum(array_column($items,'subtotal'));
$lay=$conn->query("SELECT * FROM layanan WHERE LOWER(jenis_layanan)='delivery' ORDER BY id");
$pay=$conn->query("SELECT * FROM metode_pembayaran WHERE LOWER(metode_pembayaran)<>'cash' ORDER BY id");
$title='Checkout - Nasi Uduk Hj. Mina';include 'includes/header.php';
?>
<div class="page-title"><div class="container"><h1>Checkout Pesanan</h1><p class="muted">Pesan dan lakukan pembayaran langsung dari halaman pelanggan.</p></div></div>
<section class="section"><div class="container checkout-grid">
<div class="card">
<h2>Data Pelanggan</h2>
<p class="muted">Tidak perlu masuk ke halaman admin. Cukup isi data pemesanan di sini.</p>
<?php if(!empty($error)):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<form method="post" class="form"><?=csrf_field()?>
<label>Nama Penerima<input name="nama_penerima" value="<?=e($_SESSION['user']['nama_lengkap']??'')?>" required></label>
<label>Email<input type="email" name="email" value="<?=e($_SESSION['user']['email']??'')?>" required></label>
<label>No. Telepon<input name="telepon" value="<?=e($_SESSION['user']['no_telp']??'')?>" required></label>
<label>Alamat Pengantaran<textarea name="alamat" required placeholder="Nama jalan, nomor rumah, RT/RW, kecamatan, patokan rumah"><?=e($_SESSION['user']['alamat']??'')?></textarea></label>
<div class="notice"><b>Titik Lokasi Pengiriman (wajib)</b><p style="margin:6px 0">Buka Google Maps, tentukan titik rumah/lokasi penerima, pilih Bagikan, lalu salin dan tempel link Google Maps di bawah ini.</p><a class="btn btn-sm" href="https://www.google.com/maps/search/?api=1&query=<?=rawurlencode(setting($conn,'alamat'))?>" target="_blank" rel="noopener">Pilih Lokasi di Google Maps</a></div>
<label>Link Lokasi Google Maps<input type="url" name="lokasi_maps_url" required placeholder="Tempel link Google Maps (maps.app.goo.gl/...)" value="<?=e($_POST['lokasi_maps_url']??'')?>"></label>
<input type="hidden" name="layanan" value="<?=e((int)($conn->query("SELECT id FROM layanan WHERE LOWER(jenis_layanan)='delivery' LIMIT 1")->fetch_assoc()['id']??0))?>"><div class="notice"><b>Metode Pengiriman:</b> Delivery</div>
<label>Metode Pembayaran<select name="metode" required><?php while($p=$pay->fetch_assoc()):?><option value="<?=$p['id']?>"><?=e($p['metode_pembayaran'])?></option><?php endwhile;?></select></label>
<label>Catatan Pesanan<textarea name="catatan" placeholder="Contoh: sambal dipisah"></textarea></label>
<button class="btn" type="submit">Lanjut ke Pembayaran • <?=rupiah($total)?></button>
</form>
</div>
<div class="card">
<h2>Ringkasan Pesanan</h2>
<?php foreach($items as $i):?><div class="summary-row"><span><?=e($i['nama_menu'])?> × <?=$i['qty']?></span><b><?=rupiah($i['subtotal'])?></b></div><?php endforeach;?>
<div class="summary-row total"><span>Total Pembayaran</span><b><?=rupiah($total)?></b></div>

</div>
</div></section>
<?php include 'includes/footer.php';?>
