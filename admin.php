<?php 
session_start();
require 'includes/config.php';

// jika belum login, redirect ke login page
if(!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

// proses logout
if(isset($_POST['logout'])) {
    session_unset();
    session_destroy();
    header('Location: login.php');
    exit;
}

// Logika Register
if(isset($_POST['register'])) {
    $nis = (int)$_POST['nis'];
    $kelas = trim($_POST['kelas']);
    $pass = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // cek nis sudah terdaftar
    $stmt = mysqli_prepare($conn, "SELECT nis FROM siswa WHERE nis = ?");
    mysqli_stmt_bind_param($stmt, 'i', $nis);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    if(mysqli_stmt_num_rows($stmt) > 0) {
        echo "<script>alert('NIS sudah terdaftar!');</script>";
    } else {
        $stmt2 = mysqli_prepare($conn, "INSERT INTO siswa (nis, kelas, password) VALUES (?,?,?)");
        mysqli_stmt_bind_param($stmt2, 'iss', $nis, $kelas, $pass);
        mysqli_stmt_execute($stmt2);
        echo "<script>alert('Berhasil Daftar! Silahkan Login.');</script>";
        mysqli_stmt_close($stmt2);
    }
    mysqli_stmt_close($stmt);
}

// menangani flash message
$flash = '';
if(isset($_SESSION['msg'])) {
    $flash = $_SESSION['msg'];
    unset($_SESSION['msg']);
}

// parameter filter dari query string
$statusFilter = $_GET['status'] ?? '';
$categoryFilter = $_GET['kategori'] ?? '';
$search = trim($_GET['search'] ?? '');

// pagination & sorting
$perPage = 10;
$page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;
$sort = $_GET['sort'] ?? 'tanggal_lapor';
$dir = strtolower($_GET['dir'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

// whitelist kolom untuk sorting
$allowedSort = ['tanggal_lapor','status','nis','lokasi'];
if(!in_array($sort, $allowedSort)) $sort = 'tanggal_lapor';

// jika tombol export ditekan, keluarkan CSV
if(isset($_GET['export_csv'])) {
    // Build query dengan prepared statement
    $whereConditions = array();
    $params = array();
    $types = '';
    
    if($statusFilter) {
        $whereConditions[] = "status = ?";
        $params[] = $statusFilter;
        $types .= 's';
    }
    if($categoryFilter) {
        $whereConditions[] = "p.id_kategori = ?";
        $params[] = $categoryFilter;
        $types .= 's';
    }
    if($search) {
        $searchWildcard = "%$search%";
        $whereConditions[] = "(nis LIKE ? OR lokasi LIKE ?)";
        $params[] = $searchWildcard;
        $params[] = $searchWildcard;
        $types .= 'ss';
    }
    
    $whereClause = empty($whereConditions) ? "" : "WHERE " . implode(" AND ", $whereConditions);
    $query = "SELECT p.*, k.nama_kategori FROM pelaporan p LEFT JOIN kategori_ruangan k ON p.id_kategori = k.id_kategori $whereClause ORDER BY p.tanggal_lapor DESC";
    
    $stmt = mysqli_prepare($conn, $query);
    if ($stmt && !empty($params)) {
        bindParams($stmt, $types, $params);
    }
    if ($stmt) {
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $reports = mysqli_fetch_all($result, MYSQLI_ASSOC);
        mysqli_stmt_close($stmt);
    } else {
        $reports = array();
    }
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="reports.csv"');
    $out = fopen('php://output','w');
    fputcsv($out,['NIS','Kategori','Lokasi','Keterangan','Status','Feedback','Tanggal']);
    foreach($reports as $r) {
        fputcsv($out,[$r['nis'],$r['nama_kategori'] ?? 'N/A',$r['lokasi'],$r['keterangan'],$r['status'],$r['feedback'],$r['tanggal_lapor']]);
    }
    fclose($out);
    exit;
}

// ambil data dengan filter
$whereConditions = array();
$params = array();
$types = '';

if($statusFilter) {
    $whereConditions[] = "status = ?";
    $params[] = $statusFilter;
    $types .= 's';
}
if($categoryFilter) {
    $whereConditions[] = "p.id_kategori = ?";
    $params[] = $categoryFilter;
    $types .= 's';
}
if($search) {
    $searchWildcard = "%$search%";
    $whereConditions[] = "(nis LIKE ? OR lokasi LIKE ?)";
    $params[] = $searchWildcard;
    $params[] = $searchWildcard;
    $types .= 'ss';
}

$whereClause = empty($whereConditions) ? "" : "WHERE " . implode(" AND ", $whereConditions);

// total untuk paginasi
$countQuery = "SELECT COUNT(*) AS cnt FROM pelaporan p LEFT JOIN kategori_ruangan k ON p.id_kategori = k.id_kategori $whereClause";
$countStmt = mysqli_prepare($conn, $countQuery);
if ($countStmt && !empty($params)) {
    bindParams($countStmt, $types, $params);
}
if ($countStmt) {
    mysqli_stmt_execute($countStmt);
    $countResult = mysqli_stmt_get_result($countStmt);
    $countRow = mysqli_fetch_assoc($countResult);
    $total = isset($countRow['cnt']) ? intval($countRow['cnt']) : 0;
    mysqli_stmt_close($countStmt);
} else {
    $total = 0;
}
$totalPages = max(1, ceil($total / $perPage));
$offset = ($page - 1) * $perPage;

// Query untuk ambil data dengan limit
$dataQuery = "SELECT p.*, k.nama_kategori FROM pelaporan p LEFT JOIN kategori_ruangan k ON p.id_kategori = k.id_kategori $whereClause ORDER BY $sort $dir LIMIT ?, ?";
$dataStmt = mysqli_prepare($conn, $dataQuery);
if ($dataStmt) {
    // Bind all parameters (filter + limit) in one call
    $params[] = $offset;
    $params[] = $perPage;
    $types .= 'ii';
    
    if (!empty($params)) {
        bindParams($dataStmt, $types, $params);
    }
    
    mysqli_stmt_execute($dataStmt);
    $result = mysqli_stmt_get_result($dataStmt);
    $data = mysqli_fetch_all($result, MYSQLI_ASSOC);
    mysqli_stmt_close($dataStmt);
} else {
    $data = array();
}

// ambil semua kategori untuk dropdown filter
$kategoris = query("SELECT id_kategori, nama_kategori FROM kategori_ruangan ORDER BY nama_kategori ASC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Panel</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="bg-light">
    <nav class="navbar navbar-custom mb-4">
        <div class="container-fluid">
            <span class="navbar-brand mb-0 h1"><i class="bi bi-gear-fill"></i> Admin Dashboard</span>
            <div class="d-flex">
                <a href="index.php" class="btn btn-link btn-sm me-2">Kembali ke Beranda</a>
                <a href="kategori.php" class="btn btn-outline-info btn-sm me-2"><i class="bi bi-list-check"></i> Kelola Kategori</a>
                <form method="post" class="d-flex">
                    <button type="submit" name="logout" class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-right"></i> Logout</button>
                </form>
            </div>
        </div>
    </nav>
    <div class="container mb-5">
        <?php if($flash): ?>
            <div class="alert alert-success text-center"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>
        <div class="card p-4 shadow">
            <h3 class="mb-4">Manajemen Pengaduan</h3>
            <!-- filter dan export -->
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
                    <select name="kategori" class="form-select">
                        <option value="">Semua Kategori</option>
                        <?php foreach($kategoris as $kat): ?>
                            <option value="<?= $kat['id_kategori'] ?>" <?= $categoryFilter==$kat['id_kategori']?'selected':'' ?>><?= htmlspecialchars($kat['nama_kategori']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-auto">
                    <input type="text" name="search" class="form-control" placeholder="Cari NIS atau lokasi" value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel-fill"></i> Filter</button>
                </div>
                <div class="col-auto">
                    <a href="admin.php?export_csv=1&status=<?= urlencode($statusFilter) ?>&kategori=<?= urlencode($categoryFilter) ?>&search=<?= urlencode($search) ?>" class="btn btn-success"><i class="bi bi-file-earmark-spreadsheet-fill"></i> Export CSV</a>
                </div>
            </form>
            <?php
            // helper untuk membangun link sort (tetap menyertakan filter/search)
            $currentParams = $_GET;
            function sort_link($col, $label) {
                $cp = $_GET;
                $currSort = $_GET['sort'] ?? 'tanggal_lapor';
                $currDir = strtolower($_GET['dir'] ?? 'desc');
                $nextDir = 'asc';
                if($currSort === $col && $currDir === 'asc') $nextDir = 'desc';
                $cp['sort'] = $col;
                $cp['dir'] = $nextDir;
                $cp['page'] = 1;
                $qs = http_build_query($cp);
                return '<a href="?'.$qs.'">'.$label.'</a>';
            }
            ?>
            <table class="table table-bordered table-custom">
                <thead class="table-dark">
                    <tr>
                        <th><?= sort_link('nis','NIS') ?></th>
                        <th>Kategori</th>
                        <th><?= sort_link('lokasi','Lokasi') ?></th>
                        <th>Keterangan</th>
                        <th><?= sort_link('status','Status') ?></th>
                        <th>Feedback</th>
                        <th><?= sort_link('tanggal_lapor','Tanggal') ?></th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($data) === 0): ?>
                        <tr><td colspan="7" class="text-center text-muted">Tidak ada laporan untuk ditampilkan.</td></tr>
                    <?php else: ?>
                        <?php foreach($data as $d) : ?>
                        <tr data-id="<?= $d['id_pelaporan'] ?>">
                            <td><?= htmlspecialchars($d['nis']) ?></td>
                            <td><small><?= htmlspecialchars($d['nama_kategori'] ?? 'N/A') ?></small></td>
                            <td><?= htmlspecialchars($d['lokasi']) ?></td>
                            <td><?= htmlspecialchars($d['keterangan']) ?></td>
                            <td><?= htmlspecialchars($d['status']) ?></td>
                            <td><?= htmlspecialchars($d['feedback']) ?></td>
                            <td><?= htmlspecialchars($d['tanggal_lapor']) ?></td>
                            <td class="text-center">
                                <button type="button" class="btn btn-sm btn-primary me-1" data-bs-toggle="modal" data-bs-target="#editModal"
                                    data-id="<?= $d['id_pelaporan'] ?>"
                                    data-status="<?= htmlspecialchars($d['status'], ENT_QUOTES) ?>"
                                    data-feedback="<?= htmlspecialchars($d['feedback'], ENT_QUOTES) ?>"
                                ><i class="bi bi-pencil-square"></i> Edit</button>
                                <form method="post" class="d-inline" action="delete_report.php" onsubmit="return confirm('Yakin ingin menghapus laporan ini?');">
                                    <input type="hidden" name="id_pelaporan" value="<?= $d['id_pelaporan'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm"><i class="bi bi-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
                        <?php if($total > $perPage): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination">
                                <?php
                                $params = $_GET;
                                for($p=1;$p<=$totalPages;$p++):
                                    $params['page'] = $p;
                                    $qs = http_build_query($params);
                                ?>
                                <li class="page-item <?= $p==$page? 'active':'' ?>"><a class="page-link" href="?<?= $qs ?>"><?= $p ?></a></li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                        <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Edit modal -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" id="editForm">
                <div class="modal-header">
                    <h5 class="modal-title" id="editModalLabel">Ubah Status & Feedback</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id_pelaporan" id="modal_id">
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" id="modal_status" class="form-select">
                            <option value="Menunggu">Menunggu</option>
                            <option value="Proses">Proses</option>
                            <option value="Selesai">Selesai</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Feedback</label>
                        <textarea name="feedback" id="modal_feedback" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>