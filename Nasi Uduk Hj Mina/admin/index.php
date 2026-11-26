<?php
require_once __DIR__.'/header.php';
define('ADMIN_PAGE',true);

if($apage==='dashboard'){
 require __DIR__.'/pages/dashboard.php';
}elseif($apage==='promo'){
 $promo=$conn->query("SELECT * FROM promo ORDER BY id DESC LIMIT 1")->fetch_assoc();
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $namaPromo=trim($_POST['nama_promo']??'');
  if($namaPromo==='') $namaPromo='Promo Jumat Berkah';
  $namaPromo=function_exists('mb_substr') ? mb_substr($namaPromo,0,150) : substr($namaPromo,0,150);
  $hari=$_POST['hari_promo']??'Jumat';
  $hariValid=['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
  $status=($_POST['status']??'Nonaktif')==='Aktif'?'Aktif':'Nonaktif';
  $diskon=(float)($_POST['diskon']??10);
  $diskon=max(0,min(100,$diskon));
  $menuIds=array_values(array_unique(array_filter(array_map('intval',$_POST['menu_ids']??[]),fn($v)=>$v>0)));
  if(!in_array($hari,$hariValid,true)) $hari='Jumat';
  $namaPromo=promo_nama_tampil($namaPromo,$hari);
  $conn->begin_transaction();
  try {
   if($promo){
    $pid=(int)$promo['id'];
    $st=$conn->prepare("UPDATE promo SET judul=?,deskripsi='Promo yang dapat diatur oleh admin.',diskon=?,hari_promo=?,status=? WHERE id=?");
    $st->bind_param('sdssi',$namaPromo,$diskon,$hari,$status,$pid);$st->execute();
   } else {
    $st=$conn->prepare("INSERT INTO promo(judul,deskripsi,diskon,hari_promo,status) VALUES(?,'Promo yang dapat diatur oleh admin.',?,?,?)");
    $st->bind_param('sdss',$namaPromo,$diskon,$hari,$status);$st->execute();$pid=(int)$conn->insert_id;
   }
   $st=$conn->prepare("DELETE FROM promo_menu WHERE promo_id=?");$st->bind_param('i',$pid);$st->execute();
   $ins=$conn->prepare("INSERT INTO promo_menu(promo_id,menu_id) SELECT ?,id FROM menu WHERE id=?");
   foreach($menuIds as $mid){$ins->bind_param('ii',$pid,$mid);$ins->execute();}
   $conn->commit();flash('ok','Pengaturan promo berhasil disimpan.');
  } catch(Throwable $e){$conn->rollback();error_log('Simpan promo: '.$e->getMessage());flash('err','Pengaturan promo gagal disimpan. Pastikan database sudah diperbarui.');}
  redirect(aurl('promo'));
 }
 $promo=$conn->query("SELECT * FROM promo ORDER BY id DESC LIMIT 1")->fetch_assoc();
 $hariAktif=$promo['hari_promo']??'Jumat';$statusAktif=$promo['status']??'Aktif';$diskonAktif=(float)($promo['diskon']??10);
 $selectedPromoMenus=$promo?promo_jumat_menu_ids($conn,(int)$promo['id']):[];
 $allPromoMenus=$conn->query("SELECT id,kode_menu,nama_menu,harga_jual,status FROM menu ORDER BY nama_menu");
?>
<style>
.promo-menu-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 16px;margin-top:8px}
.promo-menu-item{display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid #e5e7eb;border-radius:8px;background:#fff;font-weight:500;line-height:1.35;cursor:pointer;margin:0}
.promo-menu-item input[type="checkbox"]{flex:0 0 16px;width:16px;height:16px;margin:0;cursor:pointer}
.promo-menu-text{display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:6px;width:100%;min-width:0}
.promo-menu-name{word-break:break-word}
.promo-menu-price{font-weight:600;white-space:nowrap}
@media(max-width:640px){.promo-menu-grid{grid-template-columns:1fr}}
</style>
<div class="admin-title"><h1>Pengaturan Promo</h1></div>
<?php if($m=flash('ok')):?><div class="alert"><?=e($m)?></div><?php endif;?><?php if($m=flash('err')):?><div class="alert error"><?=e($m)?></div><?php endif;?>
<div class="card" style="max-width:850px"><h2>Pengaturan Promo Mingguan</h2><p>Atur hari, persentase diskon, dan menu yang mengikuti promo. Perubahan otomatis digunakan pada katalog, keranjang, dan checkout pelanggan.</p><form method="post" class="form"><?=csrf_field()?>
<label>Nama Promo<input type="text" name="nama_promo" maxlength="150" value="<?=e(promo_nama_tampil($promo['judul']??'Promo Jumat Berkah',$hariAktif))?>" placeholder="Masukkan nama promo" required></label>
<label>Hari Berlakunya Promo<select name="hari_promo"><?php foreach(['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'] as $h):?><option value="<?=$h?>" <?=$hariAktif===$h?'selected':''?>><?=$h?></option><?php endforeach;?></select></label>
<label>Persentase Diskon (%)<input type="number" name="diskon" min="0" max="100" step="0.01" value="<?=e($diskonAktif)?>" required></label>
<label>Status Promo<select name="status"><option value="Aktif" <?=$statusAktif==='Aktif'?'selected':''?>>Aktif</option><option value="Nonaktif" <?=$statusAktif==='Nonaktif'?'selected':''?>>Nonaktif</option></select></label>
<label>Menu yang Mendapatkan Diskon</label>
<div class="promo-menu-grid">
<?php while($pm=$allPromoMenus->fetch_assoc()):?>
<label class="promo-menu-item">
<input type="checkbox" name="menu_ids[]" value="<?=(int)$pm['id']?>" <?=in_array((int)$pm['id'],$selectedPromoMenus,true)?'checked':''?>>
<span class="promo-menu-text">
<span class="promo-menu-name"><?=e($pm['nama_menu'])?></span>
<span class="promo-menu-price"><?=rupiah($pm['harga_jual'])?></span>
</span>
</label>
<?php endwhile;?>
</div>
<p class="muted">Diskon hanya berlaku pada hari yang dipilih dan hanya untuk menu yang dicentang. Kosongkan pilihan menu jika tidak ada menu yang ingin dipromosikan.</p><button class="btn">Simpan Pengaturan</button></form></div>
<?php
}elseif($apage==='ulasan'){
 $rows=$conn->query("SELECT u.*,m.nama_menu,p.no_pesanan,pl.nama pelanggan FROM ulasan_menu u JOIN menu m ON m.id=u.menu_id JOIN pesanan p ON p.id=u.pesanan_id JOIN pelanggan pl ON pl.id=u.pelanggan_id ORDER BY u.dibuat_pada DESC");
?>
<div class="admin-title"><h1>Penilaian &amp; Ulasan Makanan</h1></div>
<div class="card table-wrap"><table class="table"><tr><th>Tanggal</th><th>Pelanggan</th><th>No. Pesanan</th><th>Menu</th><th>Rating</th><th>Ulasan</th></tr>
<?php if($rows):while($r=$rows->fetch_assoc()):?><tr><td><?=e(date('d-m-Y H:i',strtotime($r['dibuat_pada'])))?></td><td><?=e($r['pelanggan'])?></td><td><?=e($r['no_pesanan'])?></td><td><?=e($r['nama_menu'])?></td><td><?=str_repeat('★',(int)$r['rating'])?><?=str_repeat('☆',5-(int)$r['rating'])?></td><td><?=e($r['ulasan']?:'—')?></td></tr><?php endwhile;endif;?></table></div>
<?php
}elseif($apage==='menu'){
 if(isset($_GET['delete'])){
  $id=(int)$_GET['delete'];
  $old=$conn->query("SELECT gambar FROM menu WHERE id=$id")->fetch_assoc();
  $st=$conn->prepare("DELETE FROM menu WHERE id=?");$st->bind_param('i',$id);
  if($st->execute()){
   if(!empty($old['gambar'])){
    $fp=__DIR__.'/../uploads/menu/'.basename($old['gambar']);
    if(is_file($fp)) @unlink($fp);
   }
   flash('ok','Menu berhasil dihapus.');
  }else flash('err','Menu tidak dapat dihapus. Pastikan menu tersebut belum dipakai dalam transaksi.');
  redirect(aurl('menu'));
 }
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $id=(int)($_POST['id']??0);$kode=trim($_POST['kode']??'');$nama=trim($_POST['nama']??'');$kat=(int)($_POST['kategori_id']??0);$harga=(float)($_POST['harga']??0);$status=$_POST['status']??'tersedia';$desc=trim($_POST['deskripsi']??'');
  $gambarLama=trim($_POST['gambar_lama']??'');$gambar=$gambarLama;
  $allowedMime=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
  if(isset($_FILES['gambar']) && $_FILES['gambar']['error']!==UPLOAD_ERR_NO_FILE){
   if($_FILES['gambar']['error']===UPLOAD_ERR_OK && $_FILES['gambar']['size']<=3*1024*1024){
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($_FILES['gambar']['tmp_name']);
    if(isset($allowedMime[$mime])){
     $newName='menu_'.date('YmdHis').'_'.bin2hex(random_bytes(4)).'.'.$allowedMime[$mime];
     $target=__DIR__.'/../uploads/menu/'.$newName;
     if(move_uploaded_file($_FILES['gambar']['tmp_name'],$target)){
      $gambar=$newName;
      if($id && $gambarLama){$oldPath=__DIR__.'/../uploads/menu/'.basename($gambarLama);if(is_file($oldPath)) @unlink($oldPath);}
     }
    } else flash('err','Format foto harus JPG, PNG, WEBP, atau GIF.');
   } else flash('err','Foto menu terlalu besar atau gagal diunggah. Maksimal 3 MB.');
  }
  if($id){
   $st=$conn->prepare("UPDATE menu SET kode_menu=?,nama_menu=?,kategori_id=?,harga_jual=?,status=?,gambar=?,deskripsi=? WHERE id=?");
   $st->bind_param('ssidsssi',$kode,$nama,$kat,$harga,$status,$gambar,$desc,$id);
  }else{
   $st=$conn->prepare("INSERT INTO menu(kode_menu,nama_menu,kategori_id,harga_jual,status,gambar,deskripsi) VALUES(?,?,?,?,?,?,?)");
   $st->bind_param('ssidsss',$kode,$nama,$kat,$harga,$status,$gambar,$desc);
  }
  if($st->execute()) flash('ok',$id?'Data menu berhasil diperbarui.':'Menu baru berhasil ditambahkan.');
  else flash('err','Gagal menyimpan menu: '.$st->error);
  redirect(aurl('menu'));
 }
 $edit=null;if(isset($_GET['edit'])){$id=(int)$_GET['edit'];$edit=$conn->query("SELECT * FROM menu WHERE id=$id")->fetch_assoc();}
 $cats=$conn->query("SELECT * FROM kategori ORDER BY nama_kategori");$rows=$conn->query("SELECT m.*,k.nama_kategori FROM menu m JOIN kategori k ON k.id=m.kategori_id ORDER BY m.id");
