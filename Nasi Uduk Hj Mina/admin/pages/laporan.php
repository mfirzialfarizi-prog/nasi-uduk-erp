<?php defined('ADMIN_PAGE') or exit;
[$from,$to]=report_period();
$tabs=['penjualan'=>'Penjualan','keuangan'=>'Keuangan','pembayaran'=>'Pembayaran','online'=>'Pesanan Online','riwayat'=>'Riwayat Transaksi'];
$tab=isset($tabs[$_GET['tab']??''])?$_GET['tab']:'penjualan';
$real=sql_realized('p');$rd=sql_realized_date('p');
$jenis=in_array($_GET['jenis']??'',['online','offline'],true)?$_GET['jenis']:'semua';
$base=aurl('laporan').'&tab='.$tab;
$presets=['Hari ini'=>[date('Y-m-d'),date('Y-m-d')],'7 hari'=>[date('Y-m-d',strtotime('-6 days')),date('Y-m-d')],'Bulan ini'=>[date('Y-m-01'),date('Y-m-d')],
 'Bulan lalu'=>[date('Y-m-01',strtotime('first day of last month')),date('Y-m-t',strtotime('last day of last month'))],'Tahun ini'=>[date('Y-01-01'),date('Y-m-d')]];
function kpi($label,$val,$small=false){return '<div class="kpi"><small>'.e($label).'</small><strong'.($small?' style="font-size:14px"':'').'>'.$val.'</strong></div>';}
function order_rows($rows,$cols){
  echo '<div class="card table-wrap"><table class="table"><tr>';foreach($cols as $c)echo '<th>'.e($c[1]).'</th>';echo '</tr>';
  foreach($rows as $r){echo '<tr>';foreach($cols as $c){$k=$c[0];
    switch($k){
     case 'tanggal':echo '<td>'.e(fmt_dt($r['tanggal'])).'</td>';break;
     case 'no':echo '<td><b>'.e($r['no_pesanan']).'</b>'.(!empty($r['deleted_at'])?' <span class="pill-orange">Arsip</span>':'').'</td>';break;
     case 'jenis':echo '<td>'.(is_online_order($r['no_pesanan'])?'Online':'Offline').'</td>';break;
     case 'total':echo '<td>'.rupiah($r['total']).'</td>';break;
     case 'pay':echo '<td>'.payment_badge($r['pay']).'</td>';break;
     case 'status':echo '<td>'.badge_status($r['status']).'</td>';break;
     case 'tracking':echo '<td>'.(is_online_order($r['no_pesanan'])?badge_status($r['tracking_status']?:'Pesanan Diterima'):'—').'</td>';break;
     case 'diverif':echo '<td>'.e(fmt_dt($r['diverifikasi_pada']??null)).'</td>';break;
     case 'konfirmasi':echo '<td>'.e(fmt_dt($r['dikonfirmasi_pada'])).'</td>';break;
     case 'upd':echo '<td>'.e(fmt_dt($r['tracking_updated_at'])).'</td>';break;
     default:echo '<td>'.e($r[$k]??'—').'</td>';}
  }echo '</tr>';}
  if(!$rows)echo '<tr><td colspan="'.count($cols).'" class="muted">Tidak ada data pada periode ini.</td></tr>';
  echo '</table></div>';
}
?>
<div class="admin-title"><h1>Laporan</h1></div>
<div class="action-row" style="margin-bottom:12px"><?php foreach($tabs as $k=>$l):?><a class="btn btn-sm <?=$tab===$k?'':'btn-outline'?>" href="<?=aurl('laporan').'&tab='.$k.'&from='.$from.'&to='.$to?>"><?=$l?></a><?php endforeach;?></div>
<div class="filter"><form class="action-row" method="get"><input type="hidden" name="page" value="laporan"><input type="hidden" name="tab" value="<?=e($tab)?>">
<label>Dari <input type="date" name="from" value="<?=e($from)?>"></label><label>Sampai <input type="date" name="to" value="<?=e($to)?>"></label>
<?php if($tab==='riwayat'):?><label>Jenis <select name="jenis"><?php foreach(['semua'=>'Semua','online'=>'Online','offline'=>'Offline'] as $k=>$l):?><option value="<?=$k?>" <?=$jenis===$k?'selected':''?>><?=$l?></option><?php endforeach;?></select></label><?php endif;?>
<button class="btn">Tampilkan</button></form>
<div class="action-row" style="margin-top:8px"><?php foreach($presets as $l=>$d):?><a class="btn btn-sm btn-outline" href="<?=$base.'&from='.$d[0].'&to='.$d[1]?>"><?=$l?></a><?php endforeach;?></div></div>
<p class="muted" style="margin:10px 0">Periode: <b><?=e($from)?></b> s/d <b><?=e($to)?></b>. Semua angka dihitung langsung dari database; transaksi yang diarsipkan tetap dihitung.</p>

