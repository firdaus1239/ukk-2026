<?php
session_start();
// hapus semua data session dan kembali ke halaman login
session_unset();
session_destroy();
header('Location: index.php');
exit;
