# Panduan Fitur Ubah Feedback

## Cara Menggunakan Fitur Ubah Feedback

### 1. Login Admin
- Buka: `http://localhost/smkaspirasi/login.php`
- Username: `admin`
- Password: `admin123`

### 2. Akses Admin Dashboard
- Setelah login, Anda akan melihat daftar semua pengaduan/laporan

### 3. Ubah Feedback untuk Laporan
1. Cari laporan yang ingin diubah feedbacknya
2. Klik tombol **Edit** (ikon pensil) pada baris laporan
3. Modal akan muncul dengan form:
   - **Status**: Pilih status laporan (Menunggu, Proses, atau Selesai)
   - **Feedback**: Masukkan feedback untuk siswa
4. Klik **Simpan Perubahan**
5. Feedback akan langsung terupdate di tabel tanpa perlu refresh halaman

## Fitur Filter & Pencarian
- **Filter Status**: Tampilkan laporan berdasarkan status
- **Filter Kategori**: Tampilkan laporan berdasarkan kategori ruangan
- **Search**: Cari laporan berdasarkan NIS atau lokasi
- **Export CSV**: Download data laporan dalam format Excel

## Database Schema
Tabel `pelaporan` memiliki kolom:
- `id_pelaporan`: ID unik laporan
- `nis`: Nomor induk siswa
- `id_kategori`: ID kategori ruangan
- `lokasi`: Lokasi masalah
- `keterangan`: Deskripsi masalah
- `status`: Status laporan (Menunggu/Proses/Selesai)
- `feedback`: Umpan balik dari admin
- `tanggal_lapor`: Tanggal laporan dibuat
- `rating`: Rating dari siswa (jika sudah selesai)

## Troubleshooting

Jika muncul error "Terjadi kesalahan jaringan":
1. Pastikan database `db_pengaduan_sarana` sudah dibuat
2. Cek koneksi database di `includes/config.php`
3. Buka browser console (F12) untuk melihat error details
4. Clear browser cache dan coba lagi
