<?php
/* MINERIUM PORTAL - Frontend (self-hosted). Konfigurasi ada di config.php */
require __DIR__ . '/config.php';

$clientConfig = [
    'endpoint' => USE_PROXY ? 'api.php' : GAS_WEB_APP_URL,
    'apiKey'   => USE_PROXY ? '' : API_KEY,   // mode proxy: key disisipkan server
    'timeout'  => 60000,
];
$v = rawurlencode(ASSET_VERSION);
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>MINERIUM PORTAL</title>

  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="MINERIUM PORTAL">
  <meta name="theme-color" content="#104C74">
  <link rel="apple-touch-icon" href="https://img.icons8.com/fluency/240/skyscraper.png">
  <link rel="icon" type="image/png" href="https://img.icons8.com/fluency/48/skyscraper.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/style.css?v=<?= $v ?>">
  <!-- Library html2pdf untuk unduh otomatis slip gaji ke PDF -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
</head>
<body>
  <div class="container">
    
    <div id="view-login" class="section active">
      <div style="text-align:center; margin-bottom:35px;">
        <img src="https://img.icons8.com/fluency/96/skyscraper.png" style="width:60px; margin-bottom:10px;">
        <h2 style="color:#104C74;">MINERIUM PORTAL</h2>
        <p id="loginSubtitle" style="color:#999; font-size:0.9rem;">Masuk untuk memulai shift</p>
        <div id="adminModeBadge" style="display:none; margin-top:8px;">
          <span style="background:#FFF3E0; color:#E65100; border:1px solid #FFE0B2; padding:4px 12px; border-radius:20px; font-size:0.75rem; font-weight:600;">🛡️ MODE ADMINISTRATOR</span>
        </div>
      </div>
      <label id="labelUser">Username</label>
      <input type="text" id="userInput" list="userList" placeholder="Ketik atau pilih user..." autocomplete="off">
      <datalist id="userList"></datalist>
      <label id="labelPass">Password</label><input type="password" id="inputPass" placeholder="Masukkan PIN">
      <p id="loginError" style="color:red; font-size:0.85rem; text-align:center; margin-top:15px; display:none;">Password Salah!</p>
      <button class="btn" id="btnLogin" onclick="handleLogin()">MASUK</button>
      <div id="loaderLogin" class="loader"><div class="spinner"></div></div>

      <div style="text-align:center; margin-top:22px; padding-top:15px; border-top:1px dashed #eee;">
        <span id="toggleAdminLink" onclick="toggleAdminLogin()" style="color:var(--accent); font-size:0.85rem; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px;">
          🔐 Masuk sebagai Admin
        </span>
      </div>
    </div>

    <div id="view-menu" class="section">
      <div class="dashboard-header">
        <div class="profile-flex">
          <div style="flex:1; min-width:0;">
            <div id="pt-wrapper" style="margin-bottom:5px;"></div>
            <div class="user-name" id="card-name">User</div>
            <div id="div-wrapper" style="margin-top:5px;"></div> 
          </div>
          <div style="display:flex; align-items:center; gap:12px;">
            <button type="button" class="notif-icon-btn" id="btn-notif-bell" onclick="openNotifModal()" title="Kotak Pesan & Notifikasi">
              <span class="notif-bell-emoji">📩</span>
              <span id="notif-unread-badge" class="notif-unread-badge" style="display:none;">0</span>
            </button>
            <div class="profile-img-box"><img id="card-img" src=""></div>
          </div>
        </div>
      </div>

      <div class="shift-card">
        <div class="shift-info-bar">
          <div>
            <div id="current-date" style="font-size:0.85rem; color:#888;">...</div>
            <div style="font-size:0.9rem; font-weight:600; color:#444;">Total Jam Kerja</div>
          </div>
          <div class="work-timer" id="work-timer">00:00:00</div>
        </div>
        
        <div class="absensi-action-grid" style="align-items: stretch;">
          
          <div style="flex:1; display:flex; flex-direction:column; gap:5px;">
            <div onclick="openRestoreModal()" style="text-align:center; font-size:0.75rem; color:var(--accent); cursor:pointer; text-decoration:underline; white-space:nowrap;">
               ↻ Pulihkan Sesi
            </div>
            
            <div class="absen-btn" id="box-in" onclick="handleAbsen('IN')" style="width:100%; flex:1;">
              <div class="absen-loading" id="loader-in">
                <div class="spinner" style="width:20px; height:20px; border-width:2px;"></div>
              </div>
              <h4>Check In</h4>
              <div class="absen-time" id="time-in">-- : --</div>
            </div>
          </div>

          <div style="flex:1; display:flex; flex-direction:column; gap:5px;">
            <div style="text-align:center; font-size:0.72rem; color:#888; white-space:nowrap;">
               ⏰ Auto Out 17:30
            </div>

            <div class="absen-btn" id="box-out" onclick="handleAbsen('OUT')" style="width:100%; flex:1;">
               <div class="absen-loading" id="loader-out">
                 <div class="spinner" style="width:20px; height:20px; border-width:2px;"></div>
               </div>
               <h4>Check Out</h4>
               <div class="absen-time" id="time-out">-- : --</div>
               <div id="auto-out-note" style="display:none; font-size:0.65rem; color:#e65100; font-weight:600; margin-top:3px;">Auto Sistem 17:30</div>
            </div>
          </div>
          
        </div>
      </div>

      <!-- BANNER NOTIFIKASI STATUS CUTI / IZIN (MUNCUL OTOMATIS SAAT DISETUJUI / DITOLAK) -->
      <div id="notif-approval-banner" class="notif-banner" style="display:none;" onclick="openNotifModal()">
        <div class="notif-banner-icon" id="notif-banner-icon">🎉</div>
        <div class="notif-banner-body">
          <div class="notif-banner-title" id="notif-banner-title">Pemberitahuan Pengajuan Cuti / Izin</div>
          <div class="notif-banner-text" id="notif-banner-text">Klik untuk membaca pesan notifikasi terbaru.</div>
        </div>
        <span class="notif-banner-arrow">›</span>
      </div>

      <p style="padding: 0 25px; font-weight:600; color:#444; margin-bottom:15px;">Menu Aplikasi</p>
      <div class="menu-grid">
       <div class="mini-menu-btn" onclick="openDocMenu()">
          <span class="mini-icon">📂</span><span class="mini-label">Pusat Dokumen</span>
        </div>
        <div class="mini-menu-btn" onclick="goToGaji()">
          <span class="mini-icon">💰</span><span class="mini-label">Gaji</span>
        </div>
        <div class="mini-menu-btn" onclick="openLemburModal()">
          <span class="mini-icon">⏱️</span><span class="mini-label">Form Lembur</span>
        </div>
        <div class="mini-menu-btn" onclick="openCutiModal()">
          <span class="mini-icon">🏖️</span><span class="mini-label">Form Cuti</span>
        </div>
        <a href="https://forms.gle/pLD9XSjpjk2AnrG68" target="_blank" rel="noopener noreferrer" class="mini-menu-btn" style="text-decoration:none;">
          <span class="mini-icon">💵</span><span class="mini-label">Pengajuan Anggaran</span>
        </a>
        <div class="mini-menu-btn" onclick="openIzinModal()">
          <span class="mini-icon">📝</span><span class="mini-label">Izin Kehadiran</span>
        </div>
      </div>
      <div style="text-align:center; padding-bottom:30px;">
        <span onclick="logout()" style="color:red; font-weight:600; font-size:0.9rem; cursor:pointer;">Keluar Akun</span>
      </div>
    </div>

    <!-- VIEW GAJI & RIWAYAT SLIP GAJI KARYAWAN -->
    <div id="view-gaji" class="section sub-page">
      <div class="back-link" onclick="goToMenu()"><span>←</span> Kembali</div>
      <h2 style="color:var(--primary); margin-bottom:4px;">💰 Informasi &amp; Riwayat Gaji</h2>
      <p style="font-size:0.82rem; color:#666; margin-bottom:16px;">
        Karyawan: <b id="gaji-user-name" style="color:#104C74;">...</b> &bull; <span id="gaji-user-meta">-</span>
      </p>

      <!-- KARTU RINGKASAN GAJI TERAKHIR -->
      <div id="gaji-latest-card" class="gaji-hero-card" style="display:none;">
        <div class="gaji-hero-label">Take Home Pay Terakhir (<span id="gaji-hero-period">-</span>)</div>
        <div class="gaji-hero-amount" id="gaji-hero-thp">Rp 0</div>
        
        <div class="gaji-pill-grid">
          <div class="gaji-pill-item">
            <div class="lbl">Gaji Pokok</div>
            <div class="val" id="gaji-hero-pokok">Rp 0</div>
          </div>
          <div class="gaji-pill-item">
            <div class="lbl">Tunjangan</div>
            <div class="val" id="gaji-hero-tunjangan" style="color:#A7FFEB;">Rp 0</div>
          </div>
          <div class="gaji-pill-item">
            <div class="lbl">Potongan</div>
            <div class="val" id="gaji-hero-potongan" style="color:#FFCDD2;">Rp 0</div>
          </div>
        </div>

        <button type="button" class="btn" style="margin-top:14px; background:#FFC107; color:#0B3553; font-weight:700; padding:12px; display:flex; align-items:center; justify-content:center; gap:8px;" onclick="openSlipGajiModal(0)">
          <span>📥</span> Lihat &amp; Unduh Slip Gaji (PDF)
        </button>
      </div>

      <!-- LOADER & EMPTY STATE GAJI -->
      <div id="loader-gaji" class="loader" style="display:block; padding:30px 0;">
        <div class="spinner"></div>
        <p style="margin-top:8px; font-size:0.85rem; color:#666;">Memuat data gaji dari sheet GAJI...</p>
      </div>

      <div id="empty-gaji" style="display:none; text-align:center; padding:35px 20px; background:#fafbfc; border:1px dashed #dce4ec; border-radius:14px; color:#777; margin-bottom:20px;">
        <div style="font-size:2.5rem; margin-bottom:6px;">💳</div>
        <div style="font-weight:600; color:#333; margin-bottom:4px;">Belum Ada Riwayat Gaji</div>
        <p style="font-size:0.8rem;">Data gaji Anda belum diinput oleh Admin HR di sheet <b>GAJI</b>.</p>
      </div>

      <!-- RIWAYAT SEMUA PERIODE GAJI -->
      <div id="gaji-history-section" style="display:none;">
        <h4 style="font-size:0.92rem; color:#333; margin-bottom:12px; font-weight:700;">📋 Riwayat Slip Gaji</h4>
        <div id="gaji-history-list"></div>
      </div>
    </div>
    
  </div>

  <!-- MODAL SLIP GAJI SIAP CETAK & UNDUH PDF -->
  <div id="slip-gaji-modal" class="modal-overlay" style="z-index: 2200;">
    <div class="modal-box" style="max-height:92vh; width:100%; max-width:540px; padding:20px; display:flex; flex-direction:column;">
      <div class="no-print" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:8px; border-bottom:1px solid #eee;">
        <h3 style="color:var(--primary); margin:0; font-size:1.05rem;">📄 Slip Gaji Elektronik</h3>
        <span onclick="closeSlipGajiModal()" style="font-size:1.6rem; cursor:pointer; color:#999; line-height:1;">&times;</span>
      </div>

      <!-- KONTEN DOKUMEN SLIP GAJI (AREA YANG DIKONVERSI KE PDF / PRINT) -->
      <div id="slip-scroll-area" style="overflow-y:auto; flex:1; padding-right:2px; margin-bottom:14px;">
        <div id="slip-print-content" class="slip-doc-wrapper">
          <div class="slip-header-box">
            <div>
              <div class="slip-company-name" id="slip-company">MINERIUM GROUP</div>
              <div style="font-size:0.75rem; color:#666;">HR &amp; Payroll Management System</div>
            </div>
            <div style="text-align:right;">
              <div class="slip-doc-title">SLIP GAJI</div>
              <div style="font-size:0.72rem; color:#888;">Periode: <b id="slip-periode">-</b></div>
            </div>
          </div>

          <!-- DATA PEGAWAI -->
          <div class="slip-meta-grid">
            <div class="slip-meta-row">
              <span class="slip-meta-label">Nama Karyawan</span>
              <span class="slip-meta-val" id="slip-nama">-</span>
            </div>
            <div class="slip-meta-row">
              <span class="slip-meta-label">Perusahaan (PT)</span>
              <span class="slip-meta-val" id="slip-pt">-</span>
            </div>
            <div class="slip-meta-row">
              <span class="slip-meta-label">Divisi / Bagian</span>
              <span class="slip-meta-val" id="slip-divisi">-</span>
            </div>
            <div class="slip-meta-row">
              <span class="slip-meta-label">Tgl Diterbitkan</span>
              <span class="slip-meta-val" id="slip-tanggal-cetak">-</span>
            </div>
          </div>

          <!-- TABEL RINCIAN PENDAPATAN & POTONGAN (SESUAI SHEET GAJI) -->
          <table class="slip-table">
            <thead>
              <tr>
                <th>Komponen Gaji</th>
                <th style="text-align:right;">Nominal (IDR)</th>
              </tr>
            </thead>
            <tbody id="slip-table-body">
              <tr>
                <td><b>Gaji Pokok</b> (Kolom B)</td>
                <td class="slip-amount-col" id="slip-val-pokok">Rp 0</td>
              </tr>
              <tr>
                <td><b>Tunjangan</b> (Kolom C)</td>
                <td class="slip-amount-col" id="slip-val-tunjangan" style="color:#2e7d32;">+ Rp 0</td>
              </tr>
              <tr style="background:#fffcfc;">
                <td><b>Potongan</b> (Kolom D)</td>
                <td class="slip-amount-col" id="slip-val-potongan" style="color:#c62828;">- Rp 0</td>
              </tr>
            </tbody>
          </table>

          <!-- KOTAK TAKE HOME PAY -->
          <div class="slip-thp-box">
            <div>
              <div class="slip-thp-title">TAKE HOME PAY (THP)</div>
              <div style="font-size:0.72rem; color:#388e3c;">Total Gaji Bersih Diterima</div>
            </div>
            <div class="slip-thp-val" id="slip-val-thp">Rp 0</div>
          </div>

          <div class="slip-terbilang-box" id="slip-terbilang">
            Terbilang: Nol Rupiah
          </div>

          <!-- TANDA TANGAN / FOOTER -->
          <div class="slip-signature-grid">
            <div>
              <div>Penerima,</div>
              <div class="slip-sign-space"></div>
              <div class="slip-sign-name" id="slip-sign-emp">Karyawan</div>
            </div>
            <div>
              <div>Pengelola Keuangan,</div>
              <div class="slip-sign-space"></div>
              <div class="slip-sign-name">HR &amp; Finance Minerium</div>
            </div>
          </div>

          <div style="margin-top:20px; text-align:center; font-size:0.65rem; color:#999; border-top:1px dashed #eee; padding-top:8px;">
            Dokumen ini sah dan diterbitkan secara digital oleh Portal Sistem Minerium.
          </div>
        </div>
      </div>

      <!-- TOMBOL AKSI MODAL -->
      <div class="no-print" style="display:flex; gap:10px; flex-wrap:wrap; padding-top:6px; border-top:1px solid #eee;">
        <button type="button" class="btn" id="btn-download-pdf" style="flex:1; margin:0; background:#2E7D32; display:flex; align-items:center; justify-content:center; gap:6px; padding:11px;" onclick="downloadSlipPdf()">
          <span>📥</span> Unduh PDF
        </button>
        <button type="button" class="btn" style="flex:1; margin:0; background:var(--primary); display:flex; align-items:center; justify-content:center; gap:6px; padding:11px;" onclick="printSlipGaji()">
          <span>🖨️</span> Cetak
        </button>
        <button type="button" class="btn" style="flex:0 0 80px; margin:0; background:#e0e0e0; color:#333; padding:11px;" onclick="closeSlipGajiModal()">
          Tutup
        </button>
      </div>
    </div>
  </div>

  <div id="gform-modal" class="modal-overlay">
    <div class="modal-box">
      <div style="display:flex; justify-content:space-between; margin-bottom:20px;">
        <h3 style="color:var(--primary);">📁 Arsip Dokumen</h3>
        <span onclick="closeGFormModal()" style="font-size:1.5rem; cursor:pointer;">×</span>
      </div>
      <div style="background:#f9f9f9; padding:15px; border-radius:10px; margin-bottom:15px; max-height:200px; overflow-y:auto;">
        <h4 style="font-size:0.9rem; margin-bottom:10px;">Riwayat Folder</h4>
        <div id="history-list">Loading...</div>
      </div>
      <label>Buat Folder Baru</label><input type="text" id="new-folder-input" placeholder="Nama Proyek...">
      <button class="btn" id="gform-button" onclick="openGoogleForm()">BUKA GOOGLE FORM</button>
    </div>
  </div>

  <div id="lembur-modal" class="modal-overlay">
    <div class="modal-box">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
        <h3 style="color:var(--primary); margin:0;">⏱️ Form Lembur</h3>
        <span onclick="closeLemburModal()" style="font-size:1.5rem; cursor:pointer; color:#999;">&times;</span>
      </div>

      <label for="lembur-tanggal">Tanggal Lembur</label>
      <input type="date" id="lembur-tanggal">

      <label for="lembur-durasi">Durasi Lembur (Jam)</label>
      <input type="number" id="lembur-durasi" step="0.5" min="0.5" max="24" placeholder="Contoh: 2 atau 2.5">

      <label for="lembur-keterangan">Keterangan Pekerjaan</label>
      <textarea id="lembur-keterangan" rows="3" placeholder="Deskripsikan pekerjaan selama lembur..."></textarea>

      <button class="btn" id="btnSubmitLembur" onclick="submitLembur()">KIRIM LEMBUR</button>
      <div id="loaderLembur" class="loader">
        <div class="spinner"></div>
        <p style="margin-top:8px; font-size:0.85rem; color:#666;">Menyimpan data lembur...</p>
      </div>

      <div style="text-align:center; margin-top:14px;">
        <div style="font-size:0.72rem; color:#777; margin-bottom:8px;">⏰ Pengajuan otomatis ditolak sistem jika Admin tidak menindaklanjuti dalam 1x24 jam.</div>
        <span onclick="closeLemburModal(); setTimeout(openNotifModal, 150);" style="font-size:0.8rem; color:var(--accent); font-weight:600; cursor:pointer; text-decoration:underline;">
          📩 Lihat Status Approval &amp; Log Pesan Lembur
        </span>
      </div>
    </div>
  </div>

  <div id="cuti-modal" class="modal-overlay">
    <div class="modal-box">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <h3 style="color:var(--primary); margin:0;">🏖️ Informasi & Form Cuti</h3>
        <span onclick="closeCutiModal()" style="font-size:1.5rem; cursor:pointer; color:#999;">&times;</span>
      </div>

      <!-- KARTU JATAH CUTI -->
      <div id="cuti-info-card" style="background: linear-gradient(135deg, #e3f2fd, #f0f7ff); border: 1px solid #bbdefb; border-radius: 14px; padding: 14px; margin-bottom: 20px;">
        <div id="cuti-loading" style="text-align:center; padding:10px 0;">
          <div class="spinner" style="width:22px; height:22px; border-width:2px; margin:0 auto 6px auto;"></div>
          <p style="font-size:0.8rem; color:#666;">Mengambil data cuti...</p>
        </div>

        <div id="cuti-data-view" style="display:none;">
          <div style="font-size:0.78rem; color:#555; margin-bottom:8px; display:flex; justify-content:space-between; align-items:center;">
            <span>Ringkasan Hak Cuti</span>
            <span id="cuti-user-badge" style="background:#2A7BB3; color:white; padding:2px 8px; border-radius:10px; font-size:0.7rem; font-weight:600;">...</span>
          </div>
          <div style="display:flex; gap:8px; text-align:center;">
            <div style="flex:1; background:white; padding:8px 4px; border-radius:10px; box-shadow:0 1px 4px rgba(0,0,0,0.04);">
              <div style="font-size:0.7rem; color:#888;">Jatah Cuti</div>
              <div id="cuti-val-jatah" style="font-size:1.15rem; font-weight:700; color:#104C74;">0</div>
            </div>
            <div style="flex:1; background:white; padding:8px 4px; border-radius:10px; box-shadow:0 1px 4px rgba(0,0,0,0.04);">
              <div style="font-size:0.7rem; color:#888;">Terpakai</div>
              <div id="cuti-val-terpakai" style="font-size:1.15rem; font-weight:700; color:#d9534f;">0</div>
            </div>
            <div style="flex:1; background:white; padding:8px 4px; border-radius:10px; box-shadow:0 1px 4px rgba(0,0,0,0.04); border:1px solid #c8e6c9;">
              <div style="font-size:0.7rem; color:#2e7d32; font-weight:600;">Sisa Cuti</div>
              <div id="cuti-val-sisa" style="font-size:1.25rem; font-weight:800; color:#2e7d32;">0</div>
            </div>
          </div>
        </div>

        <div id="cuti-not-found" style="display:none; text-align:center; padding:5px; color:#c62828; font-size:0.82rem;">
          ⚠️ Data hak cuti belum terdaftar di sheet <b>CUTI KARYAWAN</b>.
        </div>
      </div>

      <!-- FORM PENGAJUAN CUTI -->
      <h4 style="font-size:0.9rem; color:#333; margin-bottom:5px;">Form Pengajuan Cuti</h4>
      
      <div style="display:flex; gap:10px;">
        <div style="flex:1;">
          <label for="cuti-tgl-mulai" style="margin-top:5px;">Tanggal Mulai</label>
          <input type="date" id="cuti-tgl-mulai" onchange="autoCalcCutiDays()">
        </div>
        <div style="flex:1;">
          <label for="cuti-tgl-selesai" style="margin-top:5px;">Tanggal Selesai</label>
          <input type="date" id="cuti-tgl-selesai" onchange="autoCalcCutiDays()">
        </div>
      </div>

      <label for="cuti-durasi-hari">Jumlah Hari Cuti</label>
      <input type="number" id="cuti-durasi-hari" min="1" step="1" placeholder="Contoh: 2">

      <label for="cuti-alasan">Keterangan / Alasan Cuti</label>
      <textarea id="cuti-alasan" rows="2" placeholder="Keperluan keluarga, urusan pribadi, dll..."></textarea>

      <button class="btn" id="btnSubmitCuti" onclick="submitCuti()">AJUKAN CUTI</button>
      <div id="loaderCuti" class="loader">
        <div class="spinner"></div>
        <p style="margin-top:8px; font-size:0.85rem; color:#666;">Memproses pengajuan cuti...</p>
      </div>

      <div style="text-align:center; margin-top:14px;">
        <div style="font-size:0.72rem; color:#777; margin-bottom:8px;">⏰ Pengajuan otomatis ditolak sistem jika Admin tidak menindaklanjuti dalam 1x24 jam.</div>
        <span onclick="closeCutiModal(); setTimeout(openNotifModal, 150);" style="font-size:0.8rem; color:var(--accent); font-weight:600; cursor:pointer; text-decoration:underline;">
          📩 Lihat Status Approval &amp; Log Pesan Cuti
        </span>
      </div>
    </div>
  </div>

  <!-- MODAL FORM IZIN KEHADIRAN -->
  <div id="izin-modal" class="modal-overlay">
    <div class="modal-box">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:15px;">
        <h3 style="color:var(--primary); margin:0;">📝 Form Izin Kehadiran</h3>
        <span onclick="closeIzinModal()" style="font-size:1.5rem; cursor:pointer; color:#999;">&times;</span>
      </div>

      <div style="background: linear-gradient(135deg, #e3f2fd, #f0f7ff); border: 1px solid #bbdefb; border-radius: 14px; padding: 12px 14px; margin-bottom: 15px;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
          <span style="font-size:0.78rem; color:#555; font-weight:600;">Pemohon Izin</span>
          <span id="izin-user-badge" style="background:#2A7BB3; color:white; padding:2px 8px; border-radius:10px; font-size:0.7rem; font-weight:600;">...</span>
        </div>
        <div id="izin-user-meta" style="font-size:0.74rem; color:#104C74; font-weight:600; margin-top:4px;">-</div>
        <div style="font-size:0.7rem; color:#666; margin-top:3px;">ℹ️ Pengajuan izin kehadiran tidak memotong kuota cuti tahunan.</div>
      </div>

      <label for="izin-jenis" style="margin-top:5px;">Jenis Izin Kehadiran</label>
      <select id="izin-jenis" onchange="onIzinJenisChange()">
        <option value="Sakit">🤒 Sakit (Tidak Masuk Kerja)</option>
        <option value="Izin Tidak Masuk">🏠 Izin Tidak Masuk (Keperluan Mendesak / Keluarga)</option>
        <option value="Izin Datang Terlambat">⏰ Izin Datang Terlambat</option>
        <option value="Izin Pulang Cepat">🏃 Izin Pulang Cepat</option>
        <option value="Dinas Luar / Tugas Kantor">💼 Dinas Luar / Tugas Kantor</option>
        <option value="Lupa Absen">📲 Lupa Absen (Check-In / Check-Out)</option>
      </select>

      <div style="display:flex; gap:10px;">
        <div style="flex:1;">
          <label for="izin-tgl-mulai">Tanggal Mulai</label>
          <input type="date" id="izin-tgl-mulai" onchange="autoCalcIzinDays()">
        </div>
        <div style="flex:1;" id="izin-tgl-selesai-wrap">
          <label for="izin-tgl-selesai">Tanggal Selesai</label>
          <input type="date" id="izin-tgl-selesai" onchange="autoCalcIzinDays()">
        </div>
      </div>

      <div id="izin-hari-wrap">
        <label for="izin-jumlah-hari">Jumlah Hari Izin</label>
        <input type="number" id="izin-jumlah-hari" min="1" step="1" value="1" placeholder="Contoh: 1">
      </div>

      <div id="izin-jam-wrap" style="display:none;">
        <label for="izin-jam" id="izin-jam-label">Jam Terkait</label>
        <input type="time" id="izin-jam">
      </div>

      <label for="izin-keterangan">Keterangan / Alasan Lengkap</label>
      <textarea id="izin-keterangan" rows="3" placeholder="Jelaskan alasan pengajuan izin secara rinci..."></textarea>

      <label for="izin-lampiran">Bukti / Surat Dokter (Opsional, Maks. 5 MB)</label>
      <div class="dropzone" style="padding:12px; margin-top:6px;" onclick="document.getElementById('izin-lampiran').click()">
        <p id="izin-file-label" style="font-size:0.82rem; color:#666; margin:0;">📎 Klik untuk lampirkan Foto / PDF Bukti (Opsional)</p>
        <input type="file" id="izin-lampiran" accept="image/*,.pdf" style="display:none;" onchange="onIzinFileChange()">
      </div>
      <div id="izin-clear-file-wrap" style="display:none; text-align:right; margin-top:4px;">
        <span onclick="clearIzinFile()" style="font-size:0.75rem; color:#c62828; cursor:pointer; text-decoration:underline;">✕ Hapus lampiran</span>
      </div>

      <button class="btn" id="btnSubmitIzin" onclick="submitIzinKehadiran()">AJUKAN IZIN</button>
      <div id="loaderIzin" class="loader">
        <div class="spinner"></div>
        <p style="margin-top:8px; font-size:0.85rem; color:#666;">Mengirim pengajuan izin kehadiran...</p>
      </div>

      <div style="text-align:center; margin-top:14px;">
        <div style="font-size:0.72rem; color:#777; margin-bottom:8px;">⏰ Pengajuan otomatis ditolak sistem jika Admin tidak menindaklanjuti dalam 1x24 jam.</div>
        <span onclick="closeIzinModal(); setTimeout(openNotifModal, 150);" style="font-size:0.8rem; color:var(--accent); font-weight:600; cursor:pointer; text-decoration:underline;">
          📩 Lihat Status Approval &amp; Log Pesan Izin
        </span>
      </div>
    </div>
  </div>

  <!-- MODAL KOTAK PESAN / LOG NOTIFIKASI CUTI & IZIN -->
  <div id="notif-modal" class="modal-overlay" style="z-index: 2100;">
    <div class="modal-box" style="max-height:85vh; display:flex; flex-direction:column;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
        <div style="display:flex; align-items:center; gap:8px;">
          <h3 style="color:var(--primary); margin:0;">📩 Log Pesan &amp; Notifikasi</h3>
        </div>
        <div style="display:flex; align-items:center; gap:12px;">
          <span onclick="checkUserNotifications(true)" title="Refresh Pesan" style="font-size:1.1rem; cursor:pointer; color:var(--accent); font-weight:700;">↻</span>
          <span onclick="closeNotifModal()" style="font-size:1.5rem; cursor:pointer; color:#999;">&times;</span>
        </div>
      </div>

      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; padding-bottom:10px; border-bottom:1px solid #eee; font-size:0.78rem; color:#666;">
        <span id="notif-summary-label">Riwayat status pengajuan cuti &amp; lembur Anda</span>
        <span onclick="markAllNotifsRead()" style="color:var(--accent); font-weight:600; cursor:pointer;">✓ Tandai Semua Dibaca</span>
      </div>

      <div id="notif-list-container" style="overflow-y:auto; flex:1; padding-right:2px;">
        <div class="loader" style="display:block; padding:25px 0;">
          <div class="spinner"></div>
          <p style="margin-top:8px; font-size:0.82rem; color:#666;">Memuat pesan notifikasi...</p>
        </div>
      </div>
    </div>
  </div>
  <div id="doc-menu-modal" class="modal-overlay" style="z-index: 2000;">
    <div class="modal-box" style="padding-bottom:40px;">
      
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:25px;">
        <h3 style="color:var(--primary); margin:0;">📂 Pusat Dokumen</h3>
        <span onclick="closeDocMenu()" style="font-size:1.5rem; cursor:pointer; color:#999;">×</span>
      </div>

      <div style="display:grid; gap:15px;">
        
        <div onclick="selectArsip()" style="background:white; border:1px solid #eee; padding:15px; border-radius:15px; display:flex; align-items:center; gap:15px; cursor:pointer; box-shadow:0 4px 10px rgba(0,0,0,0.03);">
          <div style="background:#e3f2fd; width:50px; height:50px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.5rem;">
            📁
          </div>
          <div>
            <div style="font-weight:600; color:#333; font-size:1rem;">Arsip Data</div>
            <div style="font-size:0.8rem; color:#888;">Buat folder & form baru</div>
          </div>
          <div style="margin-left:auto; color:#ccc;">›</div>
        </div>

        <div onclick="selectDrive()" style="background:white; border:1px solid #eee; padding:15px; border-radius:15px; display:flex; align-items:center; gap:15px; cursor:pointer; box-shadow:0 4px 10px rgba(0,0,0,0.03);">
          <div style="background:#fff3e0; width:50px; height:50px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:1.5rem;">
            ☁️
          </div>
          <div>
            <div style="font-weight:600; color:#333; font-size:1rem;">Google Drive</div>
            <div style="font-size:0.8rem; color:#888;">Akses penyimpanan divisi</div>
          </div>
          <div style="margin-left:auto; color:#ccc;">›</div>
        </div>

      </div>
    </div>
  </div>

  <script>
    window.MINERIUM_CONFIG = <?= json_encode($clientConfig, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  </script>
  <script src="assets/js/api.js?v=<?= $v ?>"></script>
  <script src="assets/js/app.js?v=<?= $v ?>"></script>
</body>
</html>
