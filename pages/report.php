<?php
session_start();
require_once '../config/database.php';
requireAuth();

$success = '';
$error = '';
$is_emergency_mode = isset($_GET['emergency']) && $_GET['emergency'] == '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $report_type = $_POST['report_type'];
    $title = $_POST['title'] ?? 'Laporan HSE';
    $location = $_POST['location'];
    $division_id = $_POST['division_id'];
    $incident_date = $_POST['incident_date'] ?? date('Y-m-d');
    $incident_time = $_POST['incident_time'] ?? null;
    $description = $_POST['description'];
    $risk_level = $_POST['risk_level'];
    $is_emergency = isset($_POST['is_emergency']) ? 1 : 0;
    $user_id = $_SESSION['user_id'];
    
    // File Upload Handling
    $photo_path = null;
    if (isset($_FILES['evidence']) && $_FILES['evidence']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../assets/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $fileExt = strtolower(pathinfo($_FILES['evidence']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];
        
        if (in_array($fileExt, $allowed)) {
            $fileName = uniqid('hse_') . '.' . $fileExt;
            $destPath = $uploadDir . $fileName;
            if (move_uploaded_file($_FILES['evidence']['tmp_name'], $destPath)) {
                $photo_path = $destPath;
            }
        } else {
            $error = "Format file tidak didukung. Gunakan JPG, PNG, atau PDF.";
        }
    }

    if (!$error) {
        try {
            // Determine initial status
            $status = $is_emergency ? 'Darurat' : 'Diajukan';
            
            $stmt = $pdo->prepare("INSERT INTO reports (user_id, division_id, report_type, title, location, incident_date, incident_time, description, risk_level, is_emergency, photo_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            if ($stmt->execute([$user_id, $division_id, $report_type, $title, $location, $incident_date, $incident_time, $description, $risk_level, $is_emergency, $photo_path, $status])) {
                $new_report_id = $pdo->lastInsertId();
                
                // Log the action
                $action = $is_emergency ? 'Emergency Flagged' : 'Submitted';
                $stmt_log = $pdo->prepare("INSERT INTO report_logs (report_id, user_id, action, note) VALUES (?, ?, ?, ?)");
                $stmt_log->execute([$new_report_id, $user_id, $action, "Laporan dibuat: $title"]);
                
                logActivity('submit_report', "Submitted report type $report_type at $location" . ($is_emergency ? " [EMERGENCY]" : ""));
                
                // --- EMAIL NOTIFICATION ---
                $admin_email = "hse.admin@ppks.id";
                $priority = $is_emergency ? "[DARURAT] " : "";
                $subject = $priority . "[HSE Notification] Laporan Baru: $report_type";
                $message = "Laporan HSE baru telah masuk.\n\n";
                $message .= "ID Laporan: #$new_report_id\n";
                $message .= "Jenis: $report_type\n";
                $message .= "Judul: $title\n";
                $message .= "Lokasi: $location\n";
                $message .= "Tingkat Risiko: $risk_level\n";
                $message .= "Status: $status\n\n";
                if ($is_emergency) {
                    $message .= "⚠️ LAPORAN DARURAT - MEMERLUKAN RESPON SEGERA!\n\n";
                }
                $message .= "Silakan login ke sistem untuk verifikasi dan penanganan.";
                
                // Log email to database
                $stmt_email = $pdo->prepare("INSERT INTO email_notifications (report_id, recipient_email, subject, body, status, sent_at) VALUES (?, ?, ?, ?, 'Sent', NOW())");
                $stmt_email->execute([$new_report_id, $admin_email, $subject, $message]);
                
                // Also log to file for demo
                $log_entry = "[" . date('Y-m-d H:i:s') . "] To: $admin_email | Subject: $subject\n";
                file_put_contents('../email_log.txt', $log_entry, FILE_APPEND);
                
                // Redirect based on emergency status
                $msg = $is_emergency ? 'emergency_success' : 'success';
                header("Location: dashboard.php?msg=$msg");
                exit;
            }
        } catch (Exception $e) {
            $error = "Gagal menyimpan laporan: " . $e->getMessage();
        }
    }
}