?>
<div class="admin-title"><h1>Data Menu</h1></div><?php if($m=flash('ok')):?><div class="alert"><?=e($m)?></div><?php endif;?><?php if($m=flash('err')):?><div class="alert error"><?=e($m)?></div><?php endif;?>
<div class="card" style="margin-bottom:18px"><h2><?=$edit?'Edit Menu':'Tambah Menu'?></h2><form method="post" enctype="multipart/form-data" class="form"><input type="hidden" name="id" value="<?=$edit['id']??0?>"><input type="hidden" name="gambar_lama" value="<?=e($edit['gambar']??'')?>"><div class="grid grid-2"><label>Kode Menu<input name="kode" value="<?=e($edit['kode_menu']??'M'.str_pad($conn->query("SELECT COUNT(*) c FROM menu")->fetch_assoc()['c']+1,3,'0',STR_PAD_LEFT))?>" required></label><label>Nama Menu<input name="nama" value="<?=e($edit['nama_menu']??'')?>" required></label><label>Kategori<select name="kategori_id" required><?php foreach($cats as $c):?><option value="<?=$c['id']?>" <?=isset($edit)&&$edit['kategori_id']==$c['id']?'selected':''?>><?=e($c['nama_kategori'])?></option><?php endforeach;?></select></label><label>Harga Jual<input type="number" name="harga" value="<?=e($edit['harga_jual']??0)?>" min="0" required></label><label>Status<select name="status"><?php foreach(['tersedia','habis','nonaktif'] as $s):?><option value="<?=$s?>" <?=isset($edit)&&$edit['status']===$s?'selected':''?>><?=$s?></option><?php endforeach;?></select></label><label>Foto Menu<input type="file" name="gambar" accept="image/jpeg,image/png,image/webp,image/gif"><small class="muted">JPG/PNG/WEBP/GIF, maksimal 3 MB.</small></label><label>Deskripsi<textarea name="deskripsi"><?=e($edit['deskripsi']??'')?></textarea></label></div><?php if(!empty($edit['gambar'])):?><p class="muted">Foto saat ini: <?=e($edit['gambar'])?></p><?php endif;?><button class="btn">Simpan</button> <?php if($edit):?><a class="btn btn-outline" href="<?=aurl('menu')?>">Batal</a><?php endif;?></form></div>
<div class="card table-wrap"><table class="table"><tr><th>Foto</th><th>Kode</th><th>Menu</th><th>Kategori</th><th>Harga</th><th>Status</th><th>Aksi</th></tr><?php while($r=$rows->fetch_assoc()):?><tr><td><?php if(!empty($r['gambar'])):?><img src="../uploads/menu/<?=e(basename($r['gambar']))?>" alt="<?=e($r['nama_menu'])?>" style="width:55px;height:55px;object-fit:cover;border-radius:7px"><?php else:?>—<?php endif;?></td><td><?=e($r['kode_menu'])?></td><td><?=e($r['nama_menu'])?></td><td><?=e($r['nama_kategori'])?></td><td><?=rupiah($r['harga_jual'])?></td><td><?=badge_status($r['status'])?></td><td><a class="btn btn-sm btn-outline" href="<?=aurl('menu').'&edit='.$r['id']?>">Edit</a> <a data-confirm="Hapus menu ini? Data menu yang sudah dipakai transaksi tidak dapat dihapus." class="btn btn-sm btn-danger" href="<?=aurl('menu').'&delete='.$r['id']?>">Hapus</a></td></tr><?php endwhile;?></table></div>
<?php

}elseif($apage==='kategori'){
 if(isset($_GET['delete'])){$id=(int)$_GET['delete'];$conn->query("DELETE FROM kategori WHERE id=$id");redirect(aurl('kategori'));}
 if($_SERVER['REQUEST_METHOD']==='POST'){$kode=trim($_POST['kode']);$nama=trim($_POST['nama']);$ket=trim($_POST['ket']);$st=$conn->prepare("INSERT INTO kategori(kode,nama_kategori,keterangan) VALUES(?,?,?)");$st->bind_param('sss',$kode,$nama,$ket);$st->execute();redirect(aurl('kategori'));}
 $rows=$conn->query("SELECT k.*,COUNT(m.id) jumlah FROM kategori k LEFT JOIN menu m ON m.kategori_id=k.id GROUP BY k.id ORDER BY k.id");
?>
<div class="admin-title"><h1>Manajemen Kategori</h1></div><div class="card" style="margin-bottom:18px"><form method="post" class="form"><div class="grid grid-2"><label>Kode<input name="kode" placeholder="K004" required></label><label>Nama Kategori<input name="nama" required></label></div><label>Keterangan<textarea name="ket"></textarea></label><button class="btn">Tambah Kategori</button></form></div><div class="card table-wrap"><table class="table"><tr><th>Kode</th><th>Kategori</th><th>Jumlah Menu</th><th>Aksi</th></tr><?php while($r=$rows->fetch_assoc()):?><tr><td><?=e($r['kode'])?></td><td><?=e($r['nama_kategori'])?></td><td><?=$r['jumlah']?></td><td><a class="btn btn-sm btn-danger" href="<?=aurl('kategori').'&delete='.$r['id']?>">Hapus</a></td></tr><?php endwhile;?></table></div>
<?php
}elseif($apage==='bahan'){
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $id=(int)($_POST['id']??0);$kode=trim($_POST['kode']??'');$nama=trim($_POST['nama']??'');$satuan=trim($_POST['satuan']??'');$harga=(float)($_POST['harga']??0);$stok=(float)($_POST['stok']??0);$min=(float)($_POST['min']??0);
  if($id){$st=$conn->prepare("UPDATE bahan_baku SET kode_bahan=?,nama_bahan=?,satuan=?,harga_beli=?,stok=?,stok_minimum=? WHERE id=?");$st->bind_param('sssdddi',$kode,$nama,$satuan,$harga,$stok,$min,$id);$msg='Data bahan baku berhasil diperbarui.';}
  else{$st=$conn->prepare("INSERT INTO bahan_baku(kode_bahan,nama_bahan,satuan,harga_beli,stok,stok_minimum) VALUES(?,?,?,?,?,?)");$st->bind_param('sssddd',$kode,$nama,$satuan,$harga,$stok,$min);$msg='Bahan baku baru berhasil ditambahkan.';}
  if($st->execute()) flash('ok',$msg); else flash('err','Gagal menyimpan bahan baku: '.$st->error); redirect(aurl('bahan'));
 }
 if(isset($_GET['delete'])){$id=(int)$_GET['delete'];$st=$conn->prepare("DELETE FROM bahan_baku WHERE id=?");$st->bind_param('i',$id);if($st->execute())flash('ok','Bahan baku berhasil dihapus.');else flash('err','Bahan baku tidak dapat dihapus karena masih digunakan pada BOM/relasi stok.');redirect(aurl('bahan'));}
 $edit=null;if(isset($_GET['edit']))$edit=$conn->query("SELECT * FROM bahan_baku WHERE id=".(int)$_GET['edit'])->fetch_assoc();$rows=$conn->query("SELECT * FROM bahan_baku ORDER BY id");
