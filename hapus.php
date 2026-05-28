<?php
include 'config/auth.php';
require_only_admin();
include 'config/koneksi.php';

$id = intval($_GET['id']);

// ambil data dulu sebelum dihapus (biar bisa dicatat)
$data = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT * FROM aset WHERE id_aset=$id
"));

$nama = $data['nama_aset'] ?? '';
$kategori = $data['kategori'] ?? '';

// hapus data aset
mysqli_query($conn, "DELETE FROM aset WHERE id_aset=$id");

// simpan ke riwayat
if($data){
    $ket = "Aset dihapus: $nama ($kategori)";
    $user = $_SESSION['admin'] ?? 'unknown';

    mysqli_query($conn, "
        INSERT INTO riwayat_aset (id_aset, aksi, user, keterangan)
        VALUES ($id, 'Hapus', '$user', '$ket')
    ");
}

header("Location: data-aset.php");
exit;
?>