<?php
// =====================================================
// admin/logout.php
// Logout admin, lalu kembali ke halaman login admin.
// =====================================================
require_once __DIR__ . '/../includes/auth.php';

logout_user();

// Mulai session baru hanya untuk pesan flash
session_start();
set_flash('success', 'Anda berhasil logout.');

redirect('admin/login.php');