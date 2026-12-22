<?php
// =====================================================
// logout.php  (root proyek)
// Menghapus session lalu kembali ke halaman login.
// =====================================================
require_once __DIR__ . '/includes/auth.php';

logout_user();

// Session lama sudah dihapus; mulai session baru hanya untuk pesan flash
session_start();
set_flash('success', 'Anda berhasil logout.');

redirect('login.php');