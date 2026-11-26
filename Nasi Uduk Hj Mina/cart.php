<?php
require_once 'config/koneksi.php';require_once 'includes/functions.php';
if(!isset($_SESSION['cart']))$_SESSION['cart']=[];
$action=$_GET['action']??'';
if($action==='add'){ $id=(int)$_GET['id']; $st=$conn->prepare("SELECT id,status FROM menu WHERE id=? AND status='tersedia'");$st->bind_param('i',$id);$st->execute();if($st->get_result()->fetch_assoc())$_SESSION['cart'][$id]=min(99,($_SESSION['cart'][$id]??0)+1);redirect('cart.php');}
if($action==='remove'){unset($_SESSION['cart'][(int)$_GET['id']]);redirect('cart.php');}
if($_SERVER['REQUEST_METHOD']==='POST'){require_valid_csrf();foreach($_POST['qty']??[] as $id=>$qty){$qty=max(0,(int)$qty);if($qty===0)unset($_SESSION['cart'][(int)$id]);else $_SESSION['cart'][(int)$id]=$qty;}redirect('cart.php');}
$title='Keranjang - Nasi Uduk Hj. Mina';include 'includes/header.php';$items=cart_items($conn);$total=cart_total($conn);
?>
<div class="page-title"><div class="container"><h1>Keranjang Belanja</h1></div></div><section class="section"><div class="container">
<?php if(!$items):?><div class="card empty"><h2>Keranjang masih kosong</h2><p>Silakan pilih menu terlebih dahulu.</p><a class="btn" href="index.php?page=menu">Lihat Menu</a></div>
<?php else:?><form method="post"><?=csrf_field()?> <div class="card table-wrap"><table class="table"><thead><tr><th>Menu</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th><th></th></tr></thead><tbody><?php foreach($items as $i):?><tr><td><?=e($i['nama_menu'])?></td><td><?php if($i['diskon_unit']>0):?><del><?=rupiah($i['harga_jual'])?></del><br><strong><?=rupiah($i['harga_bayar'])?></strong><small class="muted"> Diskon <?=e((float)(promo_jumat_config($conn)['diskon']??0))?>%</small><?php else:?><?=rupiah($i['harga_jual'])?><?php endif;?></td><td><input type="number" min="1" name="qty[<?=$i['id']?>]" value="<?=$i['qty']?>" style="width:75px"></td><td><?=rupiah($i['subtotal'])?></td><td><a class="btn btn-sm btn-danger" href="cart.php?action=remove&id=<?=$i['id']?>">Hapus</a></td></tr><?php endforeach;?></tbody></table></div><div style="margin-top:15px;text-align:right"><button class="btn btn-outline">Perbarui</button> <a class="btn" href="checkout.php">Checkout • <?=rupiah($total)?></a></div></form><?php endif;?></div></section>
<?php include 'includes/footer.php';?>
