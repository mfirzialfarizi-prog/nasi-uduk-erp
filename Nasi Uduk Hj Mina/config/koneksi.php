<?php

$host = 'sqlXXX.infinityfree.com';
$user = 'if0_XXXXXXXX';
$pass = 'KelompoK5';
$db   = 'if0_XXXXXXXX_nasduk';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset('utf8mb4');
} catch (Throwable $e) {
    error_log('Koneksi database Nasi Uduk Hj. Mina gagal: ' . $e->getMessage());
    http_response_code(500);
    $debug = getenv('APP_DEBUG') === '1';
    exit($debug ? 'Koneksi database gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') : 'Website sedang mengalami kendala koneksi database. Silakan coba kembali nanti.');
}

// Migrasi ringan dan idempotent untuk database yang sudah terpasang.
// Tidak menghapus data; hanya memastikan kolom/tabel yang dibutuhkan modul baru tersedia.
function ensure_app_schema($conn) {
    $db = $conn->real_escape_string($conn->query('SELECT DATABASE()')->fetch_row()[0] ?? '');
    $has = function($table,$column) use ($conn,$db) {
        $table=$conn->real_escape_string($table); $column=$conn->real_escape_string($column);
        $q=$conn->query("SELECT COUNT(*) c FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='$db' AND TABLE_NAME='$table' AND COLUMN_NAME='$column'");
        return $q && (int)$q->fetch_assoc()['c']>0;
    };
    $tableHas = function($table) use ($conn,$db) {
        $table=$conn->real_escape_string($table);
        $q=$conn->query("SELECT COUNT(*) c FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA='$db' AND TABLE_NAME='$table'");
        return $q && (int)$q->fetch_assoc()['c']>0;
    };
    if ($tableHas('pesanan')) {
        if (!$has('pesanan','tracking_status')) $conn->query("ALTER TABLE pesanan ADD COLUMN tracking_status VARCHAR(40) NOT NULL DEFAULT 'Pesanan Diterima' AFTER status");
        if (!$has('pesanan','tracking_updated_at')) $conn->query("ALTER TABLE pesanan ADD COLUMN tracking_updated_at DATETIME NULL AFTER tracking_status");
        if (!$has('pesanan','driver_id')) $conn->query("ALTER TABLE pesanan ADD COLUMN driver_id INT NULL AFTER tracking_updated_at");
        if (!$has('pesanan','kurir')) $conn->query("ALTER TABLE pesanan ADD COLUMN kurir VARCHAR(30) NULL AFTER driver_id");
        $conn->query("UPDATE pesanan SET tracking_status=CASE WHEN status='Selesai' THEN 'Pesanan Selesai' WHEN status='Diantar' THEN 'Pesanan Dalam Perjalanan' WHEN status='Diproses' THEN 'Pesanan Sedang Diproses' ELSE 'Pesanan Diterima' END WHERE tracking_status='' OR tracking_status IS NULL");
    }
    // Promo Jumat: tambahkan kolom hari dan satu konfigurasi promo tanpa menghapus promo/data lama.
    if ($tableHas('promo')) {
        if (!$has('promo','hari_promo')) $conn->query("ALTER TABLE promo ADD COLUMN hari_promo VARCHAR(12) NOT NULL DEFAULT 'Jumat'");
        $existsPromoJumat = $conn->query("SELECT id FROM promo LIMIT 1");
        if ($existsPromoJumat && $existsPromoJumat->num_rows === 0) {
            $conn->query("INSERT INTO promo(judul,deskripsi,diskon,hari_promo,status) VALUES('Promo Jumat','Diskon 10% khusus menu paketan.',10,'Jumat','Aktif')");
        }
    }

    if ($tableHas('pengguna')) {
        // Tambahkan role driver hanya bila enum lama belum mengenalnya.
        $r=$conn->query("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='$db' AND TABLE_NAME='pengguna' AND COLUMN_NAME='peran'");
        if($r && ($row=$r->fetch_assoc()) && strpos($row['COLUMN_TYPE'],"'driver'")===false) $conn->query("ALTER TABLE pengguna MODIFY peran ENUM('superadmin','kasir','gudang','driver','pelanggan') NOT NULL DEFAULT 'pelanggan'");
    }

    // ===== Migrasi v2: tracking 6 tahap, konfirmasi penerimaan, arsip (soft delete), log status =====
    // Idempotent & tidak menghapus data. Setelah berhasil, penanda disimpan di tabel app_migrasi
    // sehingga request berikutnya hanya perlu satu query pengecekan.
    try {
        if ($tableHas('pesanan') && $tableHas('pelanggan')) {
            if (!$tableHas('app_migrasi')) {
                $conn->query("CREATE TABLE app_migrasi (kode VARCHAR(60) PRIMARY KEY, dijalankan_pada DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            }
            $done = $conn->query("SELECT 1 FROM app_migrasi WHERE kode='v2_tracking_laporan_arsip'")->num_rows > 0;
            if (!$done) {
                if (!$has('pesanan','dikonfirmasi_pada')) $conn->query("ALTER TABLE pesanan ADD COLUMN dikonfirmasi_pada DATETIME NULL AFTER tracking_updated_at");
                if (!$has('pesanan','deleted_at'))        $conn->query("ALTER TABLE pesanan ADD COLUMN deleted_at DATETIME NULL");
                if (!$has('pesanan','deleted_by'))        $conn->query("ALTER TABLE pesanan ADD COLUMN deleted_by VARCHAR(100) NULL");
                if (!$has('pesanan','delete_reason'))     $conn->query("ALTER TABLE pesanan ADD COLUMN delete_reason VARCHAR(255) NULL");
                if (!$has('pelanggan','deleted_at'))      $conn->query("ALTER TABLE pelanggan ADD COLUMN deleted_at DATETIME NULL");
                if (!$tableHas('status_log')) {
                    $conn->query("CREATE TABLE status_log (
                        id INT AUTO_INCREMENT PRIMARY KEY, pesanan_id INT NOT NULL,
                        jenis ENUM('pembayaran','tracking','pesanan') NOT NULL,
                        dari VARCHAR(60) NULL, ke VARCHAR(60) NOT NULL, catatan VARCHAR(255) NULL, oleh VARCHAR(100) NULL,
                        dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                        KEY idx_status_log_pesanan (pesanan_id,jenis,id),
                        FOREIGN KEY(pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                }
                if (!$tableHas('audit_hapus')) {
                    $conn->query("CREATE TABLE audit_hapus (
                        id INT AUTO_INCREMENT PRIMARY KEY, aksi VARCHAR(40) NOT NULL, objek VARCHAR(40) NOT NULL,
                        referensi VARCHAR(80) NULL, ringkasan VARCHAR(255) NULL, oleh VARCHAR(100) NULL,
                        dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                }
                // Pesanan online yang dulu langsung "Selesai" saat admin menandai sampai: kembalikan ke Diantar
                // agar pelanggan dapat menekan konfirmasi (alur baru). Pesanan selesai lain tidak diubah.
                $conn->query("UPDATE pesanan SET status='Diantar' WHERE tracking_status='Pesanan Sampai' AND no_pesanan LIKE 'WEB-%' AND status='Selesai'");
                // Pesanan offline yang sudah lunas dianggap selesai.
                $conn->query("UPDATE pesanan p SET p.status='Selesai' WHERE p.no_pesanan NOT LIKE 'WEB-%' AND p.status='Dibayar' AND EXISTS (SELECT 1 FROM pembayaran b WHERE b.pesanan_id=p.id AND b.status='Lunas')");
                // Samakan label tracking lama dengan 6 tahap baru.
                $conn->query("UPDATE pesanan SET tracking_status=CASE tracking_status
                    WHEN 'Sedang Diproses' THEN 'Pesanan Sedang Diproses'
                    WHEN 'Driver Ditugaskan' THEN 'Pesanan Siap Dikirim'
                    WHEN 'Pesanan Diambil' THEN 'Pesanan Dalam Perjalanan'
                    WHEN 'Dalam Perjalanan' THEN 'Pesanan Dalam Perjalanan'
                    WHEN 'Pesanan Sampai' THEN 'Pesanan Telah Sampai'
                    WHEN 'Selesai' THEN 'Pesanan Selesai' ELSE tracking_status END
                    WHERE tracking_status IN ('Sedang Diproses','Driver Ditugaskan','Pesanan Diambil','Dalam Perjalanan','Pesanan Sampai','Selesai')");
                $conn->query("INSERT IGNORE INTO app_migrasi(kode) VALUES('v2_tracking_laporan_arsip')");
            }
        }
    } catch (Throwable $e) {
        error_log('Migrasi v2 gagal: ' . $e->getMessage());
    }

    // ===== Migrasi v3: Pesan Masuk (kontak/katering) + notifikasi pesanan online =====
    // Idempotent & tidak menghapus data. Penanda disimpan di app_migrasi.
    try {
        if ($tableHas('kontak') && $tableHas('pesanan') && $tableHas('app_migrasi')) {
            $done3 = $conn->query("SELECT 1 FROM app_migrasi WHERE kode='v3_pesan_masuk_notifikasi'")->num_rows > 0;
            if (!$done3) {
                if (!$has('kontak','no_wa'))            $conn->query("ALTER TABLE kontak ADD COLUMN no_wa VARCHAR(25) NULL AFTER email");
                if (!$has('kontak','jenis'))            $conn->query("ALTER TABLE kontak ADD COLUMN jenis VARCHAR(30) NOT NULL DEFAULT 'Pertanyaan Umum' AFTER no_wa");
                if (!$has('kontak','tanggal_acara'))    $conn->query("ALTER TABLE kontak ADD COLUMN tanggal_acara DATE NULL AFTER jenis");
                if (!$has('kontak','jumlah_porsi'))     $conn->query("ALTER TABLE kontak ADD COLUMN jumlah_porsi INT NULL AFTER tanggal_acara");
                if (!$has('kontak','catatan_internal')) $conn->query("ALTER TABLE kontak ADD COLUMN catatan_internal TEXT NULL");
                if (!$has('kontak','pesanan_id'))       $conn->query("ALTER TABLE kontak ADD COLUMN pesanan_id INT NULL");
                if (!$has('kontak','diubah_pada'))      $conn->query("ALTER TABLE kontak ADD COLUMN diubah_pada DATETIME NULL");
                if (!$has('kontak','diubah_oleh'))      $conn->query("ALTER TABLE kontak ADD COLUMN diubah_oleh VARCHAR(100) NULL");
                // Status: Baru -> Dibaca -> Diproses -> Selesai (data lama tetap aman).
                $conn->query("ALTER TABLE kontak MODIFY status ENUM('Baru','Dibaca','Diproses','Selesai') NOT NULL DEFAULT 'Baru'");
                // Penanda "sudah dilihat admin" untuk lencana pesanan online baru.
                if (!$has('pesanan','dilihat_admin_pada')) {
                    $conn->query("ALTER TABLE pesanan ADD COLUMN dilihat_admin_pada DATETIME NULL");
                    // Pesanan yang sudah ada sebelum fitur ini dianggap sudah dilihat agar lencana tidak membludak.
                    $conn->query("UPDATE pesanan SET dilihat_admin_pada=NOW() WHERE dilihat_admin_pada IS NULL");
                }
                $conn->query("INSERT IGNORE INTO app_migrasi(kode) VALUES('v3_pesan_masuk_notifikasi')");
            }
        }
    } catch (Throwable $e) {
        error_log('Migrasi v3 gagal: ' . $e->getMessage());
    }
}
ensure_app_schema($conn);

