<?php
$conn = mysqli_connect("localhost", "root", "", "db_pengaduan_sarana");

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Helper function untuk bind parameter dinamis dengan benar
function bindParams(&$stmt, $types, $params) {
    if (empty($params)) return;
    
    // Extract parameters as individual variables to create proper references
    $vars = array($types);
    foreach($params as $key => $val) {
        $vars[] = &$params[$key];
    }
    
    // Use call_user_func_array to call bind_param with variable number of parameters
    call_user_func_array(array($stmt, 'bind_param'), $vars);
}

// Fungsi bantu untuk ambil data
function query($query) {
    global $conn;
    $result = mysqli_query($conn, $query);
    $rows = [];
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
    }
    return $rows;
}

// perbarui status/feedback dari admin
function updateAdmin($data) {
    global $conn;
    $id = $data['id_pelaporan'];
    $status = $data['status'];
    $feedback = $data['feedback'];

    $stmt = mysqli_prepare($conn, "UPDATE pelaporan SET status=?, feedback=? WHERE id_pelaporan=?");
    if(!$stmt) {
        throw new Exception("Prepare failed: " . mysqli_error($conn));
    }
    
    $bind_result = mysqli_stmt_bind_param($stmt, 'ssi', $status, $feedback, $id);
    if(!$bind_result) {
        throw new Exception("Bind param failed: " . mysqli_stmt_error($stmt));
    }
    
    $exec_result = mysqli_stmt_execute($stmt);
    if(!$exec_result) {
        throw new Exception("Execute failed: " . mysqli_stmt_error($stmt));
    }
    
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    
    return $affected;
}

// tambahkan laporan baru (optional, digunakan oleh dashboard)
function addReport($nis, $lokasi, $keterangan) {
    global $conn;
    $stmt = mysqli_prepare($conn, "INSERT INTO pelaporan (nis,lokasi,keterangan,status,tanggal_lapor) VALUES (?,?,?,?, NOW())");
    $defaultStatus = 'Menunggu';
    mysqli_stmt_bind_param($stmt, 'isss', $nis, $lokasi, $keterangan, $defaultStatus);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// perbarui profil siswa (kelas dan/atau password)
function updateStudentProfile($nis, $kelas, $passwordHash = null) {
    global $conn;
    if($passwordHash) {
        $stmt = mysqli_prepare($conn, "UPDATE siswa SET kelas=?, password=? WHERE nis=?");
        mysqli_stmt_bind_param($stmt, 'ssi', $kelas, $passwordHash, $nis);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE siswa SET kelas=? WHERE nis=?");
        mysqli_stmt_bind_param($stmt, 'si', $kelas, $nis);
    }
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// ambil jumlah laporan per status untuk siswa tertentu
function getReportCounts($nis) {
    global $conn;
    $stmt = mysqli_prepare($conn, "SELECT
        SUM(status='Menunggu') AS menunggu,
        SUM(status='Proses') AS proses,
        SUM(status='Selesai') AS selesai,
        COUNT(*) AS total
    FROM pelaporan WHERE nis=?");
    mysqli_stmt_bind_param($stmt, 'i', $nis);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_bind_result($stmt, $menunggu, $proses, $selesai, $total);
    mysqli_stmt_fetch($stmt);
    mysqli_stmt_close($stmt);
    return [
        'menunggu' => $menunggu,
        'proses' => $proses,
        'selesai' => $selesai,
        'total' => $total
    ];
}

// hapus laporan milik siswa selama belum selesai
function deleteReport($id, $nis) {
    global $conn;
    $stmt = mysqli_prepare($conn, "DELETE FROM pelaporan WHERE id_pelaporan=? AND nis=? AND status<>'Selesai'");
    mysqli_stmt_bind_param($stmt, 'ii', $id, $nis);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// perbarui laporan siswa sendiri jika belum selesai
function updateOwnReport($id, $nis, $lokasi, $keterangan) {
    global $conn;
    $stmt = mysqli_prepare($conn, "UPDATE pelaporan SET lokasi=?, keterangan=? WHERE id_pelaporan=? AND nis=? AND status<>'Selesai'");
    mysqli_stmt_bind_param($stmt, 'ssii', $lokasi, $keterangan, $id, $nis);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

// set rating untuk laporan yang sudah selesai (1-5)
function setReportRating($id, $nis, $rating) {
    global $conn;
    $rating = (int)$rating;
    if($rating < 1 || $rating > 5) return false;
    $stmt = mysqli_prepare($conn, "UPDATE pelaporan SET rating=? WHERE id_pelaporan=? AND nis=? AND status='Selesai'");
    mysqli_stmt_bind_param($stmt, 'iii', $rating, $id, $nis);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affected > 0;
}

// hapus rating laporan untuk rating ulang
function deleteReportRating($id, $nis) {
    global $conn;
    $stmt = mysqli_prepare($conn, "UPDATE pelaporan SET rating=NULL WHERE id_pelaporan=? AND nis=? AND status='Selesai'");
    mysqli_stmt_bind_param($stmt, 'ii', $id, $nis);
    mysqli_stmt_execute($stmt);
    $affected = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affected > 0;
}

// fungsi lain bisa ditambahkan di sini
