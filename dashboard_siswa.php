<?php
session_start();
require 'includes/config.php';

// logout siswa
if(isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header('Location: index.php');
    exit;
}

// pastikan sudah login, kalau tidak kirim balik
if(!isset($_SESSION['login_siswa'])) {
    header("Location: index.php");
    exit;
}

$my_nis = $_SESSION['login_siswa'];
// periksa pesan sekali pakai
$flash = '';
if(isset($_SESSION['msg'])) {
    $flash = $_SESSION['msg'];
    unset($_SESSION['msg']);
}

// handle filter/search dari query string
$statusFilter = $_GET['status'] ?? '';
$search = trim($_GET['search'] ?? '');

// ambil statistik
$counts = getReportCounts($my_nis);

// ambil semua kategori ruangan
$kategoris = query("SELECT id_kategori, nama_kategori FROM kategori_ruangan ORDER BY nama_kategori ASC");

// proses form pelaporan baru
if(isset($_POST['lapor'])) {
    $lokasi = trim($_POST['lokasi']);
    $keterangan = trim($_POST['keterangan']);
    $id_kategori = isset($_POST['id_kategori']) ? (int)$_POST['id_kategori'] : null;

    // validasi ringan sisi server
    if(strlen($lokasi) >= 5 && strlen($keterangan) >= 10) {
        $stmt = mysqli_prepare($conn, "INSERT INTO pelaporan (nis, lokasi, keterangan, status, id_kategori, tanggal_lapor) VALUES (?,?,?,?,?, NOW())");
        $defaultStatus = 'Menunggu';
        mysqli_stmt_bind_param($stmt, 'isssi', $my_nis, $lokasi, $keterangan, $defaultStatus, $id_kategori);
        mysqli_stmt_execute($stmt);
        $_SESSION['msg'] = 'Laporan berhasil dikirim!';
    }

    header('Location: dashboard_siswa.php');
    exit;
}

// query-laporan dengan filter/search
$whereConditions = array("nis = ?");
$params = array($my_nis);
$types = 'i';

