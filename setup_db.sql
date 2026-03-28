-- Database: `db_pengaduan_sarana`
CREATE DATABASE IF NOT EXISTS `db_pengaduan_sarana`;
USE `db_pengaduan_sarana`;

-- Tabel siswa
CREATE TABLE IF NOT EXISTS `siswa` (
  `nis` int(10) NOT NULL PRIMARY KEY,
  `kelas` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel kategori_ruangan
CREATE TABLE IF NOT EXISTS `kategori_ruangan` (
  `id_kategori` int(5) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `nama_kategori` varchar(50) NOT NULL,
  `deskripsi` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel pelaporan
CREATE TABLE IF NOT EXISTS `pelaporan` (
  `id_pelaporan` int(5) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `nis` int(10) NOT NULL,
  `id_kategori` int(5),
  `lokasi` varchar(100) NOT NULL,
  `keterangan` text NOT NULL,
  `status` enum('Menunggu','Proses','Selesai') DEFAULT 'Menunggu',
  `feedback` text,
  `tanggal_lapor` datetime DEFAULT CURRENT_TIMESTAMP,
  `rating` int(1),
  FOREIGN KEY (nis) REFERENCES siswa(nis),
  FOREIGN KEY (id_kategori) REFERENCES kategori_ruangan(id_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel admin
CREATE TABLE IF NOT EXISTS `tb_admin` (
  `admin` int(15) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `username` varchar(50) NOT NULL,
  `password` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Insert default admin
INSERT IGNORE INTO `tb_admin` (`admin`, `username`, `password`) VALUES
(1, 'admin', '202cb962ac59075b964b07152d234b70');
