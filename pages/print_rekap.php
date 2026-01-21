<?php
session_start();
require_once '../config/database.php';
requireRole(['admin_hse', 'manajemen', 'kepala_bagian']);

// Get Filters
$start_date = $_GET['start_date'] ?? null;
$end_date = $_GET['end_date'] ?? null;
$type = $_GET['type'] ?? null;
$status = $_GET['status'] ?? null;
$risk = $_GET['risk'] ?? null;

// Build Query
$sql = "SELECT r.*, u.full_name, d.name as division_name 
        FROM reports r 
        LEFT JOIN users u ON r.user_id = u.id 
        LEFT JOIN divisions d ON r.division_id = d.id 
        WHERE 1=1";
$params = [];

if ($start_date) {
    $sql .= " AND DATE(r.created_at) >= ?";
    $params[] = $start_date;
}
if ($end_date) {
    $sql .= " AND DATE(r.created_at) <= ?";
    $params[] = $end_date;
}
if ($type) {
    $sql .= " AND r.report_type = ?";
    $params[] = $type;
}
if ($status) {
    $sql .= " AND r.status = ?";
    $params[] = $status;
}
if ($risk) {
    $sql .= " AND r.risk_level = ?";
    $params[] = $risk;
}
$sql .= " ORDER BY r.created_at ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

// Log Activity
logActivity('print_rekap', "Mencetak rekap laporan. Periode: " . ($start_date ?? 'All') . " - " . ($end_date ?? 'All'));
// Helper for Indonesian Date
function formatDateIndo($dateString) {
    $days = [
        'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];
    $months = [
        'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret',
        'April' => 'April', 'May' => 'Mei', 'June' => 'Juni',
        'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September',
        'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'
    ];
    
    $timestamp = strtotime($dateString);
    $dayName = $days[date('l', $timestamp)];
    $day = date('d', $timestamp);
    $monthName = $months[date('F', $timestamp)];
    $year = date('Y', $timestamp);
    
    return "$dayName, $day $monthName $year";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Rekapitulasi HSE - PPKS</title>
    <!-- ... (styles remain same) ... -->
    <style>
        /* ... existing styles ... */
        @page {
            size: A4 landscape;
            margin: 0; 
        }
        body {
            font-family: 'Times New Roman', Times, serif;
            color: #000;
            background: #525659;
            margin: 0;
            padding: 0;
            line-height: 1.3;
            font-size: 9pt;
        }
        .container {
            width: 297mm;
            min-height: 210mm;
            margin: 20px auto;
            background: #fff;
            padding: 10mm 15mm;
            box-sizing: border-box;
            box-shadow: 0 0 10px rgba(0,0,0,0.5);
        }
        .header {
            border-bottom: 2px solid #000;
            padding-bottom: 5px;
            margin-bottom: 10px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 30px;
        }
        .header h1 {
            margin: 0;
            font-size: 13.5pt; /* Reduced to fit on one line */
            text-transform: uppercase;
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
            margin-bottom: 10px;
            text-transform: uppercase;
            text-decoration: underline;
            font-weight: bold;
            font-size: 14pt;
        }
        .filter-info {
            margin-bottom: 10px;
            font-size: 9pt;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 7.5pt;
        }
        th, td {
            border: 1px solid #000;
            padding: 3px 5px;
            vertical-align: top;
        }
        th {
            background-color: #f0f0f0;
            font-weight: bold;
            text-align: center;
        }
        .status-badge {
            font-weight: bold;
        }
        .footer {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            page-break-inside: avoid;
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
        .no-print {
            padding: 15px;
            background: #333;
            color: white;
            text-align: center;
            margin-bottom: 0px;
        }
        .btn {
            background: #2E7D32;
            color: white;
            padding: 6px 12px;
            text-decoration: none;
            border-radius: 4px;
            border: none;
            cursor: pointer;
            font-family: sans-serif;
            font-size: 14px;
            font-weight: bold;
        }
        @media print {
            body { background: white; }
            .no-print { display: none; }
            .container { width: 100%; margin: 0; box-shadow: none; }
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
                <h2>Rekapitulasi Laporan HSE</h2>
                <p>Jl. Brigjend Katamso No.51, Kp. Baru, Kec. Medan Maimun, Kota Medan, Sumatera Utara 20158</p>
            </div>
            <img src="../assets/img/logo_ppks.png" alt="Logo PPKS" style="height: 60px; width: auto;">
        </div>

        <div class="document-title">
            Laporan Rekapitulasi Data HSE
        </div>

        <div class="filter-info">
            <strong>Periode Cetak:</strong> <?= $start_date ? date('d/m/Y', strtotime($start_date)) : 'Awal' ?> s/d <?= $end_date ? date('d/m/Y', strtotime($end_date)) : 'Sekarang' ?>
        </div>

        <table>
            <thead>
                <tr>
                    <th style="width: 5%;">No</th>
                    <th style="width: 15%;">Tanggal</th> <!-- Slightly increased width for longer date -->
                    <th style="width: 15%;">Pelapor / Unit</th>
                    <th style="width: 15%;">Jenis Laporan</th>
                    <th style="width: 25%;">Deskripsi Singkat / Lokasi</th>
                    <th style="width: 10%;">Risiko</th>
                    <th style="width: 10%;">Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($reports) > 0): ?>
                    <?php foreach ($reports as $index => $row): ?>
                    <tr>
                        <td style="text-align: center;"><?= $index + 1 ?></td>
                        <td><?= formatDateIndo($row['created_at']) ?><br><small><?= date('H:i', strtotime($row['created_at'])) ?> WIB</small></td>
                        <td>
                            <strong><?= htmlspecialchars($row['full_name']) ?></strong><br>
                            <span style="font-size: 8pt;"><?= htmlspecialchars($row['division_name'] ?? '-') ?></span>
                        </td>
                        <td><?= htmlspecialchars($row['report_type']) ?></td>
                        <td>
                            <div style="font-weight: bold; margin-bottom: 2px;"><?= htmlspecialchars($row['location']) ?></div>
                            <div style="font-size: 8.5pt; color: #333;"><?= substr(htmlspecialchars($row['description']), 0, 100) . (strlen($row['description']) > 100 ? '...' : '') ?></div>
                        </td>
                        <td style="text-align: center;">
                            <?= htmlspecialchars($row['risk_level']) ?>
                        </td>
                        <td style="text-align: center;">
                            <span class="status-badge"><?= htmlspecialchars($row['status']) ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 20px;">Tidak ada data laporan yang sesuai dengan filter.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- FOOTER / SIGNATURE -->
        <div class="footer">
            <div style="font-size: 8pt; color: #555; text-align: left; max-width: 40%;">
                <i>Dicetak melalui Sistem HSE Monitor pada <?= date('d/m/Y H:i:s') ?></i>
            </div>
            
            <div class="signature-box">
                <p>Medan, <?= date('d F Y') ?><br>Diketahui Oleh (HSE),</p>
                <div class="signature-line"></div>
                <p>Admin HSE PPKS</p>
            </div>
        </div>
    </div>

</body>
</html>
