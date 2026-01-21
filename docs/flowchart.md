# Flowchart Sistem HSE Monitor PPKS

Dokumentasi lengkap alur kerja Sistem Informasi Pelaporan dan Monitoring Health, Safety, and Environment (HSE) untuk Pusat Penelitian Kelapa Sawit (PPKS).

---

## 1. Alur Utama Sistem (Main System Flow)

```mermaid
flowchart TB
    subgraph START["🚀 MULAI"]
        A[User Mengakses Sistem]
    end
    
    subgraph AUTH["🔐 AUTENTIKASI"]
        B{Sudah Login?}
        C[Halaman Login]
        D{Login Valid?}
        E[Error: Username/Password Salah]
        F[Simpan Session]
    end
    
    subgraph ROLE["👤 IDENTIFIKASI ROLE"]
        G{Cek Role User}
        H[Karyawan]
        I[Admin HSE]
        J[Kepala Bagian]
        K[Manajemen]
    end
    
    subgraph DASHBOARD["📊 DASHBOARD"]
        L[Dashboard Sesuai Role]
    end
    
    A --> B
    B -->|Tidak| C
    B -->|Ya| L
    C --> D
    D -->|Tidak| E
    E --> C
    D -->|Ya| F
    F --> G
    G -->|karyawan| H
    G -->|admin_hse| I
    G -->|kepala_bagian| J
    G -->|manajemen| K
    H --> L
    I --> L
    J --> L
    K --> L
```

---

## 2. Alur Pembuatan Laporan (Report Submission Flow)

```mermaid
flowchart TB
    subgraph INPUT["📝 INPUT LAPORAN"]
        A[User Klik 'Buat Laporan']
        B{Mode Darurat?}
        C[Form Laporan Normal]
        D[Form Laporan Darurat]
    end
    
    subgraph FORM["📋 PENGISIAN FORM"]
        E[Pilih Jenis Laporan]
        F[Isi Detail Kejadian]
        G[Upload Bukti Foto]
        H[Pilih Tingkat Risiko]
        I{Data Valid?}
    end
    
    subgraph PROCESS["⚙️ PROSES"]
        J[Simpan ke Database]
        K[Log Aktivitas]
        L[Kirim Notifikasi Email ke Admin HSE]
        M{Laporan Darurat?}
        N[Status: Diajukan]
        O[Status: Darurat]
    end
    
    subgraph END_REPORT["✅ SELESAI"]
        P[Redirect ke Dashboard]
        Q[Tampilkan Pesan Sukses]
    end
    
    A --> B
    B -->|Tidak| C
    B -->|Ya| D
    C --> E
    D --> E
    E --> F
    F --> G
    G --> H
    H --> I
    I -->|Tidak| F
    I -->|Ya| J
    J --> K
    K --> L
    L --> M
    M -->|Tidak| N
    M -->|Ya| O
    N --> P
    O --> P
    P --> Q
```

---

## 3. Alur Verifikasi dan Penanganan Laporan (Report Processing Flow)

```mermaid
flowchart TB
    subgraph RECEIVE["📥 PENERIMAAN LAPORAN"]
        A[Laporan Masuk]
        B{Status?}
        C[Laporan Normal]
        D[Laporan Darurat]
    end
    
    subgraph VERIFY["✔️ VERIFIKASI - Admin HSE"]
        E[Admin Review Laporan]
        F{Laporan Valid?}
        G[Update Status: Diverifikasi]
        H[Update Status: Ditolak]
        I[Isi Catatan Penolakan]
    end
    
    subgraph ACTION["🔧 TINDAK LANJUT"]
        J[Analisis Root Cause]
        K[Tentukan Tindakan Preventif]
        L[Update Status: Dalam Penanganan]
        M[Catat Response Time]
    end
    
    subgraph RESOLVE["✅ PENYELESAIAN"]
        N[Implementasi Solusi]
        O[Update Status: Selesai]
        P[Catat Resolved Time]
        Q[Log Aktivitas Final]
    end
    
    A --> B
    B -->|Diajukan| C
    B -->|Darurat| D
    C --> E
    D --> E
    E --> F
    F -->|Ya| G
    F -->|Tidak| H
    H --> I
    G --> J
    J --> K
    K --> L
    L --> M
    M --> N
    N --> O
    O --> P
    P --> Q
```

