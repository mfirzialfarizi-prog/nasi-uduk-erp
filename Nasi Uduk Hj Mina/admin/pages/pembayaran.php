<?php defined('ADMIN_PAGE') or exit;
if($_SERVER['REQUEST_METHOD']==='POST'){
  [$ok,$m]=update_payment_status($conn,(int)($_POST['id']??0),trim($_POST['status']??''),trim($_POST['keterangan']??''),current_actor());
  flash($ok?'ok':'err',$m);
  $q=isset($_GET['status'])?'&status='.urlencode($_GET['status']):'';redirect(aurl('pembayaran').$q);
}
$filter=$_GET['status']??'';if(!in_array($filter,payment_statuses(),true))$filter='';
$cnt=[];foreach(db_all($conn,"SELECT b.status,COUNT(*) c FROM pembayaran b JOIN pesanan p ON p.id=b.pesanan_id WHERE p.deleted_at IS NULL GROUP BY b.status") as $c)$cnt[$c['status']]=$c['c'];
$sql="SELECT b.*,p.no_pesanan,p.status order_status,pl.nama FROM pembayaran b JOIN pesanan p ON p.id=b.pesanan_id JOIN pelanggan pl ON pl.id=p.pelanggan_id WHERE p.deleted_at IS NULL";
if($filter!=='')$rows=db_all($conn,$sql." AND b.status=? ORDER BY b.id DESC LIMIT 300",'s',$filter);
else $rows=db_all($conn,$sql." ORDER BY (b.status='Menunggu Verifikasi') DESC,b.id DESC LIMIT 300");
?>
<div class="admin-title"><h1>Manajemen Pembayaran</h1></div>
<?php if($m=flash('ok')):?><div class="alert"><?=e($m)?></div><?php endif;?>
<?php if($m=flash('err')):?><div class="alert error"><?=e($m)?></div><?php endif;?>
<div class="card" style="margin-bottom:18px"><p class="muted" style="margin:0">Pembayaran online hanya dapat diubah menjadi <b>Lunas</b> bila pelanggan sudah mengunggah bukti dan statusnya <b>Menunggu Verifikasi</b>. Status <b>Lunas</b> bersifat final (stok bahan dikurangi dan pesanan masuk ke proses). Penolakan wajib disertai alasan.</p></div>
<div class="action-row" style="margin-bottom:15px"><a class="btn btn-sm <?=$filter===''?'':'btn-outline'?>" href="<?=aurl('pembayaran')?>">Semua</a>
<?php foreach(payment_statuses() as $s):?><a class="btn btn-sm <?=$filter===$s?'':'btn-outline'?>" href="<?=aurl('pembayaran').'&status='.urlencode($s)?>"><?=e(payment_status_label($s))?> (<?=(int)($cnt[$s]??0)?>)</a><?php endforeach;?></div>
<div class="card table-wrap"><table class="table"><tr><th>Kode</th><th>Pesanan</th><th>Pelanggan</th><th>Total</th><th>Metode</th><th>Bukti</th><th>Status</th><th>Ubah Status</th></tr>
<?php foreach($rows as $r):?><tr><td><?=e($r['kode_pembayaran'])?></td><td><?=e($r['no_pesanan'])?></td><td><?=e($r['nama'])?></td><td><?=rupiah($r['total_bayar'])?></td><td><?=e($r['metode'])?></td>
<td><?php if($r['bukti_transfer']):?><a class="btn btn-sm btn-outline" href="../uploads/bukti_pembayaran/<?=e(basename($r['bukti_transfer']))?>" target="_blank">Lihat Bukti</a><?php else:?>—<?php endif;?></td>
<td><?=payment_badge($r['status'])?><?php if($r['keterangan_verifikasi']):?><br><small><?=e($r['keterangan_verifikasi'])?></small><?php endif;?><?php if($r['diverifikasi_pada']):?><br><small class="muted"><?=e(fmt_dt($r['diverifikasi_pada']))?></small><?php endif;?></td>
<td><?php if($r['status']==='Lunas'):?><small class="muted">Terkunci (Lunas)</small> <a class="btn btn-sm btn-outline" href="../receipt.php?no=<?=urlencode($r['no_pesanan'])?>" target="_blank">Struk</a>
<?php else:?><form method="post"><input type="hidden" name="id" value="<?=$r['id']?>">
<select name="status"><?php foreach(payment_statuses() as $s):?><option value="<?=e($s)?>" <?=$r['status']===$s?'selected':''?>><?=e(payment_status_label($s))?></option><?php endforeach;?></select>
<input name="keterangan" placeholder="Catatan / alasan penolakan" style="max-width:190px;margin-top:5px">
<button class="btn btn-sm" style="margin-top:5px" data-confirm="Simpan perubahan status pembayaran? Status Lunas bersifat final dan akan mengurangi stok bahan.">Simpan</button></form><?php endif;?></td></tr>
<?php endforeach; if(!$rows):?><tr><td colspan="8" class="muted">Tidak ada data pembayaran.</td></tr><?php endif;?></table></div>
