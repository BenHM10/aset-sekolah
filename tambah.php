<?php
include 'config/auth.php';
require_admin();
include 'config/koneksi.php';

if(isset($_POST['submit'])){
    $kode = $_POST['kode_aset'];
    $nama = $_POST['nama_aset'];
    $merk = $_POST['merk'];
    $deskripsi = $_POST['deskripsi'];
    $kategori = $_POST['kategori'];
    $lokasi = $_POST['lokasi'];
    $tgl = $_POST['tanggal_input'];
    $harga = intval($_POST['harga']);

    // CEK APAKAH KODE ASET SUDAH ADA
    $cek_kode = mysqli_query($conn, "SELECT id_aset FROM aset WHERE kode_aset = '$kode'");
    if(mysqli_num_rows($cek_kode) > 0){
        $error = "Kode aset '$kode' sudah terdaftar! Harap gunakan kode aset yang lain.";
    } else {
        // MENGHITUNG BERAPA LAMA BARANG SUDAH TERPAKAI (DALAM TAHUN)
        $today = new DateTime();
        $tgl_obj = new DateTime($tgl);
        $masa = $today->diff($tgl_obj)->y;

        mysqli_query($conn, "
            INSERT INTO aset (kode_aset, nama_aset, merk, deskripsi, kategori, lokasi, tanggal_input, masa_pakai, harga)
            VALUES ('$kode', '$nama', '$merk', '$deskripsi', '$kategori', '$lokasi', '$tgl', '$masa', '$harga')
        ");

        // SIMPAN RIWAYAT PENAMBAHAN
        $id_baru = mysqli_insert_id($conn);
        $ket = "Aset ditambahkan: $nama ($kategori) - Kode: $kode";
        $user = $_SESSION['admin'] ?? 'unknown';
        mysqli_query($conn, "
            INSERT INTO riwayat_aset (id_aset, aksi, user, keterangan)
            VALUES ($id_baru, 'Tambah', '$user', '$ket')
        ");

        header("Location: data-aset.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Tambah Aset</title>

    <link rel="stylesheet" href="assets/style.css">

    <style>
        .content{
            flex:1;
            padding:20px;
        }

        .form-box{
            background:white;
            padding:20px;
            border-radius:16px;
            width:400px;
            box-shadow:0 2px 10px rgba(0,0,0,0.08);
        }

        input, select, textarea{
            width:100%;
            padding:10px;
            margin-bottom:10px;
            border:1px solid #ddd;
            border-radius:10px;
            font-family: inherit;
        }

        button{
            width:100%;
            padding:10px;
            background:#0f172a;
            color:white;
            border:none;
            border-radius:10px;
            cursor:pointer;
        }

        button:hover{
            background:#1e293b;
        }
    </style>
</head>

<body>

<div class="layout">

    <?php include 'sidebar.php'; ?>

    <div class="content">

        <h1>Tambah Data Aset</h1>

        <div class="form-box">

            <?php if(isset($error)): ?>
                <div style="background:#fee2e2; color:#991b1b; padding:12px; border-radius:10px; margin-bottom:15px; font-size:13px; border:1px solid #fecaca; font-weight:bold;">
                    ⚠️ <?= htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST">

                <input type="text" name="kode_aset" placeholder="Kode Aset" required>

                <input type="text" name="nama_aset" placeholder="Nama Aset" required>

                <input type="text" name="merk" placeholder="Merk Barang" required>

                <textarea name="deskripsi" placeholder="Deskripsi/Detail Barang" rows="3"></textarea>

                <select name="kategori" required>
                    <option value="">Pilih Kategori</option>
                    <option value="Elektronik">Elektronik</option>
                    <option value="Furniture">Furniture</option>
                    <option value="Kendaraan">Kendaraan</option>
                    <option value="Lainnya">Lainnya</option>
                </select>

                <input type="number" name="harga" placeholder="Harga Barang (Rp)" required min="0">

                <input type="text" name="lokasi" placeholder="Lokasi" required>

                <input type="date" name="tanggal_input" required>

                <!-- ❌ masa_pakai DIHAPUS -->

                <button type="submit" name="submit">Simpan</button>

            </form>

        </div>

    </div>

</div>

</body>
</html>