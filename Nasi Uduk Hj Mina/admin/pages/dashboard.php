<?php defined('ADMIN_PAGE') or exit;
$real=sql_realized('p'); $rd=sql_realized_date('p');
$sales=db_one($conn,"SELECT COALESCE(SUM(p.total),0) x FROM pesanan p WHERE $real AND $rd=CURDATE()")['x'];
$month=db_one($conn,"SELECT COALESCE(SUM(p.total),0) x FROM pesanan p WHERE $real AND $rd BETWEEN DATE_FORMAT(CURDATE(),'%Y-%m-01') AND LAST_DAY(CURDATE())")['x'];
$orders=db_one($conn,"SELECT COUNT(*) x FROM pesanan WHERE DATE(tanggal)=CURDATE() AND deleted_at IS NULL")['x'];
$menus=db_one($conn,"SELECT COUNT(*) x FROM menu")['x'];
$low=db_one($conn,"SELECT COUNT(*) x FROM bahan_baku WHERE stok<=stok_minimum")['x'];
$toVerify=db_one($conn,"SELECT COUNT(*) x FROM pembayaran b JOIN pesanan p ON p.id=b.pesanan_id WHERE b.status='Menunggu Verifikasi' AND p.deleted_at IS NULL")['x'];
$toProcess=db_one($conn,"SELECT COUNT(*) x FROM pesanan p WHERE p.no_pesanan LIKE 'WEB-%' AND p.deleted_at IS NULL AND p.status IN ('Dibayar','Diproses','Diantar') AND p.tracking_status<>'Pesanan Telah Sampai'")['x'];
$toConfirm=db_one($conn,"SELECT COUNT(*) x FROM pesanan p WHERE p.no_pesanan LIKE 'WEB-%' AND p.deleted_at IS NULL AND p.status<>'Selesai' AND p.tracking_status='Pesanan Telah Sampai'")['x'];
$recent=$conn->query("SELECT p.*,pl.nama,".sql_pay_status('p')." payment_status FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id WHERE p.deleted_at IS NULL ORDER BY p.id DESC LIMIT 7");
?>
<div class="admin-title"><h1>Dashboard</h1><a class="btn" href="../index.php?page=menu" target="_blank">Buka Katalog</a></div>
<div class="kpi-grid"><div class="kpi"><small>Penjualan Hari Ini</small><strong><?=rupiah($sales)?></strong></div><div class="kpi"><small>Pesanan Hari Ini</small><strong><?=$orders?></strong></div><div class="kpi"><small>Menu</small><strong><?=$menus?></strong></div><div class="kpi"><small>Stok Menipis</small><strong><?=$low?></strong></div></div>
<div class="kpi-grid kpi-grid-3" style="margin-top:14px">
<?php if(can_access_admin_page('pembayaran')):?><a class="kpi" href="<?=aurl('pembayaran').'&status=Menunggu+Verifikasi'?>"><small>Pembayaran Perlu Diverifikasi</small><strong><?=$toVerify?></strong></a><?php endif;?>
<?php if(can_access_admin_page('pesanan')):?><a class="kpi" href="<?=aurl('pesanan').'&jenis=online'?>"><small>Pesanan Online Perlu Diproses/Dikirim</small><strong><?=$toProcess?></strong></a><a class="kpi" href="<?=aurl('pesanan').'&jenis=online'?>"><small>Menunggu Konfirmasi Pelanggan</small><strong><?=$toConfirm?></strong></a><?php endif;?>
</div>
<section class="section" style="padding:25px 0"><div class="grid grid-2"><div class="card"><h2>Penjualan Bulan Berjalan</h2><p style="font-size:30px;color:var(--brown);font-weight:800"><?=rupiah($month)?></p><p class="muted">Dihitung dari pesanan berstatus Lunas dan Selesai (pesanan online dihitung setelah pelanggan mengonfirmasi penerimaan).</p></div></div></section>
<div class="card"><h2>Pesanan Terbaru</h2><div class="table-wrap"><table class="table"><tr><th>No Pesanan</th><th>Pelanggan</th><th>Tanggal</th><th>Total</th><th>Pembayaran</th><th>Status</th></tr><?php while($o=$recent->fetch_assoc()):?><tr><td><?=e($o['no_pesanan'])?></td><td><?=e($o['nama'])?></td><td><?=date('d-m-Y H:i',strtotime($o['tanggal']))?></td><td><?=rupiah($o['total'])?></td><td><?=payment_badge($o['payment_status'])?></td><td><?=badge_status($o['status'])?></td></tr><?php endwhile;?></table></div></div>
