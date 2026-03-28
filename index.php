<?php 
session_start();require 'includes/config.php';

// jika sudah login redirect
if(isset($_SESSION['login_siswa'])) {
    header('location: dashboard_siswa.php');
    exit;
}

// Logika Login
if(isset($_POST['login'])) {
    $nis = (int)$_POST['nis'];

    $stmt = mysqli_prepare($conn, "SELECT nis FROM siswa WHERE nis = ?");
    mysqli_stmt_bind_param($stmt, 'i', $nis);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);

    if(mysqli_stmt_num_rows($stmt) > 0) {
        $_SESSION['login_siswa'] = $nis;
        mysqli_stmt_close($stmt);
        header("Location: dashboard_siswa.php");
        exit;
    } else {
        echo "<script>alert('NIS tidak ditemukan! Silahkan hubungi admin untuk daftar.');</script>";
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login - Aspirasi Sekolah</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="container d-flex align-items-center justify-content-center vh-100" style="max-width: 450px;">
        <div class="card card-glass p-4 shadow" style="width:100%;">
            <h3 class="text-center fw-bold mb-4">Aspirasi Sekolah</h3>
            <ul class="nav nav-pills nav-justified mb-3">
                <li class="nav-item"><a class="nav-link active" data-bs-toggle="pill" href="#tab-login">Login</a></li>
            </ul>
            <div class="tab-content">
                <div class="tab-pane fade show active" id="tab-login">
                    <form method="POST">
                        <input type="number" name="nis" class="form-control mb-3" placeholder="Masukkan NIS" required>
                        <button type="submit" name="login" class="btn btn-primary w-100"><i class="bi bi-box-arrow-in-right"></i> Masuk</button>
                    </form>
                </div>
            </div>
            <div class="text-center mt-3"><a href="admin.php" class="text-muted small">Masuk sebagai Admin</a></div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>