<?php
include 'config/auth.php';
require_admin();
include 'config/koneksi.php';

$data = mysqli_query($conn, "
SELECT r.*, a.nama_aset, a.kategori
FROM riwayat_aset r
LEFT JOIN aset a ON r.id_aset = a.id_aset
ORDER BY r.tanggal DESC
");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Riwayat Aset</title>

    <style>
        body{
            font-family:Arial;
            background:#f1f5f9;
            padding:20px;
        }

        .container{
            max-width:900px;
            margin:auto;
        }

        .card{
            background:white;
            padding:20px;
            border-radius:12px;
            box-shadow:0 2px 10px rgba(0,0,0,0.08);
        }

        h2{
            margin-bottom:15px;
        }

        table{
            width:100%;
            border-collapse:collapse;
        }

        th{
            background:#0f172a;
            color:white;
            padding:10px;
            text-align:left;
        }

        td{
            padding:10px;
            border-bottom:1px solid #eee;
        }

        .badge{
            padding:5px 10px;
            border-radius:999px;
            font-size:12px;
            color:white;
        }

        .edit{background:#3b82f6;}
        .tambah{background:#22c55e;}
        .hapus{background:#ef4444;}

        .top{
            display:flex;
            justify-content:space-between;
            align-items:center;
            margin-bottom:15px;
        }

        a.btn{
            background:#0f172a;
            color:white;
            padding:8px 12px;
            border-radius:8px;
            text-decoration:none;
            font-size:13px;
        }
    </style>
</head>

<body>

<div class="container">

    <div class="top">
        <h2>Riwayat Aset</h2>
        <a href="data-aset.php" class="btn">← Kembali</a>
    </div>

    <div class="card">

        <table>
            <tr>
                <th>No</th>
                <th>Nama Aset</th>
                <th>Kategori</th>
                <th>Aksi</th>
                <th>User</th>
                <th>Keterangan</th>
                <th>Tanggal</th>
            </tr>

            <?php
            $no = 1;

            while($row = mysqli_fetch_assoc($data)){

                // warna badge aksi
                $aksi = strtolower($row['aksi']);

                if($aksi == 'edit'){
                    $badge = "edit";
                } else if($aksi == 'tambah'){
                    $badge = "tambah";
                } else {
                    $badge = "hapus";
                }
            ?>

            <tr>
                <td><?= $no++; ?></td>
                <td><?= $row['nama_aset']; ?></td>
                <td><?= $row['kategori']; ?></td>

                <td>
                    <span class="badge <?= $badge; ?>">
                        <?= $row['aksi']; ?>
                    </span>
                </td>

                <td><strong><?= $row['user'] ?? '-'; ?></strong></td>
                <td><?= $row['keterangan']; ?></td>
                <td><?= $row['tanggal']; ?></td>
            </tr>

            <?php } ?>

        </table>

    </div>

</div>

</body>
</html>