<?php if($tab==='penjualan'):
 $s=db_one($conn,"SELECT COUNT(*) jml,COALESCE(SUM(p.total),0) tot,COALESCE(AVG(p.total),0) rata,COALESCE(SUM(p.no_pesanan LIKE 'WEB-%'),0) jo,COALESCE(SUM(CASE WHEN p.no_pesanan LIKE 'WEB-%' THEN p.total END),0) `to` FROM pesanan p WHERE $real AND $rd BETWEEN ? AND ?",'ss',$from,$to);
 $pend=db_one($conn,"SELECT COUNT(*) jml,COALESCE(SUM(p.total),0) tot FROM pesanan p WHERE p.status NOT IN ('Selesai','Dibatalkan') AND EXISTS(SELECT 1 FROM pembayaran pb WHERE pb.pesanan_id=p.id AND pb.status='Lunas') AND DATE(p.tanggal) BETWEEN ? AND ?",'ss',$from,$to);
 $arc=db_one($conn,"SELECT COUNT(*) n FROM pesanan p WHERE $real AND $rd BETWEEN ? AND ? AND p.deleted_at IS NOT NULL",'ss',$from,$to)['n'];
 $daily=db_all($conn,"SELECT $rd AS t,COUNT(*) jml,SUM(p.total) tot FROM pesanan p WHERE $real AND $rd BETWEEN ? AND ? GROUP BY t ORDER BY t",'ss',$from,$to);
 $top=db_all($conn,"SELECT m.nama_menu,SUM(d.jumlah) qty,SUM(d.subtotal) total FROM detail_pesanan d JOIN menu m ON m.id=d.menu_id JOIN pesanan p ON p.id=d.pesanan_id WHERE $real AND $rd BETWEEN ? AND ? GROUP BY d.menu_id,m.nama_menu ORDER BY qty DESC LIMIT 10",'ss',$from,$to);
 $met=db_all($conn,"SELECT COALESCE(mp.metode_pembayaran,'-') metode,COUNT(*) jml,SUM(p.total) tot FROM pesanan p LEFT JOIN metode_pembayaran mp ON mp.id=p.metode_bayar_id WHERE $real AND $rd BETWEEN ? AND ? GROUP BY mp.id ORDER BY tot DESC",'ss',$from,$to);?>
