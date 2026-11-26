<?php defined('ADMIN_PAGE') or exit;
require_superadmin();
$tab=in_array($_GET['tab']??'aktif',['aktif','arsip','periode','log'],true)?($_GET['tab']??'aktif'):'aktif';
$actor=current_actor();
if($_SERVER['REQUEST_METHOD']==='POST'){
  $act=$_POST['action']??'';$id=(int)($_POST['id']??0);
  if($act==='archive')[$ok,$m]=archive_order($conn,$id,$_POST['alasan']??'',$actor);
  elseif($act==='restore')[$ok,$m]=restore_order($conn,$id,$actor);
  elseif($act==='purge')[$ok,$m]=purge_order($conn,$id,$actor);
  elseif($act==='archive_period'){
    if(($_POST['konfirmasi']??'')!=='1'){$ok=false;$m='Arsip periode dibatalkan: konfirmasi tidak dicentang.';}
    else{$j=in_array($_POST['jenis']??'',['online','offline'],true)?$_POST['jenis']:'semua';[$ok,$m]=archive_orders_by_period($conn,$_POST['from']??'',$_POST['to']??'',$j,$actor);}
  }else{$ok=false;$m='Aksi tidak dikenal.';}
  flash($ok?'ok':'err',$m);redirect(aurl('arsip').'&tab='.($act==='archive_period'?'periode':($act==='archive'?'aktif':'arsip')));
}
function arsip_tabs($tab){$t=['aktif'=>'Riwayat Aktif','arsip'=>'Arsip','periode'=>'Arsip per Periode','log'=>'Log Penghapusan'];$o='<div class="action-row" style="margin-bottom:15px">';foreach($t as $k=>$l)$o.='<a class="btn btn-sm '.($tab===$k?'':'btn-outline').'" href="'.aurl('arsip').'&tab='.$k.'">'.$l.'</a>';return $o.'</div>';}
?>
<div class="admin-title"><h1>Kelola Data &amp; Arsip</h1></div>
<?php if($m=flash('ok')):?><div class="alert"><?=e($m)?></div><?php endif;?><?php if($m=flash('err')):?><div class="alert error"><?=e($m)?></div><?php endif;?>
<div class="card" style="margin-bottom:18px"><p class="muted" style="margin:0"><b>Aman untuk laporan:</b> pesanan yang diarsipkan hanya disembunyikan dari daftar operasional dan pelanggan, tetapi <b>tetap dihitung</b> di laporan penjualan &amp; keuangan. Pesanan yang sudah <b>Lunas</b> tidak dapat dihapus permanen (wajib disimpan untuk pembukuan). Hapus permanen hanya untuk pesanan arsip yang belum pernah lunas.</p></div>
<?=arsip_tabs($tab)?>
<?php if($tab==='aktif'):
 [$from,$to]=report_period();if(!isset($_GET['from']))$from=date('Y-m-d',strtotime('-30 days'));
 $jenis=in_array($_GET['jenis']??'',['online','offline'],true)?$_GET['jenis']:'semua';
 $rows=db_all($conn,"SELECT p.id,p.no_pesanan,p.tanggal,p.total,p.status,p.tracking_status,p.dikonfirmasi_pada,pl.nama,".sql_pay_status('p')." pay FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id WHERE p.deleted_at IS NULL AND DATE(p.tanggal) BETWEEN ? AND ?".sql_jenis_filter($jenis,'p')." ORDER BY p.id DESC LIMIT 300",'ss',$from,$to);?>
