<?php
require_once '../config/database.php';

try {
    // 1. Create activity_logs table
    $sql_logs = "CREATE TABLE IF NOT EXISTS activity_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        action VARCHAR(50) NOT NULL,
        details TEXT,
        ip_address VARCHAR(45),
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    )";
    $pdo->exec($sql_logs);
    echo "Tabel activity_logs berhasil dibuat.<br>";

    // 2. Add 'is_active' to users if not exists
    $full_columns = $pdo->query("SHOW COLUMNS FROM users");
    $columns = $full_columns->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('is_active', $columns)) {
        $pdo->exec("ALTER TABLE users ADD COLUMN is_active TINYINT(1) DEFAULT 1");
        echo "Kolom is_active berhasil ditambahkan ke users.<br>";
    }

    // 3. Update reports status enum to include 'Ditolak' and 'Draft' (if supporting draft)
    // Note: Changing ENUM in MySQL can be tricky. We will attempt to modify it.
    // Current: 'Menunggu', 'Diverifikasi', 'Ditindaklanjuti', 'Selesai'
    // New: 'Draft', 'Menunggu', 'Diverifikasi', 'Ditindaklanjuti', 'Selesai', 'Ditolak'
    
    $pdo->exec("ALTER TABLE reports MODIFY COLUMN status ENUM('Draft', 'Menunggu', 'Diverifikasi', 'Ditindaklanjuti', 'Selesai', 'Ditolak') DEFAULT 'Menunggu'");
    echo "Enum status pada tabel reports berhasil diperbarui.<br>";

    echo "Update database selesai.";

} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