<div class="kpi-grid"><?=kpi('Total Penjualan',rupiah($s['tot']))?><?=kpi('Jumlah Transaksi',(int)$s['jml'])?><?=kpi('Rata-rata Transaksi',rupiah($s['rata']))?><?=kpi('Dari Pesanan Online',(int)$s['jo'].' • '.rupiah($s['to']))?></div>
<div class="notice" style="margin-top:14px">Penjualan = pesanan <b>Lunas dan Selesai</b>. Pesanan online dihitung setelah pelanggan mengonfirmasi penerimaan. Sudah dibayar tetapi belum selesai (belum masuk penjualan): <b><?=(int)$pend['jml']?></b> pesanan, <b><?=rupiah($pend['tot'])?></b>.<?=$arc>0?" Termasuk $arc transaksi yang sudah diarsipkan.":''?></div>
<div class="grid grid-2" style="margin-top:18px"><div class="card"><h2>Laporan Harian</h2><div class="table-wrap"><table class="table"><tr><th>Tanggal</th><th>Transaksi</th><th>Penjualan</th></tr><?php foreach($daily as $r):?><tr><td><?=e($r['t'])?></td><td><?=$r['jml']?></td><td><?=rupiah($r['tot'])?></td></tr><?php endforeach;if(!$daily):?><tr><td colspan="3" class="muted">Belum ada penjualan.</td></tr><?php endif;?></table></div></div>
<div class="card"><h2>Menu Terlaris</h2><div class="table-wrap"><table class="table"><tr><th>Menu</th><th>Qty</th><th>Penjualan</th></tr><?php foreach($top as $r):?><tr><td><?=e($r['nama_menu'])?></td><td><?=$r['qty']?></td><td><?=rupiah($r['total'])?></td></tr><?php endforeach;if(!$top):?><tr><td colspan="3" class="muted">Belum ada data.</td></tr><?php endif;?></table></div>
<h2 style="margin-top:18px">Per Metode Pembayaran</h2><div class="table-wrap"><table class="table"><tr><th>Metode</th><th>Transaksi</th><th>Total</th></tr><?php foreach($met as $r):?><tr><td><?=e($r['metode'])?></td><td><?=$r['jml']?></td><td><?=rupiah($r['tot'])?></td></tr><?php endforeach;if(!$met):?><tr><td colspan="3" class="muted">Belum ada data.</td></tr><?php endif;?></table></div></div></div>

<?php elseif($tab==='keuangan'):
 $in=db_one($conn,"SELECT COALESCE(SUM(p.total),0) x FROM pesanan p WHERE $real AND $rd BETWEEN ? AND ?",'ss',$from,$to)['x'];
 $out=db_one($conn,"SELECT COALESCE(SUM(nominal),0) x FROM pengeluaran WHERE tanggal BETWEEN ? AND ?",'ss',$from,$to)['x'];
 $pend=db_one($conn,"SELECT COALESCE(SUM(p.total),0) x FROM pesanan p WHERE p.status NOT IN ('Selesai','Dibatalkan') AND EXISTS(SELECT 1 FROM pembayaran pb WHERE pb.pesanan_id=p.id AND pb.status='Lunas') AND DATE(p.tanggal) BETWEEN ? AND ?",'ss',$from,$to)['x'];
 $byDate=[];
 foreach(db_all($conn,"SELECT $rd AS t,SUM(p.total) x FROM pesanan p WHERE $real AND $rd BETWEEN ? AND ? GROUP BY t",'ss',$from,$to) as $r)$byDate[$r['t']]['in']=(float)$r['x'];
 foreach(db_all($conn,"SELECT tanggal t,SUM(nominal) x FROM pengeluaran WHERE tanggal BETWEEN ? AND ? GROUP BY tanggal",'ss',$from,$to) as $r)$byDate[$r['t']]['out']=(float)$r['x'];
 ksort($byDate);
 $exp=db_all($conn,"SELECT * FROM pengeluaran WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal DESC,id DESC",'ss',$from,$to);
 $acc=$conn->query("SELECT * FROM akun_rekening ORDER BY kode_akun");?>
