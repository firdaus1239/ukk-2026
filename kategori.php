<?php
session_start();
require 'includes/config.php';

// check admin session
if(!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

// proses tambah kategori
if(isset($_POST['tambah'])) {
    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    
    if(strlen($nama) >= 3) {
        $stmt = mysqli_prepare($conn, "INSERT INTO kategori_ruangan (nama_kategori, deskripsi) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, 'ss', $nama, $deskripsi);
        if(mysqli_stmt_execute($stmt)) {
            $_SESSION['msg'] = 'Kategori berhasil ditambahkan';
        }
        mysqli_stmt_close($stmt);
        header('Location: kategori.php');
        exit;
    }
}

// proses edit kategori
if(isset($_POST['edit'])) {
    $id = (int)$_POST['id_kategori'];
    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    
    if($id > 0 && strlen($nama) >= 3) {
        $stmt = mysqli_prepare($conn, "UPDATE kategori_ruangan SET nama_kategori=?, deskripsi=? WHERE id_kategori=?");
        mysqli_stmt_bind_param($stmt, 'ssi', $nama, $deskripsi, $id);
        if(mysqli_stmt_execute($stmt)) {
            $_SESSION['msg'] = 'Kategori berhasil diperbarui';
        }
        mysqli_stmt_close($stmt);
    }
    header('Location: kategori.php');
    exit;
}

// proses hapus kategori
if(isset($_POST['hapus'])) {
    $id = (int)$_POST['id_kategori'];
    
    if($id > 0) {
        // Cek apakah ada laporan yang menggunakan kategori ini
        $checkStmt = mysqli_prepare($conn, "SELECT COUNT(*) as cnt FROM pelaporan WHERE id_kategori = ?");
        mysqli_stmt_bind_param($checkStmt, 'i', $id);
        mysqli_stmt_execute($checkStmt);
        mysqli_stmt_bind_result($checkStmt, $count);
        mysqli_stmt_fetch($checkStmt);
        mysqli_stmt_close($checkStmt);
        
        if($count > 0) {
            $_SESSION['msg'] = 'Tidak bisa menghapus kategori yang sedang digunakan (' . $count . ' laporan)';
        } else {
            $stmt = mysqli_prepare($conn, "DELETE FROM kategori_ruangan WHERE id_kategori=?");
            mysqli_stmt_bind_param($stmt, 'i', $id);
            if(mysqli_stmt_execute($stmt)) {
                $_SESSION['msg'] = 'Kategori berhasil dihapus';
            }
            mysqli_stmt_close($stmt);
        }
    }
    header('Location: kategori.php');
    exit;
}

// ambil semua kategori
$kategoris = query("SELECT * FROM kategori_ruangan ORDER BY nama_kategori ASC");

// flash message
$flash = '';
if(isset($_SESSION['msg'])) {
    $flash = $_SESSION['msg'];
    unset($_SESSION['msg']);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Kelola Kategori Ruangan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-custom mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-list-check"></i> Kelola Kategori Ruangan</span>
            <div class="d-flex">
                <a href="admin.php" class="btn btn-link btn-sm me-2">Kembali ke Admin</a>
                <form method="post" class="d-flex">
                    <button type="submit" name="logout" class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <div class="container mb-5">
        <?php if($flash): ?>
            <div class="alert alert-success"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-4">
                <div class="card shadow p-4">
                    <h5 class="mb-3"><i class="bi bi-plus-circle"></i> Tambah Kategori Baru</h5>
                    <form method="post">
                        <div class="mb-3">
                            <label class="form-label">Nama Kategori</label>
                            <input type="text" name="nama_kategori" class="form-control" placeholder="Contoh: Ruang Kelas" required minlength="3">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="3" placeholder="Deskripsi kategori..."></textarea>
                        </div>
                        <button type="submit" name="tambah" class="btn btn-primary w-100"><i class="bi bi-plus"></i> Tambahkan</button>
                    </form>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card shadow p-4">
                    <h5 class="mb-3"><i class="bi bi-list"></i> Daftar Kategori (<?= count($kategoris) ?>)</h5>
                    <?php if(count($kategoris) === 0): ?>
                        <p class="text-muted text-center">Belum ada kategori.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nama Kategori</th>
                                        <th>Deskripsi</th>
                                        <th class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($kategoris as $k): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($k['nama_kategori']) ?></strong></td>
                                        <td><small><?= htmlspecialchars($k['deskripsi'] ?? '-') ?></small></td>
                                        <td class="text-center">
                                            <a href="#edit-<?= $k['id_kategori'] ?>" class="btn btn-sm btn-warning" data-bs-toggle="collapse"><i class="bi bi-pencil"></i></a>
                                            <form method="post" class="d-inline">
                                                <input type="hidden" name="id_kategori" value="<?= $k['id_kategori'] ?>">
                                                <button type="submit" name="hapus" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus?');"><i class="bi bi-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    <tr class="collapse" id="edit-<?= $k['id_kategori'] ?>">
                                        <td colspan="3">
                                            <form method="post" class="p-3 bg-light rounded">
                                                <input type="hidden" name="id_kategori" value="<?= $k['id_kategori'] ?>">
                                                <div class="row g-2">
                                                    <div class="col-md-6">
                                                        <input type="text" name="nama_kategori" class="form-control" value="<?= htmlspecialchars($k['nama_kategori']) ?>" required minlength="3">
                                                    </div>
                                                    <div class="col-md-6">
                                                        <textarea name="deskripsi" class="form-control" rows="1"><?= htmlspecialchars($k['deskripsi'] ?? '') ?></textarea>
                                                    </div>
                                                    <div class="col-12">
                                                        <button type="submit" name="edit" class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Simpan</button>
                                                        <a href="#edit-<?= $k['id_kategori'] ?>" class="btn btn-sm btn-secondary" data-bs-toggle="collapse">Batal</a>
                                                    </div>
                                                </div>
                                            </form>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