<form method="get" class="action-row" style="margin-bottom:15px"><input type="hidden" name="page" value="arsip"><input type="hidden" name="tab" value="aktif"><label>Dari <input type="date" name="from" value="<?=e($from)?>"></label><label>Sampai <input type="date" name="to" value="<?=e($to)?>"></label><label>Jenis <select name="jenis"><?php foreach(['semua'=>'Semua','online'=>'Online','offline'=>'Offline'] as $k=>$l):?><option value="<?=$k?>" <?=$jenis===$k?'selected':''?>><?=$l?></option><?php endforeach;?></select></label><button class="btn">Tampilkan</button></form>
<div class="card table-wrap"><table class="table"><tr><th>No / Pelanggan</th><th>Tanggal</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Tracking</th><th>Aksi</th></tr>
<?php foreach($rows as $r):?><tr><td><b><?=e($r['no_pesanan'])?></b><br><?=e($r['nama'])?></td><td><?=e(fmt_dt($r['tanggal']))?></td><td><?=rupiah($r['total'])?></td><td><?=payment_badge($r['pay'])?></td><td><?=badge_status($r['status'])?></td><td><?=is_online_order($r['no_pesanan'])?badge_status($r['tracking_status']?:'Pesanan Diterima'):'—'?></td>
<td><?php if(order_is_archivable($r['status'],$r['pay'])):?><form method="post"><input type="hidden" name="action" value="archive"><input type="hidden" name="id" value="<?=$r['id']?>"><input name="alasan" placeholder="Alasan (opsional)" style="max-width:150px"> <button class="btn btn-sm btn-danger" data-confirm="Arsipkan pesanan <?=e($r['no_pesanan'])?>? Data tetap dihitung di laporan keuangan dan bisa dipulihkan.">Arsipkan</button></form><?php else:?><small class="muted">Sudah dibayar &amp; masih berjalan</small><?php endif;?></td></tr>
<?php endforeach; if(!$rows):?><tr><td colspan="7" class="muted">Tidak ada pesanan pada filter ini.</td></tr><?php endif;?></table></div>

<?php elseif($tab==='arsip'):
 $rows=db_all($conn,"SELECT p.id,p.no_pesanan,p.tanggal,p.total,p.status,p.deleted_at,p.deleted_by,p.delete_reason,pl.nama,".sql_pay_status('p')." pay FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id WHERE p.deleted_at IS NOT NULL ORDER BY p.deleted_at DESC LIMIT 300");?>
<div class="card table-wrap"><table class="table"><tr><th>No / Pelanggan</th><th>Total</th><th>Pembayaran</th><th>Status</th><th>Diarsipkan</th><th>Aksi</th></tr>
<?php foreach($rows as $r):?><tr><td><b><?=e($r['no_pesanan'])?></b><br><?=e($r['nama'])?></td><td><?=rupiah($r['total'])?></td><td><?=payment_badge($r['pay'])?></td><td><?=badge_status($r['status'])?></td><td><?=e(fmt_dt($r['deleted_at']))?><br><small><?=e($r['deleted_by'])?><br><?=e($r['delete_reason'])?></small></td>
<td><form method="post" style="display:inline"><input type="hidden" name="action" value="restore"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-outline" data-confirm="Pulihkan pesanan ini ke daftar aktif?">Pulihkan</button></form>
<?php if($r['pay']!=='Lunas'):?><form method="post" style="display:inline"><input type="hidden" name="action" value="purge"><input type="hidden" name="id" value="<?=$r['id']?>"><button class="btn btn-sm btn-danger" data-confirm="HAPUS PERMANEN pesanan <?=e($r['no_pesanan'])?>? Tindakan ini tidak dapat dibatalkan.">Hapus Permanen</button></form><?php else:?><br><small class="muted">Lunas: wajib disimpan</small><?php endif;?></td></tr>
<?php endforeach; if(!$rows):?><tr><td colspan="6" class="muted">Arsip kosong.</td></tr><?php endif;?></table></div>