<div class="kpi-grid"><?=kpi('Pemasukan (Penjualan)',rupiah($in))?><?=kpi('Pengeluaran',rupiah($out))?><?=kpi('Selisih (Pemasukan − Pengeluaran)',rupiah($in-$out))?><?=kpi('Lunas, belum selesai',rupiah($pend))?></div>
<div class="notice" style="margin-top:14px">Pemasukan hanya dari pesanan <b>Lunas dan Selesai</b>. Dana dari pesanan yang sudah lunas tetapi belum dikonfirmasi pelanggan ditampilkan terpisah pada kartu <i>Lunas, belum selesai</i>. Pengeluaran dihitung dari tanggal pada menu Pengeluaran.</div>
<div class="grid grid-2" style="margin-top:18px"><div class="card"><h2>Arus Kas Harian</h2><div class="table-wrap"><table class="table"><tr><th>Tanggal</th><th>Pemasukan</th><th>Pengeluaran</th><th>Selisih</th></tr>
<?php foreach($byDate as $t=>$v):$i=$v['in']??0;$o=$v['out']??0;?><tr><td><?=e($t)?></td><td><?=rupiah($i)?></td><td><?=rupiah($o)?></td><td><?=rupiah($i-$o)?></td></tr><?php endforeach;if(!$byDate):?><tr><td colspan="4" class="muted">Tidak ada transaksi pada periode ini.</td></tr><?php endif;?></table></div></div>
<div class="card"><h2>Rincian Pengeluaran</h2><div class="table-wrap"><table class="table"><tr><th>Tanggal</th><th>Jenis</th><th>Nominal</th></tr><?php foreach($exp as $r):?><tr><td><?=e($r['tanggal'])?></td><td><?=e($r['jenis_biaya'])?></td><td><?=rupiah($r['nominal'])?></td></tr><?php endforeach;if(!$exp):?><tr><td colspan="3" class="muted">Tidak ada pengeluaran.</td></tr><?php endif;?></table></div></div></div>
<div class="card" style="margin-top:18px"><h2>Saldo Awal / Akun</h2><table class="table"><tr><th>Kode</th><th>Akun</th><th>Kelompok</th><th>Saldo Awal</th></tr><?php while($r=$acc->fetch_assoc()):?><tr><td><?=e($r['kode_akun'])?></td><td><?=e($r['nama_akun'])?></td><td><?=e($r['kelompok'])?></td><td><?=rupiah($r['saldo_awal'])?></td></tr><?php endwhile;?></table></div>

<?php elseif($tab==='pembayaran'):
 $sum=[];foreach(db_all($conn,"SELECT b.status,COUNT(*) n,COALESCE(SUM(b.total_bayar),0) tot FROM pembayaran b JOIN pesanan p ON p.id=b.pesanan_id WHERE DATE(p.tanggal) BETWEEN ? AND ? GROUP BY b.status",'ss',$from,$to) as $r)$sum[$r['status']]=$r;
 $met=db_all($conn,"SELECT COALESCE(b.metode,'-') metode,COUNT(*) n,SUM(b.total_bayar) tot FROM pembayaran b JOIN pesanan p ON p.id=b.pesanan_id WHERE b.status='Lunas' AND DATE(p.tanggal) BETWEEN ? AND ? GROUP BY b.metode ORDER BY tot DESC",'ss',$from,$to);
 $rows=db_all($conn,"SELECT b.kode_pembayaran,b.metode,b.total_bayar total,b.status pay,b.diverifikasi_pada,b.keterangan_verifikasi,p.no_pesanan,p.tanggal,p.status,p.deleted_at,pl.nama FROM pembayaran b JOIN pesanan p ON p.id=b.pesanan_id JOIN pelanggan pl ON pl.id=p.pelanggan_id WHERE DATE(p.tanggal) BETWEEN ? AND ? ORDER BY b.id DESC LIMIT 500",'ss',$from,$to);?>
<div class="kpi-grid"><?php foreach(payment_statuses() as $st):?><?=kpi(payment_status_label($st),(int)($sum[$st]['n']??0).' • '.rupiah($sum[$st]['tot']??0))?><?php endforeach;?></div>
<p class="muted" style="margin:10px 0">Berdasarkan tanggal pesanan. Total Lunas per metode:</p>
<div class="card table-wrap" style="margin-bottom:18px"><table class="table"><tr><th>Metode</th><th>Transaksi</th><th>Total Lunas</th></tr><?php foreach($met as $r):?><tr><td><?=e($r['metode'])?></td><td><?=$r['n']?></td><td><?=rupiah($r['tot'])?></td></tr><?php endforeach;if(!$met):?><tr><td colspan="3" class="muted">Belum ada pembayaran lunas.</td></tr><?php endif;?></table></div>
<?php order_rows($rows,[['kode_pembayaran','Kode'],['tanggal','Tanggal Pesanan'],['no','Pesanan'],['nama','Pelanggan'],['metode','Metode'],['total','Total'],['pay','Status Bayar'],['diverif','Diverifikasi'],['status','Status Pesanan']]);?>