?>
<div class="admin-title"><h1>Bahan Baku / Inventory</h1></div><?php if($m=flash('ok')):?><div class="alert"><?=e($m)?></div><?php endif;?><?php if($m=flash('err')):?><div class="alert error"><?=e($m)?></div><?php endif;?><div class="card" style="margin-bottom:18px"><h2><?=$edit?'Edit Bahan Baku':'Tambah Bahan Baku'?></h2><form method="post" class="form"><input type="hidden" name="id" value="<?=$edit['id']??0?>"><div class="grid grid-3"><label>Kode<input name="kode" value="<?=e($edit['kode_bahan']??'')?>" required></label><label>Nama Bahan<input name="nama" value="<?=e($edit['nama_bahan']??'')?>" required></label><label>Satuan<input name="satuan" value="<?=e($edit['satuan']??'kg')?>" required></label><label>Harga Beli<input type="number" step="0.01" name="harga" value="<?=e($edit['harga_beli']??0)?>" min="0"></label><label>Stok<input type="number" step="0.01" name="stok" value="<?=e($edit['stok']??0)?>" min="0"></label><label>Stok Minimum<input type="number" step="0.01" name="min" value="<?=e($edit['stok_minimum']??0)?>" min="0"></label></div><button class="btn"><?=$edit?'Simpan Perubahan':'Tambah Bahan Baku'?></button> <?php if($edit):?><a class="btn btn-outline" href="<?=aurl('bahan')?>">Batal</a><?php endif;?></form></div><div class="card table-wrap"><table class="table"><tr><th>Kode</th><th>Bahan</th><th>Satuan</th><th>Harga Beli</th><th>Stok</th><th>Min</th><th>Status</th><th>Aksi</th></tr><?php while($r=$rows->fetch_assoc()):?><tr><td><?=e($r['kode_bahan'])?></td><td><?=e($r['nama_bahan'])?></td><td><?=e($r['satuan'])?></td><td><?=rupiah($r['harga_beli'])?></td><td><?=$r['stok']?></td><td><?=$r['stok_minimum']?></td><td><?=$r['stok']<=$r['stok_minimum']?'<span class="pill-red">Menipis</span>':'<span class="pill-green">Aman</span>'?></td><td><a class="btn btn-sm btn-outline" href="<?=aurl('bahan').'&edit='.$r['id']?>">Edit</a> <a data-confirm="Hapus bahan baku ini?" class="btn btn-sm btn-danger" href="<?=aurl('bahan').'&delete='.$r['id']?>">Hapus</a></td></tr><?php endwhile;?></table></div>
<?php

}elseif($apage==='stok'){
 if($_SERVER['REQUEST_METHOD']==='POST'){$bid=(int)$_POST['bahan_id'];$jenis=$_POST['jenis'];$jumlah=(float)$_POST['jumlah'];$ket=trim($_POST['ket']);$old=$conn->query("SELECT stok FROM bahan_baku WHERE id=$bid")->fetch_assoc()['stok'];$new=$jenis==='Masuk'?$old+$jumlah:($jenis==='Keluar'?$old-$jumlah:$jumlah);if($new<0){flash('err','Stok tidak boleh negatif.');}else{$st=$conn->prepare("UPDATE bahan_baku SET stok=? WHERE id=?");$st->bind_param('di',$new,$bid);$st->execute();$st=$conn->prepare("INSERT INTO mutasi_stok(bahan_id,jenis,jumlah,stok_sebelum,stok_sesudah,referensi,keterangan) VALUES(?,?,?,?,?,?,?)");$ref='MANUAL';$st->bind_param('isdddss',$bid,$jenis,$jumlah,$old,$new,$ref,$ket);$st->execute();flash('ok','Mutasi stok dicatat.');}redirect(aurl('stok'));}$rows=$conn->query("SELECT ms.*,b.nama_bahan,b.satuan FROM mutasi_stok ms JOIN bahan_baku b ON b.id=ms.bahan_id ORDER BY ms.id DESC LIMIT 100");$bs=$conn->query("SELECT * FROM bahan_baku ORDER BY nama_bahan");
?>
<div class="admin-title"><h1>Manajemen Stok</h1></div><?php if($m=flash('ok')):?><div class="alert"><?=$m?></div><?php endif;?><?php if($m=flash('err')):?><div class="alert error"><?=$m?></div><?php endif;?><div class="card" style="margin-bottom:18px"><form method="post" class="form"><div class="grid grid-3"><label>Bahan<select name="bahan_id"><?php while($b=$bs->fetch_assoc()):?><option value="<?=$b['id']?>"><?=e($b['nama_bahan'])?> (<?=$b['stok'].' '.$b['satuan']?>)</option><?php endwhile;?></select></label><label>Jenis<select name="jenis"><option>Masuk</option><option>Keluar</option><option>Penyesuaian</option></select></label><label>Jumlah<input type="number" step="0.01" min="0" name="jumlah" required></label></div><label>Keterangan<input name="ket"></label><button class="btn">Catat Mutasi</button></form></div><div class="card table-wrap"><table class="table"><tr><th>Tanggal</th><th>Bahan</th><th>Jenis</th><th>Jumlah</th><th>Sebelum</th><th>Sesudah</th><th>Keterangan</th></tr><?php while($r=$rows->fetch_assoc()):?><tr><td><?=date('d-m-Y H:i',strtotime($r['tanggal']))?></td><td><?=e($r['nama_bahan'])?></td><td><?=e($r['jenis'])?></td><td><?=$r['jumlah'].' '.e($r['satuan'])?></td><td><?=$r['stok_sebelum']?></td><td><?=$r['stok_sesudah']?></td><td><?=e($r['keterangan'])?></td></tr><?php endwhile;?></table></div>
<?php
 }elseif($apage==='stok'){
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $bahan=(int)($_POST['bahan_id']??0);$jenis=$_POST['jenis']??'';$jumlah=(float)($_POST['jumlah']??0);$ket=trim($_POST['keterangan']??'');
  if(!$bahan || $jumlah<=0 || !in_array($jenis,['Masuk','Keluar','Penyesuaian'],true)){flash('err','Data mutasi stok tidak valid.');}
  else{
   $st=$conn->prepare("SELECT * FROM bahan_baku WHERE id=?");$st->bind_param('i',$bahan);$st->execute();$b=$st->get_result()->fetch_assoc();
   if(!$b) flash('err','Bahan tidak ditemukan.');
   else{
    $before=(float)$b['stok'];
    $after=$jenis==='Masuk'?$before+$jumlah:($jenis==='Keluar'?$before-$jumlah:$jumlah);
    if($after<0) flash('err','Stok tidak boleh menjadi negatif.');
    else{
     $conn->begin_transaction();
     try{
      $up=$conn->prepare("UPDATE bahan_baku SET stok=? WHERE id=?");$up->bind_param('di',$after,$bahan);$up->execute();
      $ref='MANUAL-'.date('YmdHis').'-'.random_int(10,99);
      $mu=$conn->prepare("INSERT INTO mutasi_stok(bahan_id,jenis,jumlah,stok_sebelum,stok_sesudah,referensi,keterangan) VALUES(?,?,?,?,?,?,?)");
      $mu->bind_param('isdddss',$bahan,$jenis,$jumlah,$before,$after,$ref,$ket);$mu->execute();
      $conn->commit();flash('ok','Mutasi stok berhasil disimpan.');
     }catch(Throwable $e){$conn->rollback();flash('err','Gagal menyimpan mutasi: '.$e->getMessage());}
    }
   }
  }
  redirect(aurl('stok'));
 }
 $bahan=$conn->query("SELECT * FROM bahan_baku ORDER BY nama_bahan");
 $hist=$conn->query("SELECT m.*,b.kode_bahan,b.nama_bahan,b.satuan FROM mutasi_stok m JOIN bahan_baku b ON b.id=m.bahan_id ORDER BY m.id DESC LIMIT 100");
 $low=$conn->query("SELECT * FROM bahan_baku WHERE stok<=stok_minimum ORDER BY stok ASC");
