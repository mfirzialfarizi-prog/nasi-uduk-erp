<?php
// includes/functions.php
if (session_status() === PHP_SESSION_NONE) {
    // Cookie sesi hanya dikirim melalui HTTPS ketika situs sudah memakai TLS.
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token() {
    if (empty($_SESSION['_csrf_token'])) $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf_token'];
}
function csrf_field() {
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}
function csrf_valid() {
    return isset($_POST['_csrf_token'], $_SESSION['_csrf_token'])
        && is_string($_POST['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $_POST['_csrf_token']);
}
function require_valid_csrf() {
    if (!csrf_valid()) {
        http_response_code(419);
        exit('Sesi formulir berakhir atau token keamanan tidak valid. Muat ulang halaman, lalu coba kembali.');
    }
}

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function redirect($url) { header('Location: '.$url); exit; }
function is_login() { return !empty($_SESSION['user']); }
function is_admin() { return is_login() && in_array($_SESSION['user']['peran'], ['superadmin','kasir','gudang','driver'], true); }
function require_login() { if (!is_login()) redirect('login.php'); }
function require_admin() { if (!is_admin()) redirect('../login.php'); }
function allowed_admin_pages($role) {
    $all = ['dashboard','dinein','promo','ulasan','menu','kategori','bahan','stok','pesanan','pelanggan','pembayaran','pengeluaran','laporan','keuangan','arsip','pengguna','crm','settings'];
    $permissions = [
        'superadmin' => $all,
        'driver' => ['dashboard','pesanan'],
        'kasir' => ['dashboard','dinein','menu','kategori','pesanan','pelanggan','pembayaran','crm'],
        'gudang' => ['dashboard','menu','kategori','bahan','stok']
    ];
    return $permissions[$role] ?? [];
}
function can_access_admin_page($page) {
    return in_array($page, allowed_admin_pages($_SESSION['user']['peran'] ?? ''), true);
}

function flash($key, $message=null) {
    if ($message !== null) { $_SESSION['flash'][$key] = $message; return; }
    $msg = $_SESSION['flash'][$key] ?? null; unset($_SESSION['flash'][$key]); return $msg;
}
function setting($conn, $field) {
    $field = preg_replace('/[^a-z_]/','',$field);
    $r = $conn->query("SELECT `$field` FROM pengaturan WHERE id=1");
    return $r ? ($r->fetch_assoc()[$field] ?? '') : '';
}
function cart_count() {
    return array_sum($_SESSION['cart'] ?? []);
}
function promo_jumat_config($conn) {
    $result = $conn->query("SELECT id, judul, deskripsi, diskon, hari_promo, status FROM promo ORDER BY id DESC LIMIT 1");
    return $result ? ($result->fetch_assoc() ?: null) : null;
}
function promo_nama_tampil($judul, $hari) {
    // Ganti nama hari apa pun di dalam nama promo dengan hari yang dipilih admin.
    $daftar = ['Senin','Selasa','Rabu','Kamis','Jumat',"Jum'at",'Sabtu','Minggu'];
    $hari = in_array($hari, $daftar, true) ? $hari : 'Jumat';
    $judul = (string)$judul;
    if ($judul === '') return 'Promo ' . $hari;
    return preg_replace('/\b(' . implode('|', array_map(function($d){return preg_quote($d,'/');}, $daftar)) . ')\b/iu', $hari, $judul);
}
function promo_jumat_menu_ids($conn, $promoId = null) {
    $promo = $promoId ? ['id'=>(int)$promoId] : promo_jumat_config($conn);
    if (!$promo) return [];
    $st=$conn->prepare("SELECT menu_id FROM promo_menu WHERE promo_id=?");
    $st->bind_param('i',$promo['id']); $st->execute();
    return array_map('intval', array_column($st->get_result()->fetch_all(MYSQLI_ASSOC),'menu_id'));
}
function promo_jumat_aktif($conn) {
    $promo = promo_jumat_config($conn);
    if (!$promo || $promo['status'] !== 'Aktif') return false;
    $hari = ['Minggu'=>7,'Senin'=>1,'Selasa'=>2,'Rabu'=>3,'Kamis'=>4,'Jumat'=>5,'Sabtu'=>6];
    $now = new DateTime('now', new DateTimeZone('Asia/Jakarta'));
    return isset($hari[$promo['hari_promo']]) && (int)$now->format('N') === $hari[$promo['hari_promo']];
}
function menu_mendapat_promo($conn, $menuId) {
    if (!promo_jumat_aktif($conn)) return false;
    return in_array((int)$menuId, promo_jumat_menu_ids($conn), true);
}
function harga_menu_pelanggan($conn, $menu) {
    $harga = (float)$menu['harga_jual'];
    if (menu_mendapat_promo($conn, (int)$menu['id'])) {
        $promo = promo_jumat_config($conn);
        $diskon = min(100, max(0, (float)($promo['diskon'] ?? 0)));
        return round($harga * (100 - $diskon) / 100);
    }
    return $harga;
}
function rating_menu($conn, $menuId) {
    $st=$conn->prepare("SELECT COUNT(*) jumlah, AVG(rating) rata FROM ulasan_menu WHERE menu_id=?");
    if (!$st) return ['jumlah'=>0,'rata'=>0];
    $st->bind_param('i',$menuId); $st->execute();
    $r=$st->get_result()->fetch_assoc();
    return ['jumlah'=>(int)($r['jumlah']??0),'rata'=>(float)($r['rata']??0)];
}
function cart_total($conn) {
    $total=0;
    foreach (cart_items($conn) as $item) $total += $item['subtotal'];
    return $total;
}
function cart_items($conn) {
    $items=[];
    foreach ($_SESSION['cart'] ?? [] as $id=>$qty) {
        $stmt=$conn->prepare("SELECT m.*, k.nama_kategori FROM menu m JOIN kategori k ON k.id=m.kategori_id WHERE m.id=? AND m.status='tersedia'");
        $stmt->bind_param('i',$id); $stmt->execute();
        if($row=$stmt->get_result()->fetch_assoc()) {
            $row['qty']=(int)$qty;
            $row['harga_bayar']=harga_menu_pelanggan($conn, $row);
            $row['diskon_unit']=max(0,(float)$row['harga_jual']-(float)$row['harga_bayar']);
            $row['subtotal']=$row['qty']*$row['harga_bayar'];
            $items[]=$row;
        }
    }
    return $items;
}


function payment_is_online($method) {
    return strcasecmp(trim((string)$method), 'Cash') !== 0;
}

/**
 * Kurangi stok bahan berdasarkan BOM ketika pesanan benar-benar dibayar.
 * Nilai BOM disimpan sebagai teks (gram/ml/pcs/dll), sehingga dikonversi
 * ke satuan stok bahan (kg/liter/pcs/box/pack/ikat/kantong) jika memungkinkan.
 */
function bom_to_stock_quantity($kebutuhan, $satuan) {
    $v = trim((string)$kebutuhan);
    if (!preg_match('/([0-9]+(?:[.,][0-9]+)?(?:\s*\/\s*[0-9]+)?)/', $v, $m)) return null;
    $num = str_replace(',', '.', $m[1]);
    if (strpos($num, '/') !== false) {
        [$a,$b] = array_map('trim', explode('/', $num, 2));
        $qty = ((float)$b != 0) ? ((float)$a/(float)$b) : 0;
    } else $qty = (float)$num;
    $unit = strtolower(trim((string)$satuan));
    $low = strtolower($v);
    if (preg_match('/gram|gr\b/', $low) && in_array($unit,['kg','kilogram'],true)) return $qty/1000;
    if (preg_match('/ml\b|mililiter/', $low) && in_array($unit,['liter','l'],true)) return $qty/1000;
    if (preg_match('/liter|ltr/', $low) && in_array($unit,['ml','mililiter'],true)) return $qty*1000;
    if (preg_match('/kg|kilogram/', $low) && in_array($unit,['gram','gr'],true)) return $qty*1000;
    $same = [
        'pcs'=>['pcs','pc','piece'], 'pc'=>['pcs','pc','piece'],
        'butir'=>['butir'], 'box'=>['box'], 'pack'=>['pack'],
        'ikat'=>['ikat'], 'kantong'=>['kantong'], 'papan'=>['papan'],
        'liter'=>['liter','l'], 'l'=>['liter','l'], 'kg'=>['kg','kilogram'],
        'gram'=>['gram','gr'], 'gr'=>['gram','gr']
    ];
    foreach($same as $base=>$units) {
        if($unit===$base && preg_match('/'.implode('|',array_map('preg_quote',$units)).'/i',$low)) return $qty;
    }
    return null; // satuan tidak kompatibel; jangan mengurangi stok secara keliru
}

function reduce_stock_for_order($conn, $orderId) {
    $orderId=(int)$orderId;
    if ($orderId<=0) throw new Exception('ID pesanan tidak valid.');
    $ref='PESANAN-'.$orderId;
    $chk=$conn->prepare("SELECT id FROM mutasi_stok WHERE referensi=? AND jenis='Keluar' LIMIT 1");
    $chk->bind_param('s',$ref); $chk->execute();
    if ($chk->get_result()->fetch_assoc()) return false;

    $st=$conn->prepare("SELECT d.menu_id,d.jumlah,m.nama_menu FROM detail_pesanan d JOIN menu m ON m.id=d.menu_id WHERE d.pesanan_id=?");
    $st->bind_param('i',$orderId); $st->execute(); $details=$st->get_result()->fetch_all(MYSQLI_ASSOC);
    foreach($details as $d){
        $b=$conn->prepare("SELECT b.id,b.nama_bahan,b.satuan,b.stok,b.stok_minimum,bom.kebutuhan
            FROM bom JOIN bahan_baku b ON b.id=bom.bahan_id WHERE bom.menu_id=?");
        $b->bind_param('i',$d['menu_id']); $b->execute(); $rows=$b->get_result();
        while($r=$rows->fetch_assoc()){
            $qty=bom_to_stock_quantity($r['kebutuhan'],$r['satuan']);
            if($qty===null) continue;
            $keluar=$qty*(int)$d['jumlah'];
            $before=(float)$r['stok']; $after=$before-$keluar;
            if($after < 0) throw new Exception('Stok bahan '.$r['nama_bahan'].' tidak mencukupi untuk pesanan.');
            $up=$conn->prepare("UPDATE bahan_baku SET stok=? WHERE id=?");
            $up->bind_param('di',$after,$r['id']); $up->execute();
            $ket='Pemakaian bahan untuk pesanan '.$orderId.' ('.$d['nama_menu'].')';
            $mu=$conn->prepare("INSERT INTO mutasi_stok(bahan_id,jenis,jumlah,stok_sebelum,stok_sesudah,referensi,keterangan) VALUES(?,'Keluar',?,?,?,?,?)");
            $mu->bind_param('idddss',$r['id'],$keluar,$before,$after,$ref,$ket); $mu->execute();
        }
    }
    return true;
}

function badge_status($s){$cls=in_array($s,['Selesai','Pesanan Selesai','Lunas','tersedia','Aktif'],true)?'pill-green':(in_array($s,['Dibatalkan','habis','Nonaktif','Ditolak'],true)?'pill-red':'pill-orange');return '<span class="'.$cls.'">'.e($s).'</span>'; }

function payment_status_for_order($conn, $orderId) {
    $st=$conn->prepare("SELECT status FROM pembayaran WHERE pesanan_id=? ORDER BY id DESC LIMIT 1");
    $st->bind_param('i',$orderId); $st->execute();
    $r=$st->get_result()->fetch_assoc(); return $r['status'] ?? 'Menunggu Pembayaran';
}
// Deskripsi singkat untuk tampilan menu. Jika deskripsi di database masih teks bawaan
// ("Menu ... khas Nasi Uduk Hj. Mina."), tampilkan deskripsi yang lebih rapi.
function menu_desc($m) {
    $d = trim($m['deskripsi'] ?? '');
    if ($d !== '' && !preg_match('/^Menu .+ khas Nasi Uduk Hj\. Mina\.?$/u', $d)) return $d;
    $map = [
        'M001'=>'Nasi uduk gurih dengan ayam, telur, tempe orek, dan sambal.',
        'M002'=>'Nasi uduk gurih dengan ayam goreng bumbu dan sambal.',
        'M003'=>'Nasi uduk gurih dengan telur balado pedas manis.',
        'M004'=>'Nasi uduk gurih dengan telur dadar.',
        'M005'=>'Nasi uduk gurih dengan tempe orek manis gurih.',
        'M006'=>'Nasi uduk gurih dengan ayam suwir berbumbu.',
        'M007'=>'Ayam goreng bumbu, lauk pendamping nasi uduk.',
        'M008'=>'Telur dengan sambal balado pedas manis.',
        'M009'=>'Telur dadar goreng, lauk pendamping.',
        'M010'=>'Tempe orek manis gurih, lauk pendamping.',
        'M011'=>'Tahu goreng renyah, lauk pendamping.',
        'M012'=>'Kerupuk renyah pelengkap makan.',
        'M013'=>'Tambahan sambal untuk pecinta pedas.',
        'M014'=>'Teh manis dingin yang menyegarkan.',
        'M015'=>'Teh manis hangat.',
        'M016'=>'Jeruk peras dingin yang segar.',
        'M017'=>'Jeruk peras hangat.',
        'M018'=>'Kopi hitam hangat.',
    ];
    return $map[$m['kode_menu'] ?? ''] ?? '';
}


/* ==========================================================================
 *  ALUR PESANAN ONLINE: pembayaran -> tracking -> konfirmasi -> laporan
 * ======================================================================== */

function is_online_order($no) { return str_starts_with((string)$no, 'WEB-'); }
function is_superadmin() { return is_login() && (($_SESSION['user']['peran'] ?? '') === 'superadmin'); }
function require_superadmin() {
    if (!is_superadmin()) { http_response_code(403); exit('Akses ditolak. Fitur ini hanya untuk superadmin.'); }
}
function current_actor() {
    $u = $_SESSION['user'] ?? null;
    return $u ? trim(($u['nama_lengkap'] ?? 'Pengguna').' ('.($u['peran'] ?? '-').')') : 'Pelanggan';
}

/** Status pembayaran yang tersedia. Nilai 'Menunggu Pembayaran' ditampilkan sebagai "Belum Dibayar". */
function payment_statuses() { return ['Menunggu Pembayaran','Menunggu Verifikasi','Lunas','Ditolak']; }
function payment_status_label($status) {
    return $status === 'Menunggu Pembayaran' ? 'Belum Dibayar' : (string)$status;
}
function payment_badge($status) {
    $cls = $status === 'Lunas' ? 'pill-green' : ($status === 'Ditolak' ? 'pill-red' : 'pill-orange');
    return '<span class="'.$cls.'">'.e(payment_status_label($status)).'</span>';
}

/** Enam tahap tracking pesanan online. Tahap terakhir hanya bisa diset pelanggan lewat konfirmasi. */
function tracking_steps() {
    return ['Pesanan Diterima','Pesanan Sedang Diproses','Pesanan Siap Dikirim','Pesanan Dalam Perjalanan','Pesanan Telah Sampai','Pesanan Selesai'];
}
function tracking_admin_steps() { return array_slice(tracking_steps(), 0, 5); }
function tracking_to_order_status($tracking, $paid = true) {
    switch ($tracking) {
        case 'Pesanan Selesai': return 'Selesai';
        case 'Pesanan Dalam Perjalanan': case 'Pesanan Telah Sampai': return 'Diantar';
        case 'Pesanan Sedang Diproses': case 'Pesanan Siap Dikirim': return 'Diproses';
        default: return $paid ? 'Dibayar' : 'Menunggu Pembayaran';
    }
}
function courier_options() { return ['Gojek','Grab']; }

function log_status($conn, $orderId, $jenis, $dari, $ke, $catatan, $oleh) {
    $st = $conn->prepare("INSERT INTO status_log(pesanan_id,jenis,dari,ke,catatan,oleh) VALUES(?,?,?,?,?,?)");
    $c = $catatan !== '' ? mb_substr($catatan, 0, 255) : null;
    $st->bind_param('isssss', $orderId, $jenis, $dari, $ke, $c, $oleh);
    $st->execute();
}
function audit_hapus($conn, $aksi, $objek, $ref, $ringkasan, $oleh) {
    $st = $conn->prepare("INSERT INTO audit_hapus(aksi,objek,referensi,ringkasan,oleh) VALUES(?,?,?,?,?)");
    $r = mb_substr((string)$ringkasan, 0, 255);
    $st->bind_param('sssss', $aksi, $objek, $ref, $r, $oleh);
    $st->execute();
}

/**
 * Apakah pengunjung boleh melihat pesanan ini?
 * - sesi yang baru membuat pesanan, atau pelanggan login dengan email yang sama,
 * - tamu yang sudah lolos verifikasi nomor pesanan + email di halaman tracking,
 * - staf admin (hanya melihat, tidak untuk aksi pelanggan) bila $strict = false.
 */
function order_access_allowed($order, $strict = false) {
    $no = $order['no_pesanan'] ?? '';
    if ($no === '') return false;
    if (($_SESSION['last_order'] ?? '') === $no) return true;
    if (!empty($_SESSION['track_ok'][$no])) return true;
    $email = trim((string)($order['email'] ?? ''));
    if ($email !== '' && is_login() && strcasecmp(trim((string)($_SESSION['user']['email'] ?? '')), $email) === 0) return true;
    if (!$strict && is_admin()) return true;
    return false;
}

/** Mutasi status pembayaran oleh admin. Mengembalikan [bool ok, string pesan]. */
function update_payment_status($conn, $paymentId, $new, $note, $actor) {
    $paymentId = (int)$paymentId; $note = trim((string)$note);
    if (!in_array($new, payment_statuses(), true)) return [false, 'Status pembayaran tidak valid.'];
    $conn->begin_transaction();
    try {
        $st = $conn->prepare("SELECT b.id,b.status,b.metode,b.bukti_transfer,p.id oid,p.no_pesanan,p.status ostatus,p.deleted_at
            FROM pembayaran b JOIN pesanan p ON p.id=b.pesanan_id WHERE b.id=? FOR UPDATE");
        $st->bind_param('i', $paymentId); $st->execute();
        $r = $st->get_result()->fetch_assoc();
        if (!$r) throw new DomainException('Data pembayaran tidak ditemukan.');
        $cur = $r['status'];
        if ($r['deleted_at'] !== null) throw new DomainException('Pesanan ini sudah diarsipkan. Pulihkan dari menu Kelola Data & Arsip terlebih dahulu.');
        if ($r['ostatus'] === 'Dibatalkan') throw new DomainException('Pesanan sudah dibatalkan.');
        if ($cur === $new) throw new DomainException('Status pembayaran sudah '.payment_status_label($new).'.');
        if ($cur === 'Lunas') throw new DomainException('Pembayaran yang sudah Lunas tidak dapat diubah kembali agar laporan keuangan dan stok tetap akurat.');

        $online = payment_is_online($r['metode']);
        $hasProof = trim((string)$r['bukti_transfer']) !== '';
        if ($new === 'Lunas' && $online) {
            if (!$hasProof) throw new DomainException('Tidak dapat melunasi: pelanggan belum mengunggah bukti pembayaran.');
            if ($cur !== 'Menunggu Verifikasi') throw new DomainException('Pembayaran harus berstatus Menunggu Verifikasi (bukti sudah dikirim dan diperiksa) sebelum diubah menjadi Lunas.');
        }
        if ($new === 'Menunggu Verifikasi' && !$hasProof) throw new DomainException('Tidak dapat memilih Menunggu Verifikasi karena belum ada bukti pembayaran.');
        if ($new === 'Ditolak') {
            if ($cur !== 'Menunggu Verifikasi') throw new DomainException('Hanya pembayaran berstatus Menunggu Verifikasi yang dapat ditolak.');
            if ($note === '') throw new DomainException('Alasan penolakan wajib diisi.');
        }

        $verifAt = in_array($new, ['Lunas','Ditolak'], true);
        $ket = $note !== '' ? $note : null;
        $st = $conn->prepare("UPDATE pembayaran SET status=?,keterangan_verifikasi=?,diverifikasi_pada=".($verifAt?'NOW()':'NULL')." WHERE id=?");
        $st->bind_param('ssi', $new, $ket, $paymentId); $st->execute();

        $oid = (int)$r['oid']; $old = $r['ostatus'];
        $pre = in_array($old, ['Menunggu Pembayaran','Menunggu Verifikasi'], true);
        if ($new === 'Lunas') {
            reduce_stock_for_order($conn, $oid);
            // Pesanan offline otomatis selesai saat lunas; pesanan online lanjut ke tracking.
            $os = is_online_order($r['no_pesanan']) ? 'Dibayar' : 'Selesai';
            if ($pre) { $u = $conn->prepare("UPDATE pesanan SET status=? WHERE id=?"); $u->bind_param('si', $os, $oid); $u->execute();
                log_status($conn, $oid, 'pesanan', $old, $os, 'Pembayaran lunas', $actor); }
        } elseif ($pre) {
            $os = $new === 'Menunggu Verifikasi' ? 'Menunggu Verifikasi' : 'Menunggu Pembayaran';
            if ($os !== $old) { $u = $conn->prepare("UPDATE pesanan SET status=? WHERE id=?"); $u->bind_param('si', $os, $oid); $u->execute();
                log_status($conn, $oid, 'pesanan', $old, $os, '', $actor); }
        }
        log_status($conn, $oid, 'pembayaran', payment_status_label($cur), payment_status_label($new), $note, $actor);
        $conn->commit();
        return [true, 'Status pembayaran '.$r['no_pesanan'].' diubah menjadi '.payment_status_label($new).'.'.($new==='Lunas'?' Stok bahan diperbarui dan pesanan dapat diproses.':'')];
    } catch (DomainException $e) { $conn->rollback(); return [false, $e->getMessage()]; }
    catch (mysqli_sql_exception $e) { $conn->rollback(); error_log('update_payment_status: '.$e->getMessage()); return [false, 'Gagal menyimpan perubahan. Silakan coba lagi.']; }
    catch (Throwable $e) { $conn->rollback(); return [false, $e->getMessage()]; } // pesan stok bahan tidak cukup dari reduce_stock_for_order
}

/** Admin mengubah tahap tracking pesanan online. */
function admin_update_tracking($conn, $orderId, $tracking, $kurir, $actor) {
    $orderId = (int)$orderId; $kurir = trim((string)$kurir);
    $conn->begin_transaction();
    try {
        $st = $conn->prepare("SELECT p.*,COALESCE((SELECT b.status FROM pembayaran b WHERE b.pesanan_id=p.id ORDER BY b.id DESC LIMIT 1),'Menunggu Pembayaran') pay_status
            FROM pesanan p WHERE p.id=? FOR UPDATE");
        $st->bind_param('i', $orderId); $st->execute();
        $o = $st->get_result()->fetch_assoc();
        if (!$o) throw new DomainException('Pesanan tidak ditemukan.');
        if ($o['deleted_at'] !== null) throw new DomainException('Pesanan sudah diarsipkan.');
        if (!is_online_order($o['no_pesanan'])) throw new DomainException('Tracking hanya digunakan untuk pesanan online. Pesanan offline tidak memakai tracking atau kurir.');
        if (in_array($o['status'], ['Selesai','Dibatalkan'], true)) throw new DomainException('Pesanan sudah '.$o['status'].' dan tidak dapat diubah lagi.');
        if (!in_array($tracking, tracking_admin_steps(), true)) throw new DomainException('Status tracking tidak valid. Tahap "Pesanan Selesai" hanya dapat diisi oleh konfirmasi pelanggan.');
        if ($kurir !== '' && !in_array($kurir, courier_options(), true)) throw new DomainException('Pilihan kurir tidak valid.');
        $paid = $o['pay_status'] === 'Lunas';
        if ($tracking !== 'Pesanan Diterima' && !$paid) throw new DomainException('Pembayaran harus Lunas dan terverifikasi sebelum pesanan diproses atau dikirim.');
        if (in_array($tracking, ['Pesanan Siap Dikirim','Pesanan Dalam Perjalanan','Pesanan Telah Sampai'], true) && $kurir === '')
            throw new DomainException('Pilih kurir Gojek atau Grab untuk status ini.');
        $curTrk = $o['tracking_status'] ?: 'Pesanan Diterima';
        if ($tracking === $curTrk && $kurir === (string)($o['kurir'] ?? '')) throw new DomainException('Tidak ada perubahan pada tracking.');
        $os = tracking_to_order_status($tracking, $paid);
        $kd = $kurir !== '' ? $kurir : null;
        $u = $conn->prepare("UPDATE pesanan SET tracking_status=?,tracking_updated_at=NOW(),kurir=?,driver_id=NULL,status=? WHERE id=?");
        $u->bind_param('sssi', $tracking, $kd, $os, $orderId); $u->execute();
        if ($tracking !== $curTrk) log_status($conn, $orderId, 'tracking', $curTrk, $tracking, $kurir !== '' ? 'Kurir: '.$kurir : '', $actor);
        if ($os !== $o['status']) log_status($conn, $orderId, 'pesanan', $o['status'], $os, '', $actor);
        $conn->commit();
        return [true, 'Tracking '.$o['no_pesanan'].' diperbarui: '.$tracking.($kurir!==''?' ('.$kurir.')':'').'.'];
    } catch (DomainException $e) { $conn->rollback(); return [false, $e->getMessage()]; }
    catch (Throwable $e) { $conn->rollback(); error_log('admin_update_tracking: '.$e->getMessage()); return [false, 'Gagal menyimpan tracking. Silakan coba lagi.']; }
}

/**
 * Pelanggan mengonfirmasi pesanan diterima. Kepemilikan pesanan WAJIB sudah diverifikasi pemanggil
 * (order_access_allowed($order,true)). Di sini ditegakkan: harus pesanan online, sudah lunas,
 * dan tracking tepat pada 'Pesanan Telah Sampai'.
 */
function customer_confirm_received($conn, $orderId, $actor) {
    $orderId = (int)$orderId;
    $conn->begin_transaction();
    try {
        $st = $conn->prepare("SELECT p.*,COALESCE((SELECT b.status FROM pembayaran b WHERE b.pesanan_id=p.id ORDER BY b.id DESC LIMIT 1),'Menunggu Pembayaran') pay_status
            FROM pesanan p WHERE p.id=? FOR UPDATE");
        $st->bind_param('i', $orderId); $st->execute();
        $o = $st->get_result()->fetch_assoc();
        if (!$o || $o['deleted_at'] !== null || !is_online_order($o['no_pesanan'])) throw new DomainException('Pesanan tidak ditemukan.');
        if (!empty($o['dikonfirmasi_pada']) || $o['status'] === 'Selesai') throw new DomainException('Pesanan ini sudah dikonfirmasi diterima sebelumnya.');
        if ($o['pay_status'] !== 'Lunas') throw new DomainException('Pembayaran pesanan ini belum lunas.');
        if (($o['tracking_status'] ?? '') !== 'Pesanan Telah Sampai') throw new DomainException('Konfirmasi baru dapat dilakukan setelah status pesanan "Pesanan Telah Sampai".');
        $u = $conn->prepare("UPDATE pesanan SET tracking_status='Pesanan Selesai',status='Selesai',tracking_updated_at=NOW(),dikonfirmasi_pada=NOW()
            WHERE id=? AND tracking_status='Pesanan Telah Sampai' AND dikonfirmasi_pada IS NULL");
        $u->bind_param('i', $orderId); $u->execute();
        if ($u->affected_rows !== 1) throw new DomainException('Konfirmasi gagal diproses. Muat ulang halaman lalu coba lagi.');
        log_status($conn, $orderId, 'tracking', 'Pesanan Telah Sampai', 'Pesanan Selesai', 'Dikonfirmasi diterima oleh pelanggan', $actor);
        log_status($conn, $orderId, 'pesanan', $o['status'], 'Selesai', '', $actor);
        $conn->commit();
        return [true, 'Terima kasih! Pesanan Anda telah dikonfirmasi diterima dan berstatus Selesai.'];
    } catch (DomainException $e) { $conn->rollback(); return [false, $e->getMessage()]; }
    catch (Throwable $e) { $conn->rollback(); error_log('customer_confirm_received: '.$e->getMessage()); return [false, 'Konfirmasi gagal diproses. Silakan coba lagi.']; }
}

/* ===== Laporan: definisi "transaksi terealisasi" dipakai SERAGAM di dashboard & semua laporan ===== */
/** Lunas + pesanan Selesai (online: setelah pelanggan konfirmasi; offline: saat lunas). Pesanan yang diarsipkan TETAP dihitung. */
function sql_realized($a = 'p') {
    return "($a.status='Selesai' AND EXISTS (SELECT 1 FROM pembayaran pb WHERE pb.pesanan_id=$a.id AND pb.status='Lunas'))";
}
/** Tanggal pengakuan penjualan: saat pelanggan konfirmasi (online) atau tanggal transaksi (offline). */
function sql_realized_date($a = 'p') { return "DATE(COALESCE($a.dikonfirmasi_pada,$a.tanggal))"; }
function sql_pay_status($a = 'p') {
    return "COALESCE((SELECT b.status FROM pembayaran b WHERE b.pesanan_id=$a.id ORDER BY b.id DESC LIMIT 1),'Menunggu Pembayaran')";
}
function valid_date($d) { $x = DateTime::createFromFormat('Y-m-d', (string)$d); return $x && $x->format('Y-m-d') === $d; }
function report_period() {
    $from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d');
    if (!valid_date($from)) $from = date('Y-m-01');
    if (!valid_date($to)) $to = date('Y-m-d');
    if ($from > $to) { [$from, $to] = [$to, $from]; }
    return [$from, $to];
}
function fmt_dt($v) { return $v ? date('d-m-Y H:i', strtotime($v)) : '—'; }

/** Pesanan boleh diarsipkan bila sudah selesai/dibatalkan, atau belum dibayar (tidak berdampak ke keuangan). */
function order_is_archivable($orderStatus, $payStatus) {
    return in_array($orderStatus, ['Selesai','Dibatalkan'], true) || $payStatus !== 'Lunas';
}

function db_all($conn, $sql, $types = '', ...$params) {
    $st = $conn->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    return $st->get_result()->fetch_all(MYSQLI_ASSOC);
}
function db_one($conn, $sql, $types = '', ...$params) { $r = db_all($conn, $sql, $types, ...$params); return $r[0] ?? null; }

/* ==========================================================================
 *  PENGHAPUSAN DATA & RIWAYAT (arsip / soft delete)
 *  Prinsip: laporan dihitung langsung dari tabel pesanan/pembayaran, dan pesanan yang diarsipkan
 *  TETAP dihitung di laporan. Pesanan yang sudah lunas tidak pernah dihapus permanen.
 * ======================================================================== */

function archive_order($conn, $orderId, $reason, $actor) {
    $orderId = (int)$orderId; $reason = mb_substr(trim((string)$reason) ?: 'Diarsipkan oleh admin', 0, 255);
    $conn->begin_transaction();
    try {
        $o = db_one($conn, "SELECT p.id,p.no_pesanan,p.status,p.deleted_at,".sql_pay_status('p')." pay FROM pesanan p WHERE p.id=? FOR UPDATE", 'i', $orderId);
        if (!$o) throw new DomainException('Pesanan tidak ditemukan.');
        if ($o['deleted_at'] !== null) throw new DomainException('Pesanan sudah diarsipkan.');
        if (!order_is_archivable($o['status'], $o['pay']))
            throw new DomainException('Pesanan '.$o['no_pesanan'].' sudah dibayar dan masih berjalan ('.$o['status'].'). Selesaikan pesanan terlebih dahulu sebelum diarsipkan.');
        $st = $conn->prepare("UPDATE pesanan SET deleted_at=NOW(),deleted_by=?,delete_reason=? WHERE id=?");
        $st->bind_param('ssi', $actor, $reason, $orderId); $st->execute();
        audit_hapus($conn, 'arsip', 'pesanan', $o['no_pesanan'], $reason, $actor);
        $conn->commit();
        return [true, 'Pesanan '.$o['no_pesanan'].' diarsipkan. Data tetap dihitung pada laporan keuangan.'];
    } catch (DomainException $e) { $conn->rollback(); return [false, $e->getMessage()]; }
    catch (Throwable $e) { $conn->rollback(); error_log('archive_order: '.$e->getMessage()); return [false, 'Gagal mengarsipkan pesanan.']; }
}

function restore_order($conn, $orderId, $actor) {
    $orderId = (int)$orderId;
    $o = db_one($conn, "SELECT no_pesanan,deleted_at FROM pesanan WHERE id=?", 'i', $orderId);
    if (!$o || $o['deleted_at'] === null) return [false, 'Pesanan tidak ditemukan di arsip.'];
    $st = $conn->prepare("UPDATE pesanan SET deleted_at=NULL,deleted_by=NULL,delete_reason=NULL WHERE id=?");
    $st->bind_param('i', $orderId); $st->execute();
    audit_hapus($conn, 'pulihkan', 'pesanan', $o['no_pesanan'], 'Dipulihkan dari arsip', $actor);
    return [true, 'Pesanan '.$o['no_pesanan'].' dipulihkan dari arsip.'];
}

/** Hapus permanen: hanya pesanan yang sudah diarsipkan DAN belum pernah lunas (tidak berdampak ke laporan keuangan). */
function purge_order($conn, $orderId, $actor) {
    $orderId = (int)$orderId;
    $conn->begin_transaction();
    try {
        $o = db_one($conn, "SELECT p.id,p.no_pesanan,p.deleted_at,".sql_pay_status('p')." pay FROM pesanan p WHERE p.id=? FOR UPDATE", 'i', $orderId);
        if (!$o) throw new DomainException('Pesanan tidak ditemukan.');
        if ($o['deleted_at'] === null) throw new DomainException('Arsipkan pesanan terlebih dahulu sebelum menghapus permanen.');
        if ($o['pay'] === 'Lunas') throw new DomainException('Transaksi yang sudah lunas wajib disimpan untuk pembukuan dan tidak dapat dihapus permanen.');
        $bukti = db_all($conn, "SELECT bukti_transfer FROM pembayaran WHERE pesanan_id=? AND bukti_transfer IS NOT NULL", 'i', $orderId);
        $st = $conn->prepare("DELETE FROM pesanan WHERE id=?"); $st->bind_param('i', $orderId); $st->execute();
        audit_hapus($conn, 'hapus_permanen', 'pesanan', $o['no_pesanan'], 'Pesanan belum lunas dihapus permanen', $actor);
        $conn->commit();
        foreach ($bukti as $b) { $f = __DIR__.'/../uploads/bukti_pembayaran/'.basename($b['bukti_transfer']); if (is_file($f)) @unlink($f); }
        return [true, 'Pesanan '.$o['no_pesanan'].' dihapus permanen.'];
    } catch (DomainException $e) { $conn->rollback(); return [false, $e->getMessage()]; }
    catch (Throwable $e) { $conn->rollback(); error_log('purge_order: '.$e->getMessage()); return [false, 'Gagal menghapus pesanan.']; }
}

/** Kondisi SQL pesanan yang aman diarsipkan (sama dengan order_is_archivable). */
function sql_archivable($a = 'p') {
    return "($a.status IN ('Selesai','Dibatalkan') OR NOT EXISTS (SELECT 1 FROM pembayaran pb WHERE pb.pesanan_id=$a.id AND pb.status='Lunas'))";
}
function sql_jenis_filter($jenis, $a = 'p') {
    if ($jenis === 'online') return " AND $a.no_pesanan LIKE 'WEB-%'";
    if ($jenis === 'offline') return " AND $a.no_pesanan NOT LIKE 'WEB-%'";
    return '';
}

function archive_orders_by_period($conn, $from, $to, $jenis, $actor) {
    if (!valid_date($from) || !valid_date($to) || $from > $to) return [false, 'Periode tidak valid.'];
    $reason = "Arsip periode $from s/d $to";
    $sql = "UPDATE pesanan p SET p.deleted_at=NOW(),p.deleted_by=?,p.delete_reason=? WHERE p.deleted_at IS NULL AND DATE(p.tanggal) BETWEEN ? AND ? AND ".sql_archivable('p').sql_jenis_filter($jenis, 'p');
    $conn->begin_transaction();
    try {
        $st = $conn->prepare($sql); $st->bind_param('ssss', $actor, $reason, $from, $to); $st->execute();
        $n = $st->affected_rows;
        audit_hapus($conn, 'arsip_periode', 'pesanan', "$from s/d $to", "$n pesanan diarsipkan (jenis: $jenis)", $actor);
        $conn->commit();
        return [true, "$n pesanan pada periode $from s/d $to diarsipkan. Laporan keuangan tidak berubah."];
    } catch (Throwable $e) { $conn->rollback(); error_log('archive_period: '.$e->getMessage()); return [false, 'Gagal mengarsipkan periode.']; }
}

/**
 * Hapus data pelanggan. Pelanggan tanpa pesanan dihapus permanen. Pelanggan yang punya riwayat pesanan
 * diarsipkan beserta pesanannya (laporan keuangan tetap akurat); $anonymize menghapus data pribadi.
 * Ditolak bila masih ada pesanan yang sudah dibayar dan belum selesai.
 */
function delete_customer($conn, $customerId, $anonymize, $actor) {
    $customerId = (int)$customerId;
    $conn->begin_transaction();
    try {
        $c = db_one($conn, "SELECT * FROM pelanggan WHERE id=? FOR UPDATE", 'i', $customerId);
        if (!$c || $c['deleted_at'] !== null) throw new DomainException('Data pelanggan tidak ditemukan.');
        $active = db_all($conn, "SELECT p.id,p.no_pesanan,p.status,".sql_pay_status('p')." pay FROM pesanan p WHERE p.pelanggan_id=? AND p.deleted_at IS NULL FOR UPDATE", 'i', $customerId);
        $blockers = [];
        foreach ($active as $o) if (!order_is_archivable($o['status'], $o['pay'])) $blockers[] = $o['no_pesanan'];
        if ($blockers) throw new DomainException('Pelanggan masih memiliki pesanan yang sudah dibayar dan belum selesai ('.implode(', ', $blockers).'). Selesaikan pesanan tersebut terlebih dahulu.');
        $total = (int)db_one($conn, "SELECT COUNT(*) c FROM pesanan WHERE pelanggan_id=?", 'i', $customerId)['c'];
        if ($total === 0) {
            $st = $conn->prepare("DELETE FROM pelanggan WHERE id=?"); $st->bind_param('i', $customerId); $st->execute();
            audit_hapus($conn, 'hapus_permanen', 'pelanggan', (string)$customerId, 'Pelanggan tanpa riwayat pesanan: '.$c['nama'], $actor);
            $msg = 'Pelanggan "'.$c['nama'].'" dihapus permanen (tidak memiliki riwayat pesanan).';
        } else {
            $reason = 'Penghapusan data pelanggan #'.$customerId;
            $st = $conn->prepare("UPDATE pesanan SET deleted_at=NOW(),deleted_by=?,delete_reason=? WHERE pelanggan_id=? AND deleted_at IS NULL");
            $st->bind_param('ssi', $actor, $reason, $customerId); $st->execute(); $n = $st->affected_rows;
            if ($anonymize) $conn->query("UPDATE pelanggan SET nama=CONCAT('Pelanggan Terhapus #',id),email=NULL,no_telp=NULL,alamat=NULL,deleted_at=NOW() WHERE id=".$customerId);
            else $conn->query("UPDATE pelanggan SET deleted_at=NOW() WHERE id=".$customerId);
            audit_hapus($conn, $anonymize ? 'arsip_anonim' : 'arsip', 'pelanggan', (string)$customerId, $c['nama'].": $n pesanan diarsipkan", $actor);
            $msg = 'Pelanggan "'.$c['nama'].'" diarsipkan'.($anonymize?' dan data pribadinya dihapus':'').". $n riwayat pesanan ikut diarsipkan. Laporan keuangan tetap akurat.";
        }
        $conn->commit();
        return [true, $msg];
    } catch (DomainException $e) { $conn->rollback(); return [false, $e->getMessage()]; }
    catch (Throwable $e) { $conn->rollback(); error_log('delete_customer: '.$e->getMessage()); return [false, 'Gagal menghapus data pelanggan.']; }
}

function restore_customer($conn, $customerId, $actor) {
    $c = db_one($conn, "SELECT nama,deleted_at FROM pelanggan WHERE id=?", 'i', (int)$customerId);
    if (!$c || $c['deleted_at'] === null) return [false, 'Pelanggan tidak ditemukan di arsip.'];
    if (strpos($c['nama'], 'Pelanggan Terhapus #') === 0) return [false, 'Data pribadi pelanggan ini sudah dihapus permanen sehingga tidak dapat dipulihkan.'];
    $st = $conn->prepare("UPDATE pelanggan SET deleted_at=NULL WHERE id=?"); $cid = (int)$customerId; $st->bind_param('i', $cid); $st->execute();
    audit_hapus($conn, 'pulihkan', 'pelanggan', (string)$cid, $c['nama'], $actor);
    return [true, 'Pelanggan "'.$c['nama'].'" dipulihkan. Riwayat pesanannya dapat dipulihkan dari menu Kelola Data & Arsip.'];
}

/**
 * Hitungan untuk lencana & notifikasi admin.
 * - pesanan_baru   : pesanan online (WEB-) yang belum dilihat admin (dibuka di menu Pesanan).
 * - bukti_menunggu : pembayaran berstatus Menunggu Verifikasi (bukti sudah diunggah).
 * Hanya dihitung untuk peran yang berhak mengakses halaman terkait.
 */
function admin_notif_counts($conn) {
    $out = ['pesanan_baru'=>0,'bukti_menunggu'=>0,'max_order_id'=>0,'can_pesanan'=>false,'terbaru'=>null];
    try {
        if (can_access_admin_page('pesanan')) {
            $out['can_pesanan'] = true;
            $a = db_one($conn, "SELECT COUNT(*) n FROM pesanan WHERE no_pesanan LIKE 'WEB-%' AND deleted_at IS NULL AND dilihat_admin_pada IS NULL");
            $out['pesanan_baru'] = (int)($a['n'] ?? 0);
            // Pesanan online terbaru yang belum dilihat: ditampilkan pada popup notifikasi pesanan masuk.
            $t = db_one($conn, "SELECT p.no_pesanan,p.total,pl.nama FROM pesanan p JOIN pelanggan pl ON pl.id=p.pelanggan_id WHERE p.no_pesanan LIKE 'WEB-%' AND p.deleted_at IS NULL AND p.dilihat_admin_pada IS NULL ORDER BY p.id DESC LIMIT 1");
            $out['terbaru'] = $t ? ['no'=>$t['no_pesanan'],'nama'=>$t['nama'],'total'=>rupiah($t['total'])] : null;
            $m = db_one($conn, "SELECT COALESCE(MAX(id),0) mx FROM pesanan WHERE no_pesanan LIKE 'WEB-%'");
            $out['max_order_id'] = (int)($m['mx'] ?? 0);
            $b = db_one($conn, "SELECT COUNT(*) n FROM pembayaran b JOIN pesanan p ON p.id=b.pesanan_id WHERE b.status='Menunggu Verifikasi' AND p.deleted_at IS NULL");
            $out['bukti_menunggu'] = (int)($b['n'] ?? 0);
        }
    } catch (Throwable $e) {
        error_log('admin_notif_counts: '.$e->getMessage());
    }
    return $out;
}
