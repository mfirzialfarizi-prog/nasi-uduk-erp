<?php defined('ADMIN_PAGE') or exit;
$real=sql_realized('p');
$topc=$conn->query("SELECT pl.nama,COUNT(p.id) frek,COALESCE(SUM(CASE WHEN $real THEN p.total END),0) nilai FROM pelanggan pl LEFT JOIN pesanan p ON p.pelanggan_id=pl.id AND p.deleted_at IS NULL WHERE pl.deleted_at IS NULL GROUP BY pl.id ORDER BY nilai DESC LIMIT 10");
?>
<div class="admin-title"><h1>CRM / Hubungan Pelanggan</h1></div><div class="grid"><div class="card"><h2>Pelanggan Bernilai Tinggi</h2><table class="table"><tr><th>Pelanggan</th><th>Frekuensi</th><th>Total (lunas &amp; selesai)</th></tr><?php while($r=$topc->fetch_assoc()):?><tr><td><?=e($r['nama'])?></td><td><?=$r['frek']?></td><td><?=rupiah($r['nilai'])?></td></tr><?php endwhile;?></table></div></div>
