<?php
session_start();
require 'includes/config.php';

if(!isset($_SESSION['login_siswa'])) {
    header('Location: index.php');
    exit;
}

// handle logout
if(isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header('Location: index.php');
    exit;
}

$nis = $_SESSION['login_siswa'];

// ambil data siswa saat ini dengan prepared statement
$stmt = mysqli_prepare($conn, "SELECT nis, kelas FROM siswa WHERE nis = ?");
mysqli_stmt_bind_param($stmt, 'i', $nis);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$student = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if(!$student) {
    // seharusnya tidak terjadi
    header('Location: dashboard_siswa.php');
    exit;
}

$success = '';
$error = '';

if(isset($_POST['save'])) {
    $kelas = trim($_POST['kelas']);
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $password = trim($password);

    if(strlen($kelas) == 0) {
        $error = 'Kelas tidak boleh kosong.';
    } else {
        $hash = null;
        if(strlen($password) > 0) {
            if(strlen($password) < 6) {
                $error = 'Password minimal 6 karakter.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
            }
        }

        if(!$error) {
            updateStudentProfile($nis, $kelas, $hash);
            $success = 'Profil berhasil diperbarui.';
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Profil Saya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container-fluid px-0">
    <nav class="navbar navbar-custom mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-person-circle"></i> Profil Siswa</span>
            <div class="d-flex">
                <a href="dashboard_siswa.php" class="btn btn-link btn-sm me-2">Kembali</a>
                <form method="post" class="d-flex">
                    <button type="submit" name="logout" class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</button>
                </form>
            </div>
        </div>
    </nav>
    <div class="row justify-content-center">
        <div class="col-12 col-md-6">
            <div class="card card-glass p-4 shadow w-100">
                <h5 class="mb-3">Ubah Profil</h5>
                <?php if($success): ?><div class="alert alert-success"><?= $success ?></div><?php endif; ?>
                <?php if($error): ?><div class="alert alert-danger"><?= $error ?></div><?php endif; ?>
                <form method="post">
                    <div class="mb-3">
                        <label class="form-label">NIS</label>
                        <input type="text" class="form-control" value="<?= $student['nis'] ?>" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kelas</label>
                        <input type="text" name="kelas" class="form-control" value="<?= htmlspecialchars($student['kelas']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru <small class="text-muted">(kosongkan jika tidak ingin mengubah)</small></label>
                        <input type="password" name="password" class="form-control">
                    </div>
                    <button type="submit" name="save" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
                </form>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>