?>
<div class="admin-title"><h1>Manajemen Stok</h1></div>
<?php if($m=flash('ok')):?><div class="alert"><?=e($m)?></div><?php endif;?>
<?php if($m=flash('err')):?><div class="alert error"><?=e($m)?></div><?php endif;?>
<div class="grid grid-2">
<div class="card"><h2>Mutasi Stok</h2><form method="post" class="form">
<label>Bahan Baku<select name="bahan_id" required><?php while($b=$bahan->fetch_assoc()):?><option value="<?=$b['id']?>"><?=e($b['nama_bahan'])?> — stok <?=e($b['stok'].' '.$b['satuan'])?></option><?php endwhile;?></select></label>
<label>Jenis<select name="jenis"><option>Masuk</option><option>Keluar</option><option>Penyesuaian</option></select></label>
<label>Jumlah<input type="number" name="jumlah" step="0.001" min="0.001" required></label>
<label>Keterangan<textarea name="keterangan" placeholder="Contoh: pembelian bahan dari supplier"></textarea></label>
<button class="btn">Simpan Mutasi</button></form></div>
<div class="card"><h2>Stok Saat Ini</h2><div class="table-wrap"><table class="table"><tr><th>Bahan</th><th>Stok</th><th>Minimum</th></tr>
<?php $bahan2=$conn->query("SELECT * FROM bahan_baku ORDER BY nama_bahan");while($b=$bahan2->fetch_assoc()):?><tr><td><?=e($b['nama_bahan'])?></td><td><?=e($b['stok'].' '.$b['satuan'])?></td><td><?=e($b['stok_minimum'].' '.$b['satuan'])?></td></tr><?php endwhile;?>
</table></div></div></div>
<div class="card" style="margin-top:18px"><h2>Stok Menipis</h2><div class="table-wrap"><table class="table"><tr><th>Bahan</th><th>Stok</th><th>Minimum</th></tr>
<?php if($low->num_rows): while($b=$low->fetch_assoc()):?><tr><td><?=e($b['nama_bahan'])?></td><td><?=e($b['stok'].' '.$b['satuan'])?></td><td><?=e($b['stok_minimum'].' '.$b['satuan'])?></td></tr><?php endwhile; else:?><tr><td colspan="3">Tidak ada stok yang menipis.</td></tr><?php endif;?>
</table></div></div>
<div class="card" style="margin-top:18px"><h2>Riwayat Perubahan Stok</h2><div class="table-wrap"><table class="table"><tr><th>Tanggal</th><th>Bahan</th><th>Jenis</th><th>Jumlah</th><th>Sebelum</th><th>Sesudah</th><th>Referensi</th><th>Keterangan</th></tr>
<?php while($r=$hist->fetch_assoc()):?><tr><td><?=e($r['tanggal'])?></td><td><?=e($r['nama_bahan'])?></td><td><?=e($r['jenis'])?></td><td><?=e($r['jumlah'].' '.$r['satuan'])?></td><td><?=e($r['stok_sebelum'])?></td><td><?=e($r['stok_sesudah'])?></td><td><?=e($r['referensi'])?></td><td><?=e($r['keterangan'])?></td></tr><?php endwhile;?>
</table></div></div>
<?php
}elseif($apage==='dinein'){
 $meja='-';
 $receiptId=(int)($_GET['receipt']??0);
 if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='create_dinein'){
  $nama=trim($_POST['nama_pelanggan']??''); $email=''; $telp=''; $meja='-'; $metode=(int)($_POST['metode_bayar_id']??0); $catatan=trim($_POST['catatan']??'');
  $cart=$_SESSION['dinein_cart']??[];
  if($nama==='') { flash('err','Atas nama pelanggan wajib diisi.'); redirect(aurl('dinein')); }
  if(!$metode || !$cart){ flash('err','Metode pembayaran dan minimal satu menu wajib diisi.'); redirect(aurl('dinein')); }
  $items=[];$total=0;
  foreach($cart as $mid=>$qty){
   $mid=(int)$mid;$qty=(int)$qty;if($qty<1) continue;
   $st=$conn->prepare("SELECT id,nama_menu,harga_jual,status FROM menu WHERE id=?");$st->bind_param('i',$mid);$st->execute();$m=$st->get_result()->fetch_assoc();
   if(!$m || $m['status']!=='tersedia') continue;
   $sub=$m['harga_jual']*$qty;$total+=$sub;$items[]=['id'=>$m['id'],'nama'=>$m['nama_menu'],'harga'=>$m['harga_jual'],'qty'=>$qty,'subtotal'=>$sub];
  }
  if(!$items){ $_SESSION['dinein_cart']=[]; flash('err','Menu dalam keranjang sudah tidak tersedia.'); redirect(aurl('dinein')); }
  $conn->begin_transaction();
  try{
   $st=$conn->prepare("SELECT id FROM pelanggan WHERE nama=? AND deleted_at IS NULL ORDER BY id DESC LIMIT 1");$st->bind_param('s',$nama);$st->execute();$found=$st->get_result()->fetch_assoc();
   if($found){$pelangganId=(int)$found['id'];}
   else{$st=$conn->prepare("INSERT INTO pelanggan(nama,email,no_telp,alamat) VALUES(?,?,?,?)");$alamat='Pesanan offline';$em=null;$phone=null;$st->bind_param('ssss',$nama,$em,$phone,$alamat);$st->execute();$pelangganId=$conn->insert_id;}
   $no='DIN-'.date('YmdHis').'-'.random_int(10,99);
   $layananId=0;$st=$conn->prepare("SELECT id FROM layanan WHERE jenis_layanan='Dine-in' LIMIT 1");$st->execute();if($x=$st->get_result()->fetch_assoc())$layananId=(int)$x['id'];
   $st=$conn->prepare("INSERT INTO pesanan(no_pesanan,pelanggan_id,layanan_id,meja,metode_bayar_id,total,status,catatan) VALUES(?,?,?,?,?,?,?,?)");$status='Selesai';$st->bind_param('siisidss',$no,$pelangganId,$layananId,$meja,$metode,$total,$status,$catatan);$st->execute();$pesananId=$conn->insert_id;
   $stD=$conn->prepare("INSERT INTO detail_pesanan(kode_detail,pesanan_id,menu_id,jumlah,harga,subtotal,catatan) VALUES(?,?,?,?,?,?,?)");
   foreach($items as $it){$kode='D'.date('YmdHis').bin2hex(random_bytes(2));$dc='';$stD->bind_param('siiddds',$kode,$pesananId,$it['id'],$it['qty'],$it['harga'],$it['subtotal'],$dc);$stD->execute();}
   $kodeBayar='PAY-'.date('YmdHis').'-'.random_int(10,99);$metodeNama='';$stM=$conn->prepare("SELECT metode_pembayaran FROM metode_pembayaran WHERE id=?");$stM->bind_param('i',$metode);$stM->execute();if($mm=$stM->get_result()->fetch_assoc())$metodeNama=$mm['metode_pembayaran'];
   $isOnlinePayment=payment_is_online($metodeNama);
   $payStatus=$isOnlinePayment?'Menunggu Pembayaran':'Lunas';
   $orderStatus=$isOnlinePayment?'Menunggu Pembayaran':'Selesai';
   $trackingStatus='Pesanan Selesai';
   // Transaksi kasir/offline tidak menggunakan tracking atau penugasan driver.
   $st=$conn->prepare("UPDATE pesanan SET status=?,tracking_status=?,tracking_updated_at=NULL,driver_id=NULL WHERE id=?");$st->bind_param('ssi',$orderStatus,$trackingStatus,$pesananId);$st->execute();
   $st=$conn->prepare("INSERT INTO pembayaran(kode_pembayaran,pesanan_id,total_bayar,metode,status) VALUES(?,?,?,?,?)");$st->bind_param('sidss',$kodeBayar,$pesananId,$total,$metodeNama,$payStatus);$st->execute();
   if(!$isOnlinePayment) reduce_stock_for_order($conn,$pesananId);
   $conn->commit();$_SESSION['dinein_cart']=[];$_SESSION['last_order']=$no;
   if($isOnlinePayment) redirect('../payment.php?no='.urlencode($no));
   redirect(aurl('dinein').'&receipt='.$pesananId);
  }catch(Throwable $e){$conn->rollback();flash('err','Transaksi gagal disimpan: '.$e->getMessage());redirect(aurl('dinein'));}
 }
 if(isset($_GET['remove'])){ $id=(int)$_GET['remove']; unset($_SESSION['dinein_cart'][$id]); redirect(aurl('dinein')); }
 if($_SERVER['REQUEST_METHOD']==='POST' && ($_POST['action']??'')==='cart'){
  $id=(int)($_POST['menu_id']??0);$qty=max(1,(int)($_POST['qty']??1));$st=$conn->prepare("SELECT id FROM menu WHERE id=? AND status='tersedia'");$st->bind_param('i',$id);$st->execute();if($st->get_result()->fetch_assoc())$_SESSION['dinein_cart'][$id]=($_SESSION['dinein_cart'][$id]??0)+$qty;redirect(aurl('dinein'));
 }
 $cartItems=[];$cartTotal=0;foreach($_SESSION['dinein_cart']??[] as $mid=>$qty){$st=$conn->prepare("SELECT id,nama_menu,harga_jual FROM menu WHERE id=? AND status='tersedia'");$st->bind_param('i',$mid);$st->execute();if($m=$st->get_result()->fetch_assoc()){$m['qty']=$qty;$m['subtotal']=$qty*$m['harga_jual'];$cartItems[]=$m;$cartTotal+=$m['subtotal'];}}
 $menus=$conn->query("SELECT id,nama_menu,harga_jual,gambar FROM menu WHERE status='tersedia' ORDER BY nama_menu");
 $metodes=$conn->query("SELECT id,metode_pembayaran FROM metode_pembayaran WHERE LOWER(metode_pembayaran) IN ('cash','qris','debit','debit bca') ORDER BY FIELD(LOWER(metode_pembayaran),'qris','debit','debit bca','cash'),id");
 if($receiptId){
  $st=$conn->prepare("SELECT p.*,pl.nama,pl.no_telp,mp.metode_pembayaran FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id LEFT JOIN metode_pembayaran mp ON mp.id=p.metode_bayar_id WHERE p.id=?");$st->bind_param('i',$receiptId);$st->execute();$rc=$st->get_result()->fetch_assoc();
  if($rc){$st=$conn->prepare("SELECT d.*,m.nama_menu FROM detail_pesanan d JOIN menu m ON m.id=d.menu_id WHERE d.pesanan_id=? ORDER BY d.id");$st->bind_param('i',$receiptId);$st->execute();$ri=$st->get_result();}
 }
 if($receiptId && !empty($rc)){
  echo '<style>
  .offline-complete{max-width:760px;margin:12px auto 28px;overflow:hidden}
  .offline-success{padding:26px 22px;text-align:center;background:#f0fdf4;border-bottom:1px solid #bbf7d0}
  .offline-success-icon{width:58px;height:58px;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 12px;background:#16a34a;color:#fff;font-size:30px;font-weight:700}
  .offline-success h1{font-size:25px;margin:0 0 7px;color:#166534}
  .offline-success p{margin:0;color:#166534}
  .offline-order-meta{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;padding:18px 20px;background:var(--card-bg,#fff)}
  .offline-meta-item{padding:12px;border:1px solid var(--border-color,#e5e7eb);border-radius:10px;min-width:0}
  .offline-meta-item span{display:block;font-size:12px;opacity:.72;margin-bottom:5px}
  .offline-meta-item strong{overflow-wrap:anywhere}
  .offline-receipt-body{padding:0 20px 22px}
  .offline-receipt-total{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:16px;margin-top:12px;background:#f8fafc;border-radius:10px;font-size:16px}
  .offline-receipt-total strong{font-size:23px}
  .offline-complete-actions{display:flex;justify-content:center;gap:10px;flex-wrap:wrap;margin-top:20px}
  @media(max-width:520px){.offline-order-meta{grid-template-columns:1fr}.offline-success h1{font-size:21px}.offline-receipt-total strong{font-size:19px}}
  @media print{body *{visibility:hidden!important}.offline-complete,.offline-complete *{visibility:visible!important}.offline-complete{position:absolute;left:0;top:0;width:100%;max-width:none;margin:0;box-shadow:none}.offline-complete-actions{display:none!important}.offline-success{background:#fff!important;border-bottom:1px solid #ddd}.offline-success h1,.offline-success p{color:#111!important}}
  </style>';
  echo '<div class="card offline-complete"><div class="offline-success"><div class="offline-success-icon">✓</div><h1>Pesanan Berhasil Diselesaikan!</h1><p>Pembayaran pesanan offline telah dicatat. Struk dapat dicetak atau transaksi baru bisa langsung dibuat.</p></div>';
  echo '<div class="offline-order-meta"><div class="offline-meta-item"><span>Nomor Pesanan</span><strong>'.e($rc['no_pesanan']).'</strong></div><div class="offline-meta-item"><span>Tanggal Transaksi</span><strong>'.e(date('d-m-Y H:i',strtotime($rc['tanggal']))).'</strong></div><div class="offline-meta-item"><span>Nama Pelanggan</span><strong>'.e($rc['nama']).'</strong></div><div class="offline-meta-item"><span>Metode Pembayaran</span><strong>'.e($rc['metode_pembayaran']??'-').'</strong></div></div>';
  echo '<div class="offline-receipt-body"><h2 style="margin:10px 0 12px">Rincian Pesanan</h2><div class="table-wrap"><table class="table"><thead><tr><th>Menu</th><th>Qty</th><th>Subtotal</th></tr></thead><tbody>';
  while($it=$ri->fetch_assoc()) echo '<tr><td>'.e($it['nama_menu']).'</td><td>'.(int)$it['jumlah'].'</td><td>'.rupiah($it['subtotal']).'</td></tr>';
  echo '</tbody></table></div><div class="offline-receipt-total"><span>Total Pembayaran</span><strong>'.rupiah($rc['total']).'</strong></div><p style="text-align:center;margin:18px 0 0">Terima kasih telah berbelanja di <b>Nasi Uduk Hj. Mina</b>.</p><div class="offline-complete-actions"><button type="button" class="btn" onclick="window.print()">🖨️ Cetak Struk</button><a class="btn btn-outline" href="'.aurl('dinein').'">＋ Transaksi Baru</a></div></div></div>';
 } else {
  echo '<div class="admin-title"><h1>Kasir / POS Offline</h1></div>';
  if($m=flash('ok')) echo '<div class="alert">'.e($m).'</div>'; if($m=flash('err')) echo '<div class="alert error">'.e($m).'</div>';
  echo '<div class="cashier-pos-grid"><div class="cashier-pos-panel"><div class="card"><h2>Pilih Menu</h2><div class="cashier-menu-grid">';
  while($m=$menus->fetch_assoc()){ $img=!empty($m['gambar']) ? '<img src="../uploads/menu/'.e(basename($m['gambar'])).'" alt="'.e($m['nama_menu']).'">' : '<div class="cashier-menu-placeholder">🍛</div>'; echo '<div class="cashier-menu-card">'.$img.'<div class="cashier-menu-body"><h3>'.e($m['nama_menu']).'</h3><strong>'.rupiah($m['harga_jual']).'</strong><form method="post" class="cashier-add-form"><input type="hidden" name="action" value="cart"><input type="hidden" name="menu_id" value="'.$m['id'].'"><input type="number" min="1" name="qty" value="1"><button class="btn btn-sm">Tambah</button></form></div></div>'; }
  echo '</div></div></div><div><div class="card"><h2>Keranjang Pesanan</h2><div class="table-wrap"><table class="table"><tr><th>Menu</th><th>Qty</th><th>Subtotal</th><th></th></tr>';
  foreach($cartItems as $ci) echo '<tr><td>'.e($ci['nama_menu']).'</td><td>'.$ci['qty'].'</td><td>'.rupiah($ci['subtotal']).'</td><td><a class="btn btn-sm btn-danger" href="'.aurl('dinein').'&remove='.$ci['id'].'">Hapus</a></td></tr>';
  echo '<tr><th colspan="2">TOTAL PEMBAYARAN</th><th colspan="2">'.rupiah($cartTotal).'</th></tr></table></div></div><div class="card"><h2>Pembayaran</h2><form method="post" class="form"><input type="hidden" name="action" value="create_dinein"><label>Atas Nama Pelanggan<input type="text" name="nama_pelanggan" placeholder="Masukkan nama pelanggan" required maxlength="100"></label><label>Metode Pembayaran<select name="metode_bayar_id" required><option value="">Pilih metode pembayaran</option>';while($mp=$metodes->fetch_assoc())echo '<option value="'.$mp['id'].'">'.e($mp['metode_pembayaran']).'</option>';echo '</select></label><div class="summary-row total"><span>Total Pembayaran</span><strong>'.rupiah($cartTotal).'</strong></div><label>Catatan<textarea name="catatan" placeholder="Catatan pesanan (opsional)"></textarea></label><button class="btn cashier-pay-btn" '.(!$cartItems?'disabled':'').'>Bayar & Selesaikan Pesanan</button></form></div></div></div>';
 }

   }elseif($apage==='pesanan'){
 require __DIR__.'/pages/pesanan.php';
}elseif($apage==='pelanggan'){
 require __DIR__.'/pages/pelanggan.php';
}elseif($apage==='pembayaran'){
 require __DIR__.'/pages/pembayaran.php';
}elseif($apage==='pengeluaran'){
 require __DIR__.'/pages/pengeluaran.php';
}elseif($apage==='laporan'){
 require __DIR__.'/pages/laporan.php';
}elseif($apage==='keuangan'){
 redirect(aurl('laporan').'&tab=keuangan');
}elseif($apage==='arsip'){
 require __DIR__.'/pages/arsip.php';
}elseif($apage==='pengguna'){
 if($_SERVER['REQUEST_METHOD']==='POST'){$nama=trim($_POST['nama']);$email=trim($_POST['email']);$pw=password_hash($_POST['password'],PASSWORD_DEFAULT);$role=$_POST['role'];$st=$conn->prepare("INSERT INTO pengguna(nama_lengkap,email,kata_sandi,peran) VALUES(?,?,?,?)");$st->bind_param('ssss',$nama,$email,$pw,$role);$st->execute();redirect(aurl('pengguna'));}$rows=$conn->query("SELECT id,nama_lengkap,email,peran,status_aktif,dibuat_pada FROM pengguna ORDER BY id");
?>
<div class="admin-title"><h1>Pengguna & Hak Akses</h1></div><div class="card" style="margin-bottom:18px"><form method="post" class="form"><div class="grid grid-2"><label>Nama<input name="nama" required></label><label>Email<input type="email" name="email" required></label><label>Password<input type="password" name="password" minlength="6" required></label><label>Role<select name="role"><option>superadmin</option><option>kasir</option><option>gudang</option><option>driver</option><option>pelanggan</option></select></label></div><button class="btn">Tambah Pengguna</button></form></div><div class="card table-wrap"><table class="table"><tr><th>Nama</th><th>Email</th><th>Role</th><th>Status</th><th>Dibuat</th></tr><?php while($r=$rows->fetch_assoc()):?><tr><td><?=e($r['nama_lengkap'])?></td><td><?=e($r['email'])?></td><td><?=e($r['peran'])?></td><td><?=$r['status_aktif']?'<span class="pill-green">Aktif</span>':'<span class="pill-red">Nonaktif</span>'?></td><td><?=$r['dibuat_pada']?></td></tr><?php endwhile;?></table></div>
<?php
}elseif($apage==='crm'){
 require __DIR__.'/pages/crm.php';
}elseif($apage==='settings'){
 if($_SERVER['REQUEST_METHOD']==='POST'){$fields=['nama_umkm','tagline','alamat','telepon','email','jam_buka','visi','misi','google_maps_url'];$vals=[];foreach($fields as $f)$vals[]=trim($_POST[$f]??'');$st=$conn->prepare("UPDATE pengaturan SET nama_umkm=?,tagline=?,alamat=?,telepon=?,email=?,jam_buka=?,visi=?,misi=?,google_maps_url=? WHERE id=1");$st->bind_param('sssssssss',...$vals);$st->execute();flash('ok','Pengaturan disimpan.');redirect(aurl('settings'));}$s=$conn->query("SELECT * FROM pengaturan WHERE id=1")->fetch_assoc();
?>
<div class="admin-title"><h1>Pengaturan Website</h1></div><?php if($m=flash('ok')):?><div class="alert"><?=$m?></div><?php endif;?><div class="card"><form method="post" class="form"><div class="grid grid-2"><?php foreach(['nama_umkm'=>'Nama UMKM','tagline'=>'Tagline','telepon'=>'Telepon','email'=>'Email','jam_buka'=>'Jam Buka'] as $f=>$label):?><label><?=$label?><input name="<?=$f?>" value="<?=e($s[$f])?>"></label><?php endforeach;?></div><label>Alamat<textarea name="alamat"><?=e($s['alamat'])?></textarea></label><label>Link Google Maps UMKM<input type="url" name="google_maps_url" value="<?=e($s['google_maps_url']??'https://maps.app.goo.gl/GjeKSeKdEQSrfTTMA')?>" placeholder="https://maps.app.goo.gl/..."></label><label>Visi<textarea name="visi"><?=e($s['visi'])?></textarea></label><label>Misi<textarea name="misi"><?=e($s['misi'])?></textarea></label><button class="btn">Simpan Pengaturan</button></form></div>
<?php } else { echo '<div class="card"><h1>Modul belum tersedia</h1></div>'; }
require_once __DIR__.'/footer.php';
?>