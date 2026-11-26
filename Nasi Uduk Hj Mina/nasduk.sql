CREATE DATABASE IF NOT EXISTS `dp_nasduk_baru` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `dp_nasduk_baru`;

SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS `status_log`;
DROP TABLE IF EXISTS `audit_hapus`;
DROP TABLE IF EXISTS `app_migrasi`;
DROP TABLE IF EXISTS `jurnal_keuangan`;

DROP TABLE IF EXISTS `akun_rekening`;

DROP TABLE IF EXISTS `pengeluaran`;

DROP TABLE IF EXISTS `mutasi_stok`;

DROP TABLE IF EXISTS `pembayaran`;

DROP TABLE IF EXISTS `detail_pesanan`;

DROP TABLE IF EXISTS `pesanan`;

DROP TABLE IF EXISTS `bom`;

DROP TABLE IF EXISTS `bahan_baku`;

DROP TABLE IF EXISTS `menu`;

DROP TABLE IF EXISTS `kategori`;

DROP TABLE IF EXISTS `wishlist`;

DROP TABLE IF EXISTS `kontak`;

DROP TABLE IF EXISTS `testimoni`;

DROP TABLE IF EXISTS `promo`;

DROP TABLE IF EXISTS `blog`;

DROP TABLE IF EXISTS `pengguna`;

DROP TABLE IF EXISTS `pelanggan`;

DROP TABLE IF EXISTS `karyawan`;

DROP TABLE IF EXISTS `metode_pembayaran`;

DROP TABLE IF EXISTS `layanan`;

DROP TABLE IF EXISTS `pengaturan`;


