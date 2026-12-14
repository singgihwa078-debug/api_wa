<?php

require_once "config/database.php";

// ========================================
// AMBIL DATA GABUNGAN USER + LOG WHATSAPP
// ========================================

$sql = "SELECT
            u.nama,
            u.no_hp,
            l.pesan,
            l.status,
            l.created_at
        FROM users u
        LEFT JOIN log_whatsapp l ON u.id = l.user_id
        ORDER BY l.created_at DESC";

$result = $conn->query($sql);

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Notifikasi WhatsApp</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .container {
            max-width: 1000px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            font-size: 13px;
        }
        th, td {
            padding: 10px 12px;
            border-bottom: 1px solid #e2e8f0;
            text-align: left;
        }
        th {
            background: #f1f5f9;
            color: #334155;
        }
        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-success {
            background: #dcfce7;
            color: #15803d;
        }
        .badge-failed {
            background: #fee2e2;
            color: #b91c1c;
        }
        .badge-pending {
            background: #fef9c3;
            color: #92400e;
        }
        .pesan-cell {
            max-width: 220px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .back-link {
            display: inline-block;
            margin-top: 20px;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="card">

        <h1>Laporan Notifikasi WhatsApp</h1>
        <p class="subtitle">Status pengiriman WhatsApp untuk setiap registrasi</p>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Nomor WhatsApp</th>
                    <th>Tanggal</th>
                    <th>Pesan</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php $no = 1; ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($row["nama"]) ?></td>
                            <td><?= htmlspecialchars($row["no_hp"]) ?></td>
                            <td><?= $row["created_at"] ? htmlspecialchars($row["created_at"]) : "-" ?></td>
                            <td class="pesan-cell" title="<?= htmlspecialchars($row["pesan"] ?? '') ?>">
                                <?= htmlspecialchars(mb_substr($row["pesan"] ?? '-', 0, 40)) ?>...
                            </td>
                            <td>
                                <?php
                                    $status = $row["status"] ?? "pending";
                                    $label = [
                                        "success" => "Terkirim",
                                        "failed"  => "Gagal",
                                        "pending" => "Pending",
                                    ][$status] ?? "Pending";
                                ?>
                                <span class="badge badge-<?= $status ?>"><?= $label ?></span>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="6" style="text-align:center; color:#94a3b8;">
                            Belum ada data registrasi.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <a href="dashboard.php" class="back-link">&larr; Kembali ke Dashboard</a>

    </div>
</div>

</body>
</html>