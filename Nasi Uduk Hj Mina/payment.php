<?php
require_once 'config/koneksi.php';
require_once 'includes/functions.php';

$no=trim($_GET['no']??'');
if($no==='') redirect('index.php?page=menu');

$st=$conn->prepare("SELECT p.*,pl.nama,pl.email,pl.no_telp,l.jenis_layanan,mp.metode_pembayaran,mp.keterangan metode_keterangan
    FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id
    LEFT JOIN layanan l ON l.id=p.layanan_id
    LEFT JOIN metode_pembayaran mp ON mp.id=p.metode_bayar_id
    WHERE p.no_pesanan=? AND p.deleted_at IS NULL LIMIT 1");
$st->bind_param('s',$no);$st->execute();$order=$st->get_result()->fetch_assoc();
if(!$order) redirect('track.php?no='.urlencode($no));

$allowed=order_access_allowed($order);
if(!$allowed){
 $title='Pembayaran - Nasi Uduk Hj. Mina';include 'includes/header.php';
 echo '<section class="section"><div class="container"><div class="card empty"><h2>Pembayaran tidak dapat diakses</h2><p>Silakan kembali ke katalog dan lakukan pemesanan dari akun/sesi pelanggan Anda.</p><a class="btn" href="index.php?page=menu">Kembali ke Menu</a></div></div></section>';
 include 'includes/footer.php';exit;
}

$st=$conn->prepare("SELECT * FROM pembayaran WHERE pesanan_id=? ORDER BY id DESC LIMIT 1");
$st->bind_param('i',$order['id']);$st->execute();$payment=$st->get_result()->fetch_assoc();
$msg='';$error='';

if($_SERVER['REQUEST_METHOD']==='POST'){
 require_valid_csrf();
 $action=$_POST['action']??'';
 if($action==='upload_proof' && $payment){
   if(!order_access_allowed($order,true)){
      $error='Anda tidak memiliki akses untuk mengunggah bukti pada pesanan ini.';
   } elseif(!payment_is_online($order['metode_pembayaran'])){
      $error='Metode Cash tidak memerlukan upload bukti transfer.';
   } elseif(in_array($payment['status'],['Lunas'],true)){
      $msg='Pembayaran sudah diverifikasi admin.';
   } else {
      if(!isset($_FILES['bukti_transfer']) || $_FILES['bukti_transfer']['error']!==UPLOAD_ERR_OK){
        $error='Silakan pilih bukti transfer terlebih dahulu.';
      } elseif($_FILES['bukti_transfer']['size']>5*1024*1024){
        $error='Ukuran bukti pembayaran maksimal 5 MB.';
      } else {
        if (!is_uploaded_file($_FILES['bukti_transfer']['tmp_name'])) { $error='Berkas unggahan tidak valid.'; }
        $mime=empty($error) ? (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['bukti_transfer']['tmp_name']) : ''; 
        $allowedMime=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','application/pdf'=>'pdf'];
        if(empty($error) && !isset($allowedMime[$mime])) $error='Format bukti harus JPG, PNG, WEBP, atau PDF.';
        elseif(empty($error)) {
          $dir=__DIR__.'/uploads/bukti_pembayaran';
          if(!is_dir($dir)) mkdir($dir,0755,true);
          $name='bukti_'.$order['id'].'_'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$allowedMime[$mime];
          if(move_uploaded_file($_FILES['bukti_transfer']['tmp_name'],$dir.'/'.$name)){
            $old=$payment['bukti_transfer']??'';
            if($old && is_file($dir.'/'.basename($old))) @unlink($dir.'/'.basename($old));
            $prevStatus=$payment['status'];$status='Menunggu Verifikasi';
            $st=$conn->prepare("UPDATE pembayaran SET bukti_transfer=?,status=?,tanggal=NOW(),keterangan_verifikasi=NULL,diverifikasi_pada=NULL WHERE id=?");
            $st->bind_param('ssi',$name,$status,$payment['id']);$st->execute();
            $st=$conn->prepare("UPDATE pesanan SET status='Menunggu Verifikasi' WHERE id=? AND status IN ('Menunggu Pembayaran','Menunggu Verifikasi')");
            $st->bind_param('i',$order['id']);$st->execute();
            log_status($conn,(int)$order['id'],'pembayaran',payment_status_label($prevStatus),'Menunggu Verifikasi','Bukti pembayaran diunggah',$_SESSION['user']['nama_lengkap']??'Pelanggan');
            $payment['bukti_transfer']=$name;$payment['status']=$status;$order['status']='Menunggu Verifikasi';
            $msg='Bukti pembayaran berhasil dikirim. Silakan tunggu verifikasi admin.';
          } else $error='Bukti pembayaran gagal disimpan.';
        }
      }
   }
 }
}

$digital=payment_is_online($order['metode_pembayaran']);
$isQris=strcasecmp(trim((string)$order['metode_pembayaran']),'QRIS')===0;
$title='Pembayaran Pesanan - Nasi Uduk Hj. Mina';include 'includes/header.php';
?>
<div class="page-title"><div class="container"><h1>Pembayaran Pesanan</h1><p class="muted">Pembayaran online baru dianggap berhasil setelah diverifikasi admin.</p></div></div>
<section class="section"><div class="container checkout-grid">
<div class="card">
<h2>Pesanan <?=e($order['no_pesanan'])?></h2>
<div class="summary-row"><span>Pelanggan</span><b><?=e($order['nama'])?></b></div>
<div class="summary-row"><span>Layanan</span><b><?=e($order['jenis_layanan']??'-')?></b></div>
<div class="summary-row"><span>Metode</span><b><?=e($order['metode_pembayaran']??'-')?></b></div>
<div class="summary-row"><span>Status Pesanan</span><b><?=e($order['status'])?></b></div>
<div class="summary-row total"><span>Total</span><b><?=rupiah($order['total'])?></b></div>
<?php if($isQris && ($payment['status']??'')!=='Lunas'):?>
<div class="notice" style="margin-top:18px;text-align:center">
<strong style="display:block;margin-bottom:8px">Pembayaran menggunakan QRIS</strong>
<p style="margin:0 0 12px">Scan kode QRIS berikut melalui aplikasi pembayaran yang mendukung QRIS. Pastikan nominal pembayaran sesuai dengan total pesanan.</p>
<img src="assets/img/qris-pembayaran.png" alt="QRIS resmi Nasi Uduk Hj. Mina" style="display:block;width:100%;max-width:420px;height:auto;margin:0 auto;border-radius:8px;background:#fff">
</div>
<?php endif;?>
<?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<?php if($msg):?><div class="alert"><?=e($msg)?></div><?php endif;?>

<?php if($payment && $payment['status']==='Lunas'):?>

<a class="btn" href="receipt.php?no=<?=urlencode($no)?>" style="margin-top:15px">Lihat / Cetak Struk</a>
<?php if(str_starts_with($order['no_pesanan'],'WEB-')):?><a class="btn btn-outline" href="track.php?no=<?=urlencode($no)?>" style="margin-top:15px">Lihat Status Pesanan</a><?php endif;?>
<?php elseif($digital):?>
<div class="notice">
<strong>Status pembayaran: <?=e(payment_status_label($payment['status']??'Menunggu Pembayaran'))?></strong>
<?php if(!empty($payment['keterangan_verifikasi'])):?><br><b>Keterangan admin:</b> <?=e($payment['keterangan_verifikasi'])?><?php endif;?>
<?php if(!empty($order['metode_keterangan'])):?><p style="margin-bottom:0"><?=nl2br(e($order['metode_keterangan']))?></p><?php endif;?>
</div>
<?php if(($payment['status']??'')!=='Menunggu Verifikasi'):?>
<form method="post" enctype="multipart/form-data" class="form" style="margin-top:15px"><?=csrf_field()?>
<input type="hidden" name="action" value="upload_proof">
<label>Bukti Transfer / Pembayaran
<input type="file" name="bukti_transfer" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
<small class="muted">JPG, PNG, WEBP, atau PDF. Maksimal 5 MB.</small></label>
<button class="btn" type="submit">Kirim Bukti Pembayaran</button>
</form>
<?php else:?>
<div class="notice" style="margin-top:15px">Bukti sudah diterima. Jangan melakukan upload ulang sebelum admin memberikan hasil verifikasi.</div>
<?php endif;?>
<?php else:?>
<div class="notice"><strong>Metode Cash.</strong><br>Pembayaran dilakukan saat pesanan diterima/diambil. Transaksi sudah tercatat sebagai dibayar.</div>
<a class="btn" href="receipt.php?no=<?=urlencode($no)?>" style="margin-top:15px">Lihat / Cetak Struk</a>
<?php endif;?>
<?php if(str_starts_with($order['no_pesanan'],'WEB-')):?><a class="btn btn-outline" href="track.php?no=<?=urlencode($no)?>" style="margin-top:12px">Lacak Status Pesanan</a><?php endif;?>
</div>
</div></section>
<?php include 'includes/footer.php';?>
