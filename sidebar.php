<?php
$_current_role = $_SESSION['role'] ?? '';
?>

<div class="sidebar">
    <div style="text-align: center; padding: 20px 0 10px 0;">
        <img src="assets/logo_sma2.jpg" alt="Logo SMA" style="width: 80px; height: auto;">
    </div>
    <h2 style="text-align: center; font-size: 1.2rem; margin-top: 0;">Aset SMA Immanuel Kalasan</h2>

    <ul>
        <li><a href="index.php">🏠 Dashboard</a></li>
        <li><a href="data-aset.php">📦 Data Aset</a></li>

        <?php if($_current_role === 'admin' || $_current_role === 'kepsek'): ?>
        <li><a href="tambah.php">➕ Tambah Aset</a></li>
        <li><a href="riwayat.php">📋 Riwayat</a></li>
        <li><a href="laporan.php">📊 Laporan</a></li>
        <?php endif; ?>

        <li><a href="logout.php">🚪 Logout</a></li>
    </ul>
</div>