---

## 4. Alur Berdasarkan Role User

### 4.1 Flow Karyawan

```mermaid
flowchart LR
    subgraph KARYAWAN["👷 KARYAWAN"]
        A[Login] --> B[Dashboard]
        B --> C[Buat Laporan]
        B --> D[Laporan Darurat]
        B --> E[Riwayat Laporan Sendiri]
        B --> F[Profil]
        C --> G[Submit Laporan]
        D --> G
        G --> H[Pantau Status]
        B --> I[Kontak Darurat via Telepon/WhatsApp]
    end
```

### 4.2 Flow Admin HSE

```mermaid
flowchart LR
    subgraph ADMIN_HSE["🔧 ADMIN HSE"]
        A[Login] --> B[Dashboard]
        B --> C[Alert Laporan Darurat]
        B --> D[Monitoring Semua Laporan]
        D --> E[Verifikasi Laporan]
        D --> F[Tindak Lanjut]
        D --> G[Update Status]
        B --> H[Rekap & Statistik]
        B --> I[Kelola User]
        B --> J[Kelola Divisi]
        B --> K[Audit Logs]
    end
```

### 4.3 Flow Kepala Bagian

```mermaid
flowchart LR
    subgraph KABAG["👔 KEPALA BAGIAN"]
        A[Login] --> B[Dashboard]
        B --> C[Monitoring Unit Sendiri]
        B --> D[Buat Laporan]
        B --> E[Lihat Alert Darurat]
        C --> F[Filter Berdasarkan Status]
        C --> G[Lihat Detail Laporan]
    end
```

### 4.4 Flow Manajemen

```mermaid
flowchart LR
    subgraph MANAJEMEN["🏢 MANAJEMEN"]
        A[Login] --> B[Dashboard]
        B --> C[Statistik Lengkap]
        B --> D[Monitoring Semua Unit]
        B --> E[Rekap & Analisis]
        E --> F[Chart Trend Bulanan]
        E --> G[Lokasi Risiko Tinggi]
        E --> H[Waktu Respon]
    end
```

---

## 5. Alur Status Laporan (Report Status Flow)

```mermaid
stateDiagram-v2
    [*] --> Draft: Laporan Dibuat
    Draft --> Diajukan: User Submit
    Draft --> Darurat: User Submit Emergency
    Diajukan --> Diverifikasi: Admin Approve
    Diajukan --> Ditolak: Admin Reject
    Darurat --> Dalam Penanganan: Admin Respond
    Diverifikasi --> Dalam Penanganan: Mulai Penanganan
    Dalam Penanganan --> Selesai: Masalah Terselesaikan
    Ditolak --> [*]
    Selesai --> [*]
```

---

## 6. Alur Notifikasi Email

```mermaid
flowchart TB
    subgraph TRIGGER["🔔 PEMICU NOTIFIKASI"]
        A[Laporan Baru Dibuat]
        B[Laporan Darurat]
    end
    
    subgraph PROCESS["📧 PROSES EMAIL"]
        C[Generate Email Content]
        D{Is Emergency?}
        E[Normal Priority]
        F[High Priority + URGENT Flag]
        G[Kirim ke Admin HSE]
        H[Log ke Database]
        I[Log ke File]
    end
    
    A --> C
    B --> C
    C --> D
    D -->|Tidak| E
    D -->|Ya| F
    E --> G
    F --> G
    G --> H
    H --> I
```

---

## 7. Alur Kontak Darurat

