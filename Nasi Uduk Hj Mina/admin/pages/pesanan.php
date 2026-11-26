<?php defined('ADMIN_PAGE') or exit;
$trackingSteps=tracking_admin_steps();
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save_payment'){
  [$ok,$m]=update_payment_status($conn,(int)($_POST['id']??0),trim($_POST['payment_status']??''),trim($_POST['keterangan']??''),current_actor());
  flash($ok?'ok':'err',$m);
  $q=isset($_GET['jenis'])?'&jenis='.urlencode($_GET['jenis']):'';redirect(aurl('pesanan').$q);
}
if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='save_tracking'){
  [$ok,$m]=admin_update_tracking($conn,(int)($_POST['id']??0),trim($_POST['tracking_status']??''),trim($_POST['kurir']??''),current_actor());
  flash($ok?'ok':'err',$m);
  $q=isset($_GET['jenis'])?'&jenis='.urlencode($_GET['jenis']):'';redirect(aurl('pesanan').$q);
}
$jenis=in_array($_GET['jenis']??'semua',['semua','online','offline'],true)?($_GET['jenis']??'semua'):'semua';
$qs=trim($_GET['q']??'');
$where="WHERE p.deleted_at IS NULL".sql_jenis_filter($jenis,'p');$types='';$params=[];
if($qs!==''){$where.=" AND (p.no_pesanan LIKE ? OR pl.nama LIKE ?)";$like='%'.$qs.'%';$types='ss';$params=[$like,$like];}
$rows=db_all($conn,"SELECT p.*,pl.nama,".sql_pay_status('p')." payment_status,
 COALESCE(GROUP_CONCAT(CONCAT(m.nama_menu,' × ',d.jumlah) ORDER BY d.id SEPARATOR ', '),'') item_ringkas
 FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id
 LEFT JOIN detail_pesanan d ON d.pesanan_id=p.id LEFT JOIN menu m ON m.id=d.menu_id $where
 GROUP BY p.id ORDER BY p.id DESC LIMIT 300",$types,...$params);
// Notifikasi: pesanan online yang tampil di daftar ini dianggap sudah dilihat admin (lencana "baru" berkurang).
$baruIds=[];
foreach($rows as $r0){ if(is_online_order($r0['no_pesanan']) && empty($r0['dilihat_admin_pada'])) $baruIds[(int)$r0['id']]=true; }
if($baruIds){ $conn->query("UPDATE pesanan SET dilihat_admin_pada=NOW() WHERE dilihat_admin_pada IS NULL AND id IN (".implode(',',array_keys($baruIds)).")"); }
?>
<div class="admin-title"><h1>Pemesanan &amp; Status Transaksi</h1></div>
<?php if($m=flash('ok')):?><div class="alert"><?=e($m)?></div><?php endif;?>
<?php if($m=flash('err')):?><div class="alert error"><?=e($m)?></div><?php endif;?>
<div class="card" style="margin-bottom:18px"><p class="muted" style="margin:0">Tracking hanya untuk pesanan online dan baru bisa diubah setelah pembayaran <b>Lunas</b>. Tahap <b>Pesanan Selesai</b> diisi otomatis saat pelanggan menekan <i>Konfirmasi Pesanan Diterima</i> setelah status <b>Pesanan Telah Sampai</b>.</p></div>
<form method="get" class="action-row" style="margin-bottom:15px"><input type="hidden" name="page" value="pesanan">
<a class="btn btn-sm <?=$jenis==='semua'?'':'btn-outline'?>" href="<?=aurl('pesanan')?>">Semua</a><a class="btn btn-sm <?=$jenis==='online'?'':'btn-outline'?>" href="<?=aurl('pesanan').'&jenis=online'?>">Pesanan Online</a><a class="btn btn-sm <?=$jenis==='offline'?'':'btn-outline'?>" href="<?=aurl('pesanan').'&jenis=offline'?>">Offline</a>
<input type="hidden" name="jenis" value="<?=e($jenis)?>"><input name="q" value="<?=e($qs)?>" placeholder="Cari no. pesanan / nama" style="max-width:220px"><button class="btn btn-sm">Cari</button></form>
<div class="card table-wrap"><table class="table"><tr><th>No / Pelanggan</th><th>Alamat &amp; Lokasi</th><th>Produk</th><th>Total</th><th>Status Pembayaran</th><th>Status Pesanan</th><th>Tracking &amp; Kurir</th><th>Konfirmasi Diterima</th><th>Aksi</th></tr>
<?php foreach($rows as $r):$isOnline=is_online_order($r['no_pesanan']);$paid=$r['payment_status']==='Lunas';$locked=in_array($r['status'],['Selesai','Dibatalkan'],true);$isBaru=isset($baruIds[(int)$r['id']]);?><tr<?=$isBaru?' class="row-new"':''?>>
<td><b><?=e($r['no_pesanan'])?></b><?=$isBaru?' <span class="pill-new">BARU</span>':''?><br><?=e($r['nama'])?><br><small><?=date('d-m-Y H:i',strtotime($r['tanggal']))?> · <?=$isOnline?'Online':'Offline'?></small></td>
<td><?=e($r['item_ringkas'])?></td><td><?=rupiah($r['total'])?></td><td><?=payment_badge($r['payment_status'])?>
<?php $payrow=db_one($conn,"SELECT id,status,bukti_transfer,keterangan_verifikasi FROM pembayaran WHERE pesanan_id=? ORDER BY id DESC LIMIT 1",'i',(int)$r['id']); ?>
<?php if($payrow): ?>
<?php if(!empty($payrow['bukti_transfer'])): ?><br><a class="btn btn-sm btn-outline" target="_blank" href="../uploads/bukti_pembayaran/<?=e(basename($payrow['bukti_transfer']))?>">Lihat Bukti</a><?php endif; ?>
<?php if($payrow['status']!=='Lunas'): ?><form method="post" style="min-width:175px;margin-top:7px"><input type="hidden" name="action" value="save_payment"><input type="hidden" name="id" value="<?=$payrow['id']?>"><select name="payment_status" required><?php foreach(payment_statuses() as $ps): ?><option value="<?=e($ps)?>" <?=$payrow['status']===$ps?'selected':''?>><?=e(payment_status_label($ps))?></option><?php endforeach; ?></select><input name="keterangan" placeholder="Catatan / alasan" style="width:100%;margin-top:4px"><button class="btn btn-sm" style="margin-top:4px">Simpan Pembayaran</button></form><?php else: ?><small class="muted">Terverifikasi</small><?php endif; ?>
<?php endif; ?></td><td><?=badge_status($r['status'])?></td>
<?php if($isOnline):?>
<td><?=badge_status($r['tracking_status']?:'Pesanan Diterima')?><br><small>Kurir: <?=e($r['kurir']?:'Belum dipilih')?></small><?php if($r['tracking_updated_at']):?><br><small class="muted"><?=e(fmt_dt($r['tracking_updated_at']))?></small><?php endif;?></td>
<td><?=$r['dikonfirmasi_pada']?'<span class="pill-green">'.e(fmt_dt($r['dikonfirmasi_pada'])).'</span>':($r['tracking_status']==='Pesanan Telah Sampai'?'<small>Menunggu konfirmasi pelanggan</small>':'—')?></td>
<td><?php if($locked):?><small class="muted"><?=e($r['status'])?> — tracking terkunci</small>
<?php elseif(!$paid):?><small class="muted">Menunggu pembayaran Lunas</small>
<?php else:?><form method="post"><input type="hidden" name="action" value="save_tracking"><input type="hidden" name="id" value="<?=$r['id']?>">
<select name="tracking_status" style="min-width:190px" required><?php foreach($trackingSteps as $ts):?><option value="<?=e($ts)?>" <?=($r['tracking_status']?:'Pesanan Diterima')===$ts?'selected':''?>><?=e($ts)?></option><?php endforeach;?></select>
<select name="kurir" style="min-width:150px;margin-top:5px"><option value="">Pilih Kurir</option><?php foreach(courier_options() as $k):?><option value="<?=e($k)?>" <?=($r['kurir']??'')===$k?'selected':''?>><?=e($k)?></option><?php endforeach;?></select>
<button class="btn btn-sm" style="margin-top:5px">Simpan Tracking</button></form><?php endif;?>
<?php if($paid):?><a class="btn btn-sm btn-outline" style="margin-top:5px" target="_blank" href="../receipt.php?no=<?=urlencode($r['no_pesanan'])?>">Struk</a><?php endif;?></td>
<?php else:?><td>— Tidak memakai tracking</td><td>—</td><td><?php if($paid):?><a class="btn btn-sm btn-outline" target="_blank" href="../receipt.php?no=<?=urlencode($r['no_pesanan'])?>">Struk</a><?php else:?>—<?php endif;?></td><?php endif;?></tr>
<?php endforeach; if(!$rows):?><tr><td colspan="9" class="muted">Belum ada pesanan.</td></tr><?php endif;?></table></div>