<?php elseif($tab==='periode'):
 $from=valid_date($_GET['from']??'')?$_GET['from']:date('Y-m-01',strtotime('-1 month'));$to=valid_date($_GET['to']??'')?$_GET['to']:date('Y-m-t',strtotime('-1 month'));
 if($from>$to)[$from,$to]=[$to,$from];
 $jenis=in_array($_GET['jenis']??'',['online','offline'],true)?$_GET['jenis']:'semua';$f=sql_jenis_filter($jenis,'p');
 $prev=db_one($conn,"SELECT COUNT(*) n,COALESCE(SUM(p.total),0) tot,COALESCE(SUM(EXISTS(SELECT 1 FROM pembayaran pb WHERE pb.pesanan_id=p.id AND pb.status='Lunas')),0) lunas FROM pesanan p WHERE p.deleted_at IS NULL AND DATE(p.tanggal) BETWEEN ? AND ? AND ".sql_archivable('p').$f,'ss',$from,$to);
 $skip=db_one($conn,"SELECT COUNT(*) n FROM pesanan p WHERE p.deleted_at IS NULL AND DATE(p.tanggal) BETWEEN ? AND ? AND NOT ".sql_archivable('p').$f,'ss',$from,$to)['n'];?>
<div class="card" style="margin-bottom:18px"><h2>Arsipkan riwayat berdasarkan periode</h2>
<form method="get" class="action-row"><input type="hidden" name="page" value="arsip"><input type="hidden" name="tab" value="periode"><label>Dari <input type="date" name="from" value="<?=e($from)?>"></label><label>Sampai <input type="date" name="to" value="<?=e($to)?>"></label><label>Jenis <select name="jenis"><?php foreach(['semua'=>'Semua','online'=>'Online','offline'=>'Offline'] as $k=>$l):?><option value="<?=$k?>" <?=$jenis===$k?'selected':''?>><?=$l?></option><?php endforeach;?></select></label><button class="btn btn-outline">Pratinjau</button></form></div>
<div class="card confirm-box"><h3>Pratinjau</h3>
<p>Periode <b><?=e($from)?></b> s/d <b><?=e($to)?></b> (<?=e($jenis)?>): <b><?=(int)$prev['n']?></b> pesanan akan diarsipkan, total nilai <b><?=rupiah($prev['tot'])?></b> (<?=(int)$prev['lunas']?> di antaranya lunas — tetap dihitung di laporan).</p>
<?php if($skip>0):?><p class="muted"><?=$skip?> pesanan dilewati karena sudah dibayar dan masih berjalan.</p><?php endif;?>
<?php if($prev['n']>0):?><form method="post"><input type="hidden" name="action" value="archive_period"><input type="hidden" name="from" value="<?=e($from)?>"><input type="hidden" name="to" value="<?=e($to)?>"><input type="hidden" name="jenis" value="<?=e($jenis)?>">
<label style="display:block;margin:8px 0"><input type="checkbox" name="konfirmasi" value="1" required> Saya mengerti pesanan ini akan disembunyikan dari daftar (dapat dipulihkan satu per satu).</label>
<button class="btn btn-danger" data-confirm="Arsipkan <?=(int)$prev['n']?> pesanan pada periode ini?">Arsipkan <?=(int)$prev['n']?> Pesanan</button></form><?php else:?><p>Tidak ada pesanan yang dapat diarsipkan pada periode ini.</p><?php endif;?></div>

<?php else: $rows=db_all($conn,"SELECT * FROM audit_hapus ORDER BY id DESC LIMIT 200");?>
<div class="card table-wrap"><table class="table"><tr><th>Waktu</th><th>Aksi</th><th>Objek</th><th>Referensi</th><th>Keterangan</th><th>Oleh</th></tr>
<?php foreach($rows as $r):?><tr><td><?=e(fmt_dt($r['dibuat_pada']))?></td><td><?=e($r['aksi'])?></td><td><?=e($r['objek'])?></td><td><?=e($r['referensi'])?></td><td><?=e($r['ringkasan'])?></td><td><?=e($r['oleh'])?></td></tr>
<?php endforeach; if(!$rows):?><tr><td colspan="6" class="muted">Belum ada aktivitas penghapusan.</td></tr><?php endif;?></table></div>
<?php endif;?>
