<?php
if(session_status() === PHP_SESSION_NONE){
    session_start();
}

/**
 * Pastikan user sudah login.
 * Jika belum, redirect ke login.php.
 */
function require_login(){
    if(empty($_SESSION['admin'])){
        header("Location: login.php");
        exit;
    }
}

/**
 * Pastikan user adalah admin atau kepala sekolah.
 * Guru atau user tanpa role admin/kepsek akan diredirect ke dashboard.
 */
function require_admin(){
    require_login();
    $role = $_SESSION['role'] ?? '';
    if($role !== 'admin' && $role !== 'kepsek'){
        header("Location: index.php");
        exit;
    }
}

/**
 * Pastikan user adalah admin saja (kepala sekolah dan guru dilarang).
 * Digunakan untuk tindakan destruktif seperti hapus dan edit data aset.
 */
function require_only_admin(){
    require_login();
    $role = $_SESSION['role'] ?? '';
    if($role !== 'admin'){
        header("Location: index.php");
        exit;
    }
}
