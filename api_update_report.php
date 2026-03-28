<?php
session_start();
require 'includes/config.php';

// Set JSON header PERTAMA sebelum apapun
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// Hanya terima POST request
if($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success'=>false,'errors'=>['Method not allowed']], JSON_UNESCAPED_UNICODE);
    exit;
}

// Cek admin session
if(!isset($_SESSION['admin'])) {
    http_response_code(403);
    echo json_encode(['success'=>false,'errors'=>['Not authorized']], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Validasi input
    $errors = [];
    $id = isset($_POST['id_pelaporan']) ? intval($_POST['id_pelaporan']) : 0;
    $allowed = ['Menunggu','Proses','Selesai'];
    $status = $_POST['status'] ?? '';
    $feedback = trim($_POST['feedback'] ?? '');
    
    if($id <= 0) $errors[] = 'ID tidak valid.';
    if(!in_array($status, $allowed)) $errors[] = 'Status tidak valid.';
    if(strlen($feedback) > 255) $errors[] = 'Feedback terlalu panjang (max 255 karakter).';

    if(!empty($errors)) {
        http_response_code(400);
        echo json_encode(['success'=>false,'errors'=>$errors], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Update database
    $result = updateAdmin(['id_pelaporan'=>$id,'status'=>$status,'feedback'=>$feedback]);
    
    if($result > 0) {
        echo json_encode([
            'success'=>true,
            'id'=>$id,
            'status'=>htmlspecialchars($status),
            'feedback'=>htmlspecialchars($feedback),
            'message'=>'Perubahan tersimpan.'
        ], JSON_UNESCAPED_UNICODE);
    } else {
        http_response_code(400);
        echo json_encode([
            'success'=>false,
            'errors'=>['Laporan dengan ID tersebut tidak ditemukan.']
        ], JSON_UNESCAPED_UNICODE);
    }
    
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success'=>false,
        'errors'=>['Server error: ' . $e->getMessage()]
    ], JSON_UNESCAPED_UNICODE);
}
exit;
?>