// Get Divisions for Dropdown
$stmt_div = $pdo->query("SELECT * FROM divisions");
$divisions = $stmt_div->fetchAll();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $is_emergency_mode ? '🚨 Laporan Darurat' : 'Buat Laporan' ?> - HSE Monitor PPKS</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .emergency-banner {
            background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%);
            color: white;
            padding: 1rem 1.5rem;
            border-radius: var(--radius-lg);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            animation: pulse-emergency 2s infinite;
        }
        @keyframes pulse-emergency {
            0%, 100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4); }
            50% { box-shadow: 0 0 0 15px rgba(220, 38, 38, 0); }
        }
        .emergency-banner i {
            font-size: 2rem;
            animation: shake 0.5s infinite;
        }
        @keyframes shake {
            0%, 100% { transform: rotate(0deg); }
            25% { transform: rotate(-10deg); }
            75% { transform: rotate(10deg); }
        }
        .emergency-toggle {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 1rem;
            background: #FEF2F2;
            border: 2px solid #FECACA;
            border-radius: var(--radius-md);
            margin-bottom: 1.5rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .emergency-toggle:has(input:checked) {
            background: #DC2626;
            border-color: #DC2626;
            color: white;
        }
        .emergency-toggle input[type="checkbox"] {
            width: 1.25rem;
            height: 1.25rem;
            accent-color: #DC2626;
        }
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        @media (max-width: 768px) {
            .form-row { grid-template-columns: 1fr; }
        }
        .quick-report-btn {
            position: fixed;
            bottom: 2rem;
            right: 2rem;
            padding: 1rem 1.5rem;
            background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 4px 15px rgba(220, 38, 38, 0.4);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            z-index: 1000;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .quick-report-btn:hover {
            transform: scale(1.05);
            box-shadow: 0 6px 20px rgba(220, 38, 38, 0.5);
        }
    </style>
</head>
<body>
    <div class="app-shell">
        <?php include '../includes/sidebar.php'; ?>
        
        <main class="main-content">
            <header style="margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h1 style="font-size: 1.875rem; color: var(--text-color);">
                        <?php if ($is_emergency_mode): ?>
                            <span style="color: #DC2626;"><i class="fas fa-exclamation-triangle"></i> Laporan Darurat HSE</span>
                        <?php else: ?>
                            Buat Laporan HSE
                        <?php endif; ?>
                    </h1>
                    <p style="color: var(--text-muted);">
                        <?= $is_emergency_mode 
                            ? 'Gunakan form ini untuk melaporkan keadaan darurat yang memerlukan respon segera.'
                            : 'Laporkan kejadian atau potensi bahaya di lingkungan kerja.' ?>
                    </p>
                </div>
                <?php include '../includes/topbar.php'; ?>
            </header>

            <div class="container" style="padding: 0; max-width: 100%; width: 100%; margin: 0;">
                <?php if ($is_emergency_mode): ?>
                    <?php 
                    $emergency_phone = '62895414553396';
                    $emergency_whatsapp = '62895414553396';
                    $user_division = $_SESSION['division_name'] ?? 'Unit Kerja';
                    $whatsapp_message = urlencode("DARURAT HSE \n\nTelah terjadi kejadian darurat di unit $user_division.\n\nPelapor: " . ($_SESSION['full_name'] ?? 'User') . "\nWaktu: " . date('d/m/Y H:i') . "\n\nMohon segera ditindaklanjuti.");
                    ?>
                    <div class="emergency-banner">
                        <i class="fas fa-bell"></i>
                        <div style="flex: 1;">
                            <strong>MODE DARURAT AKTIF</strong>
                            <p style="margin: 0; font-size: 0.875rem; opacity: 0.9;">Laporan ini akan langsung dikirim ke Admin HSE dengan prioritas tinggi dan status DARURAT.</p>
                        </div>
                    </div>
                    
                    <!-- Quick Emergency Contact -->
                    <div style="background: white; border: 2px solid #DC2626; border-radius: var(--radius-lg); padding: 1rem; margin-bottom: 1.5rem;">
                        <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 0.75rem;">
                            <i class="fas fa-phone-volume" style="color: #DC2626; font-size: 1.25rem;"></i>
                            <span style="font-weight: 600; color: #DC2626;">Butuh bantuan segera? Hubungi langsung Admin HSE:</span>
                        </div>
                        <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                            <a href="tel:<?= $emergency_phone ?>" 
                               onclick="logEmergencyAction('phone_call_report')"
                               class="btn" style="background: #DC2626; color: white; flex: 1; justify-content: center;">
                                <i class="fas fa-phone-alt"></i> Telepon Darurat (<?= $emergency_phone ?>)
                            </a>
                            <a id="whatsappBtn" href="https://wa.me/<?= $emergency_whatsapp ?>?text=<?= $whatsapp_message ?>" 
                               target="_blank"
                               onclick="logEmergencyAction('whatsapp_report')"
                               class="btn" style="background: #25D366; color: white; flex: 1; justify-content: center;">
                                <i class="fab fa-whatsapp"></i> WhatsApp Admin HSE
                            </a>
                        </div>
                    </div>
                    
                    <script>
                    function logEmergencyAction(type) {
                        fetch('../actions/log_emergency.php', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                            body: 'action_type=' + type
                        }).catch(err => console.log('Log error:', err));
                    }
                    </script>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div style="background: #D1FAE5; color: #065F46; padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-check-circle"></i> <?= $success ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div style="background: #FEE2E2; color: #B91C1C; padding: 1rem; border-radius: var(--radius-md); margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.5rem;">
                        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <form method="POST" enctype="multipart/form-data">
                        
                        <?php if (!$is_emergency_mode): ?>
                        <!-- Emergency Toggle (only if not already in emergency mode) -->
                        <label class="emergency-toggle">
                            <input type="checkbox" name="is_emergency" id="emergency-check" value="1">
                            <i class="fas fa-exclamation-triangle"></i>
                            <div>
                                <strong>Tandai sebagai Laporan Darurat</strong>
                                <p style="margin: 0; font-size: 0.875rem; opacity: 0.8;">Centang jika kejadian memerlukan penanganan segera</p>
                            </div>
                        </label>
                        <?php else: ?>
                            <input type="hidden" name="is_emergency" value="1">
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="form-label">Judul Laporan <span style="color: red;">*</span></label>
                            <input type="text" name="title" id="reportTitle" class="form-control" placeholder="Contoh: Tumpahan bahan kimia di Lab A" required>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Jenis Pelaporan <span style="color: red;">*</span></label>
                            <select name="report_type" class="form-control" required>
                                <option value="">Pilih Kategori...</option>
                                <option value="Kecelakaan Kerja">Kecelakaan Kerja</option>
                                <option value="Penyakit Akibat Kerja">Penyakit Akibat Kerja</option>
                                <option value="Kondisi Tidak Aman">Kondisi Tidak Aman (Unsafe Condition)</option>
                                <option value="Tindakan Tidak Aman">Tindakan Tidak Aman (Unsafe Action)</option>
                                <option value="Potensi Bahaya">Potensi Bahaya (Near Miss / Hazard)</option>
                            </select>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Bagian / Unit Kerja <span style="color: red;">*</span></label>
                                <select name="division_id" id="reportDivision" class="form-control" required>
                                    <option value="">Pilih Bagian...</option>
                                    <?php foreach ($divisions as $div): ?>
                                        <option value="<?= $div['id'] ?>"><?= htmlspecialchars($div['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Lokasi Detail <span style="color: red;">*</span></label>
                                <input type="text" name="location" class="form-control" placeholder="Contoh: Gedung A, Lantai 2" required>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Tanggal Kejadian <span style="color: red;">*</span></label>
                                <input type="date" name="incident_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Waktu Kejadian</label>
                                <input type="time" name="incident_time" class="form-control">
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Tingkat Risiko <span style="color: red;">*</span></label>
                             <div style="display: flex; gap: 1rem; flex-wrap: wrap;">
                                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; padding: 0.75rem 1rem; border: 2px solid #E2E8F0; border-radius: var(--radius-md); transition: all 0.2s;">
                                    <input type="radio" name="risk_level" value="Rendah" required> 
                                    <span class="badge badge-risk-low" style="font-size: 0.9rem;">Rendah</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; padding: 0.75rem 1rem; border: 2px solid #E2E8F0; border-radius: var(--radius-md); transition: all 0.2s;">
                                    <input type="radio" name="risk_level" value="Sedang"> 
                                    <span class="badge badge-risk-medium" style="font-size: 0.9rem;">Sedang</span>
                                </label>
                                <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; padding: 0.75rem 1rem; border: 2px solid #E2E8F0; border-radius: var(--radius-md); transition: all 0.2s;">
                                    <input type="radio" name="risk_level" value="Tinggi" <?= $is_emergency_mode ? 'checked' : '' ?>> 
                                    <span class="badge badge-risk-high" style="font-size: 0.9rem;">Tinggi</span>
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Deskripsi Kejadian <span style="color: red;">*</span></label>
                            <textarea name="description" id="reportDesc" class="form-control" rows="5" placeholder="Jelaskan kronologi kejadian atau kondisi bahaya secara detail..." required></textarea>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Dokumentasi (Foto) <span style="color: #999; font-weight: normal;">(Opsional)</span></label>
                            <div style="border: 2px dashed #CBD5E1; padding: 2rem; text-align: center; border-radius: var(--radius-md); background: rgba(255,255,255,0.5);">
                                <input type="file" name="evidence" id="file-upload" accept="image/*,.pdf" style="display: none;" onchange="document.getElementById('file-name').innerText = this.files[0].name">
                                <label for="file-upload" class="btn btn-outline" style="cursor: pointer;">
                                    <i class="fas fa-cloud-upload-alt"></i> Pilih File
                                </label>
                                <p id="file-name" style="margin-top: 0.5rem; font-size: 0.875rem; color: var(--text-muted);">Drag & drop atau klik untuk upload</p>
                            </div>
                        </div>

                        <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                            <a href="dashboard.php" class="btn btn-outline">
                                <i class="fas fa-times"></i> Batal
                            </a>
                            <?php if ($is_emergency_mode): ?>
                                <button type="submit" class="btn" style="background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%); color: white; padding-left: 2rem; padding-right: 2rem;">
                                    <i class="fas fa-exclamation-triangle"></i> Kirim Laporan Darurat
                                </button>
                            <?php else: ?>
                                <button type="submit" class="btn btn-primary" style="padding-left: 2rem; padding-right: 2rem;">
                                    <i class="fas fa-paper-plane"></i> Kirim Laporan
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <?php if (!$is_emergency_mode): ?>
    <!-- Floating Emergency Button -->
    <a href="report.php?emergency=1" class="quick-report-btn">
        <i class="fas fa-exclamation-triangle"></i> Laporan Darurat
    </a>
    <?php endif; ?>

    <script>
        // Visual feedback when emergency is checked
        document.getElementById('emergency-check')?.addEventListener('change', function() {
            if (this.checked) {
                document.querySelector('input[name="risk_level"][value="Tinggi"]').checked = true;
            }
        });

        // Dynamic WhatsApp Message
        const whatsappBtn = document.getElementById('whatsappBtn');
        const reportTitle = document.getElementById('reportTitle');
        const reportDesc = document.getElementById('reportDesc');
        const reportDivision = document.getElementById('reportDivision');
        const reporterName = '<?= $_SESSION['full_name'] ?>';
        const baseDivision = '<?= $_SESSION['division_name'] ?>';

        function updateWhatsAppLink() {
            if (!whatsappBtn) return;
            
            const title = reportTitle.value || '(Tanpa Judul)';
            const desc = reportDesc.value || '(Tanpa Deskripsi)';
            const division = reportDivision.options[reportDivision.selectedIndex]?.text || baseDivision;
            const time = new Date().toLocaleString('id-ID', { day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit' }).replace(/\./g, ':');
            
            const message = `DARURAT HSE\n\nJudul: ${title}\nLokasi/Unit: ${division}\nPelapor: ${reporterName}\nWaktu: ${time}\n\nKeterangan: ${desc}\n\nMohon segera ditindaklanjuti.`;
            
            whatsappBtn.href = `https://wa.me/62895414553396?text=${encodeURIComponent(message)}`;
        }

        [reportTitle, reportDesc, reportDivision].forEach(el => {
            if (el) el.addEventListener('input', updateWhatsAppLink);
        });
    </script>
</body>
</html>