CREATE TABLE pengguna (
 id INT AUTO_INCREMENT PRIMARY KEY, nama_lengkap VARCHAR(100) NOT NULL, email VARCHAR(120) NOT NULL UNIQUE,
 kata_sandi VARCHAR(255) NOT NULL, no_telp VARCHAR(25), alamat TEXT, peran ENUM('superadmin','kasir','gudang','driver','pelanggan') NOT NULL DEFAULT 'pelanggan',
 status_aktif TINYINT(1) DEFAULT 1, dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kategori (
 id INT AUTO_INCREMENT PRIMARY KEY, kode VARCHAR(20) NOT NULL UNIQUE, nama_kategori VARCHAR(100) NOT NULL,
 keterangan TEXT, dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bahan_baku (
 id INT AUTO_INCREMENT PRIMARY KEY, kode_bahan VARCHAR(20) NOT NULL UNIQUE, nama_bahan VARCHAR(100) NOT NULL,
 satuan VARCHAR(30) NOT NULL, harga_beli DECIMAL(14,2) NOT NULL DEFAULT 0, stok DECIMAL(12,2) NOT NULL DEFAULT 0,
 stok_minimum DECIMAL(12,2) NOT NULL DEFAULT 0, dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE menu (
 id INT AUTO_INCREMENT PRIMARY KEY, kode_menu VARCHAR(20) NOT NULL UNIQUE, nama_menu VARCHAR(150) NOT NULL,
 kategori_id INT NOT NULL, harga_jual DECIMAL(14,2) NOT NULL DEFAULT 0, status ENUM('tersedia','habis','nonaktif') DEFAULT 'tersedia',
 gambar VARCHAR(255) DEFAULT NULL, deskripsi TEXT, dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY (kategori_id) REFERENCES kategori(id) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bom (
 id INT AUTO_INCREMENT PRIMARY KEY, kode_bom VARCHAR(20) NOT NULL UNIQUE, menu_id INT NOT NULL, bahan_id INT NOT NULL,
 kebutuhan VARCHAR(50) NOT NULL, FOREIGN KEY(menu_id) REFERENCES menu(id) ON DELETE CASCADE,
 FOREIGN KEY(bahan_id) REFERENCES bahan_baku(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pelanggan (
 id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL, email VARCHAR(120), no_telp VARCHAR(25), alamat TEXT,
 dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP, deleted_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE karyawan (
 id INT AUTO_INCREMENT PRIMARY KEY, kode_karyawan VARCHAR(20) UNIQUE, nama VARCHAR(100) NOT NULL, jabatan VARCHAR(60),
 role_sistem VARCHAR(40), gaji_upah DECIMAL(14,2) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE layanan (
 id INT AUTO_INCREMENT PRIMARY KEY, kode_layanan VARCHAR(20) UNIQUE, jenis_layanan VARCHAR(50) NOT NULL, keterangan TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE metode_pembayaran (
 id INT AUTO_INCREMENT PRIMARY KEY, kode_metode VARCHAR(20) UNIQUE, metode_pembayaran VARCHAR(50) NOT NULL, keterangan TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pesanan (
 id INT AUTO_INCREMENT PRIMARY KEY, no_pesanan VARCHAR(30) UNIQUE NOT NULL, pelanggan_id INT NOT NULL, layanan_id INT,
 meja VARCHAR(20), tanggal DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, metode_bayar_id INT, total DECIMAL(14,2) DEFAULT 0,
 status ENUM('Menunggu Pembayaran','Menunggu Verifikasi','Dibayar','Diproses','Diantar','Selesai','Dibatalkan') DEFAULT 'Menunggu Pembayaran', tracking_status VARCHAR(40) NOT NULL DEFAULT 'Pesanan Diterima', tracking_updated_at DATETIME NULL, dikonfirmasi_pada DATETIME NULL, driver_id INT NULL, kurir VARCHAR(30) NULL, catatan TEXT, alamat_pengantaran TEXT NULL, lokasi_maps_url TEXT NULL, lokasi_latitude DECIMAL(10,7) NULL, lokasi_longitude DECIMAL(10,7) NULL,
 deleted_at DATETIME NULL, deleted_by VARCHAR(100) NULL, delete_reason VARCHAR(255) NULL,
 FOREIGN KEY(pelanggan_id) REFERENCES pelanggan(id) ON DELETE RESTRICT, FOREIGN KEY(layanan_id) REFERENCES layanan(id) ON DELETE SET NULL,
 FOREIGN KEY(metode_bayar_id) REFERENCES metode_pembayaran(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE detail_pesanan (
 id INT AUTO_INCREMENT PRIMARY KEY, kode_detail VARCHAR(20) UNIQUE, pesanan_id INT NOT NULL, menu_id INT NOT NULL,
 jumlah INT NOT NULL DEFAULT 1, harga DECIMAL(14,2) NOT NULL DEFAULT 0, subtotal DECIMAL(14,2) NOT NULL DEFAULT 0, catatan VARCHAR(255),
 FOREIGN KEY(pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE, FOREIGN KEY(menu_id) REFERENCES menu(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pembayaran (
 id INT AUTO_INCREMENT PRIMARY KEY, kode_pembayaran VARCHAR(30) UNIQUE, pesanan_id INT NOT NULL, tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
 total_bayar DECIMAL(14,2) NOT NULL DEFAULT 0, metode VARCHAR(50),
 status ENUM('Menunggu Pembayaran','Menunggu Verifikasi','Lunas','Ditolak') DEFAULT 'Menunggu Pembayaran',
 bukti_transfer VARCHAR(255) DEFAULT NULL, keterangan_verifikasi TEXT DEFAULT NULL, diverifikasi_pada DATETIME DEFAULT NULL,
 FOREIGN KEY(pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mutasi_stok (
 id INT AUTO_INCREMENT PRIMARY KEY, bahan_id INT NOT NULL, jenis ENUM('Masuk','Keluar','Penyesuaian') NOT NULL, jumlah DECIMAL(12,2) NOT NULL,
 stok_sebelum DECIMAL(12,2) NOT NULL, stok_sesudah DECIMAL(12,2) NOT NULL, referensi VARCHAR(50), keterangan TEXT, tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(bahan_id) REFERENCES bahan_baku(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE status_log (
 id INT AUTO_INCREMENT PRIMARY KEY, pesanan_id INT NOT NULL, jenis ENUM('pembayaran','tracking','pesanan') NOT NULL,
 dari VARCHAR(60) NULL, ke VARCHAR(60) NOT NULL, catatan VARCHAR(255) NULL, oleh VARCHAR(100) NULL,
 dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_status_log_pesanan (pesanan_id,jenis,id),
 FOREIGN KEY(pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_hapus (
 id INT AUTO_INCREMENT PRIMARY KEY, aksi VARCHAR(40) NOT NULL, objek VARCHAR(40) NOT NULL, referensi VARCHAR(80) NULL,
 ringkasan VARCHAR(255) NULL, oleh VARCHAR(100) NULL, dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE app_migrasi (kode VARCHAR(60) PRIMARY KEY, dijalankan_pada DATETIME DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO app_migrasi(kode) VALUES('v2_tracking_laporan_arsip');

CREATE TABLE pengeluaran (
 id INT AUTO_INCREMENT PRIMARY KEY, kode_biaya VARCHAR(20) UNIQUE, jenis_biaya VARCHAR(100) NOT NULL, periode VARCHAR(30), nominal DECIMAL(14,2) NOT NULL DEFAULT 0,
 tanggal DATE DEFAULT (CURRENT_DATE), keterangan TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE akun_rekening (
 kode_akun VARCHAR(20) PRIMARY KEY, nama_akun VARCHAR(100) NOT NULL, saldo_awal DECIMAL(14,2) DEFAULT 0,
 kelompok ENUM('Aset','Kewajiban','Ekuitas','Pendapatan','Beban') DEFAULT 'Aset'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE jurnal_keuangan (
 id INT AUTO_INCREMENT PRIMARY KEY, no_jurnal VARCHAR(30) NOT NULL, tanggal DATE NOT NULL, kode_akun VARCHAR(20) NOT NULL,
 debit DECIMAL(14,2) DEFAULT 0, kredit DECIMAL(14,2) DEFAULT 0, keterangan VARCHAR(255), referensi VARCHAR(50),
 FOREIGN KEY(kode_akun) REFERENCES akun_rekening(kode_akun) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


CREATE TABLE wishlist (
 id INT AUTO_INCREMENT PRIMARY KEY, pengguna_id INT NOT NULL, menu_id INT NOT NULL, dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_wishlist (pengguna_id,menu_id), FOREIGN KEY(pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE, FOREIGN KEY(menu_id) REFERENCES menu(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE testimoni (
 id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL, isi TEXT NOT NULL, rating TINYINT DEFAULT 5, status ENUM('Tampil','Sembunyi') DEFAULT 'Tampil', dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kontak (
 id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL, email VARCHAR(120) NOT NULL, subjek VARCHAR(150), pesan TEXT NOT NULL, status ENUM('Baru','Dibaca','Selesai') DEFAULT 'Baru', dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE blog (
 id INT AUTO_INCREMENT PRIMARY KEY, judul VARCHAR(200) NOT NULL, isi TEXT NOT NULL, status ENUM('Terbit','Draft') DEFAULT 'Terbit', dibuat_pada DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE promo (
 id INT AUTO_INCREMENT PRIMARY KEY, judul VARCHAR(150) NOT NULL, deskripsi TEXT, diskon DECIMAL(5,2) DEFAULT 0, mulai DATE, selesai DATE, hari_promo VARCHAR(12) NOT NULL DEFAULT 'Jumat', status ENUM('Aktif','Nonaktif') DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE pengaturan (
 id INT PRIMARY KEY, nama_umkm VARCHAR(150), tagline VARCHAR(255), alamat TEXT, telepon VARCHAR(30), email VARCHAR(120), jam_buka VARCHAR(100), visi TEXT, misi TEXT, google_maps_url TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO kategori(id,kode,nama_kategori,keterangan) VALUES (1,'K001','Makanan','Menu makanan utama dan lauk'),(2,'K002','Minuman','Minuman pendamping'),(3,'K003','Extra','Tambahan menu');

INSERT INTO bahan_baku(kode_bahan,nama_bahan,satuan,harga_beli,stok,stok_minimum) VALUES ('B001','beras pulen','kg',15000,25,5),('B002','ayam potong','kg',38000,18,4),('B003','telur ayam','kg',30000,10,2),('B004','tempe','papan',12000,12,3),('B005','tahu','pcs',1000,80,20),('B006','santan','liter',18000,10,2),('B007','kelapa parut','kg',14000,8,2),('B008','bawang merah','kg',38000,4,1),('B009','bawang putih','kg',35000,4,1),('B010','cabai merah','kg',55000,3,0.75),('B011','cabai rawit','kg',60000,3,0.75),('B012','minyak goreng','liter',20000,15,3),('B013','daun salam','ikat',5000,8,2),('B014','serai','ikat',6000,6,2),('B015','daun jeruk','pack',8000,6,1),('B016','gula pasir','kg',18000,6,1.5),('B017','teh celup','box',12000,8,2),('B018','kopi bubuk','kg',75000,2,0.5),('B019','es batu','kantong',8000,15,3),('B020','kerupuk','pack',10000,10,2),('B021','timun','kg',10000,5,1),('B022','kemangi','ikat',5000,8,2),('B023','sambal jadi','kg',35000,3,0.75),('B024','jeruk nipis','kg',18000,5,1);

INSERT INTO menu(kode_menu,nama_menu,kategori_id,harga_jual,status,gambar,deskripsi) VALUES ('M001','Nasi Uduk Komplit',1,18000,'tersedia','M001.jpg','Menu Nasi Uduk Komplit khas Nasi Uduk Hj. Mina.'),('M002','Nasi Uduk Ayam Goreng',1,22000,'tersedia','M002.jpg','Menu Nasi Uduk Ayam Goreng khas Nasi Uduk Hj. Mina.'),('M003','Nasi Uduk Telur Balado',1,15000,'tersedia','M003.jpg','Menu Nasi Uduk Telur Balado khas Nasi Uduk Hj. Mina.'),('M004','Nasi Uduk Telur Dadar',1,13000,'tersedia','M004.jpg','Menu Nasi Uduk Telur Dadar khas Nasi Uduk Hj. Mina.'),('M005','Nasi Uduk Tempe Orek',1,12000,'tersedia','M005.jpg','Menu Nasi Uduk Tempe Orek khas Nasi Uduk Hj. Mina.'),('M006','Nasi Uduk Ayam Suwir',1,18000,'tersedia','M006.jpg','Menu Nasi Uduk Ayam Suwir khas Nasi Uduk Hj. Mina.'),('M007','Ayam Goreng',1,12000,'tersedia','M007.jpg','Menu Ayam Goreng khas Nasi Uduk Hj. Mina.'),('M008','Telur Balado',1,7000,'tersedia','M008.jpg','Menu Telur Balado khas Nasi Uduk Hj. Mina.'),('M009','Telur Dadar',1,5000,'tersedia','M009.jpg','Menu Telur Dadar khas Nasi Uduk Hj. Mina.'),('M010','Tempe Orek',1,5000,'tersedia','M010.jpg','Menu Tempe Orek khas Nasi Uduk Hj. Mina.'),('M011','Tahu Goreng',1,3000,'tersedia','M011.jpg','Menu Tahu Goreng khas Nasi Uduk Hj. Mina.'),('M012','Kerupuk',3,2000,'tersedia','M012.jpg','Menu Kerupuk khas Nasi Uduk Hj. Mina.'),('M013','Extra Sambal',3,3000,'tersedia','M013.jpg','Menu Extra Sambal khas Nasi Uduk Hj. Mina.'),('M014','Es Teh Manis',2,5000,'tersedia','M014.jpg','Menu Es Teh Manis khas Nasi Uduk Hj. Mina.'),('M015','Teh Hangat Manis',2,4000,'tersedia','M015.jpg','Menu Teh Hangat Manis khas Nasi Uduk Hj. Mina.'),('M016','Es Jeruk',2,7000,'tersedia','M016.jpg','Menu Es Jeruk khas Nasi Uduk Hj. Mina.'),('M017','Jeruk Hangat',2,6000,'tersedia','M017.jpg','Menu Jeruk Hangat khas Nasi Uduk Hj. Mina.'),('M018','Kopi Hitam',2,5000,'tersedia','M018.jpg','Menu Kopi Hitam khas Nasi Uduk Hj. Mina.');

INSERT INTO bom(kode_bom,menu_id,bahan_id,kebutuhan) VALUES ('BOM001',(SELECT id FROM menu WHERE kode_menu='M001'),(SELECT id FROM bahan_baku WHERE kode_bahan='B001'),'120 gram'),('BOM002',(SELECT id FROM menu WHERE kode_menu='M001'),(SELECT id FROM bahan_baku WHERE kode_bahan='B006'),'20 ml'),('BOM003',(SELECT id FROM menu WHERE kode_menu='M001'),(SELECT id FROM bahan_baku WHERE kode_bahan='B013'),'1 lembar'),('BOM004',(SELECT id FROM menu WHERE kode_menu='M001'),(SELECT id FROM bahan_baku WHERE kode_bahan='B014'),'1/4 batang'),('BOM005',(SELECT id FROM menu WHERE kode_menu='M001'),(SELECT id FROM bahan_baku WHERE kode_bahan='B002'),'80 gram'),('BOM006',(SELECT id FROM menu WHERE kode_menu='M001'),(SELECT id FROM bahan_baku WHERE kode_bahan='B003'),'1/2 butir'),('BOM007',(SELECT id FROM menu WHERE kode_menu='M001'),(SELECT id FROM bahan_baku WHERE kode_bahan='B004'),'25 gram'),('BOM008',(SELECT id FROM menu WHERE kode_menu='M001'),(SELECT id FROM bahan_baku WHERE kode_bahan='B012'),'15 ml'),('BOM009',(SELECT id FROM menu WHERE kode_menu='M002'),(SELECT id FROM bahan_baku WHERE kode_bahan='B001'),'120 gram'),('BOM010',(SELECT id FROM menu WHERE kode_menu='M002'),(SELECT id FROM bahan_baku WHERE kode_bahan='B006'),'20 ml'),('BOM011',(SELECT id FROM menu WHERE kode_menu='M002'),(SELECT id FROM bahan_baku WHERE kode_bahan='B002'),'100 gram'),('BOM012',(SELECT id FROM menu WHERE kode_menu='M002'),(SELECT id FROM bahan_baku WHERE kode_bahan='B012'),'20 ml'),('BOM013',(SELECT id FROM menu WHERE kode_menu='M002'),(SELECT id FROM bahan_baku WHERE kode_bahan='B008'),'5 gram'),('BOM014',(SELECT id FROM menu WHERE kode_menu='M002'),(SELECT id FROM bahan_baku WHERE kode_bahan='B009'),'5 gram'),('BOM015',(SELECT id FROM menu WHERE kode_menu='M003'),(SELECT id FROM bahan_baku WHERE kode_bahan='B001'),'120 gram'),('BOM016',(SELECT id FROM menu WHERE kode_menu='M003'),(SELECT id FROM bahan_baku WHERE kode_bahan='B006'),'20 ml'),('BOM017',(SELECT id FROM menu WHERE kode_menu='M003'),(SELECT id FROM bahan_baku WHERE kode_bahan='B003'),'1 butir'),('BOM018',(SELECT id FROM menu WHERE kode_menu='M003'),(SELECT id FROM bahan_baku WHERE kode_bahan='B010'),'15 gram'),('BOM019',(SELECT id FROM menu WHERE kode_menu='M003'),(SELECT id FROM bahan_baku WHERE kode_bahan='B008'),'8 gram'),('BOM020',(SELECT id FROM menu WHERE kode_menu='M003'),(SELECT id FROM bahan_baku WHERE kode_bahan='B012'),'10 ml'),('BOM021',(SELECT id FROM menu WHERE kode_menu='M004'),(SELECT id FROM bahan_baku WHERE kode_bahan='B001'),'120 gram'),('BOM022',(SELECT id FROM menu WHERE kode_menu='M004'),(SELECT id FROM bahan_baku WHERE kode_bahan='B006'),'20 ml'),('BOM023',(SELECT id FROM menu WHERE kode_menu='M004'),(SELECT id FROM bahan_baku WHERE kode_bahan='B003'),'1 butir'),('BOM024',(SELECT id FROM menu WHERE kode_menu='M004'),(SELECT id FROM bahan_baku WHERE kode_bahan='B012'),'10 ml'),('BOM025',(SELECT id FROM menu WHERE kode_menu='M005'),(SELECT id FROM bahan_baku WHERE kode_bahan='B001'),'120 gram'),('BOM026',(SELECT id FROM menu WHERE kode_menu='M005'),(SELECT id FROM bahan_baku WHERE kode_bahan='B006'),'20 ml'),('BOM027',(SELECT id FROM menu WHERE kode_menu='M005'),(SELECT id FROM bahan_baku WHERE kode_bahan='B004'),'60 gram'),('BOM028',(SELECT id FROM menu WHERE kode_menu='M005'),(SELECT id FROM bahan_baku WHERE kode_bahan='B012'),'10 ml'),('BOM029',(SELECT id FROM menu WHERE kode_menu='M005'),(SELECT id FROM bahan_baku WHERE kode_bahan='B008'),'5 gram'),('BOM030',(SELECT id FROM menu WHERE kode_menu='M006'),(SELECT id FROM bahan_baku WHERE kode_bahan='B001'),'120 gram'),('BOM031',(SELECT id FROM menu WHERE kode_menu='M006'),(SELECT id FROM bahan_baku WHERE kode_bahan='B006'),'20 ml'),('BOM032',(SELECT id FROM menu WHERE kode_menu='M006'),(SELECT id FROM bahan_baku WHERE kode_bahan='B002'),'80 gram'),('BOM033',(SELECT id FROM menu WHERE kode_menu='M006'),(SELECT id FROM bahan_baku WHERE kode_bahan='B011'),'10 gram'),('BOM034',(SELECT id FROM menu WHERE kode_menu='M006'),(SELECT id FROM bahan_baku WHERE kode_bahan='B009'),'5 gram'),('BOM035',(SELECT id FROM menu WHERE kode_menu='M007'),(SELECT id FROM bahan_baku WHERE kode_bahan='B002'),'100 gram'),('BOM036',(SELECT id FROM menu WHERE kode_menu='M007'),(SELECT id FROM bahan_baku WHERE kode_bahan='B012'),'20 ml'),('BOM037',(SELECT id FROM menu WHERE kode_menu='M007'),(SELECT id FROM bahan_baku WHERE kode_bahan='B009'),'5 gram'),('BOM038',(SELECT id FROM menu WHERE kode_menu='M008'),(SELECT id FROM bahan_baku WHERE kode_bahan='B003'),'1 butir'),('BOM039',(SELECT id FROM menu WHERE kode_menu='M008'),(SELECT id FROM bahan_baku WHERE kode_bahan='B010'),'15 gram'),('BOM040',(SELECT id FROM menu WHERE kode_menu='M008'),(SELECT id FROM bahan_baku WHERE kode_bahan='B008'),'8 gram'),('BOM041',(SELECT id FROM menu WHERE kode_menu='M008'),(SELECT id FROM bahan_baku WHERE kode_bahan='B012'),'10 ml'),('BOM042',(SELECT id FROM menu WHERE kode_menu='M009'),(SELECT id FROM bahan_baku WHERE kode_bahan='B003'),'1 butir'),('BOM043',(SELECT id FROM menu WHERE kode_menu='M009'),(SELECT id FROM bahan_baku WHERE kode_bahan='B012'),'8 ml'),('BOM044',(SELECT id FROM menu WHERE kode_menu='M010'),(SELECT id FROM bahan_baku WHERE kode_bahan='B004'),'60 gram'),('BOM045',(SELECT id FROM menu WHERE kode_menu='M010'),(SELECT id FROM bahan_baku WHERE kode_bahan='B012'),'10 ml'),('BOM046',(SELECT id FROM menu WHERE kode_menu='M010'),(SELECT id FROM bahan_baku WHERE kode_bahan='B008'),'5 gram'),('BOM047',(SELECT id FROM menu WHERE kode_menu='M011'),(SELECT id FROM bahan_baku WHERE kode_bahan='B005'),'1 pcs'),('BOM048',(SELECT id FROM menu WHERE kode_menu='M011'),(SELECT id FROM bahan_baku WHERE kode_bahan='B012'),'8 ml'),('BOM049',(SELECT id FROM menu WHERE kode_menu='M012'),(SELECT id FROM bahan_baku WHERE kode_bahan='B020'),'1 porsi'),('BOM050',(SELECT id FROM menu WHERE kode_menu='M013'),(SELECT id FROM bahan_baku WHERE kode_bahan='B023'),'25 gram'),('BOM051',(SELECT id FROM menu WHERE kode_menu='M013'),(SELECT id FROM bahan_baku WHERE kode_bahan='B011'),'5 gram'),('BOM052',(SELECT id FROM menu WHERE kode_menu='M014'),(SELECT id FROM bahan_baku WHERE kode_bahan='B017'),'1 pcs'),('BOM053',(SELECT id FROM menu WHERE kode_menu='M014'),(SELECT id FROM bahan_baku WHERE kode_bahan='B016'),'20 gram'),('BOM054',(SELECT id FROM menu WHERE kode_menu='M014'),(SELECT id FROM bahan_baku WHERE kode_bahan='B019'),'100 gram'),('BOM055',(SELECT id FROM menu WHERE kode_menu='M015'),(SELECT id FROM bahan_baku WHERE kode_bahan='B017'),'1 pcs'),('BOM056',(SELECT id FROM menu WHERE kode_menu='M015'),(SELECT id FROM bahan_baku WHERE kode_bahan='B016'),'20 gram'),('BOM057',(SELECT id FROM menu WHERE kode_menu='M016'),(SELECT id FROM bahan_baku WHERE kode_bahan='B024'),'50 gram'),('BOM058',(SELECT id FROM menu WHERE kode_menu='M016'),(SELECT id FROM bahan_baku WHERE kode_bahan='B016'),'20 gram'),('BOM059',(SELECT id FROM menu WHERE kode_menu='M016'),(SELECT id FROM bahan_baku WHERE kode_bahan='B019'),'100 gram'),('BOM060',(SELECT id FROM menu WHERE kode_menu='M017'),(SELECT id FROM bahan_baku WHERE kode_bahan='B024'),'50 gram'),('BOM061',(SELECT id FROM menu WHERE kode_menu='M017'),(SELECT id FROM bahan_baku WHERE kode_bahan='B016'),'20 gram'),('BOM062',(SELECT id FROM menu WHERE kode_menu='M018'),(SELECT id FROM bahan_baku WHERE kode_bahan='B018'),'10 gram'),('BOM063',(SELECT id FROM menu WHERE kode_menu='M018'),(SELECT id FROM bahan_baku WHERE kode_bahan='B016'),'15 gram');

INSERT INTO karyawan(kode_karyawan,nama,jabatan,role_sistem,gaji_upah) VALUES ('K001','Fahri Akbar Komara','Owner','superadmin',4500000),('K002','Muhammad Firzi Al Farizi','Kasir','kasir',2800000),('K003','M Rafsanjani','Gudang','gudang',2700000),('K004','Dhea Rohaya','Kasir','kasir',2800000);

INSERT INTO layanan(kode_layanan,jenis_layanan,keterangan) VALUES ('L001','Dine-in','makan di tempat'),('L002','Takeaway','pesanan dibungkus untuk dibawa'),('L003','Delivery','pesanan diantar/online');

INSERT INTO metode_pembayaran(kode_metode,metode_pembayaran,keterangan) VALUES ('PAY001','Cash','pembayaran langsung di kasir'),('PAY002','QRIS','pembayaran melalui QRIS'),('PAY003','BCA','transfer rekening BCA'),('PAY004','GoFood','pembayaran melalui platform GoFood'),('PAY005','ShopeeFood','pembayaran melalui platform ShopeeFood'),('PAY006','Debit BCA','pembayaran menggunakan kartu debit');

INSERT INTO pengeluaran(kode_biaya,jenis_biaya,periode,nominal) VALUES ('OP001','sewa tempat','bulanan',1800000),('OP002','listrik','bulanan',500000),('OP003','air','bulanan',180000),('OP004','gas LPG','bulanan',450000),('OP005','internet/kuota','bulanan',200000),('OP006','kebersihan','bulanan',150000),('OP007','gaji karyawan','bulanan',15500000),('OP008','kemasan takeaway','bulanan',350000);

INSERT INTO akun_rekening(kode_akun,nama_akun,saldo_awal,kelompok) VALUES ('A001','kas',2500000,'Aset'),('A002','rekening BCA',6500000,'Aset'),('A003','persediaan bahan baku',4500000,'Aset');

INSERT INTO pengguna(nama_lengkap,email,kata_sandi,peran,no_telp,alamat) VALUES ('Fahri Akbar Komara','fahri@nasiudukhjmina.local','$2y$12$5ZZUq3sfLLCQyjTu0PrcUOh6XU0mpXUbdHE/8Ns68dJQYhSoxT2ve','superadmin','081234567890','Nasi Uduk Hj. Mina'),('Muhammad Firzi Al Farizi','firzi@nasiudukhjmina.local','$2y$12$VphNzFjtcgN2WtG9XKB66.fOXCYbobZUwQRwQhpU8hvrSLetcLHZS','kasir','081234567891','Nasi Uduk Hj. Mina'),('M Rafsanjani','rafsanjani@nasiudukhjmina.local','$2y$12$40s6L5njuIVhP9HmWyhGh..YNrw/CbYCYdEwOOQypZ5IMhuQB1ulm','gudang','081234567892','Nasi Uduk Hj. Mina'),('Dhea Rohaya','dhea@nasiudukhjmina.local','$2y$12$SkI8cLDMUMkCkeq5uZd.WuydY2lvwdsMQ5uP8IaAxjusgzYYIgA4q','kasir','081234567893','Nasi Uduk Hj. Mina');

-- Data pelanggan sengaja dikosongkan. Pelanggan baru dibuat otomatis saat transaksi nyata.


-- Data transaksi awal sengaja dikosongkan. Pesanan, detail_pesanan, dan pembayaran dibuat melalui aplikasi.

INSERT INTO mutasi_stok(bahan_id,jenis,jumlah,stok_sebelum,stok_sesudah,referensi,keterangan) SELECT id,'Masuk',stok,0,stok,'SALDO-AWAL','Stok awal dari Excel' FROM bahan_baku;

INSERT INTO pengaturan(id,nama_umkm,tagline,alamat,telepon,email,jam_buka,visi,misi,google_maps_url) VALUES (1,'Nasi Uduk Hj. Mina','Nasi Uduk Hangat, Gurih, dan Nikmat','Jl. Raya Pajajaran, Bogor','0812-3456-7890','info@nasimnahjmina.local','06.00 - 22.00 WIB','Menjadi UMKM kuliner pilihan keluarga dengan cita rasa konsisten.','Menyajikan makanan berkualitas, pelayanan ramah, dan proses usaha yang tertata.','https://maps.app.goo.gl/GjeKSeKdEQSrfTTMA');

-- Data testimoni contoh dikosongkan agar tidak menampilkan nama pelanggan dummy.


INSERT INTO blog(judul,isi) VALUES ('Cerita di Balik Nasi Uduk Hj. Mina','Nasi Uduk Hj. Mina hadir dengan menu rumahan yang dibuat setiap hari dengan bahan yang dipilih dan proses yang terkontrol.'),('Tips Memilih Sarapan Praktis','Sarapan yang hangat dan cukup gizi membantu memulai aktivitas dengan lebih nyaman.');

INSERT INTO promo(judul,deskripsi,diskon,mulai,selesai) VALUES ('Promo Sarapan Pagi','Promo menu sarapan pada jam operasional pagi.',10,'2026-09-01','2026-12-31'),('Paket Hemat Keluarga','Paket makan bersama untuk keluarga.',8,'2026-09-01','2026-12-31');
INSERT INTO promo(judul,deskripsi,diskon,hari_promo,status) VALUES ('Promo Jumat','Diskon 10% khusus menu paketan.',10,'Jumat','Aktif');

SET FOREIGN_KEY_CHECKS=1;

-- Pengembangan rating/ulasan pelanggan dan daftar menu promo dinamis
CREATE TABLE IF NOT EXISTS promo_menu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  promo_id INT NOT NULL,
  menu_id INT NOT NULL,
  UNIQUE KEY uq_promo_menu (promo_id, menu_id),
  CONSTRAINT fk_promo_menu_promo FOREIGN KEY (promo_id) REFERENCES promo(id) ON DELETE CASCADE,
  CONSTRAINT fk_promo_menu_menu FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS ulasan_menu (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pesanan_id INT NOT NULL,
  detail_pesanan_id INT NOT NULL,
  menu_id INT NOT NULL,
  pelanggan_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  ulasan TEXT NULL,
  dibuat_pada DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_ulasan_detail (detail_pesanan_id),
  KEY idx_ulasan_menu (menu_id),
  CONSTRAINT fk_ulasan_pesanan FOREIGN KEY (pesanan_id) REFERENCES pesanan(id) ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_detail FOREIGN KEY (detail_pesanan_id) REFERENCES detail_pesanan(id) ON DELETE CASCADE,
  CONSTRAINT fk_ulasan_menu FOREIGN KEY (menu_id) REFERENCES menu(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ulasan_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id) ON DELETE RESTRICT,
  CONSTRAINT chk_ulasan_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO promo_menu(promo_id,menu_id)
SELECT p.id,m.id FROM promo p JOIN menu m ON m.kode_menu IN ('M001','M002')
WHERE p.judul='Promo Jumat';