```mermaid
flowchart TB
    subgraph EMERGENCY["🚨 KEADAAN DARURAT"]
        A[User Melihat Sidebar]
        B[Panel Layanan Darurat]
        C{Pilih Metode}
        D[Klik Telepon]
        E[Klik WhatsApp]
    end
    
    subgraph ACTION["📞 AKSI"]
        F[Log Emergency Action via AJAX]
        G[Panggilan Telepon Langsung]
        H[Buka WhatsApp dengan Pesan Otomatis]
    end
    
    A --> B
    B --> C
    C -->|Telepon| D
    C -->|WhatsApp| E
    D --> F
    E --> F
    D --> G
    E --> H
```

---

## 8. Diagram Entity Relationship (Database)

```mermaid
erDiagram
    USERS ||--o{ REPORTS : creates
    USERS ||--o{ ACTIVITY_LOGS : generates
    USERS ||--o{ REPORT_LOGS : performs
    DIVISIONS ||--o{ USERS : belongs_to
    DIVISIONS ||--o{ REPORTS : occurs_in
    REPORTS ||--o{ REPORT_LOGS : has
    REPORTS ||--o{ EMAIL_NOTIFICATIONS : triggers
    
    USERS {
        int id PK
        string username
        string password
        string email
        string full_name
        string phone
        enum role
        int division_id FK
        boolean is_active
    }
    
    REPORTS {
        int id PK
        int user_id FK
        int division_id FK
        enum report_type
        string title
        string location
        date incident_date
        time incident_time
        text description
        enum risk_level
        boolean is_emergency
        string photo_path
        enum status
        datetime response_time
        datetime resolved_time
        text preventive_action
        text root_cause
    }
    
    DIVISIONS {
        int id PK
        string name
        text description
    }
    
    REPORT_LOGS {
        int id PK
        int report_id FK
        int user_id FK
        enum action
        text note
    }
    
    EMAIL_NOTIFICATIONS {
        int id PK
        int report_id FK
        string recipient_email
        string subject
        text body
        enum status
    }
    
    ACTIVITY_LOGS {
        int id PK
        int user_id FK
        string action
        text description
        string ip_address
    }
```

---

## 9. Ringkasan Fitur per Role

| Role | Fitur Tersedia |
|------|----------------|
| **Karyawan** | Dashboard, Buat Laporan, Laporan Darurat, Riwayat Laporan Sendiri, Profil, Kontak Darurat |
| **Admin HSE** | Semua fitur Karyawan + Monitoring Semua Laporan, Verifikasi, Kelola User, Kelola Divisi, Rekap Statistik, Audit Logs |
| **Kepala Bagian** | Semua fitur Karyawan + Monitoring Unit Sendiri, Alert Darurat |
| **Manajemen** | Dashboard, Monitoring Semua Unit, Rekap & Statistik Lengkap, Analisis Trend |

---

## 10. Jenis Laporan HSE

1. **Kecelakaan Kerja** - Kejadian yang menyebabkan cedera pada pekerja
2. **Penyakit Akibat Kerja** - Penyakit yang timbul akibat aktivitas kerja
3. **Kondisi Tidak Aman** - Unsafe Condition pada lingkungan kerja
4. **Tindakan Tidak Aman** - Unsafe Action yang dilakukan pekerja
5. **Potensi Bahaya** - Near Miss / potensi kejadian berbahaya

---

## 11. Tingkat Risiko

| Level | Deskripsi | Badge Color |
|-------|-----------|-------------|
| Rendah | Risiko minor, dampak kecil | 🟢 Hijau |
| Sedang | Risiko moderat, perlu perhatian | 🟡 Kuning |
| Tinggi | Risiko tinggi, perlu penanganan segera | 🔴 Merah |

---

*Dokumen ini dibuat pada: 19 Januari 2026*
*HSE Monitor PPKS v1.0*
