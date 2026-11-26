<?php defined('ADMIN_PAGE') or exit;
if($_SERVER['REQUEST_METHOD']==='POST'){
  $kode=trim($_POST['kode']??'');$jenis=trim($_POST['jenis']??'');$periode=trim($_POST['periode']??'');$nom=(float)($_POST['nominal']??0);
  $tgl=valid_date($_POST['tanggal']??'')?$_POST['tanggal']:date('Y-m-d');$ket=trim($_POST['keterangan']??'');
  if($kode===''||$jenis===''||$nom<=0){flash('err','Kode, jenis biaya, dan nominal (lebih dari 0) wajib diisi.');}
  else{try{$st=$conn->prepare("INSERT INTO pengeluaran(kode_biaya,jenis_biaya,periode,nominal,tanggal,keterangan) VALUES(?,?,?,?,?,?)");$st->bind_param('sssdss',$kode,$jenis,$periode,$nom,$tgl,$ket);$st->execute();flash('ok','Pengeluaran dicatat.');}
  catch(Throwable $e){flash('err','Gagal menyimpan: kode biaya mungkin sudah dipakai.');}}
  redirect(aurl('pengeluaran'));
}
$rows=$conn->query("SELECT * FROM pengeluaran ORDER BY tanggal DESC,id DESC");?>
<div class="admin-title"><h1>Pengeluaran Operasional</h1></div>
<?php if($m=flash('ok')):?><div class="alert"><?=e($m)?></div><?php endif;?><?php if($m=flash('err')):?><div class="alert error"><?=e($m)?></div><?php endif;?>
<div class="card" style="margin-bottom:18px"><form method="post" class="form"><div class="grid grid-3"><label>Kode<input name="kode" placeholder="OP009" required></label><label>Jenis Biaya<input name="jenis" required></label><label>Periode<input name="periode" value="bulanan"></label><label>Nominal<input type="number" name="nominal" min="1" required></label><label>Tanggal<input type="date" name="tanggal" value="<?=date('Y-m-d')?>" required></label><label>Keterangan<input name="keterangan"></label></div><button class="btn">Tambah Pengeluaran</button></form></div>
<div class="card table-wrap"><table class="table"><tr><th>Kode</th><th>Jenis</th><th>Periode</th><th>Nominal</th><th>Tanggal</th><th>Keterangan</th></tr><?php while($r=$rows->fetch_assoc()):?><tr><td><?=e($r['kode_biaya'])?></td><td><?=e($r['jenis_biaya'])?></td><td><?=e($r['periode'])?></td><td><?=rupiah($r['nominal'])?></td><td><?=e($r['tanggal'])?></td><td><?=e($r['keterangan'])?></td></tr><?php endwhile;?></table></div>