if($statusFilter) {
    $whereConditions[] = "status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}
if($search) {
    $searchWildcard = "%$search%";
    $whereConditions[] = "(lokasi LIKE ? OR keterangan LIKE ?)";
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
    $types .= 'ss';
}

$whereClause = implode(" AND ", $whereConditions);
$fullQuery = "SELECT * FROM pelaporan WHERE $whereClause ORDER BY tanggal_lapor DESC";

$stmt = mysqli_prepare($conn, $fullQuery);
if (!$stmt) {
    $my_reports = array();
} else {
    if (!empty($params)) {
        bindParams($stmt, $types, $params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $my_reports = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Dashboard Siswa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container-fluid px-0">
    <nav class="navbar navbar-custom mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-speedometer2"></i> Dashboard Siswa</span>
            <div class="d-flex">
                <a href="profile_siswa.php" class="btn btn-link btn-sm me-2"><i class="bi bi-person"></i> Profil</a>
                <form method="post" class="d-flex">
                    <button type="submit" name="logout" class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</button>
                </form>
            </div>
        </div>
    </nav>

    <!-- ringkasan statistik -->
    <?php if($flash): ?>
    <div class="row justify-content-center">
        <div class="col-12 col-md-8">
            <div class="alert alert-success text-center"><?= htmlspecialchars($flash) ?></div>
        </div>
    </div>
    <?php endif; ?>
    <div class="row justify-content-center mb-4">
        <div class="col-12 col-md-10">
            <div class="card card-glass p-3 shadow">
                <div class="row text-center">
                    <div class="col">
                        <strong>Total</strong><br>
                        <span class="badge bg-primary"><?= $counts['total'] ?></span>
                    </div>
                    <div class="col">
                        <strong>Menunggu</strong><br>
                        <span class="badge bg-warning text-dark"><?= $counts['menunggu'] ?></span>
                    </div>
                    <div class="col">
                        <strong>Proses</strong><br>
                        <span class="badge bg-info text-dark"><?= $counts['proses'] ?></span>
                    </div>
                    <div class="col">
                        <strong>Selesai</strong><br>
                        <span class="badge bg-success"><?= $counts['selesai'] ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row justify-content-center mb-4">
        <div class="col-12 col-md-10">
            <div class="row g-3">
                <!-- Form Laporan -->
                <div class="col-12 col-lg-6">
                    <div class="card card-glass p-4 shadow h-100">
                        <h5 class="mb-3"><i class="bi bi-pencil-square"></i> Lapor Masalah Baru</h5>
                        <form method="post" id="laporForm" class="d-flex flex-column h-100">
                            <div class="form-group mb-3">
                                <label class="form-label small fw-bold">Kategori Ruangan</label>
                                <select name="id_kategori" class="form-select form-select-sm" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach($kategoris as $kat): ?>
                                        <option value="<?= $kat['id_kategori'] ?>"><?= htmlspecialchars($kat['nama_kategori']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <label class="form-label small fw-bold">Lokasi</label>
                                <input type="text" name="lokasi" class="form-control form-control-sm" placeholder="Cth: ruang kelas A1, toilet lantai 2" required>
                                <small class="text-muted">Minimal 5 karakter</small>
                            </div>
                            <div class="form-group mb-3">
                                <label class="form-label small fw-bold">Keterangan Masalah</label>
                                <textarea name="keterangan" class="form-control form-control-sm" placeholder="Jelaskan masalah yang ditemukan" rows="2" required></textarea>
                                <small>Minimal 10 karakter</small>
                            </div>
                            <button type="submit" name="lapor" class="btn btn-primary mt-auto"><i class="bi bi-send-fill"></i> Kirim Laporan</button>
                        </form>
                    </div>
                </div>
                <!-- Statistik Status -->
                <div class="col-12 col-lg-6">
                    <div class="card card-glass p-4 shadow h-100">
                        <h5 class="mb-3"><i class="bi bi-bar-chart"></i> Statistik Laporan</h5>
                        <div class="row text-center g-3">
                            <div class="col-6">
                                <div class="p-3 bg-warning bg-opacity-10 rounded">
                                    <h4 class="fw-bold text-warning"><?= (int)$counts['menunggu'] ?></h4>
                                    <small class="text-muted">Menunggu</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-info bg-opacity-10 rounded">
                                    <h4 class="fw-bold text-info"><?= (int)$counts['proses'] ?></h4>
                                    <small class="text-muted">Proses</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-success bg-opacity-10 rounded">
                                    <h4 class="fw-bold text-success"><?= (int)$counts['selesai'] ?></h4>
                                    <small class="text-muted">Selesai</small>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="p-3 bg-primary bg-opacity-10 rounded">
                                    <h4 class="fw-bold text-primary"><?= (int)$counts['total'] ?></h4>
                                    <small class="text-muted">Total</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-12 col-md-10">
            <div class="card card-glass p-4 shadow w-100">
                <h5 class="mb-3">Riwayat Laporan</h5>
                <!-- filter siswa -->
                <form method="get" class="row g-2 mb-3">
                    <div class="col-auto">
                        <select name="status" class="form-select">
                            <option value="">Semua Status</option>
                            <option value="Menunggu" <?= $statusFilter=='Menunggu'?'selected':'' ?>>Menunggu</option>
                            <option value="Proses" <?= $statusFilter=='Proses'?'selected':'' ?>>Proses</option>
                            <option value="Selesai" <?= $statusFilter=='Selesai'?'selected':'' ?>>Selesai</option>
                        </select>
                    </div>
                    <div class="col-auto">
                        <input type="text" name="search" class="form-control" placeholder="Cari lokasi/masalah" value="<?= htmlspecialchars($search) ?>">
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-primary">Filter</button>
                    </div>
                </form>
                <table class="table table-borderless table-custom table-sm">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 8%">No</th>
                            <th style="width: 15%">Lokasi</th>
                            <th style="width: 25%">Masalah</th>
                            <th style="width: 12%">Status</th>
                            <th style="width: 15%">Tanggapan</th>
                            <th style="width: 12%">Tanggal</th>
                            <th style="width: 13%">Rating</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(count($my_reports) === 0): ?>
                            <tr><td colspan="7" class="text-center text-muted py-4">Belum ada laporan.</td></tr>
                        <?php else: ?>
                            <?php $i=1; foreach($my_reports as $r): ?>
                                <tr class="<?= $r['status'] !== 'Selesai' ? 'table-light' : 'table-success-light' ?>">
                                    <td class="fw-bold"><?= $i++ ?></td>
                                    <td><?= htmlspecialchars(substr($r['lokasi'], 0, 15)) ?></td>
                                    <td><small><?= htmlspecialchars(substr($r['keterangan'], 0, 30)) ?></small></td>
                                    <td>
                                        <span class="badge badge-custom bg-<?= ($r['status']=='Selesai')?'success':($r['status']=='Proses'?'info':'warning text-dark') ?>">
                                            <?= htmlspecialchars($r['status']) ?>
                                        </span>
                                    </td>
                                    <td><small class="text-muted"><?= htmlspecialchars($r['feedback'] ?? '-') ?></small></td>
                                    <td><small><?= htmlspecialchars(date('d-m-Y', strtotime($r['tanggal_lapor']))) ?></small></td>
                                    <td>
                                        <?php if($r['status'] === 'Selesai'): ?>
                                            <?php $rating = isset($r['rating']) ? (int)$r['rating'] : 0; ?>
                                            <?php if($rating > 0): ?>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="text-warning" title="Rating: <?= $rating ?>/5">
                                                        <?php for($s=0;$s<$rating;$s++): ?><i class="bi bi-star-fill"></i><?php endfor; ?>
                                                    </span>
                                                    <form method="post" action="delete_rating.php" class="d-inline" style="margin: 0;">
                                                        <input type="hidden" name="id" value="<?= (int)$r['id_pelaporan'] ?>">
                                                        <button class="btn btn-sm btn-outline-warning" type="submit" title="Hapus rating untuk rating ulang"><i class="bi bi-arrow-counterclockwise"></i></button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <form method="post" action="rate_report.php" class="rating-form">
                                                    <input type="hidden" name="id" value="<?= (int)$r['id_pelaporan'] ?>">
                                                    <select name="rating" class="form-select form-select-sm form-rating" required>
                                                        <option value="">Pilih</option>
                                                        <option value="5">★★★★★</option>
                                                        <option value="4">★★★★☆</option>
                                                        <option value="3">★★★☆☆</option>
                                                        <option value="2">★★☆☆☆</option>
                                                        <option value="1">★☆☆☆☆</option>
                                                    </select>
                                                    <button class="btn btn-sm btn-outline-success ms-1" type="submit" title="Submit rating"><i class="bi bi-check-circle"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>