<?php elseif($tab==='online'):
 $cnt=[];foreach(db_all($conn,"SELECT p.tracking_status s,COUNT(*) n FROM pesanan p WHERE p.no_pesanan LIKE 'WEB-%' AND DATE(p.tanggal) BETWEEN ? AND ? GROUP BY p.tracking_status",'ss',$from,$to) as $r)$cnt[$r['s']]=$r['n'];
 $tot=db_one($conn,"SELECT COUNT(*) n,COALESCE(SUM(p.total),0) t FROM pesanan p WHERE p.no_pesanan LIKE 'WEB-%' AND DATE(p.tanggal) BETWEEN ? AND ?",'ss',$from,$to);
 $rows=db_all($conn,"SELECT p.no_pesanan,p.tanggal,p.total,p.status,p.tracking_status,p.kurir,p.tracking_updated_at,p.dikonfirmasi_pada,p.deleted_at,pl.nama,".sql_pay_status('p')." pay FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id WHERE p.no_pesanan LIKE 'WEB-%' AND DATE(p.tanggal) BETWEEN ? AND ? ORDER BY p.id DESC LIMIT 500",'ss',$from,$to);?>
<div class="kpi-grid"><?=kpi('Total Pesanan Online',(int)$tot['n'])?><?=kpi('Nilai Pesanan',rupiah($tot['t']))?><?=kpi('Telah Sampai (menunggu konfirmasi)',(int)($cnt['Pesanan Telah Sampai']??0))?><?=kpi('Selesai',(int)($cnt['Pesanan Selesai']??0))?></div>
<div class="card" style="margin:14px 0"><b>Jumlah per tahap tracking:</b> <?php foreach(tracking_steps() as $s):?><span class="pill-orange" style="margin:3px;display:inline-block"><?=e($s)?>: <?=(int)($cnt[$s]??0)?></span><?php endforeach;?></div>
<?php order_rows($rows,[['tanggal','Tanggal'],['no','No Pesanan'],['nama','Pelanggan'],['total','Total'],['pay','Pembayaran'],['status','Status'],['tracking','Tracking'],['kurir','Kurir'],['upd','Update Terakhir'],['konfirmasi','Dikonfirmasi Diterima']]);?>

<?php else:
 $rows=db_all($conn,"SELECT p.no_pesanan,p.tanggal,p.total,p.status,p.tracking_status,p.dikonfirmasi_pada,p.deleted_at,pl.nama,COALESCE(mp.metode_pembayaran,'-') metode,".sql_pay_status('p')." pay FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id LEFT JOIN metode_pembayaran mp ON mp.id=p.metode_bayar_id WHERE DATE(p.tanggal) BETWEEN ? AND ?".sql_jenis_filter($jenis,'p')." ORDER BY p.id DESC LIMIT 500",'ss',$from,$to);
 $n=count($rows);$sumReal=0;foreach($rows as $r)if($r['status']==='Selesai'&&$r['pay']==='Lunas')$sumReal+=$r['total'];?>
<div class="kpi-grid"><?=kpi('Jumlah Transaksi',$n.($n>=500?' (maks. 500 ditampilkan)':''))?><?=kpi('Lunas & Selesai',rupiah($sumReal))?></div>
<p class="muted" style="margin:10px 0">Riwayat semua transaksi (online &amp; offline), termasuk yang diarsipkan (diberi label <i>Arsip</i>).</p>
<?php order_rows($rows,[['tanggal','Tanggal'],['no','No Transaksi'],['jenis','Jenis'],['nama','Pelanggan'],['metode','Metode'],['total','Total'],['pay','Pembayaran'],['status','Status Pesanan'],['tracking','Tracking'],['konfirmasi','Dikonfirmasi Diterima']]);?>
<?php endif;?>
