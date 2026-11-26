<?php defined('ADMIN_PAGE') or exit;
$isSuper=is_superadmin();
if($_SERVER['REQUEST_METHOD']==='POST'){
  require_superadmin();
  $act=$_POST['action']??'';$cid=(int)($_POST['id']??0);
  if($act==='delete_customer'){
    if(($_POST['konfirmasi']??'')!=='1'){flash('err','Penghapusan dibatalkan: konfirmasi tidak dicentang.');redirect(aurl('pelanggan'));}
    [$ok,$m]=delete_customer($conn,$cid,!empty($_POST['anonim']),current_actor());flash($ok?'ok':'err',$m);
  }elseif($act==='restore_customer'){[$ok,$m]=restore_customer($conn,$cid,current_actor());flash($ok?'ok':'err',$m);}
  redirect(aurl('pelanggan').($act==='restore_customer'?'&arsip=1':''));
}
$arsip=!empty($_GET['arsip']);
$real=sql_realized('p');
?>
<div class="admin-title"><h1>Manajemen Pelanggan / CRM</h1></div>
<?php if($m=flash('ok')):?><div class="alert"><?=e($m)?></div><?php endif;?>
<?php if($m=flash('err')):?><div class="alert error"><?=e($m)?></div><?php endif;?>
<?php
if($isSuper && isset($_GET['hapus'])):
  $c=db_one($conn,"SELECT * FROM pelanggan WHERE id=? AND deleted_at IS NULL",'i',(int)$_GET['hapus']);
  if(!$c){echo '<div class="alert error">Pelanggan tidak ditemukan.</div>';}
  else{
   $os=db_all($conn,"SELECT p.no_pesanan,p.status,p.total,".sql_pay_status('p')." pay FROM pesanan p WHERE p.pelanggan_id=? AND p.deleted_at IS NULL ORDER BY p.id DESC",'i',$c['id']);
   $nAll=(int)db_one($conn,"SELECT COUNT(*) c FROM pesanan WHERE pelanggan_id=?",'i',$c['id'])['c'];
   $block=array_filter($os,fn($o)=>!order_is_archivable($o['status'],$o['pay']));
   $nLunas=count(array_filter($os,fn($o)=>$o['pay']==='Lunas'));
?>
<div class="card confirm-box" style="margin-bottom:18px"><h2>Konfirmasi Hapus Pelanggan</h2>
<p><b><?=e($c['nama'])?></b> · <?=e($c['email']?:'tanpa email')?> · <?=e($c['no_telp']?:'-')?></p>
<?php if($block):?><div class="alert error">Tidak dapat dihapus: masih ada pesanan yang sudah dibayar dan belum selesai (<?=e(implode(', ',array_column($block,'no_pesanan')))?>). Selesaikan terlebih dahulu.</div><a class="btn btn-outline" href="<?=aurl('pelanggan')?>">Kembali</a>
<?php else:?>
<ul><?php if($nAll===0):?><li>Pelanggan tidak punya riwayat pesanan → akan <b>dihapus permanen</b>.</li>
<?php else:?><li><b><?=count($os)?></b> riwayat pesanan aktif (<?=$nLunas?> sudah lunas) akan <b>diarsipkan</b> (disembunyikan dari daftar, bisa dipulihkan).</li>
<li>Transaksi lunas <b>tetap dihitung</b> di laporan penjualan &amp; keuangan sehingga angka laporan tidak berubah.</li><?php endif;?>
<li>Akun login pelanggan (bila ada) tidak ikut dihapus.</li></ul>
<form method="post"><input type="hidden" name="action" value="delete_customer"><input type="hidden" name="id" value="<?=$c['id']?>">
<?php if($nAll>0):?><label style="display:block;margin:8px 0"><input type="checkbox" name="anonim" value="1"> Hapus juga data pribadi (nama, email, telepon, alamat) — <b>tidak dapat dikembalikan</b></label><?php endif;?>
<label style="display:block;margin:8px 0"><input type="checkbox" name="konfirmasi" value="1" required> Saya mengerti dan ingin melanjutkan.</label>
<button class="btn btn-danger">Ya, Hapus Pelanggan</button> <a class="btn btn-outline" href="<?=aurl('pelanggan')?>">Batal</a></form>
<?php endif;?></div>
<?php } endif;
if($arsip){
 $rows=$conn->query("SELECT pl.*,COUNT(p.id) jumlah,0 total_belanja FROM pelanggan pl LEFT JOIN pesanan p ON p.pelanggan_id=pl.id WHERE pl.deleted_at IS NOT NULL GROUP BY pl.id ORDER BY pl.deleted_at DESC");
}else{
 $rows=$conn->query("SELECT pl.*,COUNT(p.id) jumlah,COALESCE(SUM(CASE WHEN $real THEN p.total END),0) total_belanja FROM pelanggan pl LEFT JOIN pesanan p ON p.pelanggan_id=pl.id AND p.deleted_at IS NULL WHERE pl.deleted_at IS NULL GROUP BY pl.id ORDER BY pl.id DESC");
}
?>
<div class="action-row" style="margin-bottom:15px"><a class="btn btn-sm <?=$arsip?'btn-outline':''?>" href="<?=aurl('pelanggan')?>">Pelanggan Aktif</a><a class="btn btn-sm <?=$arsip?'':'btn-outline'?>" href="<?=aurl('pelanggan').'&arsip=1'?>">Arsip Pelanggan</a></div>
<div class="card table-wrap"><table class="table"><tr><th>Nama</th><th>Email</th><th>Telepon</th><th>Pesanan</th><th><?=$arsip?'Diarsipkan':'Total Belanja (lunas &amp; selesai)'?></th><?php if($isSuper):?><th>Aksi</th><?php endif;?></tr>
<?php while($r=$rows->fetch_assoc()):?><tr><td><?=e($r['nama'])?></td><td><?=e($r['email'])?></td><td><?=e($r['no_telp'])?></td><td><?=$r['jumlah']?></td><td><?=$arsip?e(fmt_dt($r['deleted_at'])):rupiah($r['total_belanja'])?></td>
<?php if($isSuper):?><td><?php if($arsip):?><?php if(strpos($r['nama'],'Pelanggan Terhapus #')!==0):?><form method="post" style="display:inline"><input type="hidden" name="action" value="restore_customer"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline" data-confirm="Pulihkan pelanggan ini?">Pulihkan</button></form><?php else:?><small class="muted">Data pribadi telah dihapus</small><?php endif;?>
<?php else:?><a class="btn btn-sm btn-danger" href="<?=aurl('pelanggan').'&hapus='.$r['id']?>">Hapus</a><?php endif;?></td><?php endif;?></tr>
<?php endwhile;?></table></div>
