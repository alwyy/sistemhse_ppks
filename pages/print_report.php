<?php
session_start();
require_once '../config/database.php';
requireAuth();

if (!isset($_GET['id'])) {
    die("ID Laporan tidak ditemukan.");
}

$report_id = $_GET['id'];

// Fetch Report Details
$stmt = $pdo->prepare("SELECT r.*, u.full_name, u.email, d.name as division_name 
                      FROM reports r 
                      JOIN users u ON r.user_id = u.id 
                      LEFT JOIN divisions d ON r.division_id = d.id 
                      WHERE r.id = ?");
$stmt->execute([$report_id]);
$report = $stmt->fetch();

if (!$report) {
    die("Laporan tidak ditemukan.");
}

// Log Print Action
logActivity('print_report', "Printed report #$report_id");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Laporan #<?= $report_id ?> - HSE PPKS</title>
    <style>
        @page {
            size: A4;
            margin: 0; /* Removes browser-generated headers/footers */
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #525659; /* Dark gray background for screen view */
            margin: 0;
            padding: 0;
            line-height: 1.5;
            font-size: 11pt;
        }
        .container {
            width: 210mm; /* A4 Width */
            min-height: 297mm; /* A4 Height */
            margin: 20px auto; /* Centered on screen */
            background: #fff;
            padding: 20mm; /* Actual Print Margins */
            box-sizing: border-box; /* Include padding in width */
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
        }
        .header {
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            margin-bottom: 20px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 25px;
        }
        .header h1 {
            margin: 0;
            font-size: 13.5pt; /* Reduced to fit on one line */
            text-transform: uppercase;
            letter-spacing: 1px;
            white-space: nowrap; /* Force 1 line */
        }
        .header h2 {
            margin: 5px 0 0;
            font-size: 12pt;
            font-weight: normal;
        }
        .header p {
            margin: 2px 0 0;
            font-size: 9pt;
            font-style: italic;
        }
        .document-title {
            text-align: center;
            margin-bottom: 15px;
            text-transform: uppercase;
            text-decoration: underline;
            font-weight: bold;
            font-size: 14pt;
        }
        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .meta-table td {
            padding: 4px 0;
            vertical-align: top;
        }
        .meta-label {
            width: 160px;
            font-weight: bold;
        }
        .separator {
            width: 15px;
            text-align: center;
        }
        .description-box {
            border: 1px solid #000;
            padding: 10px;
            min-height: 100px;
            margin-bottom: 15px;
            text-align: justify;
        }
        .photo-section {
            margin-top: 10px;
            text-align: center;
        }
        .photo-section img {
            max-width: 100%;
            max-height: 250px;
            border: 1px solid #ccc;
        }
        .footer {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .signature-box {
            text-align: center;
            width: 200px;
        }
        .signature-line {
            margin-top: 80px;
            border-top: 1px solid #000;
            margin-bottom: 5px;
        }
        /* Buttons for screen only */
        .no-print {
            padding: 15px;
            background: #333;
            text-align: center;
            color: white;
            margin-bottom: 0;
        }
        .btn {
            background: #2E7D32;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-family: sans-serif;
            font-weight: bold;
        }
        @media print {
            body {
                background: white;
            }
            .no-print {
                display: none;
            }
            .container {
                width: 100%;
                margin: 0;
                box-shadow: none;
                /* Padding remains 20mm to act as margin */
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.print()" class="btn">Cetak Dokumen</button>
        <button onclick="window.close()" class="btn" style="background: #ccc; color: #000; margin-left: 10px;">Tutup</button>
    </div>

    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <img src="../assets/img/logo.png" alt="Logo" style="height: 60px; width: auto;">
            <div style="text-align: center;">
                <h1>Pusat Penelitian Kelapa Sawit (PPKS)</h1>
                <h2>Sistem Monitoring Health, Safety & Environment</h2>
                <p>Jl. Brigjend Katamso No.51, Kp. Baru, Kec. Medan Maimun, Kota Medan, Sumatera Utara 20158</p>
            </div>
            <img src="../assets/img/logo_ppks.png" alt="Logo PPKS" style="height: 60px; width: auto;">
        </div>

        <div class="document-title">
            Laporan Insiden / Temuan HSE
        </div>

        <!-- REPORT INFO -->
        <table class="meta-table">
            <tr>
                <td class="meta-label">Nomor Laporan</td>
                <td class="separator">:</td>
                <td><strong>#<?= $report['id'] ?></strong></td>
            </tr>
            <tr>
                <td class="meta-label">Tanggal Lapor</td>
                <td class="separator">:</td>
                <td><?= date('d F Y', strtotime($report['created_at'])) ?> (Pukul <?= date('H:i', strtotime($report['created_at'])) ?>)</td>
            </tr>
            <tr>
                <td class="meta-label">Jenis Pelaporan</td>
                <td class="separator">:</td>
                <td><?= htmlspecialchars($report['report_type']) ?></td>
            </tr>
            <tr>
                <td class="meta-label">Tingkat Risiko</td>
                <td class="separator">:</td>
                <td><?= htmlspecialchars($report['risk_level']) ?></td>
            </tr>
            <tr>
                <td class="meta-label">Status Saat Ini</td>
                <td class="separator">:</td>
                <td><?= htmlspecialchars($report['status']) ?></td>
            </tr>
            <tr><td colspan="3"><hr></td></tr>
            <tr>
                <td class="meta-label">Pelapor</td>
                <td class="separator">:</td>
                <td><?= htmlspecialchars($report['full_name']) ?></td>
            </tr>
            <tr>
                <td class="meta-label">Unit / Bagian</td>
                <td class="separator">:</td>
                <td><?= htmlspecialchars($report['division_name']) ?></td>
            </tr>
            <tr>
                <td class="meta-label">Lokasi Kejadian</td>
                <td class="separator">:</td>
                <td><?= htmlspecialchars($report['location']) ?></td>
            </tr>
        </table>

        <!-- DESCRIPTION -->
        <div style="margin-bottom: 5px; font-weight: bold;">Deskripsi Kejadian / Temuan:</div>
        <div class="description-box">
            <?= nl2br(htmlspecialchars($report['description'])) ?>
        </div>

        <!-- PHOTO -->
        <?php if ($report['photo_path']): ?>
            <div style="margin-bottom: 5px; font-weight: bold;">Dokumentasi Foto:</div>
            <div class="photo-section">
                <?php if (strpos($report['photo_path'], '.pdf') !== false): ?>
                    <p>[Dokumen PDF Terlampir]</p>
                <?php else: ?>
                    <img src="../<?= $report['photo_path'] ?>" alt="Bukti Foto">
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- FOOTER / SIGNATURE -->
        <div class="footer">
            <div class="signature-box">
                <p>Dilaporkan Oleh,</p>
                <div class="signature-line"></div>
                <p><?= htmlspecialchars($report['full_name']) ?></p>
            </div>
            
            <div style="text-align: center; font-size: 9pt; color: #555; align-self: flex-end; margin-bottom: 5px;">
                 <i>Dicetak: <?= date('d/m/Y H:i') ?></i>
            </div>

            <div class="signature-box">
                <p>Diketahui Oleh (HSE),</p>
                <div class="signature-line"></div>
                <p>Admin HSE PPKS</p>
            </div>
        </div>
    </div>
    
    <script>
        // Auto-print when loaded (optional, maybe better to let user click)
        // window.print();
    </script>
</body>
</html>
