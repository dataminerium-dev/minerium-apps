<?php
/* ==================================================
   MINERIUM PORTAL - DASHBOARD ADMIN
   1) Monitoring Kehadiran Harian (DB_ABSENSI & MASTER_KARYAWAN)
   2) Rekap Total Kehadiran Karyawan (Sheet TOTALAN: Kolom A, D, E, F, G)
   3) Approval Pengajuan Cuti / Izin & Lembur
   Responsif untuk Laptop / Desktop / Tablet & Smartphone
   ================================================== */
require __DIR__ . '/config.php';

$clientConfig = [
    'endpoint' => USE_PROXY ? 'api.php' : GAS_WEB_APP_URL,
    'apiKey'   => USE_PROXY ? '' : API_KEY,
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
  <title>ADMIN DASHBOARD — MINERIUM PORTAL</title>

  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="theme-color" content="#0B3553">
  <link rel="apple-touch-icon" href="https://img.icons8.com/fluency/240/skyscraper.png">
  <link rel="icon" type="image/png" href="https://img.icons8.com/fluency/48/skyscraper.png">

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

  <style>
    :root {
      --primary: #104C74;
      --primary-dark: #0B3553;
      --accent: #2A7BB3;
      --glass: #ffffff;
      --bg: #F0F2F5;
      --warn: #FF9F43;
      --success: #2E7D32;
      --danger: #C62828;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; -webkit-tap-highlight-color: transparent; }
    body { background: var(--bg); min-height: 100vh; color: #222; }

    /* CONTAINER RESPONSIF: Mobile penuh, Laptop/Tablet melebar s/d 1320px */
    .container {
      width: 100%;
      max-width: 1320px;
      min-height: 100vh;
      margin: 0 auto;
      display: flex;
      flex-direction: column;
    }

    /* HEADER ADMIN */
    .dashboard-header {
      background: linear-gradient(135deg, var(--primary-dark) 0%, var(--primary) 100%);
      color: white;
      padding: 28px 20px 72px 20px;
      border-radius: 0 0 28px 28px;
      position: relative;
      z-index: 1;
      box-shadow: 0 6px 20px rgba(16, 76, 116, 0.18);
    }
    .header-inner {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }
    .admin-role-badge {
      background: rgba(255, 193, 7, 0.2);
      border: 1px solid rgba(255, 193, 7, 0.65);
      color: #FFD54F;
      padding: 4px 12px;
      border-radius: 20px;
      font-size: 0.72rem;
      font-weight: 700;
      letter-spacing: 0.5px;
      display: inline-flex;
      align-items: center;
      gap: 6px;
    }
    .user-name { font-size: 1.35rem; font-weight: 700; margin: 6px 0 4px 0; }
    .pt-badge {
      background: rgba(255,255,255,0.16);
      padding: 4px 12px;
      border-radius: 15px;
      font-size: 0.76rem;
      display: inline-block;
    }
    .header-right {
      display: flex;
      align-items: center;
      gap: 14px;
    }
    .active-day-banner {
      text-align: right;
      display: none;
    }
    .active-day-banner .day-label { font-size: 0.75rem; opacity: 0.8; }
    .active-day-banner .day-val { font-size: 1rem; font-weight: 700; color: #FFD54F; }
    .profile-img-box {
      width: 56px;
      height: 56px;
      border-radius: 50%;
      border: 3px solid #FFC107;
      overflow: hidden;
      background: white;
      flex-shrink: 0;
    }
    .profile-img-box img { width: 100%; height: 100%; object-fit: cover; }

    /* MENU NAVIGASI UTAMA ADMIN (4 MODUL) */
    .admin-nav-bar {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 10px;
      margin: -46px 20px 18px 20px;
      position: relative;
      z-index: 3;
      background: white;
      padding: 8px;
      border-radius: 18px;
      box-shadow: 0 8px 26px rgba(11, 53, 83, 0.12);
    }
    .admin-nav-btn {
      border: 1px solid transparent;
      background: #f6f9fc;
      color: #445566;
      padding: 12px 10px;
      border-radius: 13px;
      font-size: 0.82rem;
      font-weight: 600;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      transition: all 0.2s ease;
      position: relative;
      text-align: center;
    }
    .admin-nav-btn:hover {
      background: #eaf3fb;
      color: var(--primary);
    }
    .admin-nav-btn.active {
      background: linear-gradient(135deg, var(--primary-dark), var(--primary));
      color: white;
      box-shadow: 0 4px 12px rgba(16, 76, 116, 0.25);
    }
    .nav-icon { font-size: 1.15rem; line-height: 1; }
    .nav-badge {
      background: #e53935;
      color: white;
      font-size: 0.68rem;
      font-weight: 700;
      padding: 2px 7px;
      border-radius: 20px;
      min-width: 20px;
      text-align: center;
      box-shadow: 0 2px 6px rgba(229, 57, 53, 0.4);
      animation: pulseBadge 1.8s infinite;
    }
    @keyframes pulseBadge {
      0%, 100% { transform: scale(1); }
      50% { transform: scale(1.08); }
    }

    /* VIEW SECTION */
    .admin-view-section { display: none; flex-direction: column; flex: 1; }
    .admin-view-section.active { display: flex; animation: fadeIn 0.22s ease; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: translateY(0); } }

    /* SUMMARY CARD */
    .summary-card {
      background: white;
      border-radius: 20px;
      padding: 20px;
      margin: 0 20px 18px 20px;
      position: relative;
      z-index: 2;
      box-shadow: 0 6px 24px rgba(0,0,0,0.05);
    }
    .summary-top-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      padding-bottom: 14px;
      margin-bottom: 16px;
      border-bottom: 1px solid #f0f2f5;
    }
    .date-control-group {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }
    .date-picker-input {
      border: 1px solid #d0d9e2;
      border-radius: 10px;
      padding: 7px 12px;
      font-size: 0.84rem;
      color: #104C74;
      font-weight: 600;
      background: #f8fbff;
      outline: none;
      cursor: pointer;
    }
    .full-date-text {
      font-size: 0.9rem;
      font-weight: 700;
      color: #333;
    }
    .late-rule-badge {
      font-size: 0.74rem;
      background: #fff3e0;
      color: #e65100;
      border: 1px solid #ffe0b2;
      padding: 4px 10px;
      border-radius: 8px;
      font-weight: 600;
    }
    .btn-refresh {
      background: var(--primary);
      color: white;
      border: none;
      padding: 8px 16px;
      border-radius: 10px;
      font-size: 0.8rem;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 6px;
      transition: all 0.15s ease;
    }
    .btn-refresh:hover { background: var(--primary-dark); }
    .btn-refresh:active { transform: scale(0.97); }

    /* GRID STATISTIK */
    .stat-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px;
    }
    .stat-grid-4 {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 10px;
    }
    .stat-box {
      border: 1px solid #eee;
      border-radius: 14px;
      padding: 12px 10px;
      text-align: center;
      transition: transform 0.15s ease;
      cursor: pointer;
    }
    .stat-box:hover { transform: translateY(-2px); }
    .stat-num { font-size: 1.45rem; font-weight: 700; line-height: 1.2; }
    .stat-label { font-size: 0.72rem; font-weight: 600; margin-top: 3px; opacity: 0.9; }

    .stat-box.total     { background: #f4f7fa; border-color: #d6e0ea; color: var(--primary); }
    .stat-box.hadir     { background: #e8f5e9; border-color: #c8e6c9; color: #1b5e20; }
    .stat-box.ontime    { background: #e0f2f1; border-color: #b2dfdb; color: #00695c; }
    .stat-box.terlambat { background: #fff3e0; border-color: #ffe0b2; color: #e65100; }
    .stat-box.absent    { background: #ffebee; border-color: #ffcdd2; color: #c62828; }
    .stat-box.cuti-box  { background: #e3f2fd; border-color: #bbdefb; color: #1565c0; }

    /* PANEL KONTEN UTAMA */
    .main-panel {
      background: white;
      border-radius: 20px;
      margin: 0 20px 24px 20px;
      padding: 20px;
      box-shadow: 0 4px 20px rgba(0,0,0,0.04);
      flex: 1;
      display: flex;
      flex-direction: column;
    }

    .panel-header-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 10px;
      margin-bottom: 14px;
    }
    .section-title { font-size: 1.05rem; font-weight: 700; color: var(--primary-dark); }
    .source-tag { font-size: 0.73rem; color: #666; background: #f0f4f8; padding: 4px 10px; border-radius: 8px; font-weight: 500; }

    .toolbar-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 16px;
    }
    .pill-tabs {
      display: flex;
      gap: 6px;
      overflow-x: auto;
      padding-bottom: 4px;
      scrollbar-width: none;
    }
    .pill-tabs::-webkit-scrollbar { display: none; }
    .pill-btn {
      border: 1px solid #dde3ea;
      background: #f9fbfd;
      color: #555;
      padding: 7px 14px;
      border-radius: 20px;
      font-size: 0.76rem;
      font-weight: 600;
      cursor: pointer;
      white-space: nowrap;
      transition: all 0.15s ease;
    }
    .pill-btn:hover { border-color: var(--accent); color: var(--primary); }
    .pill-btn.active {
      background: var(--primary);
      color: white;
      border-color: var(--primary);
    }

    .search-filter-row {
      display: flex;
      gap: 8px;
      flex: 1;
      min-width: 260px;
      max-width: 480px;
    }
    .search-input {
      flex: 1;
      padding: 8px 12px;
      border: 1px solid #d5dce2;
      border-radius: 10px;
      font-size: 0.82rem;
      outline: none;
    }
    .search-input:focus { border-color: var(--accent); }
    .pt-filter-select {
      width: 155px;
      padding: 8px 10px;
      border: 1px solid #d5dce2;
      border-radius: 10px;
      font-size: 0.8rem;
      outline: none;
      background: white;
    }

    /* TABEL DESKTOP (Tampil di Tablet/Laptop >= 768px) */
    .desktop-table-wrap {
      display: none;
      overflow-x: auto;
      border: 1px solid #edf1f5;
      border-radius: 14px;
    }
    /* Khusus tabel kloning sheet PENGAJUAN_CUTI tampil juga dengan scroll horizontal di semua layar */
    .sheet-clone-wrap {
      display: block;
      overflow-x: auto;
      border: 1px solid #dce4ec;
      border-radius: 14px;
      background: white;
    }
    .admin-table {
      width: 100%;
      border-collapse: collapse;
      font-size: 0.83rem;
    }
    .admin-table th {
      background: #f4f8fb;
      color: #334e68;
      font-weight: 700;
      text-align: left;
      padding: 12px 14px;
      border-bottom: 2px solid #dde6ef;
      font-size: 0.75rem;
      text-transform: uppercase;
      letter-spacing: 0.3px;
      white-space: nowrap;
    }
    .admin-table td {
      padding: 12px 14px;
      border-bottom: 1px solid #f0f3f6;
      vertical-align: middle;
    }
    .admin-table tr:last-child td { border-bottom: none; }
    .admin-table tr:hover td { background: #f9fcff; }

    .td-emp {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .time-chip {
      display: inline-block;
      font-family: monospace;
      font-size: 0.84rem;
      font-weight: 700;
      padding: 3px 8px;
      border-radius: 6px;
      background: #f0f4f8;
      color: #223;
    }
    .time-chip.late { background: #fff3e0; color: #d84315; border: 1px solid #ffe0b2; }
    .time-chip.ontime { background: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }

    .metric-pill {
      display: inline-flex;
      align-items: center;
      gap: 4px;
      font-weight: 700;
      font-size: 0.84rem;
      padding: 4px 10px;
      border-radius: 8px;
    }
    .metric-hari   { background: #e8f5e9; color: #1b5e20; }
    .metric-jam    { background: #e3f2fd; color: #0d47a1; }
    .metric-lembur { background: #fff3e0; color: #e65100; }
    .metric-cuti   { background: #f3e5f5; color: #6a1b9a; }

    /* TOMBOL AKSI APPROVAL CUTI */
    .approval-actions {
      display: flex;
      gap: 6px;
      align-items: center;
      flex-wrap: nowrap;
    }
    .btn-approve {
      background: #2e7d32;
      color: white;
      border: none;
      padding: 6px 11px;
      border-radius: 8px;
      font-size: 0.74rem;
      font-weight: 600;
      cursor: pointer;
      white-space: nowrap;
      transition: opacity 0.15s;
    }
    .btn-approve:hover { background: #1b5e20; }
    .btn-reject {
      background: #c62828;
      color: white;
      border: none;
      padding: 6px 11px;
      border-radius: 8px;
      font-size: 0.74rem;
      font-weight: 600;
      cursor: pointer;
      white-space: nowrap;
      transition: opacity 0.15s;
    }
    .btn-reject:hover { background: #8e0000; }
    .btn-approve:disabled, .btn-reject:disabled {
      opacity: 0.45;
      cursor: not-allowed;
    }

    /* LIST CARD MOBILE (Tampil di HP < 768px) */
    .mobile-card-list {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .emp-card {
      background: white;
      border: 1px solid #eaeef2;
      border-left: 4px solid #ccc;
      border-radius: 14px;
      padding: 12px 14px;
      display: flex;
      align-items: flex-start;
      gap: 12px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.02);
    }
    .emp-card.type-alpha     { border-left-color: var(--danger); }
    .emp-card.type-cuti      { border-left-color: var(--accent); }
    .emp-card.type-sakit     { border-left-color: var(--warn); }
    .emp-card.type-izin      { border-left-color: #8e24aa; }
    .emp-card.type-hadir     { border-left-color: var(--success); }
    .emp-card.type-terlambat { border-left-color: #f57c00; }

    .emp-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      object-fit: cover;
      border: 1px solid #e0e6ed;
      flex-shrink: 0;
      background: #f5f5f5;
    }
    .emp-info { flex: 1; min-width: 0; }
    .emp-top {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      gap: 8px;
    }
    .emp-name { font-size: 0.9rem; font-weight: 600; color: #222; }
    .emp-meta { font-size: 0.74rem; color: #777; margin-top: 2px; }
    .emp-reason {
      margin-top: 6px;
      font-size: 0.76rem;
      color: #444;
      background: #f8fafd;
      padding: 6px 10px;
      border-radius: 8px;
      line-height: 1.35;
    }

    /* STATUS BADGES */
    .status-badge {
      padding: 4px 10px;
      border-radius: 12px;
      font-size: 0.7rem;
      font-weight: 700;
      white-space: nowrap;
      display: inline-block;
    }
    .badge-alpha     { background: #ffebee; color: #c62828; }
    .badge-cuti      { background: #e3f2fd; color: #1565c0; }
    .badge-sakit     { background: #fff3e0; color: #ef6c00; }
    .badge-izin      { background: #f3e5f5; color: #6a1b9a; }
    .badge-hadir     { background: #e8f5e9; color: #2e7d32; }
    .badge-terlambat { background: #fff3e0; color: #e65100; border: 1px solid #ffcc80; }
    .badge-menunggu  { background: #fff8e1; color: #f57f17; border: 1px solid #ffe082; }
    .badge-disetujui { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
    .badge-ditolak   { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }

    /* TOAST */
    .toast {
      position: fixed;
      top: 20px;
      left: 50%;
      transform: translateX(-50%);
      padding: 12px 22px;
      border-radius: 30px;
      z-index: 3000;
      color: white;
      font-size: 0.86rem;
      font-weight: 600;
      box-shadow: 0 6px 18px rgba(0,0,0,0.22);
      animation: slideDown 0.25s ease;
    }
    @keyframes slideDown { from { top: -50px; opacity: 0; } to { top: 20px; opacity: 1; } }

    /* LOADER & EMPTY STATE */
    .loader-box, .empty-box {
      text-align: center;
      padding: 45px 20px;
      color: #666;
      font-size: 0.88rem;
    }
    .empty-box {
      background: #fafbfc;
      border: 1px dashed #d8e0e8;
      border-radius: 14px;
    }
    .spinner {
      width: 32px;
      height: 32px;
      border: 3px solid #f0f2f5;
      border-top: 3px solid var(--accent);
      border-radius: 50%;
      animation: spin 0.8s linear infinite;
      margin: 0 auto 12px auto;
    }
    @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

    .footer-bar {
      text-align: center;
      padding: 16px 24px 28px 24px;
      display: flex;
      justify-content: center;
      gap: 28px;
    }

    /* MODAL OVERLAY & BOX (SLIP GAJI & DIALOG ADMIN) */
    .modal-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(0, 0, 0, 0.55);
      z-index: 2500;
      display: none;
      justify-content: center;
      align-items: center;
      padding: 16px;
      backdrop-filter: blur(2px);
    }
    .modal-box {
      background: #ffffff;
      width: 100%;
      border-radius: 16px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, 0.25);
      animation: modalFadeIn 0.25s ease;
      overflow-y: auto;
    }
    @keyframes modalFadeIn {
      from { transform: scale(0.96); opacity: 0; }
      to   { transform: scale(1); opacity: 1; }
    }

    /* SLIP GAJI DOKUMEN & CETAK PDF */
    .slip-doc-wrapper {
      background: white;
      border: 1px solid #dce4ec;
      border-radius: 12px;
      padding: 24px;
      color: #222;
      font-size: 0.84rem;
      box-shadow: 0 4px 16px rgba(0,0,0,0.04);
    }
    .slip-header-box {
      display: flex;
      align-items: center;
      justify-content: space-between;
      border-bottom: 2px solid #104C74;
      padding-bottom: 12px;
      margin-bottom: 16px;
    }
    .slip-company-name {
      font-size: 1.15rem;
      font-weight: 800;
      color: #104C74;
      letter-spacing: 0.5px;
    }
    .slip-doc-title {
      font-size: 0.88rem;
      font-weight: 700;
      color: #444;
      text-transform: uppercase;
    }
    .slip-meta-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 8px 16px;
      background: #f8fbfe;
      border: 1px solid #e3eef8;
      padding: 12px 14px;
      border-radius: 10px;
      margin-bottom: 16px;
      font-size: 0.8rem;
    }
    .slip-meta-row {
      display: flex;
      justify-content: space-between;
      gap: 8px;
    }
    .slip-meta-label { color: #666; }
    .slip-meta-val { font-weight: 600; color: #222; text-align: right; }
    .slip-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 16px;
      font-size: 0.82rem;
    }
    .slip-table th {
      background: #f0f4f8;
      color: #104C74;
      padding: 8px 10px;
      text-align: left;
      border-top: 1px solid #dde3ea;
      border-bottom: 1px solid #dde3ea;
      font-weight: 700;
    }
    .slip-table td {
      padding: 8px 10px;
      border-bottom: 1px solid #f0f3f6;
    }
    .slip-amount-col {
      text-align: right;
      font-family: monospace;
      font-size: 0.86rem;
    }
    .slip-thp-box {
      background: #e8f5e9;
      border: 1px solid #a5d6a7;
      border-radius: 10px;
      padding: 12px 16px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 16px;
    }
    .slip-thp-title { font-weight: 700; color: #1b5e20; font-size: 0.95rem; }
    .slip-thp-val { font-size: 1.3rem; font-weight: 800; color: #1b5e20; font-family: monospace; }
    .slip-signature-grid {
      display: grid;
      grid-template-columns: 1fr 1fr;
      text-align: center;
      margin-top: 24px;
      font-size: 0.78rem;
      padding-top: 12px;
    }
    .slip-sign-space { height: 48px; }
    .slip-sign-name { font-weight: 700; border-top: 1px solid #333; display: inline-block; min-width: 130px; padding-top: 4px; }

    @media print {
      body * { visibility: hidden !important; }
      #admin-slip-content, #admin-slip-content * { visibility: visible !important; }
      #admin-slip-content {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        padding: 20px !important;
        background: white !important;
        border: none !important;
        box-shadow: none !important;
      }
      .no-print { display: none !important; }
    }

    @media (max-width: 600px) {
      .admin-nav-btn { flex-direction: column; gap: 4px; padding: 10px 6px; font-size: 0.72rem; }
    }

    /* MEDIA QUERIES UNTUK TABLET & LAPTOP / DESKTOP */
    @media (min-width: 768px) {
      .dashboard-header { padding: 34px 36px 76px 36px; }
      .admin-nav-bar { margin: -48px 32px 20px 32px; padding: 10px; gap: 12px; }
      .admin-nav-btn { font-size: 0.88rem; padding: 13px 16px; }
      .summary-card { margin: 0 32px 22px 32px; padding: 22px 26px; }
      .main-panel { margin: 0 32px 28px 32px; padding: 24px 28px; }
      .stat-grid { grid-template-columns: repeat(5, 1fr); gap: 14px; }
      .stat-grid-4 { grid-template-columns: repeat(4, 1fr); gap: 14px; }
      .active-day-banner { display: block; }
      .desktop-table-wrap { display: block; }
      .mobile-card-list { display: none; }
    }
  </style>
</head>
<body>

  <div class="container">

    <!-- HEADER ADMIN -->
    <div class="dashboard-header">
      <div class="header-inner">
        <div>
          <div style="margin-bottom:6px;">
            <span class="admin-role-badge">🛡️ ADMIN DASHBOARD • HR MANAGEMENT PORTAL</span>
          </div>
          <div class="user-name" id="admin-name">Administrator</div>
          <div style="margin-top:4px;">
            <span class="pt-badge" id="admin-company">MINERIUM GROUP</span>
          </div>
        </div>

        <div class="header-right">
          <div class="active-day-banner">
            <div class="day-label">Hari &amp; Tanggal Aktif</div>
            <div class="day-val" id="header-full-date">...</div>
          </div>
          <div class="profile-img-box">
            <img id="admin-img" src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="Admin">
          </div>
        </div>
      </div>
    </div>

    <!-- MENU NAVIGASI UTAMA ADMIN (4 FITUR UTAMA) -->
    <div class="admin-nav-bar">
      <button type="button" class="admin-nav-btn active" id="nav-btn-harian" onclick="switchAdminMenu('harian')">
        <span class="nav-icon">🕒</span>
        <span>Kehadiran Harian</span>
      </button>
      <button type="button" class="admin-nav-btn" id="nav-btn-totalan" onclick="switchAdminMenu('totalan')">
        <span class="nav-icon">📊</span>
        <span>Total Kehadiran</span>
      </button>
      <button type="button" class="admin-nav-btn" id="nav-btn-cuti" onclick="switchAdminMenu('cuti')">
        <span class="nav-icon">📝</span>
        <span>Approval</span>
        <span class="nav-badge" id="nav-cuti-badge" style="display:none;">0</span>
      </button>
      <button type="button" class="admin-nav-btn" id="nav-btn-gaji" onclick="switchAdminMenu('gaji')">
        <span class="nav-icon">💰</span>
        <span>Input Gaji</span>
      </button>
    </div>

    <!-- ===================================================================
         MODUL 1: MONITORING KEHADIRAN HARIAN (DB_ABSENSI & MASTER_KARYAWAN)
         =================================================================== -->
    <div id="admin-section-harian" class="admin-view-section active">
      <div class="summary-card">
        <div class="summary-top-bar">
          <div class="date-control-group">
            <div>
              <div style="font-size:0.7rem; color:#777; font-weight:600; text-transform:uppercase;">Pilih Tanggal Kehadiran</div>
              <input type="date" id="filter-date" class="date-picker-input" onchange="onDateChange()">
            </div>
            <div>
              <div style="font-size:0.7rem; color:#777; font-weight:500;">Hari Monitoring</div>
              <div class="full-date-text" id="card-full-date">...</div>
            </div>
          </div>

          <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span class="late-rule-badge">⏱️ Batas Jam Masuk: 08:20 (&gt; 08:20 = Terlambat)</span>
            <span class="late-rule-badge">🔒 Auto Check-Out: 17:30</span>
            <button class="btn-refresh" onclick="loadAdminDashboard()">
              <span>↻</span> Refresh Harian
            </button>
          </div>
        </div>

        <div class="stat-grid">
          <div class="stat-box total" onclick="setFilterTab('all')">
            <div class="stat-num" id="stat-total">-</div>
            <div class="stat-label">Total Karyawan</div>
          </div>
          <div class="stat-box hadir" onclick="setFilterTab('hadir')">
            <div class="stat-num" id="stat-hadir">-</div>
            <div class="stat-label">Total Check-In</div>
          </div>
          <div class="stat-box ontime" onclick="setFilterTab('ontime')">
            <div class="stat-num" id="stat-ontime">-</div>
            <div class="stat-label">Tepat Waktu (≤ 08:20)</div>
          </div>
          <div class="stat-box terlambat" onclick="setFilterTab('terlambat')">
            <div class="stat-num" id="stat-terlambat">-</div>
            <div class="stat-label">Terlambat (&gt; 08:20)</div>
          </div>
          <div class="stat-box absent" onclick="setFilterTab('all-absent')">
            <div class="stat-num" id="stat-absent">-</div>
            <div class="stat-label">Tidak Masuk / Cuti</div>
          </div>
        </div>
      </div>

      <div class="main-panel">
        <div class="panel-header-row">
          <div class="section-title" id="panel-title">Status Kehadiran Hari Ini</div>
          <span class="source-tag" id="source-sheet-label">Sinkronisasi: DB_ABSENSI &amp; MASTER_KARYAWAN</span>
        </div>

        <div class="toolbar-row">
          <div class="pill-tabs">
            <button class="pill-btn active" id="tab-all" onclick="setFilterTab('all')">
              Semua (<span id="count-all">0</span>)
            </button>
            <button class="pill-btn" id="tab-hadir" onclick="setFilterTab('hadir')">
              Sudah Check-In (<span id="count-hadir">0</span>)
            </button>
            <button class="pill-btn" id="tab-terlambat" onclick="setFilterTab('terlambat')">
              Terlambat &gt; 08:20 (<span id="count-terlambat">0</span>)
            </button>
            <button class="pill-btn" id="tab-all-absent" onclick="setFilterTab('all-absent')">
              Tidak Masuk (<span id="count-all-absent">0</span>)
            </button>
            <button class="pill-btn" id="tab-cuti" onclick="setFilterTab('cuti')">
              Cuti / Sakit (<span id="count-cuti">0</span>)
            </button>
            <button class="pill-btn" id="tab-alpha" onclick="setFilterTab('alpha')">
              Tanpa Ket. (<span id="count-alpha">0</span>)
            </button>
          </div>

          <div class="search-filter-row">
            <input type="text" id="search-emp" class="search-input" placeholder="🔍 Cari nama karyawan / divisi..." oninput="renderAttendanceList()">
            <select id="filter-pt" class="pt-filter-select" onchange="renderAttendanceList()">
              <option value="">Semua PT</option>
            </select>
          </div>
        </div>

        <div id="attendance-container">
          <div class="loader-box">
            <div class="spinner"></div>
            <p>Memuat data kehadiran realtime dari DB_ABSENSI...</p>
          </div>
        </div>
      </div>
    </div>

    <!-- ===================================================================
         MODUL 2: REKAP TOTAL KEHADIRAN KARYAWAN (SHEET "TOTALAN")
         Kolom A (Nama), Kolom D (Total Hari Kerja), Kolom E (Total Jam Kerja),
         Kolom F (Lembur), Kolom G (Jatah Cuti)
         =================================================================== -->
    <div id="admin-section-totalan" class="admin-view-section">
      <div class="summary-card">
        <div class="summary-top-bar">
          <div>
            <div style="font-size:0.72rem; color:#777; font-weight:600; text-transform:uppercase;">Sumber Data Rekapitulasi</div>
            <div class="full-date-text">Sheet <span style="color:var(--primary);">TOTALAN</span></div>
          </div>
          <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span class="late-rule-badge" style="background:#e3f2fd; color:#0d47a1; border-color:#bbdefb;">
              📋 Kol A: Nama • Kol D: Hari Kerja • Kol E: Jam Kerja • Kol F: Lembur • Kol G: Jatah Cuti
            </span>
            <button class="btn-refresh" onclick="loadAdminTotalan(true)">
              <span>↻</span> Refresh Totalan
            </button>
          </div>
        </div>

        <div class="stat-grid-4">
          <div class="stat-box total">
            <div class="stat-num" id="tot-stat-karyawan">-</div>
            <div class="stat-label">Total Karyawan Terdata</div>
          </div>
          <div class="stat-box hadir">
            <div class="stat-num" id="tot-stat-hari">-</div>
            <div class="stat-label">Rata-rata Hari Kerja</div>
          </div>
          <div class="stat-box terlambat">
            <div class="stat-num" id="tot-stat-lembur">-</div>
            <div class="stat-label">Total Akumulasi Lembur</div>
          </div>
          <div class="stat-box cuti-box">
            <div class="stat-num" id="tot-stat-cuti">-</div>
            <div class="stat-label">Total Kuota / Jatah Cuti</div>
          </div>
        </div>
      </div>

      <div class="main-panel">
        <div class="panel-header-row">
          <div class="section-title">Rekap Total Kehadiran Masing-Masing Karyawan</div>
          <span class="source-tag" id="totalan-sheet-label">Sheet: TOTALAN</span>
        </div>

        <div class="toolbar-row">
          <div class="search-filter-row" style="max-width:100%; flex:1;">
            <input type="text" id="search-totalan" class="search-input" placeholder="🔍 Cari nama karyawan / PT / Divisi..." oninput="renderTotalanList()">
            <select id="sort-totalan" class="pt-filter-select" style="width:210px;" onchange="renderTotalanList()">
              <option value="name-asc">Urut: Nama (A - Z)</option>
              <option value="hari-desc">Urut: Hari Kerja Tertinggi</option>
              <option value="hari-asc">Urut: Hari Kerja Terendah</option>
              <option value="lembur-desc">Urut: Lembur Tertinggi</option>
              <option value="cuti-desc">Urut: Jatah Cuti Tertinggi</option>
            </select>
          </div>
        </div>

        <div id="totalan-container">
          <div class="loader-box">
            <div class="spinner"></div>
            <p>Memuat data rekap kehadiran dari sheet <b>TOTALAN</b>...</p>
          </div>
        </div>
      </div>
    </div>

    <!-- ===================================================================
         MODUL 3: APPROVAL PENGAJUAN CUTI / IZIN & LEMBUR
         =================================================================== -->
    <div id="admin-section-cuti" class="admin-view-section">
      <div class="summary-card">
        <div class="summary-top-bar">
          <div>
            <div style="font-size:0.72rem; color:#777; font-weight:600; text-transform:uppercase;">Manajemen Persetujuan Cuti, Izin Kehadiran &amp; Lembur</div>
            <div class="full-date-text">Sheet <span style="color:var(--primary);">PENGAJUAN_CUTI</span>, <span style="color:var(--accent);">IZIN_KEHADIRAN</span> &amp; <span style="color:var(--primary);">DB_ABSENSI</span></div>
          </div>
          <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span class="late-rule-badge" style="background:#e8f5e9; color:#2e7d32; border-color:#c8e6c9;">
              🔔 Saat disetujui, otomatis mengirim Notifikasi ke Dashboard User
            </span>
            <span class="late-rule-badge" style="background:#fff3e0; color:#e65100; border-color:#ffe0b2;">
              ⏰ Auto-Tolak 1x24 Jam jika tanpa tindakan Admin
            </span>
            <button class="btn-refresh" id="btn-refresh-approval" onclick="refreshActiveApprovalTab()">
              <span>↻</span> Refresh
            </button>
          </div>
        </div>

        <!-- SUB-TAB SWITCHER: CUTI vs IZIN KEHADIRAN vs LEMBUR -->
        <div style="display:flex; gap:0; flex-wrap:wrap; border-bottom:2px solid #e0e0e0; margin-bottom:16px; margin-top:4px;">
          <button id="approval-subtab-cuti" onclick="switchApprovalSubTab('cuti', true)"
            style="padding:9px 18px; border:none; border-bottom:3px solid var(--primary); background:none; font-weight:700; color:var(--primary); cursor:pointer; font-size:0.86rem; display:flex; align-items:center; gap:6px;">
            🏖️ Cuti
            <span id="approval-cuti-badge" style="background:var(--primary); color:white; border-radius:12px; padding:1px 7px; font-size:0.72rem; display:none;">0</span>
          </button>
          <button id="approval-subtab-izin" onclick="switchApprovalSubTab('izin', true)"
            style="padding:9px 18px; border:none; border-bottom:3px solid transparent; background:none; font-weight:600; color:#777; cursor:pointer; font-size:0.86rem; display:flex; align-items:center; gap:6px;">
            📝 Izin Kehadiran
            <span id="approval-izin-badge" style="background:var(--accent); color:white; border-radius:12px; padding:1px 7px; font-size:0.72rem; display:none;">0</span>
          </button>
          <button id="approval-subtab-lembur" onclick="switchApprovalSubTab('lembur', true)"
            style="padding:9px 18px; border:none; border-bottom:3px solid transparent; background:none; font-weight:600; color:#777; cursor:pointer; font-size:0.86rem; display:flex; align-items:center; gap:6px;">
            ⏱️ Lembur
            <span id="approval-lembur-badge" style="background:#e65100; color:white; border-radius:12px; padding:1px 7px; font-size:0.72rem; display:none;">0</span>
          </button>
        </div>

        <!-- PANEL CUTI -->
        <div id="approval-panel-cuti">
          <div class="stat-grid-4">
            <div class="stat-box total" onclick="setCutiFilterTab('ALL')">
              <div class="stat-num" id="cuti-stat-total">-</div>
              <div class="stat-label">Total Pengajuan Cuti</div>
            </div>
            <div class="stat-box terlambat" onclick="setCutiFilterTab('MENUNGGU')">
              <div class="stat-num" id="cuti-stat-menunggu">-</div>
              <div class="stat-label">⏳ Menunggu Approval</div>
            </div>
            <div class="stat-box hadir" onclick="setCutiFilterTab('DISETUJUI')">
              <div class="stat-num" id="cuti-stat-disetujui">-</div>
              <div class="stat-label">✅ Disetujui / Diterima</div>
            </div>
            <div class="stat-box absent" onclick="setCutiFilterTab('DITOLAK')">
              <div class="stat-num" id="cuti-stat-ditolak">-</div>
              <div class="stat-label">❌ Ditolak</div>
            </div>
          </div>
        </div>

        <!-- PANEL IZIN KEHADIRAN -->
        <div id="approval-panel-izin" style="display:none;">
          <div class="stat-grid-4">
            <div class="stat-box total" onclick="setIzinFilterTab('ALL')">
              <div class="stat-num" id="izin-stat-total">-</div>
              <div class="stat-label">Total Izin Kehadiran</div>
            </div>
            <div class="stat-box terlambat" onclick="setIzinFilterTab('MENUNGGU')">
              <div class="stat-num" id="izin-stat-menunggu">-</div>
              <div class="stat-label">⏳ Menunggu Approval</div>
            </div>
            <div class="stat-box hadir" onclick="setIzinFilterTab('DISETUJUI')">
              <div class="stat-num" id="izin-stat-disetujui">-</div>
              <div class="stat-label">✅ Disetujui / Diterima</div>
            </div>
            <div class="stat-box absent" onclick="setIzinFilterTab('DITOLAK')">
              <div class="stat-num" id="izin-stat-ditolak">-</div>
              <div class="stat-label">❌ Ditolak</div>
            </div>
          </div>
        </div>

        <!-- PANEL LEMBUR -->
        <div id="approval-panel-lembur" style="display:none;">
          <div class="stat-grid-4">
            <div class="stat-box total" onclick="setLemburFilterTab('ALL')">
              <div class="stat-num" id="lembur-stat-total">-</div>
              <div class="stat-label">Total Pengajuan Lembur</div>
            </div>
            <div class="stat-box terlambat" onclick="setLemburFilterTab('MENUNGGU')">
              <div class="stat-num" id="lembur-stat-menunggu">-</div>
              <div class="stat-label">⏳ Menunggu Approval</div>
            </div>
            <div class="stat-box hadir" onclick="setLemburFilterTab('DISETUJUI')">
              <div class="stat-num" id="lembur-stat-disetujui">-</div>
              <div class="stat-label">✅ Disetujui</div>
            </div>
            <div class="stat-box absent" onclick="setLemburFilterTab('DITOLAK')">
              <div class="stat-num" id="lembur-stat-ditolak">-</div>
              <div class="stat-label">❌ Ditolak</div>
            </div>
          </div>
        </div>
      </div>

      <!-- MAIN PANEL CUTI -->
      <div class="main-panel" id="main-panel-cuti">
        <div class="panel-header-row">
          <div class="section-title">🏖️ Tabel Data Pengajuan Cuti</div>
          <span class="source-tag" id="cuti-sheet-label">Sheet: PENGAJUAN_CUTI</span>
        </div>

        <div class="toolbar-row">
          <div class="pill-tabs">
            <button class="pill-btn active" id="cuti-tab-ALL" onclick="setCutiFilterTab('ALL')">
              Semua (<span id="cuti-cnt-ALL">0</span>)
            </button>
            <button class="pill-btn" id="cuti-tab-MENUNGGU" onclick="setCutiFilterTab('MENUNGGU')">
              ⏳ Menunggu (<span id="cuti-cnt-MENUNGGU">0</span>)
            </button>
            <button class="pill-btn" id="cuti-tab-DISETUJUI" onclick="setCutiFilterTab('DISETUJUI')">
              ✅ Disetujui (<span id="cuti-cnt-DISETUJUI">0</span>)
            </button>
            <button class="pill-btn" id="cuti-tab-DITOLAK" onclick="setCutiFilterTab('DITOLAK')">
              ❌ Ditolak (<span id="cuti-cnt-DITOLAK">0</span>)
            </button>
          </div>

          <div class="search-filter-row">
            <input type="text" id="search-cuti" class="search-input" placeholder="🔍 Cari nama pemohon / alasan / PT..." oninput="renderPengajuanCutiList()">
          </div>
        </div>

        <div id="pengajuan-cuti-container">
          <div class="loader-box">
            <div class="spinner"></div>
            <p>Memuat data dari sheet <b>PENGAJUAN_CUTI</b>...</p>
          </div>
        </div>
      </div>

      <!-- MAIN PANEL IZIN KEHADIRAN -->
      <div class="main-panel" id="main-panel-izin" style="display:none;">
        <div class="panel-header-row">
          <div class="section-title">📝 Tabel Data Pengajuan Izin Kehadiran</div>
          <span class="source-tag" id="izin-sheet-label">Sheet: IZIN_KEHADIRAN</span>
        </div>

        <div class="toolbar-row">
          <div class="pill-tabs">
            <button class="pill-btn active" id="izin-tab-ALL" onclick="setIzinFilterTab('ALL')">
              Semua (<span id="izin-cnt-ALL">0</span>)
            </button>
            <button class="pill-btn" id="izin-tab-MENUNGGU" onclick="setIzinFilterTab('MENUNGGU')">
              ⏳ Menunggu (<span id="izin-cnt-MENUNGGU">0</span>)
            </button>
            <button class="pill-btn" id="izin-tab-DISETUJUI" onclick="setIzinFilterTab('DISETUJUI')">
              ✅ Disetujui (<span id="izin-cnt-DISETUJUI">0</span>)
            </button>
            <button class="pill-btn" id="izin-tab-DITOLAK" onclick="setIzinFilterTab('DITOLAK')">
              ❌ Ditolak (<span id="izin-cnt-DITOLAK">0</span>)
            </button>
          </div>

          <div class="search-filter-row">
            <input type="text" id="search-izin" class="search-input" placeholder="🔍 Cari nama / jenis izin / alasan / PT..." oninput="renderPengajuanIzinList()">
          </div>
        </div>

        <div id="pengajuan-izin-container">
          <div class="loader-box">
            <div class="spinner"></div>
            <p>Memuat data dari sheet <b>IZIN_KEHADIRAN</b>...</p>
          </div>
        </div>
      </div>

      <!-- MAIN PANEL LEMBUR -->
      <div class="main-panel" id="main-panel-lembur" style="display:none;">
        <div class="panel-header-row">
          <div class="section-title">⏱️ Tabel Pengajuan Lembur (DB_ABSENSI · Tipe LEMBUR)</div>
          <span class="source-tag">Sheet: DB_ABSENSI</span>
        </div>

        <div class="toolbar-row">
          <div class="pill-tabs">
            <button class="pill-btn active" id="lembur-tab-ALL" onclick="setLemburFilterTab('ALL')">
              Semua (<span id="lembur-cnt-ALL">0</span>)
            </button>
            <button class="pill-btn" id="lembur-tab-MENUNGGU" onclick="setLemburFilterTab('MENUNGGU')">
              ⏳ Menunggu (<span id="lembur-cnt-MENUNGGU">0</span>)
            </button>
            <button class="pill-btn" id="lembur-tab-DISETUJUI" onclick="setLemburFilterTab('DISETUJUI')">
              ✅ Disetujui (<span id="lembur-cnt-DISETUJUI">0</span>)
            </button>
            <button class="pill-btn" id="lembur-tab-DITOLAK" onclick="setLemburFilterTab('DITOLAK')">
              ❌ Ditolak (<span id="lembur-cnt-DITOLAK">0</span>)
            </button>
          </div>

          <div class="search-filter-row">
            <input type="text" id="search-lembur" class="search-input" placeholder="🔍 Cari nama / keterangan / PT..." oninput="renderPengajuanLemburList()">
          </div>
        </div>

        <div id="pengajuan-lembur-container">
          <div class="loader-box">
            <div class="spinner"></div>
            <p>Memuat data lembur...</p>
          </div>
        </div>
      </div>
    </div>

    <!-- ===================================================================
         MODUL 4: INPUT & DATA GAJI KARYAWAN (SHEET "GAJI")
         Kolom A : Nama Karyawan
         Kolom B : Pokok
         Kolom C : Tunjangan
         Kolom D : Potongan
         Kolom E : Take Home Pay
         =================================================================== -->
    <div id="admin-section-gaji" class="admin-view-section">
      <div class="summary-card">
        <div class="summary-top-bar">
          <div>
            <div style="font-size:0.72rem; color:#777; font-weight:600; text-transform:uppercase;">Manajemen Penggajian Karyawan</div>
            <div class="full-date-text">Terhubung Langsung dengan Sheet <span style="color:var(--primary);">GAJI</span></div>
          </div>
          <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span class="late-rule-badge" style="background:#e8f5e9; color:#2e7d32; border-color:#a5d6a7;">
              💰 Kol A: Nama &bull; Kol B: Pokok &bull; Kol C: Tunjangan &bull; Kol D: Potongan &bull; Kol E: THP
            </span>
            <button class="btn-refresh" onclick="loadAdminGaji(true)">
              <span>↻</span> Refresh Sheet GAJI
            </button>
          </div>
        </div>

        <div class="stat-grid-4">
          <div class="stat-box total">
            <div class="stat-num" id="gaji-stat-total">-</div>
            <div class="stat-label">Total Data Gaji Terinput</div>
          </div>
          <div class="stat-box hadir">
            <div class="stat-num" id="gaji-stat-thp" style="font-size:1.15rem;">Rp 0</div>
            <div class="stat-label">Total Akumulasi THP Disalurkan</div>
          </div>
          <div class="stat-box cuti-box">
            <div class="stat-num" id="gaji-stat-avg" style="font-size:1.15rem;">Rp 0</div>
            <div class="stat-label">Rata-rata THP Karyawan</div>
          </div>
          <div class="stat-box terlambat">
            <div class="stat-num" id="gaji-stat-emp-count">-</div>
            <div class="stat-label">Karyawan Terdaftar (Master)</div>
          </div>
        </div>
      </div>

      <!-- PANEL FORM INPUT GAJI -->
      <div class="main-panel" style="margin-bottom:18px;">
        <div class="panel-header-row">
          <div>
            <div class="section-title">📝 Form Input Gaji Karyawan</div>
            <div style="font-size:0.75rem; color:#666; margin-top:2px;">
              Input data gaji akan langsung tersimpan di Sheet <b>GAJI</b> (Kolom A s/d E) dan dapat diunduh slip PDF oleh karyawan.
            </div>
          </div>
        </div>

        <form id="form-input-gaji" onsubmit="event.preventDefault(); submitAdminGaji();">
          <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px; margin-bottom:14px;">
            <!-- Kolom A: Nama Karyawan -->
            <div>
              <label style="display:block; font-size:0.78rem; font-weight:700; color:#333; margin-bottom:4px;">
                Nama Karyawan <span style="color:red;">*</span>
              </label>
              <input type="text" id="gaji-admin-nama" list="adminGajiEmpList" class="search-input" style="width:100%; padding:9px 12px;" placeholder="Pilih atau ketik nama karyawan..." autocomplete="off" oninput="onAdminGajiEmpChange()" onchange="onAdminGajiEmpChange()" required>
              <datalist id="adminGajiEmpList"></datalist>
              <div id="gaji-emp-master-badge" style="font-size:0.7rem; color:#666; margin-top:4px;">Pilih karyawan untuk auto-isi tunjangan tetap &amp; BPJS dari MASTER_KARYAWAN.</div>
            </div>

            <!-- Periode Gaji (Kolom F) -->
            <div>
              <label style="display:block; font-size:0.78rem; font-weight:700; color:#333; margin-bottom:4px;">
                Periode Gaji <span style="color:red;">*</span>
              </label>
              <input type="text" id="gaji-admin-periode" class="search-input" style="width:100%; padding:9px 12px;" placeholder="Contoh: November 2026" required>
            </div>

            <!-- Kolom B: Gaji Pokok -->
            <div>
              <label style="display:block; font-size:0.78rem; font-weight:700; color:#333; margin-bottom:4px;">
                Gaji Pokok (IDR) <span style="color:red;">*</span>
              </label>
              <input type="number" id="gaji-admin-pokok" class="search-input" style="width:100%; padding:9px 12px;" min="0" step="1000" placeholder="Contoh: 5000000" oninput="calcAdminGajiTHP()" required>
            </div>
          </div>

          <!-- RINCIAN TUNJANGAN (KOLOM C) -->
          <div style="background:#f4fbf4; border:1px solid #c8e6c9; border-radius:10px; padding:12px 14px; margin-bottom:14px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; gap:6px;">
              <div style="font-weight:700; color:#2e7d32; font-size:0.83rem; display:flex; align-items:center; gap:6px;">
                <span>🎁</span> Rincian Tunjangan Karyawan (Total tersimpan di Kolom C)
              </div>
              <div style="font-size:0.78rem; background:#e8f5e9; color:#2e7d32; padding:3px 10px; border-radius:20px; font-weight:700; border:1px solid #a5d6a7;">
                Total Tunjangan: <span id="gaji-total-tunjangan-display">Rp 0</span>
              </div>
            </div>

            <!-- Field tersembunyi untuk total tunjangan (Kolom C) & tunjangan tetap auto dari MASTER_KARYAWAN -->
            <input type="hidden" id="gaji-admin-tunjangan" value="0">
            <input type="hidden" id="gaji-tunjangan-keahlian" value="0">
            <input type="hidden" id="gaji-tunjangan-jabatan" value="0">

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(195px, 1fr)); gap:10px;">
              <div>
                <label style="display:block; font-size:0.74rem; font-weight:600; color:#444; margin-bottom:3px;">
                  🚌 Tunjangan Transport (IDR)
                </label>
                <input type="number" id="gaji-tunjangan-transport" class="search-input" style="width:100%; padding:8px 10px; background:#fff;" min="0" step="1000" placeholder="Contoh: 300000" oninput="calcAdminGajiTHP()" value="0">
              </div>

              <div>
                <label style="display:block; font-size:0.74rem; font-weight:600; color:#444; margin-bottom:3px;">
                  🍱 Tunjangan Makan (IDR)
                </label>
                <input type="number" id="gaji-tunjangan-makan" class="search-input" style="width:100%; padding:8px 10px; background:#fff;" min="0" step="1000" placeholder="Contoh: 500000" oninput="calcAdminGajiTHP()" value="0">
              </div>

              <div>
                <label style="display:block; font-size:0.74rem; font-weight:600; color:#444; margin-bottom:3px;">
                  🏆 Tunjangan Kehadiran (IDR)
                </label>
                <input type="number" id="gaji-tunjangan-kehadiran" class="search-input" style="width:100%; padding:8px 10px; background:#fff;" min="0" step="1000" placeholder="Contoh: 200000" oninput="calcAdminGajiTHP()" value="0">
              </div>

              <div>
                <label style="display:block; font-size:0.74rem; font-weight:600; color:#444; margin-bottom:3px;">
                  ⏱️ Tunjangan Lembur (IDR)
                </label>
                <input type="number" id="gaji-tunjangan-lembur" class="search-input" style="width:100%; padding:8px 10px; background:#fff;" min="0" step="1000" placeholder="0" oninput="calcAdminGajiTHP()" value="0">
              </div>

              <div>
                <label style="display:block; font-size:0.74rem; font-weight:600; color:#444; margin-bottom:3px;">
                  🦺 Tunjangan Lapangan (IDR)
                </label>
                <input type="number" id="gaji-tunjangan-lapangan" class="search-input" style="width:100%; padding:8px 10px; background:#fff;" min="0" step="1000" placeholder="0" oninput="calcAdminGajiTHP()" value="0">
              </div>
            </div>
          </div>

          <!-- RINCIAN POTONGAN (KOLOM D) -->
          <div style="background:#fffafa; border:1px solid #ffcdd2; border-radius:10px; padding:12px 14px; margin-bottom:14px;">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; gap:6px;">
              <div style="font-weight:700; color:#c62828; font-size:0.83rem; display:flex; align-items:center; gap:6px;">
                <span>✂️</span> Rincian Potongan Gaji (Total tersimpan di Kolom D)
              </div>
              <div style="font-size:0.78rem; background:#ffebee; color:#c62828; padding:3px 10px; border-radius:20px; font-weight:700; border:1px solid #ffcdd2;">
                Total Potongan: <span id="gaji-total-potongan-display">Rp 0</span>
              </div>
            </div>

            <!-- Field tersembunyi untuk total potongan (Kolom D) -->
            <input type="hidden" id="gaji-admin-potongan" value="0">

            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(195px, 1fr)); gap:10px;">
              <div>
                <label style="display:block; font-size:0.74rem; font-weight:600; color:#444; margin-bottom:3px;">
                  Potongan BPJS TK (IDR)
                </label>
                <input type="number" id="gaji-potongan-bpjs-kt" class="search-input" style="width:100%; padding:8px 10px; background:#fff;" min="0" step="any" placeholder="0" oninput="calcAdminGajiTHP()" value="0">
              </div>

              <div>
                <label style="display:block; font-size:0.74rem; font-weight:600; color:#444; margin-bottom:3px;">
                  Potongan BPJS Kesehatan (IDR)
                </label>
                <input type="number" id="gaji-potongan-bpjs-kes" class="search-input" style="width:100%; padding:8px 10px; background:#fff;" min="0" step="any" placeholder="0" oninput="calcAdminGajiTHP()" value="0">
              </div>

              <div>
                <label style="display:block; font-size:0.74rem; font-weight:600; color:#444; margin-bottom:3px;">
                  Hutang / Kasbon / Pinjaman (IDR)
                </label>
                <input type="number" id="gaji-potongan-hutang" class="search-input" style="width:100%; padding:8px 10px; background:#fff;" min="0" step="1000" placeholder="Contoh: 500000" oninput="calcAdminGajiTHP()" value="0">
              </div>

              <div>
                <label style="display:block; font-size:0.74rem; font-weight:600; color:#444; margin-bottom:3px;">
                  Potongan Lain-lain (IDR)
                </label>
                <input type="number" id="gaji-potongan-lainnya" class="search-input" style="width:100%; padding:8px 10px; background:#fff;" min="0" step="1000" placeholder="0" oninput="calcAdminGajiTHP()" value="0">
              </div>

              <div>
                <label style="display:block; font-size:0.74rem; font-weight:600; color:#444; margin-bottom:3px;">
                  Keterangan Potongan (Opsional)
                </label>
                <input type="text" id="gaji-potongan-ket" class="search-input" style="width:100%; padding:8px 10px; background:#fff;" placeholder="Contoh: Cicilan kasbon ke-2">
              </div>
            </div>
          </div>

          <!-- KOLOM E: TAKE HOME PAY (OTOMATIS) -->
          <div style="margin-bottom:14px;">
            <label style="display:block; font-size:0.78rem; font-weight:700; color:#1b5e20; margin-bottom:4px;">
              Take Home Pay (Kolom E) &bull; Otomatis Dihitung
            </label>
            <input type="text" id="gaji-admin-thp-display" class="search-input" style="width:100%; padding:10px 14px; font-weight:800; font-size:1rem; color:#1b5e20; background:#e8f5e9; border-color:#a5d6a7;" value="Rp 0" readonly>
          </div>

          <!-- KOTAK RUMUS KALKULASI REALTIME -->
          <div style="background:#f4f9f4; border:1px solid #c8e6c9; border-radius:10px; padding:10px 14px; margin-bottom:14px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; font-size:0.8rem;">
            <div>
              <b>Kalkulasi THP:</b> <span id="gaji-calc-breakdown">Pokok (Rp 0) + Tunjangan (Rp 0) - Potongan (Rp 0)</span>
            </div>
            <div style="font-weight:800; color:#2e7d32; font-size:0.92rem;" id="gaji-calc-result">
              = Rp 0
            </div>
          </div>

          <div style="display:flex; gap:10px; align-items:center;">
            <button type="submit" class="btn-refresh" id="btn-save-gaji" style="background:#2e7d32; padding:11px 22px; font-size:0.86rem;">
              <span>💾</span> Simpan ke Sheet GAJI
            </button>
            <button type="button" class="btn-refresh" style="background:#6c757d; padding:11px 16px; font-size:0.86rem;" onclick="resetAdminGajiForm()">
              <span>↻</span> Bersihkan Form
            </button>
          </div>
        </form>
      </div>

      <!-- PANEL REKAP TABEL SHEET GAJI -->
      <div class="main-panel">
        <div class="panel-header-row">
          <div class="section-title">📋 Data Tersimpan di Sheet GAJI</div>
          <span class="source-tag" id="gaji-sheet-label">Sheet: GAJI</span>
        </div>

        <div class="toolbar-row">
          <div class="search-filter-row" style="max-width:100%; flex:1;">
            <input type="text" id="search-admin-gaji" class="search-input" placeholder="🔍 Cari nama karyawan / periode di sheet GAJI..." oninput="renderAdminGajiList()">
          </div>
        </div>

        <div id="admin-gaji-container">
          <div class="loader-box">
            <div class="spinner"></div>
            <p>Memuat data sheet <b>GAJI</b>...</p>
          </div>
        </div>
      </div>
    </div>

    <!-- MODAL SLIP GAJI DI DASHBOARD ADMIN -->
    <div id="admin-slip-modal" class="modal-overlay" style="display:none; z-index: 2300;" onclick="if(event.target===this)closeAdminSlipModal()">
      <div class="modal-box" style="max-height:92vh; width:100%; max-width:540px; padding:20px; display:flex; flex-direction:column;">
        <div class="no-print" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; padding-bottom:8px; border-bottom:1px solid #eee;">
          <h3 style="color:var(--primary); margin:0; font-size:1.05rem;">📄 Pratinjau Slip Gaji Karyawan</h3>
          <span onclick="closeAdminSlipModal()" style="font-size:1.6rem; cursor:pointer; color:#999; line-height:1;">&times;</span>
        </div>

        <div id="admin-slip-scroll-area" style="overflow-y:auto; flex:1; padding-right:2px; margin-bottom:14px;">
          <div id="admin-slip-content" class="slip-doc-wrapper">
            <div class="slip-header-box">
              <div>
                <div class="slip-company-name" id="adm-slip-company">MINERIUM GROUP</div>
                <div style="font-size:0.75rem; color:#666;">HR &amp; Payroll Management System</div>
              </div>
              <div style="text-align:right;">
                <div class="slip-doc-title">SLIP GAJI</div>
                <div style="font-size:0.72rem; color:#888;">Periode: <b id="adm-slip-periode">-</b></div>
              </div>
            </div>

            <div class="slip-meta-grid">
              <div class="slip-meta-row">
                <span class="slip-meta-label">Nama Karyawan</span>
                <span class="slip-meta-val" id="adm-slip-nama">-</span>
              </div>
              <div class="slip-meta-row">
                <span class="slip-meta-label">Perusahaan (PT)</span>
                <span class="slip-meta-val" id="adm-slip-pt">-</span>
              </div>
              <div class="slip-meta-row">
                <span class="slip-meta-label">Divisi / Bagian</span>
                <span class="slip-meta-val" id="adm-slip-divisi">-</span>
              </div>
              <div class="slip-meta-row">
                <span class="slip-meta-label">Tgl Diterbitkan</span>
                <span class="slip-meta-val" id="adm-slip-tgl">-</span>
              </div>
            </div>

            <table class="slip-table">
              <thead>
                <tr>
                  <th>Komponen Gaji</th>
                  <th style="text-align:right;">Nominal (IDR)</th>
                </tr>
              </thead>
              <tbody id="adm-slip-table-body">
                <tr>
                  <td><b>Gaji Pokok</b></td>
                  <td class="slip-amount-col" id="adm-slip-pokok">Rp 0</td>
                </tr>
                <tr>
                  <td><b>Tunjangan</b></td>
                  <td class="slip-amount-col" id="adm-slip-tunjangan" style="color:#2e7d32;">+ Rp 0</td>
                </tr>
                <tr style="background:#fffcfc;">
                  <td><b>Potongan</b></td>
                  <td class="slip-amount-col" id="adm-slip-potongan" style="color:#c62828;">- Rp 0</td>
                </tr>
              </tbody>
            </table>

            <div class="slip-thp-box">
              <div>
                <div class="slip-thp-title">TAKE HOME PAY (THP)</div>
                <div style="font-size:0.72rem; color:#388e3c;">Total Gaji Bersih Diterima</div>
              </div>
              <div class="slip-thp-val" id="adm-slip-thp">Rp 0</div>
            </div>

            <div class="slip-signature-grid">
              <div>
                <div>Penerima,</div>
                <div class="slip-sign-space"></div>
                <div class="slip-sign-name" id="adm-slip-sign-emp">Karyawan</div>
              </div>
              <div>
                <div>Pengelola Keuangan,</div>
                <div class="slip-sign-space"></div>
                <div class="slip-sign-name">HR &amp; Finance Minerium</div>
              </div>
            </div>
          </div>
        </div>

        <div class="no-print" style="display:flex; gap:8px; flex-wrap:wrap; padding-top:8px; border-top:1px solid #eee;">
          <button type="button" id="btn-admin-download-pdf" class="btn-refresh" style="flex:1; background:#2e7d32; display:flex; align-items:center; justify-content:center; gap:6px; padding:11px; border:none; border-radius:10px; color:white; font-weight:600; cursor:pointer;" onclick="downloadAdminSlipPdf()">
            <span>📥</span> Unduh PDF
          </button>
          <button type="button" class="btn-refresh" style="flex:1; background:var(--primary); display:flex; align-items:center; justify-content:center; gap:6px; padding:11px; border:none; border-radius:10px; color:white; font-weight:600; cursor:pointer;" onclick="printAdminSlip()">
            <span>🖨️</span> Cetak / Print
          </button>
          <button type="button" style="flex:0 0 80px; margin:0; background:#e0e0e0; color:#333; padding:11px; border:none; border-radius:10px; font-weight:600; cursor:pointer;" onclick="closeAdminSlipModal()">
            Tutup
          </button>
        </div>
      </div>
    </div>

    <!-- FOOTER -->
    <div class="footer-bar">
      <span onclick="window.location.href='index.php'" style="color:#555; font-weight:600; font-size:0.86rem; cursor:pointer;">
        ← Ke Portal Absensi Karyawan
      </span>
      <span onclick="logoutAdmin()" style="color:var(--danger); font-weight:600; font-size:0.86rem; cursor:pointer;">
        Keluar Akun Admin
      </span>
    </div>

  </div>

  <script>
    window.MINERIUM_CONFIG = <?= json_encode($clientConfig, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  </script>
  <script src="assets/js/api.js?v=<?= $v ?>"></script>
  <script>
    const ADMIN_SESSION_KEY = 'minerium_admin_session_v1';
    let adminUser = null;
    let activeAdminMenu = 'harian';

    // State Modul 1: Kehadiran Harian
    let dashboardData = { absentList: [], presentList: [] };
    let activeTab = 'all';

    // State Modul 2: Rekap Total Kehadiran (TOTALAN)
    let totalanData = { loaded: false, items: [], summary: {} };

    // State Modul 3a: Approval Cuti (PENGAJUAN_CUTI)
    let pengajuanCutiData = { loaded: false, headers: [], items: [], summary: {} };
    let activeCutiTab = 'ALL';

    // State Modul 3b: Approval Lembur (DB_ABSENSI tipe LEMBUR)
    let pengajuanLemburData = { loaded: false, items: [], summary: {} };
    let activeLemburTab = 'ALL';

    // State Modul 3c: Approval Izin Kehadiran (IZIN_KEHADIRAN)
    let pengajuanIzinData = { loaded: false, sheetName: 'IZIN_KEHADIRAN', headers: [], items: [], summary: {} };
    let activeIzinTab = 'ALL';

    let activeApprovalSubTab = 'cuti'; // 'cuti' | 'izin' | 'lembur'
    let userPickedApprovalSubTab = false;

    // State Modul 4: Data & Input Gaji (GAJI)
    let gajiAdminData = { loaded: false, items: [], employees: [], summary: {} };
    let currentAdminSlip = null;

    function escapeHtml(str) {
      return String(str == null ? '' : str)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function escapeJsStr(str) {
      return escapeHtml(String(str == null ? '' : str).replace(/\\/g, '\\\\').replace(/'/g, "\\'"));
    }

    function showAdminToast(msg, type = 'success') {
      const t = document.createElement('div');
      t.className = 'toast';
      t.textContent = msg;
      t.style.background = type === 'success' ? '#2e7d32' : type === 'warn' ? '#ef6c00' : '#c62828';
      document.body.appendChild(t);
      setTimeout(() => t.remove(), 3200);
    }

    function getTodayJakartaYMD() {
      try {
        return new Intl.DateTimeFormat('en-CA', {
          timeZone: 'Asia/Jakarta',
          year: 'numeric',
          month: '2-digit',
          day: '2-digit'
        }).format(new Date());
      } catch (e) {
        const d = new Date();
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
      }
    }

    function formatIndonesianFullDate(ymdStr) {
      if (!ymdStr || !/^\d{4}-\d{2}-\d{2}$/.test(ymdStr)) return '-';
      const [y, m, d] = ymdStr.split('-').map(Number);
      const dateObj = new Date(y, m - 1, d);
      return dateObj.toLocaleDateString('id-ID', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric'
      });
    }

    function updateDateBanner(ymdStr) {
      const formatted = formatIndonesianFullDate(ymdStr);
      document.getElementById('header-full-date').textContent = formatted;
      document.getElementById('card-full-date').textContent   = formatted;
      document.getElementById('panel-title').textContent      = 'Status Kehadiran — ' + formatted;
    }

    function updateNavCutiBadge(count) {
      const badge = document.getElementById('nav-cuti-badge');
      const num = parseInt(count, 10) || 0;
      if (num > 0) {
        badge.textContent = num;
        badge.style.display = 'inline-block';
      } else {
        badge.style.display = 'none';
      }
    }

    function syncTotalApprovalBadge() {
      const waitCuti   = pengajuanCutiData.loaded   ? (pengajuanCutiData.summary.menunggu   ?? 0) : 0;
      const waitIzin   = pengajuanIzinData.loaded   ? (pengajuanIzinData.summary.menunggu   ?? 0) : 0;
      const waitLembur = pengajuanLemburData.loaded ? (pengajuanLemburData.summary.menunggu ?? 0) : 0;
      if (pengajuanCutiData.loaded || pengajuanIzinData.loaded || pengajuanLemburData.loaded) {
        updateNavCutiBadge(waitCuti + waitIzin + waitLembur);
      }
    }

    function autoFocusPendingApprovalSubTab() {
      if (userPickedApprovalSubTab) return;
      const waitCuti   = pengajuanCutiData.loaded   ? (pengajuanCutiData.summary.menunggu   ?? 0) : 0;
      const waitIzin   = pengajuanIzinData.loaded   ? (pengajuanIzinData.summary.menunggu   ?? 0) : 0;
      const waitLembur = pengajuanLemburData.loaded ? (pengajuanLemburData.summary.menunggu ?? 0) : 0;

      if (waitCuti === 0 && waitIzin > 0 && activeApprovalSubTab !== 'izin') {
        switchApprovalSubTab('izin', false);
      } else if (waitCuti === 0 && waitIzin === 0 && waitLembur > 0 && activeApprovalSubTab !== 'lembur') {
        switchApprovalSubTab('lembur', false);
      }
    }

    // --- NAVIGASI ANTAR 4 MENU UTAMA ADMIN ---
    function switchAdminMenu(menuKey) {
      activeAdminMenu = menuKey;
      ['harian', 'totalan', 'cuti', 'gaji'].forEach(k => {
        const btn = document.getElementById('nav-btn-' + k);
        const sec = document.getElementById('admin-section-' + k);
        if (btn) btn.classList.toggle('active', k === menuKey);
        if (sec) sec.classList.toggle('active', k === menuKey);
      });

      if (menuKey === 'totalan' && !totalanData.loaded) {
        loadAdminTotalan(true);
      } else if (menuKey === 'cuti') {
        if (!pengajuanCutiData.loaded)   loadAdminPengajuanCuti(true);
        if (!pengajuanIzinData.loaded)   loadAdminPengajuanIzin(true);
        if (!pengajuanLemburData.loaded) loadAdminPengajuanLembur(true);
      } else if (menuKey === 'gaji' && !gajiAdminData.loaded) {
        loadAdminGaji(true);
      }
    }

    // --- SUB-TAB SWITCHER: CUTI vs IZIN KEHADIRAN vs LEMBUR ---
    function switchApprovalSubTab(tab, isManual = false) {
      if (isManual) userPickedApprovalSubTab = true;
      activeApprovalSubTab = tab;

      const tabs = [
        { key: 'cuti',   color: 'var(--primary)', loader: () => { if (!pengajuanCutiData.loaded)   loadAdminPengajuanCuti(true); } },
        { key: 'izin',   color: 'var(--accent)',  loader: () => { if (!pengajuanIzinData.loaded)   loadAdminPengajuanIzin(true); } },
        { key: 'lembur', color: '#e65100',        loader: () => { if (!pengajuanLemburData.loaded) loadAdminPengajuanLembur(true); } }
      ];

      tabs.forEach(t => {
        const isAct = (t.key === tab);
        const panel = document.getElementById('approval-panel-' + t.key);
        const main  = document.getElementById('main-panel-' + t.key);
        const btn   = document.getElementById('approval-subtab-' + t.key);

        if (panel) panel.style.display = isAct ? '' : 'none';
        if (main)  main.style.display  = isAct ? '' : 'none';
        if (btn) {
          btn.style.borderBottomColor = isAct ? t.color : 'transparent';
          btn.style.color             = isAct ? t.color : '#777';
          btn.style.fontWeight        = isAct ? '700'   : '600';
        }
        if (isAct) t.loader();
      });
    }

    function refreshActiveApprovalTab() {
      if (activeApprovalSubTab === 'lembur') {
        loadAdminPengajuanLembur(true);
      } else if (activeApprovalSubTab === 'izin') {
        loadAdminPengajuanIzin(true);
      } else {
        loadAdminPengajuanCuti(true);
      }
    }

    function onDateChange() {
      const dateVal = document.getElementById('filter-date').value;
      updateDateBanner(dateVal);
      loadAdminDashboard();
    }

    window.onload = function() {
      const savedAdmin = localStorage.getItem(ADMIN_SESSION_KEY);
      if (!savedAdmin) {
        alert("Sesi Admin belum aktif. Silakan masuk sebagai Admin terlebih dahulu.");
        window.location.href = 'index.php';
        return;
      }

      try {
        adminUser = JSON.parse(savedAdmin);
        document.getElementById('admin-name').textContent = adminUser.fullName || adminUser.username || 'Administrator';
        document.getElementById('admin-company').textContent = (adminUser.company || 'MINERIUM GROUP') + (adminUser.division ? ' • ' + adminUser.division : '');
        if (adminUser.photoUrl) {
          document.getElementById('admin-img').src = adminUser.photoUrl;
        }
      } catch (e) {
        localStorage.removeItem(ADMIN_SESSION_KEY);
        window.location.href = 'index.php';
        return;
      }

      const todayYMD = getTodayJakartaYMD();
      document.getElementById('filter-date').value = todayYMD;
      updateDateBanner(todayYMD);

      loadAdminDashboard();
      // Preload data approval secara paralel agar badge angka di menu Approval langsung akurat
      loadAdminPengajuanCuti(false);
      loadAdminPengajuanIzin(false);
      loadAdminPengajuanLembur(false);
      startApprovalAutoRejectWatcher();
      startAdminAutoCheckoutWatcher();
    };

    let adminAutoCheckoutTimer = null;
    function startAdminAutoCheckoutWatcher() {
      if (adminAutoCheckoutTimer) clearInterval(adminAutoCheckoutTimer);
      adminAutoCheckoutTimer = setInterval(() => {
        try {
          const dateVal = (document.getElementById('filter-date') && document.getElementById('filter-date').value) || '';
          const todayYMD = getTodayJakartaYMD();
          if (dateVal !== todayYMD) return;

          const parts = new Intl.DateTimeFormat('en-GB', {
            timeZone: 'Asia/Jakarta',
            hour: '2-digit',
            minute: '2-digit',
            hour12: false
          }).formatToParts(new Date());
          const map = {};
          parts.forEach(p => { map[p.type] = p.value; });
          const nowMin = (parseInt(map.hour, 10) || 0) * 60 + (parseInt(map.minute, 10) || 0);
          if (nowMin < (17 * 60 + 30)) return;

          const hasOpenShift = (dashboardData.presentList || []).some(emp => {
            if (!emp || emp.checkOutTime !== '--:--') return false;
            const m = String(emp.checkInTime || '').match(/^(\d{1,2}):(\d{2})/);
            if (!m) return false;
            return ((parseInt(m[1], 10) * 60 + parseInt(m[2], 10)) < (17 * 60 + 30));
          });

          if (hasOpenShift) {
            loadAdminDashboard();
          }
        } catch (e) {}
      }, 60000);
    }

    function isItemAutoRejected(item) {
      if (!item || item.status !== 'DITOLAK') return false;
      if (item.isAutoRejected) return true;
      const info = String(item.approvalInfo || '').toLowerCase();
      return info.includes('ditolak otomatis') || info.includes('1x24 jam') || info.includes('tidak melakukan tindakan');
    }

    function renderApprovalStatusCell(item) {
      const st = (item && item.status) || 'MENUNGGU';
      const isAuto = isItemAutoRejected(item);
      const badgeCls = st === 'DISETUJUI' ? 'badge-disetujui' : (st === 'DITOLAK' ? 'badge-ditolak' : 'badge-menunggu');
      const badgeIcon = st === 'DISETUJUI'
        ? '✅ DISETUJUI'
        : (st === 'DITOLAK' ? (isAuto ? '⏰ DITOLAK OTOMATIS' : '❌ DITOLAK') : '⏳ MENUNGGU');

      let slaHtml = '';
      if (st === 'MENUNGGU' && item && item.expiresAtMs > 0) {
        const remainMs = item.expiresAtMs - Date.now();
        if (remainMs <= 0) {
          slaHtml = `<div style="font-size:0.68rem; color:#c62828; margin-top:3px; font-weight:600;">⏰ Batas 1x24 jam berakhir (Auto-tolak sistem)</div>`;
        } else {
          const totalMin = Math.ceil(remainMs / 60000);
          const hrs = Math.floor(totalMin / 60);
          const mins = totalMin % 60;
          slaHtml = `<div style="font-size:0.68rem; color:#e65100; margin-top:3px; font-weight:600;">⏰ Sisa batas: ${hrs}j ${mins}m (Auto-tolak 1x24 jam)</div>`;
        }
      }

      const infoColor = isAuto ? '#c62828' : '#777';
      const infoHtml = item && item.approvalInfo
        ? `<div style="font-size:0.68rem; color:${infoColor}; margin-top:3px;">${escapeHtml(item.approvalInfo)}</div>`
        : '';

      return `<span class="status-badge ${badgeCls}">${badgeIcon}</span>${slaHtml}${infoHtml}`;
    }

    let approvalAutoRejectTimer = null;
    function startApprovalAutoRejectWatcher() {
      if (approvalAutoRejectTimer) clearInterval(approvalAutoRejectTimer);
      approvalAutoRejectTimer = setInterval(() => {
        const now = Date.now();
        const hasExpired = (list) => Array.isArray(list) && list.some(
          it => it && it.status === 'MENUNGGU' && it.expiresAtMs > 0 && now >= it.expiresAtMs
        );
        if (hasExpired(pengajuanCutiData.items))   loadAdminPengajuanCuti(false);
        if (hasExpired(pengajuanIzinData.items))   loadAdminPengajuanIzin(false);
        if (hasExpired(pengajuanLemburData.items)) loadAdminPengajuanLembur(false);
      }, 60000);
    }

    /* ===================================================================
       1. MODUL KEHADIRAN HARIAN (DB_ABSENSI & MASTER_KARYAWAN)
       =================================================================== */
    async function loadAdminDashboard() {
      const containerEl = document.getElementById('attendance-container');
      const dateVal = document.getElementById('filter-date').value || getTodayJakartaYMD();
      updateDateBanner(dateVal);

      containerEl.innerHTML = `
        <div class="loader-box">
          <div class="spinner"></div>
          <p>Membaca data realtime <b>DB_ABSENSI</b> (Kolom A, C, D) &amp; mencocokkan <b>MASTER_KARYAWAN</b>...</p>
        </div>
      `;

      try {
        const res = await MineriumAPI.call('getAdminDashboard', { date: dateVal });

        if (!res || !res.success) {
          containerEl.innerHTML = `
            <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
              ❌ Gagal memuat dashboard:<br><b>${escapeHtml((res && res.error) || 'Respons tidak valid')}</b>
            </div>
          `;
          return;
        }

        if (res.date) {
          document.getElementById('filter-date').value = res.date;
          updateDateBanner(res.date);
        }

        if (typeof res.pendingCutiCount !== 'undefined') {
          updateNavCutiBadge(res.pendingCutiCount);
        }

        const rawPresent = Array.isArray(res.presentList) ? res.presentList : [];
        const rawAbsent  = Array.isArray(res.absentList) ? res.absentList : [];

        const normalizedPresent = rawPresent.map(emp => {
          let isLate = emp.isLate;
          let lateMinutes = emp.lateMinutes || 0;
          const cin = String(emp.checkInTime || '--:--').trim();
          const m = cin.match(/^(\d{1,2}):(\d{2})/);

          if (typeof isLate === 'undefined' && m) {
            const totalMin = parseInt(m[1], 10) * 60 + parseInt(m[2], 10);
            isLate = totalMin > (8 * 60 + 20);
            lateMinutes = isLate ? (totalMin - 500) : 0;
          }

          const statusText = isLate ? 'Terlambat' : 'Tepat Waktu';
          const badgeType  = isLate ? 'terlambat' : 'hadir';
          const reasonText = emp.reason || (isLate
            ? `Terlambat ${lateMinutes} menit (lewat dari 08:20)`
            : `Hadir Tepat Waktu (≤ 08:20)`);

          return {
            ...emp,
            isLate: !!isLate,
            lateMinutes: lateMinutes,
            status: statusText,
            badgeType: badgeType,
            reason: reasonText
          };
        });

        dashboardData = {
          presentList: normalizedPresent,
          absentList: rawAbsent
        };

        const sum = res.summary || {};
        const totalHadir = normalizedPresent.length;
        const totalLate  = normalizedPresent.filter(x => x.isLate).length;
        const totalOnTime = totalHadir - totalLate;
        const totalAbsent = rawAbsent.length;
        const totalAll = Math.max(sum.totalKaryawan || 0, totalHadir + totalAbsent);
        const totalCuti = sum.cutiSakit ?? rawAbsent.filter(x => x.badgeType !== 'alpha').length;
        const totalAlpha = sum.tanpaKeterangan ?? rawAbsent.filter(x => x.badgeType === 'alpha').length;

        document.getElementById('stat-total').textContent     = totalAll;
        document.getElementById('stat-hadir').textContent     = totalHadir;
        document.getElementById('stat-ontime').textContent    = totalOnTime;
        document.getElementById('stat-terlambat').textContent = totalLate;
        document.getElementById('stat-absent').textContent    = totalAbsent;

        document.getElementById('count-all').textContent        = totalHadir + totalAbsent;
        document.getElementById('count-hadir').textContent      = totalHadir;
        document.getElementById('count-terlambat').textContent  = totalLate;
        document.getElementById('count-all-absent').textContent = totalAbsent;
        document.getElementById('count-cuti').textContent       = totalCuti;
        document.getElementById('count-alpha').textContent      = totalAlpha;

        document.getElementById('source-sheet-label').textContent =
          `Master: ${res.sourceSheet || 'MASTER_KARYAWAN'} • Absensi: DB_ABSENSI`;

        populatePTDropdown();
        renderAttendanceList();

      } catch (err) {
        containerEl.innerHTML = `
          <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
            ⚠️ Tidak dapat memuat data:<br><b>${escapeHtml(err.message)}</b>
          </div>
        `;
      }
    }

    function populatePTDropdown() {
      const ptSelect = document.getElementById('filter-pt');
      const currentVal = ptSelect.value;
      const ptSet = new Set();

      [...dashboardData.presentList, ...dashboardData.absentList].forEach(emp => {
        if (emp.company && emp.company !== '-') {
          emp.company.split(',').forEach(p => {
            const clean = p.trim();
            if (clean) ptSet.add(clean);
          });
        }
      });

      ptSelect.innerHTML = '<option value="">Semua PT</option>';
      Array.from(ptSet).sort().forEach(pt => {
        const opt = document.createElement('option');
        opt.value = pt;
        opt.textContent = pt;
        if (pt === currentVal) opt.selected = true;
        ptSelect.appendChild(opt);
      });
    }

    function setFilterTab(tab) {
      activeTab = tab;
      document.querySelectorAll('#admin-section-harian .pill-btn').forEach(b => b.classList.remove('active'));
      const activeBtn = document.getElementById('tab-' + tab);
      if (activeBtn) activeBtn.classList.add('active');
      renderAttendanceList();
    }

    function renderAttendanceList() {
      const containerEl = document.getElementById('attendance-container');
      const query = (document.getElementById('search-emp').value || '').toLowerCase().trim();
      const ptFilter = document.getElementById('filter-pt').value;

      let sourceItems = [];
      if (activeTab === 'all') {
        sourceItems = [...dashboardData.presentList, ...dashboardData.absentList];
      } else if (activeTab === 'hadir') {
        sourceItems = dashboardData.presentList;
      } else if (activeTab === 'ontime') {
        sourceItems = dashboardData.presentList.filter(i => !i.isLate);
      } else if (activeTab === 'terlambat') {
        sourceItems = dashboardData.presentList.filter(i => i.isLate);
      } else if (activeTab === 'alpha') {
        sourceItems = dashboardData.absentList.filter(i => i.badgeType === 'alpha');
      } else if (activeTab === 'cuti') {
        sourceItems = dashboardData.absentList.filter(i => i.badgeType !== 'alpha');
      } else {
        sourceItems = dashboardData.absentList;
      }

      const filtered = sourceItems.filter(item => {
        const matchQuery = !query
          || (item.fullName && item.fullName.toLowerCase().includes(query))
          || (item.division && item.division.toLowerCase().includes(query))
          || (item.company && item.company.toLowerCase().includes(query))
          || (item.status && item.status.toLowerCase().includes(query))
          || (item.reason && item.reason.toLowerCase().includes(query));

        const matchPT = !ptFilter
          || (item.company && item.company.toLowerCase().includes(ptFilter.toLowerCase()));

        return matchQuery && matchPT;
      });

      if (filtered.length === 0) {
        containerEl.innerHTML = `<div class="empty-box">Tidak ada data karyawan pada kategori / filter ini.</div>`;
        return;
      }

      let tableRows = '';
      let mobileCards = '';

      filtered.forEach((emp, idx) => {
        const bType = emp.badgeType || 'alpha';
        const cardClass = `type-${bType}`;
        const badgeClass = `badge-${bType}`;
        const photo = escapeHtml(emp.photoUrl || 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png');
        const cin = escapeHtml(emp.checkInTime || '--:--');
        const cout = escapeHtml(emp.checkOutTime || '--:--');
        const isAutoOut = !!emp.isAutoCheckout;
        const isPresent = (bType === 'hadir' || bType === 'terlambat');
        const timeChipClass = isPresent ? (emp.isLate ? 'time-chip late' : 'time-chip ontime') : 'time-chip';
        const coutHtml = isAutoOut
          ? `<span class="time-chip">${cout}</span><div style="font-size:0.65rem; color:#e65100; font-weight:600; margin-top:2px;">Auto Sistem</div>`
          : `<span class="time-chip">${cout}</span>`;

        tableRows += `
          <tr>
            <td style="color:#888; font-weight:600; width:45px;">${idx + 1}</td>
            <td>
              <div class="td-emp">
                <img class="emp-avatar" src="${photo}" alt="Avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3135/3135715.png'">
                <div>
                  <div class="emp-name">${escapeHtml(emp.fullName)}</div>
                </div>
              </div>
            </td>
            <td><b>${escapeHtml(emp.company || '-')}</b></td>
            <td>${escapeHtml(emp.division || '-')}</td>
            <td><span class="${timeChipClass}">${cin}</span></td>
            <td>${coutHtml}</td>
            <td><span class="status-badge ${badgeClass}">${escapeHtml(emp.status)}</span></td>
            <td style="color:#555; font-size:0.8rem;">${escapeHtml(emp.reason || '-')}</td>
          </tr>
        `;

        const mobileDetail = isPresent
          ? `<div class="emp-reason">🕒 Check-In: <b>${cin}</b> &nbsp;|&nbsp; Check-Out: <b>${cout}${isAutoOut ? ' (Auto)' : ''}</b><br>📌 ${escapeHtml(emp.reason || '')}</div>`
          : `<div class="emp-reason">📌 Alasan: <b>${escapeHtml(emp.reason || emp.status)}</b></div>`;

        mobileCards += `
          <div class="emp-card ${cardClass}">
            <img class="emp-avatar" src="${photo}" alt="Avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3135/3135715.png'">
            <div class="emp-info">
              <div class="emp-top">
                <div>
                  <div class="emp-name">${escapeHtml(emp.fullName)}</div>
                  <div class="emp-meta">${escapeHtml(emp.company || '-')} • ${escapeHtml(emp.division || '-')}</div>
                </div>
                <span class="status-badge ${badgeClass}">${escapeHtml(emp.status)}</span>
              </div>
              ${mobileDetail}
            </div>
          </div>
        `;
      });

      containerEl.innerHTML = `
        <div class="desktop-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Karyawan</th>
                <th>Perusahaan (PT)</th>
                <th>Divisi</th>
                <th>Jam Masuk</th>
                <th>Jam Pulang</th>
                <th>Status Kehadiran</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              ${tableRows}
            </tbody>
          </table>
        </div>
        <div class="mobile-card-list">
          ${mobileCards}
        </div>
      `;
    }

    /* ===================================================================
       2. MODUL REKAP TOTAL KEHADIRAN (SHEET "TOTALAN")
          Kolom A: Nama | Kolom D: Total Hari Kerja | Kolom E: Total Jam Kerja
          Kolom F: Lembur | Kolom G: Jatah Cuti
       =================================================================== */
    async function loadAdminTotalan(forceReload = false) {
      const containerEl = document.getElementById('totalan-container');
      containerEl.innerHTML = `
        <div class="loader-box">
          <div class="spinner"></div>
          <p>Membaca data sheet <b>TOTALAN</b></p>
        </div>
      `;

      try {
        const res = await MineriumAPI.call('getAdminTotalan');
        if (!res || !res.success) {
          containerEl.innerHTML = `
            <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
              ❌ Gagal memuat sheet TOTALAN:<br><b>${escapeHtml((res && res.error) || 'Respons tidak valid')}</b>
            </div>
          `;
          return;
        }

        totalanData = {
          loaded: true,
          sheetFound: res.sheetFound !== false,
          sheetName: res.sheetName || 'TOTALAN',
          items: Array.isArray(res.items) ? res.items : [],
          summary: res.summary || {}
        };

        const sum = totalanData.summary;
        document.getElementById('tot-stat-karyawan').textContent = sum.totalKaryawan ?? totalanData.items.length;
        document.getElementById('tot-stat-hari').textContent     = (sum.avgHariKerja ?? 0) + ' Hari';
        document.getElementById('tot-stat-lembur').textContent   = (sum.totalLembur ?? 0) + ' Jam';
        document.getElementById('tot-stat-cuti').textContent     = (sum.totalJatahCuti ?? 0) + ' Hari';
        document.getElementById('totalan-sheet-label').textContent = `Sheet: ${totalanData.sheetName}`;

        if (!totalanData.sheetFound) {
          containerEl.innerHTML = `
            <div class="empty-box" style="color:#b26a00; background:#fff8e1; border-color:#ffe082;">
              ⚠️ <b>Sheet "TOTALAN" belum ditemukan di Spreadsheet.</b><br>
              Pastikan terdapat sheet bernama <b>TOTALAN</b> dengan Kolom A (Nama), Kolom D (Total Hari Kerja), Kolom E (Total Jam Kerja), Kolom F (Lembur), dan Kolom G (Jatah Cuti).
            </div>
          `;
          return;
        }

        renderTotalanList();
      } catch (err) {
        containerEl.innerHTML = `
          <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
            ⚠️ Gagal memuat data TOTALAN:<br><b>${escapeHtml(err.message)}</b>
          </div>
        `;
      }
    }

    function renderTotalanList() {
      const containerEl = document.getElementById('totalan-container');
      const query = (document.getElementById('search-totalan').value || '').toLowerCase().trim();
      const sortBy = document.getElementById('sort-totalan').value;

      let list = [...(totalanData.items || [])].filter(item => {
        if (!query) return true;
        return (item.fullName && item.fullName.toLowerCase().includes(query))
          || (item.company && item.company.toLowerCase().includes(query))
          || (item.division && item.division.toLowerCase().includes(query));
      });

      list.sort((a, b) => {
        if (sortBy === 'hari-desc') return (b.hariKerjaNum || 0) - (a.hariKerjaNum || 0);
        if (sortBy === 'hari-asc')  return (a.hariKerjaNum || 0) - (b.hariKerjaNum || 0);
        if (sortBy === 'lembur-desc') return (b.lemburNum || 0) - (a.lemburNum || 0);
        if (sortBy === 'cuti-desc')   return (b.jatahCutiNum || 0) - (a.jatahCutiNum || 0);
        return String(a.fullName || '').localeCompare(String(b.fullName || ''), 'id');
      });

      if (list.length === 0) {
        containerEl.innerHTML = `<div class="empty-box">Tidak ada data karyawan pada sheet TOTALAN yang cocok dengan pencarian.</div>`;
        return;
      }

      let tableRows = '';
      let mobileCards = '';

      list.forEach((emp, idx) => {
        const photo = escapeHtml(emp.photoUrl || 'https://cdn-icons-png.flaticon.com/512/3135/3135715.png');
        const subMeta = (emp.company && emp.company !== '-') || (emp.division && emp.division !== '-')
          ? `${escapeHtml(emp.company || '-')} • ${escapeHtml(emp.division || '-')}`
          : `Baris #${emp.rowNumber}`;

        tableRows += `
          <tr>
            <td style="color:#888; font-weight:600; width:45px;">${idx + 1}</td>
            <td>
              <div class="td-emp">
                <img class="emp-avatar" src="${photo}" alt="Avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3135/3135715.png'">
                <div>
                  <div class="emp-name">${escapeHtml(emp.fullName)}</div>
                  <div class="emp-meta">${subMeta}</div>
                </div>
              </div>
            </td>
            <td><span class="metric-pill metric-hari">📅 ${escapeHtml(emp.totalHariKerja)} Hari</span></td>
            <td><span class="metric-pill metric-jam">🕒 ${escapeHtml(emp.totalJamKerja)}</span></td>
            <td><span class="metric-pill metric-lembur">⏱️ ${escapeHtml(emp.lembur)} Jam</span></td>
            <td><span class="metric-pill metric-cuti">🏖️ ${escapeHtml(emp.jatahCuti)} Hari</span></td>
          </tr>
        `;

        mobileCards += `
          <div class="emp-card type-hadir">
            <img class="emp-avatar" src="${photo}" alt="Avatar" onerror="this.src='https://cdn-icons-png.flaticon.com/512/3135/3135715.png'">
            <div class="emp-info">
              <div class="emp-top">
                <div>
                  <div class="emp-name">${escapeHtml(emp.fullName)}</div>
                  <div class="emp-meta">${subMeta}</div>
                </div>
                <span class="metric-pill metric-hari" style="font-size:0.72rem;">${escapeHtml(emp.totalHariKerja)} Hari Kerja</span>
              </div>
              <div class="emp-reason" style="display:grid; grid-template-columns:repeat(3, 1fr); gap:6px; text-align:center; margin-top:8px;">
                <div style="background:white; padding:6px 4px; border-radius:6px; border:1px solid #e3f2fd;">
                  <div style="font-size:0.65rem; color:#666;">Total Jam</div>
                  <div style="font-weight:700; color:#0d47a1;">${escapeHtml(emp.totalJamKerja)}</div>
                </div>
                <div style="background:white; padding:6px 4px; border-radius:6px; border:1px solid #ffe0b2;">
                  <div style="font-size:0.65rem; color:#666;">Lembur</div>
                  <div style="font-weight:700; color:#e65100;">${escapeHtml(emp.lembur)}</div>
                </div>
                <div style="background:white; padding:6px 4px; border-radius:6px; border:1px solid #e1bee7;">
                  <div style="font-size:0.65rem; color:#666;">Jatah Cuti</div>
                  <div style="font-weight:700; color:#6a1b9a;">${escapeHtml(emp.jatahCuti)}</div>
                </div>
              </div>
            </div>
          </div>
        `;
      });

      containerEl.innerHTML = `
        <div class="desktop-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Karyawan</th>
                <th>Total Hari Kerja</th>
                <th>Total Jam Kerja</th>
                <th>Lembur</th>
                <th>Jatah Cuti</th>
              </tr>
            </thead>
            <tbody>
              ${tableRows}
            </tbody>
          </table>
        </div>
        <div class="mobile-card-list">
          ${mobileCards}
        </div>
      `;
    }

    /* ===================================================================
       3a. MODUL APPROVAL PENGAJUAN CUTI / IZIN (SHEET "PENGAJUAN_CUTI")
       =================================================================== */
    async function loadAdminPengajuanCuti(forceReload = false) {
      const containerEl = document.getElementById('pengajuan-cuti-container');
      containerEl.innerHTML = `
        <div class="loader-box">
          <div class="spinner"></div>
          <p>Memuat kloning data sheet <b>PENGAJUAN_CUTI</b>...</p>
        </div>
      `;

      try {
        const res = await MineriumAPI.call('getAdminPengajuanCuti');
        if (!res || !res.success) {
          containerEl.innerHTML = `
            <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
              ❌ Gagal memuat sheet PENGAJUAN_CUTI:<br><b>${escapeHtml((res && res.error) || 'Respons tidak valid')}</b>
            </div>
          `;
          return;
        }

        pengajuanCutiData = {
          loaded: true,
          sheetName: res.sheetName || 'PENGAJUAN_CUTI',
          headers: Array.isArray(res.headers) ? res.headers : [],
          items: Array.isArray(res.items) ? res.items : [],
          summary: res.summary || { total: 0, menunggu: 0, disetujui: 0, ditolak: 0 }
        };

        const s = pengajuanCutiData.summary;
        document.getElementById('cuti-stat-total').textContent     = s.total ?? 0;
        document.getElementById('cuti-stat-menunggu').textContent  = s.menunggu ?? 0;
        document.getElementById('cuti-stat-disetujui').textContent = s.disetujui ?? 0;
        document.getElementById('cuti-stat-ditolak').textContent   = s.ditolak ?? 0;

        document.getElementById('cuti-cnt-ALL').textContent       = s.total ?? 0;
        document.getElementById('cuti-cnt-MENUNGGU').textContent  = s.menunggu ?? 0;
        document.getElementById('cuti-cnt-DISETUJUI').textContent = s.disetujui ?? 0;
        document.getElementById('cuti-cnt-DITOLAK').textContent   = s.ditolak ?? 0;

        document.getElementById('cuti-sheet-label').textContent = `Sheet: ${pengajuanCutiData.sheetName}`;

        const badgeCutiEl = document.getElementById('approval-cuti-badge');
        if (badgeCutiEl) {
          badgeCutiEl.textContent = s.menunggu ?? 0;
          badgeCutiEl.style.display = (s.menunggu > 0) ? 'inline-block' : 'none';
        }

        syncTotalApprovalBadge();
        autoFocusPendingApprovalSubTab();

        renderPengajuanCutiList();
      } catch (err) {
        containerEl.innerHTML = `
          <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
            ⚠️ Gagal memuat pengajuan cuti:<br><b>${escapeHtml(err.message)}</b>
          </div>
        `;
      }
    }

    function setCutiFilterTab(tab) {
      activeCutiTab = tab;
      ['ALL', 'MENUNGGU', 'DISETUJUI', 'DITOLAK'].forEach(t => {
        const btn = document.getElementById('cuti-tab-' + t);
        if (btn) btn.classList.toggle('active', t === tab);
      });
      renderPengajuanCutiList();
    }

    function renderPengajuanCutiList() {
      const containerEl = document.getElementById('pengajuan-cuti-container');
      const query = (document.getElementById('search-cuti').value || '').toLowerCase().trim();

      const filtered = (pengajuanCutiData.items || []).filter(item => {
        const matchTab = (activeCutiTab === 'ALL') || (item.status === activeCutiTab);
        if (!matchTab) return false;
        if (!query) return true;
        return (item.fullName && item.fullName.toLowerCase().includes(query))
          || (item.company && item.company.toLowerCase().includes(query))
          || (item.division && item.division.toLowerCase().includes(query))
          || (item.keterangan && item.keterangan.toLowerCase().includes(query))
          || (item.tanggalMulai && item.tanggalMulai.toLowerCase().includes(query))
          || (item.status && item.status.toLowerCase().includes(query));
      });

      if (filtered.length === 0) {
        containerEl.innerHTML = `<div class="empty-box">Belum ada data pengajuan cuti/izin pada kategori ini.</div>`;
        return;
      }

      let rowsHtml = '';
      filtered.forEach((item) => {
        const st = item.status || 'MENUNGGU';
        const approveDisabled = (st === 'DISETUJUI') ? 'disabled' : '';
        const rejectDisabled  = (st === 'DITOLAK') ? 'disabled' : '';

        rowsHtml += `
          <tr id="cuti-row-${item.rowNumber}">
            <td style="color:#777; font-weight:600; white-space:nowrap;">#${item.rowNumber}</td>
            <td style="font-size:0.78rem; color:#555; white-space:nowrap;">${escapeHtml(item.tglPengajuan)}</td>
            <td><b style="color:#104C74;">${escapeHtml(item.fullName)}</b></td>
            <td>${escapeHtml(item.company)}</td>
            <td>${escapeHtml(item.division)}</td>
            <td style="white-space:nowrap; font-weight:600;">${escapeHtml(item.tanggalMulai)}</td>
            <td style="white-space:nowrap; font-weight:600;">${escapeHtml(item.tanggalSelesai)}</td>
            <td style="text-align:center;"><span class="metric-pill metric-cuti">${escapeHtml(item.jumlahHari)} Hari</span></td>
            <td style="min-width:180px;">${escapeHtml(item.keterangan)}</td>
            <td>
              ${renderApprovalStatusCell(item)}
            </td>
            <td>
              <div class="approval-actions">
                <button type="button" class="btn-approve" ${approveDisabled}
                  onclick="handleDecisionCuti(${item.rowNumber}, 'DISETUJUI', '${escapeJsStr(item.fullName)}', '${escapeJsStr(item.jumlahHari)}')">
                  ✓ Terima
                </button>
                <button type="button" class="btn-reject" ${rejectDisabled}
                  onclick="handleDecisionCuti(${item.rowNumber}, 'DITOLAK', '${escapeJsStr(item.fullName)}', '${escapeJsStr(item.jumlahHari)}')">
                  ✕ Tolak
                </button>
              </div>
            </td>
          </tr>
        `;
      });

      containerEl.innerHTML = `
        <div class="sheet-clone-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Baris</th>
                <th>Tgl Pengajuan</th>
                <th>Nama Lengkap</th>
                <th>PT</th>
                <th>Divisi</th>
                <th>Tgl Mulai</th>
                <th>Tgl Selesai</th>
                <th>Jml Hari</th>
                <th>Keterangan / Alasan</th>
                <th>Status</th>
                <th>Aksi Approval Admin</th>
              </tr>
            </thead>
            <tbody>
              ${rowsHtml}
            </tbody>
          </table>
        </div>
      `;
    }

    async function handleDecisionCuti(rowNumber, decision, empName, jumlahHari) {
      const labelAksi = decision === 'DISETUJUI' ? 'MENYETUJUI (TERIMA)' : 'MENOLAK';
      const confirmMsg = `Apakah Anda yakin ingin ${labelAksi} pengajuan cuti/izin atas nama:\n\nNama: ${empName}\nDurasi: ${jumlahHari} Hari\n\nNotifikasi hasil keputusan akan otomatis dikirim ke Dashboard user.`;
      if (!confirm(confirmMsg)) return;

      let catatan = '';
      if (decision === 'DITOLAK') {
        catatan = prompt('Opsional: Masukkan alasan penolakan / catatan untuk karyawan:', '') || '';
      }

      const rowEl = document.getElementById('cuti-row-' + rowNumber);
      if (rowEl) {
        rowEl.style.opacity = '0.5';
        rowEl.style.pointerEvents = 'none';
      }

      try {
        const res = await MineriumAPI.call('updateApprovalCuti', {
          rowNumber: rowNumber,
          decision: decision,
          adminName: (adminUser && (adminUser.fullName || adminUser.username)) || 'Admin',
          catatan: catatan
        });

        if (res && res.success) {
          showAdminToast(`✅ Pengajuan ${empName} berhasil diubah menjadi ${decision}!`, 'success');
          await loadAdminPengajuanCuti(true);
          loadAdminDashboard();
        } else {
          if (rowEl) {
            rowEl.style.opacity = '1';
            rowEl.style.pointerEvents = 'auto';
          }
          alert('Gagal menyimpan keputusan approval: ' + ((res && res.error) || 'Terjadi kesalahan'));
        }
      } catch (err) {
        if (rowEl) {
          rowEl.style.opacity = '1';
          rowEl.style.pointerEvents = 'auto';
        }
        alert('Gagal menghubungi server: ' + err.message);
      }
    }

    /* ===================================================================
       3b. MODUL APPROVAL LEMBUR (DB_ABSENSI · Tipe LEMBUR)
       =================================================================== */
    async function loadAdminPengajuanLembur(forceReload = false) {
      const containerEl = document.getElementById('pengajuan-lembur-container');
      containerEl.innerHTML = `
        <div class="loader-box">
          <div class="spinner"></div>
          <p>Memuat data lembur dari sheet <b>DB_ABSENSI</b>...</p>
        </div>
      `;

      try {
        const res = await MineriumAPI.call('getAdminPengajuanLembur');
        if (!res || !res.success) {
          containerEl.innerHTML = `
            <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
              ❌ Gagal memuat data lembur:<br><b>${escapeHtml((res && res.error) || 'Respons tidak valid')}</b>
            </div>
          `;
          return;
        }

        pengajuanLemburData = {
          loaded: true,
          items: Array.isArray(res.items) ? res.items : [],
          summary: res.summary || { total: 0, menunggu: 0, disetujui: 0, ditolak: 0 }
        };

        const s = pengajuanLemburData.summary;
        document.getElementById('lembur-stat-total').textContent     = s.total ?? 0;
        document.getElementById('lembur-stat-menunggu').textContent  = s.menunggu ?? 0;
        document.getElementById('lembur-stat-disetujui').textContent = s.disetujui ?? 0;
        document.getElementById('lembur-stat-ditolak').textContent   = s.ditolak ?? 0;

        document.getElementById('lembur-cnt-ALL').textContent       = s.total ?? 0;
        document.getElementById('lembur-cnt-MENUNGGU').textContent  = s.menunggu ?? 0;
        document.getElementById('lembur-cnt-DISETUJUI').textContent = s.disetujui ?? 0;
        document.getElementById('lembur-cnt-DITOLAK').textContent   = s.ditolak ?? 0;

        const badgeLemburEl = document.getElementById('approval-lembur-badge');
        if (badgeLemburEl) {
          badgeLemburEl.textContent = s.menunggu ?? 0;
          badgeLemburEl.style.display = (s.menunggu > 0) ? 'inline-block' : 'none';
        }

        syncTotalApprovalBadge();
        autoFocusPendingApprovalSubTab();

        renderPengajuanLemburList();
      } catch (err) {
        containerEl.innerHTML = `
          <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
            ⚠️ Gagal memuat data lembur:<br><b>${escapeHtml(err.message)}</b>
          </div>
        `;
      }
    }

    function setLemburFilterTab(tab) {
      activeLemburTab = tab;
      ['ALL', 'MENUNGGU', 'DISETUJUI', 'DITOLAK'].forEach(t => {
        const btn = document.getElementById('lembur-tab-' + t);
        if (btn) btn.classList.toggle('active', t === tab);
      });
      renderPengajuanLemburList();
    }

    function renderPengajuanLemburList() {
      const containerEl = document.getElementById('pengajuan-lembur-container');
      const query = (document.getElementById('search-lembur').value || '').toLowerCase().trim();

      const filtered = (pengajuanLemburData.items || []).filter(item => {
        const matchTab = (activeLemburTab === 'ALL') || (item.status === activeLemburTab);
        if (!matchTab) return false;
        if (!query) return true;
        return (item.fullName && item.fullName.toLowerCase().includes(query))
          || (item.company && item.company.toLowerCase().includes(query))
          || (item.keterangan && item.keterangan.toLowerCase().includes(query))
          || (item.status && item.status.toLowerCase().includes(query));
      });

      if (filtered.length === 0) {
        containerEl.innerHTML = `<div class="empty-box">Belum ada data pengajuan lembur pada kategori ini.</div>`;
        return;
      }

      let rowsHtml = '';
      filtered.forEach((item) => {
        const st = item.status || 'MENUNGGU';
        const approveDisabled = (st === 'DISETUJUI') ? 'disabled' : '';
        const rejectDisabled  = (st === 'DITOLAK') ? 'disabled' : '';

        rowsHtml += `
          <tr id="lembur-row-${item.rowNumber}">
            <td style="color:#777; font-weight:600; white-space:nowrap;">#${item.rowNumber}</td>
            <td style="font-size:0.78rem; color:#555; white-space:nowrap;">${escapeHtml(item.tanggal)}</td>
            <td><b style="color:#104C74;">${escapeHtml(item.fullName)}</b></td>
            <td>${escapeHtml(item.company)}</td>
            <td style="text-align:center;">
              <span class="metric-pill metric-lembur">${escapeHtml(String(item.durasi))} Jam</span>
            </td>
            <td style="min-width:180px;">${escapeHtml(item.keterangan)}</td>
            <td>
              ${renderApprovalStatusCell(item)}
            </td>
            <td>
              <div class="approval-actions">
                <button type="button" class="btn-approve" ${approveDisabled}
                  onclick="handleDecisionLembur(${item.rowNumber}, 'DISETUJUI', '${escapeJsStr(item.fullName)}', '${escapeJsStr(String(item.durasi))}')">
                  ✓ Terima
                </button>
                <button type="button" class="btn-reject" ${rejectDisabled}
                  onclick="handleDecisionLembur(${item.rowNumber}, 'DITOLAK', '${escapeJsStr(item.fullName)}', '${escapeJsStr(String(item.durasi))}')">
                  ✕ Tolak
                </button>
              </div>
            </td>
          </tr>
        `;
      });

      containerEl.innerHTML = `
        <div class="sheet-clone-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Baris</th>
                <th>Tanggal Lembur</th>
                <th>Nama Karyawan</th>
                <th>PT</th>
                <th>Durasi</th>
                <th>Keterangan Pekerjaan</th>
                <th>Status Approval</th>
                <th>Aksi Approval Admin</th>
              </tr>
            </thead>
            <tbody>
              ${rowsHtml}
            </tbody>
          </table>
        </div>
      `;
    }

    async function handleDecisionLembur(rowNumber, decision, empName, durasi) {
      const labelAksi = decision === 'DISETUJUI' ? 'MENYETUJUI (TERIMA)' : 'MENOLAK';
      const confirmMsg = `Apakah Anda yakin ingin ${labelAksi} pengajuan lembur atas nama:\n\nNama: ${empName}\nDurasi: ${durasi} Jam`;
      if (!confirm(confirmMsg)) return;

      let catatan = '';
      if (decision === 'DITOLAK') {
        catatan = prompt('Opsional: Masukkan alasan penolakan / catatan untuk karyawan:', '') || '';
      }

      const rowEl = document.getElementById('lembur-row-' + rowNumber);
      if (rowEl) {
        rowEl.style.opacity = '0.5';
        rowEl.style.pointerEvents = 'none';
      }

      try {
        const res = await MineriumAPI.call('updateApprovalLembur', {
          rowNumber: rowNumber,
          decision: decision,
          adminName: (adminUser && (adminUser.fullName || adminUser.username)) || 'Admin',
          catatan: catatan
        });

        if (res && res.success) {
          showAdminToast(`✅ Lembur ${empName} berhasil diubah menjadi ${decision}!`, 'success');
          await loadAdminPengajuanLembur(true);
        } else {
          if (rowEl) {
            rowEl.style.opacity = '1';
            rowEl.style.pointerEvents = 'auto';
          }
          alert('Gagal menyimpan keputusan approval lembur: ' + ((res && res.error) || 'Terjadi kesalahan'));
        }
      } catch (err) {
        if (rowEl) {
          rowEl.style.opacity = '1';
          rowEl.style.pointerEvents = 'auto';
        }
        alert('Gagal menghubungi server: ' + err.message);
      }
    }

    /* ===================================================================
       3c. MODUL APPROVAL IZIN KEHADIRAN (SHEET "IZIN_KEHADIRAN")
       =================================================================== */
    async function loadAdminPengajuanIzin(forceReload = false) {
      const containerEl = document.getElementById('pengajuan-izin-container');
      if (containerEl) {
        containerEl.innerHTML = `
          <div class="loader-box">
            <div class="spinner"></div>
            <p>Memuat data dari sheet <b>IZIN_KEHADIRAN</b>...</p>
          </div>
        `;
      }

      try {
        const res = await MineriumAPI.call('getAdminPengajuanIzin');
        if (!res || !res.success) {
          if (containerEl) {
            containerEl.innerHTML = `
              <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
                ❌ Gagal memuat sheet IZIN_KEHADIRAN:<br><b>${escapeHtml((res && res.error) || 'Respons tidak valid')}</b>
              </div>
            `;
          }
          return;
        }

        pengajuanIzinData = {
          loaded: true,
          sheetName: res.sheetName || 'IZIN_KEHADIRAN',
          headers: Array.isArray(res.headers) ? res.headers : [],
          items: Array.isArray(res.items) ? res.items : [],
          summary: res.summary || { total: 0, menunggu: 0, disetujui: 0, ditolak: 0 }
        };

        const s = pengajuanIzinData.summary;
        document.getElementById('izin-stat-total').textContent     = s.total ?? 0;
        document.getElementById('izin-stat-menunggu').textContent  = s.menunggu ?? 0;
        document.getElementById('izin-stat-disetujui').textContent = s.disetujui ?? 0;
        document.getElementById('izin-stat-ditolak').textContent   = s.ditolak ?? 0;

        document.getElementById('izin-cnt-ALL').textContent       = s.total ?? 0;
        document.getElementById('izin-cnt-MENUNGGU').textContent  = s.menunggu ?? 0;
        document.getElementById('izin-cnt-DISETUJUI').textContent = s.disetujui ?? 0;
        document.getElementById('izin-cnt-DITOLAK').textContent   = s.ditolak ?? 0;

        const sheetLabelEl = document.getElementById('izin-sheet-label');
        if (sheetLabelEl) sheetLabelEl.textContent = `Sheet: ${pengajuanIzinData.sheetName}`;

        const badgeIzinEl = document.getElementById('approval-izin-badge');
        if (badgeIzinEl) {
          badgeIzinEl.textContent = s.menunggu ?? 0;
          badgeIzinEl.style.display = (s.menunggu > 0) ? 'inline-block' : 'none';
        }

        syncTotalApprovalBadge();
        autoFocusPendingApprovalSubTab();

        renderPengajuanIzinList();
      } catch (err) {
        if (containerEl) {
          const msg = String((err && err.message) || err);
          const hint = msg.indexOf('Action tidak dikenal') !== -1
            ? '<br><span style="font-size:0.78rem; color:#555;">Pastikan isi <b>Minerium Portal_Code.gs</b> terbaru sudah ditempel ke Apps Script dan di-deploy ulang (<b>Deploy &gt; Manage deployments &gt; Edit &gt; Version: New version</b>).</span>'
            : '';
          containerEl.innerHTML = `
            <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
              ⚠️ Gagal memuat pengajuan izin kehadiran:<br><b>${escapeHtml(msg)}</b>${hint}
            </div>
          `;
        }
      }
    }

    function setIzinFilterTab(tab) {
      activeIzinTab = tab;
      ['ALL', 'MENUNGGU', 'DISETUJUI', 'DITOLAK'].forEach(t => {
        const btn = document.getElementById('izin-tab-' + t);
        if (btn) btn.classList.toggle('active', t === tab);
      });
      renderPengajuanIzinList();
    }

    function renderPengajuanIzinList() {
      const containerEl = document.getElementById('pengajuan-izin-container');
      if (!containerEl) return;
      const searchEl = document.getElementById('search-izin');
      const query = ((searchEl && searchEl.value) || '').toLowerCase().trim();

      const filtered = (pengajuanIzinData.items || []).filter(item => {
        const matchTab = (activeIzinTab === 'ALL') || (item.status === activeIzinTab);
        if (!matchTab) return false;
        if (!query) return true;
        return (item.fullName && item.fullName.toLowerCase().includes(query))
          || (item.company && item.company.toLowerCase().includes(query))
          || (item.division && item.division.toLowerCase().includes(query))
          || (item.jenisIzin && item.jenisIzin.toLowerCase().includes(query))
          || (item.keterangan && item.keterangan.toLowerCase().includes(query))
          || (item.tanggalMulai && item.tanggalMulai.toLowerCase().includes(query))
          || (item.status && item.status.toLowerCase().includes(query));
      });

      if (filtered.length === 0) {
        containerEl.innerHTML = `<div class="empty-box">Belum ada data pengajuan izin kehadiran pada kategori ini.</div>`;
        return;
      }

      let rowsHtml = '';
      filtered.forEach((item) => {
        const st = item.status || 'MENUNGGU';
        const badgeCls = st === 'DISETUJUI' ? 'badge-disetujui' : (st === 'DITOLAK' ? 'badge-ditolak' : 'badge-menunggu');
        const badgeIcon = st === 'DISETUJUI' ? '✅ DISETUJUI' : (st === 'DITOLAK' ? '❌ DITOLAK' : '⏳ MENUNGGU');

        const approveDisabled = (st === 'DISETUJUI') ? 'disabled' : '';
        const rejectDisabled  = (st === 'DITOLAK') ? 'disabled' : '';

        const jenisText = String(item.jenisIzin || 'Izin');
        const jenisBadgeCls = jenisText.toLowerCase().includes('sakit') ? 'badge-sakit' : 'badge-izin';

        const hasJam = item.jamTerkait && item.jamTerkait !== '-';
        const durasiHtml = hasJam
          ? `<span class="metric-pill metric-jam">⏰ ${escapeHtml(item.jamTerkait)}</span>`
          : `<span class="metric-pill metric-cuti">${escapeHtml(String(item.jumlahHari || 1))} Hari</span>`;

        const periodeHtml = (item.tanggalSelesai && item.tanggalSelesai !== '-' && item.tanggalSelesai !== item.tanggalMulai)
          ? `${escapeHtml(item.tanggalMulai)} s/d<br>${escapeHtml(item.tanggalSelesai)}`
          : escapeHtml(item.tanggalMulai);

        const lampiranHtml = (item.lampiranUrl && item.lampiranUrl !== '-' && /^https?:\/\//i.test(item.lampiranUrl))
          ? `<div style="margin-top:4px;"><a href="${escapeHtml(item.lampiranUrl)}" target="_blank" rel="noopener noreferrer" style="font-size:0.74rem; color:var(--accent); font-weight:600; text-decoration:underline;">📎 Lihat Bukti / Surat</a></div>`
          : '';

        const infoRingkas = hasJam ? `${jenisText} (Jam ${item.jamTerkait})` : `${jenisText} (${item.jumlahHari || 1} Hari)`;

        rowsHtml += `
          <tr id="izin-row-${item.rowNumber}">
            <td style="color:#777; font-weight:600; white-space:nowrap;">#${item.rowNumber}</td>
            <td style="font-size:0.78rem; color:#555; white-space:nowrap;">${escapeHtml(item.tglPengajuan)}</td>
            <td><b style="color:#104C74;">${escapeHtml(item.fullName)}</b></td>
            <td>${escapeHtml(item.company)}</td>
            <td>${escapeHtml(item.division)}</td>
            <td style="white-space:nowrap;"><span class="status-badge ${jenisBadgeCls}">${escapeHtml(jenisText)}</span></td>
            <td style="white-space:nowrap; font-weight:600;">${periodeHtml}</td>
            <td style="text-align:center; white-space:nowrap;">${durasiHtml}</td>
            <td style="min-width:190px;">
              <div>${escapeHtml(item.keterangan)}</div>
              ${lampiranHtml}
            </td>
            <td>
              ${renderApprovalStatusCell(item)}
            </td>
            <td>
              <div class="approval-actions">
                <button type="button" class="btn-approve" ${approveDisabled}
                  onclick="handleDecisionIzin(${item.rowNumber}, 'DISETUJUI', '${escapeJsStr(item.fullName)}', '${escapeJsStr(infoRingkas)}')">
                  ✓ Terima
                </button>
                <button type="button" class="btn-reject" ${rejectDisabled}
                  onclick="handleDecisionIzin(${item.rowNumber}, 'DITOLAK', '${escapeJsStr(item.fullName)}', '${escapeJsStr(infoRingkas)}')">
                  ✕ Tolak
                </button>
              </div>
            </td>
          </tr>
        `;
      });

      containerEl.innerHTML = `
        <div class="sheet-clone-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Baris</th>
                <th>Tgl Pengajuan</th>
                <th>Nama Lengkap</th>
                <th>PT</th>
                <th>Divisi</th>
                <th>Jenis Izin</th>
                <th>Tanggal</th>
                <th>Durasi / Jam</th>
                <th>Keterangan &amp; Bukti</th>
                <th>Status</th>
                <th>Aksi Approval Admin</th>
              </tr>
            </thead>
            <tbody>
              ${rowsHtml}
            </tbody>
          </table>
        </div>
      `;
    }

    async function handleDecisionIzin(rowNumber, decision, empName, infoRingkas) {
      const labelAksi = decision === 'DISETUJUI' ? 'MENYETUJUI (TERIMA)' : 'MENOLAK';
      const confirmMsg = `Apakah Anda yakin ingin ${labelAksi} pengajuan izin kehadiran atas nama:\n\nNama: ${empName}\nJenis: ${infoRingkas}\n\nNotifikasi hasil keputusan akan otomatis dikirim ke Dashboard user (tanpa memotong kuota cuti tahunan).`;
      if (!confirm(confirmMsg)) return;

      let catatan = '';
      if (decision === 'DITOLAK') {
        catatan = prompt('Opsional: Masukkan alasan penolakan / catatan untuk karyawan:', '') || '';
      }

      const rowEl = document.getElementById('izin-row-' + rowNumber);
      if (rowEl) {
        rowEl.style.opacity = '0.5';
        rowEl.style.pointerEvents = 'none';
      }

      try {
        const res = await MineriumAPI.call('updateApprovalIzin', {
          rowNumber: rowNumber,
          decision: decision,
          adminName: (adminUser && (adminUser.fullName || adminUser.username)) || 'Admin',
          catatan: catatan
        });

        if (res && res.success) {
          showAdminToast(`✅ Izin Kehadiran ${empName} berhasil diubah menjadi ${decision}!`, 'success');
          await loadAdminPengajuanIzin(true);
          loadAdminDashboard();
        } else {
          if (rowEl) {
            rowEl.style.opacity = '1';
            rowEl.style.pointerEvents = 'auto';
          }
          alert('Gagal menyimpan keputusan approval izin: ' + ((res && res.error) || 'Terjadi kesalahan'));
        }
      } catch (err) {
        if (rowEl) {
          rowEl.style.opacity = '1';
          rowEl.style.pointerEvents = 'auto';
        }
        alert('Gagal menghubungi server: ' + err.message);
      }
    }

    /* ===================================================================
       4. MODUL INPUT & MANAJEMEN GAJI (SHEET "GAJI")
       =================================================================== */
    function formatIDR(val) {
      const n = typeof val === 'number' ? val : parseFloat(val) || 0;
      return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
        maximumFractionDigits: 0
      }).format(n).replace(/\s+/g, ' ');
    }

    function onAdminGajiEmpChange() {
      const rawNama = (document.getElementById('gaji-admin-nama').value || '').trim();
      const normInput = rawNama.toLowerCase().replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();
      const badgeEl = document.getElementById('gaji-emp-master-badge');

      const matched = (gajiAdminData.employees || []).find(e => {
        const eNorm = (e.fullName || '').toLowerCase().replace(/[^a-z0-9\s]/g, ' ').replace(/\s+/g, ' ').trim();
        return eNorm && eNorm === normInput;
      });

      if (matched) {
        const tk  = Number(matched.tunjanganKeahlian) || 0;
        const tj  = Number(matched.tunjanganJabatan)  || 0;
        const kt  = Number(matched.bpjsKT)            || 0;
        const kes = Number(matched.bpjsKes)           || 0;

        document.getElementById('gaji-tunjangan-keahlian').value = tk;
        document.getElementById('gaji-tunjangan-jabatan').value  = tj;
        document.getElementById('gaji-potongan-bpjs-kt').value   = kt;
        document.getElementById('gaji-potongan-bpjs-kes').value  = kes;

        if (badgeEl) {
          const infoParts = [];
          if (tk > 0) infoParts.push(`Keahlian: ${formatIDR(tk)}`);
          if (tj > 0) infoParts.push(`Jabatan: ${formatIDR(tj)}`);
          if (kt > 0) infoParts.push(`BPJS KT: ${formatIDR(kt)}`);
          if (kes > 0) infoParts.push(`BPJS Kes: ${formatIDR(kes)}`);
          badgeEl.innerHTML = infoParts.length > 0
            ? `<span style="color:#2e7d32; font-weight:600;">✓ Data tetap MASTER_KARYAWAN:</span> ${escapeHtml(infoParts.join(' • '))}`
            : `<span style="color:#104C74; font-weight:600;">✓ Karyawan ditemukan</span> (Belum ada nominal tunjangan/BPJS tetap di MASTER_KARYAWAN).`;
        }
      } else {
        document.getElementById('gaji-tunjangan-keahlian').value = 0;
        document.getElementById('gaji-tunjangan-jabatan').value  = 0;
        document.getElementById('gaji-potongan-bpjs-kt').value   = 0;
        document.getElementById('gaji-potongan-bpjs-kes').value  = 0;
        if (badgeEl) {
          badgeEl.innerHTML = 'Pilih karyawan untuk auto-isi tunjangan tetap &amp; BPJS dari MASTER_KARYAWAN.';
        }
      }

      calcAdminGajiTHP();
    }

    function calcAdminGajiTHP() {
      const pokok = parseFloat(document.getElementById('gaji-admin-pokok').value) || 0;
      
      const transport = parseFloat(document.getElementById('gaji-tunjangan-transport').value) || 0;
      const makan     = parseFloat(document.getElementById('gaji-tunjangan-makan').value) || 0;
      const kehadiran = parseFloat(document.getElementById('gaji-tunjangan-kehadiran').value) || 0;
      const lembur    = parseFloat(document.getElementById('gaji-tunjangan-lembur').value) || 0;
      const lapangan  = parseFloat(document.getElementById('gaji-tunjangan-lapangan').value) || 0;
      const keahlian  = parseFloat(document.getElementById('gaji-tunjangan-keahlian').value) || 0;
      const jabatan   = parseFloat(document.getElementById('gaji-tunjangan-jabatan').value) || 0;

      const totalTunjangan = transport + makan + kehadiran + lembur + lapangan + keahlian + jabatan;
      document.getElementById('gaji-admin-tunjangan').value = totalTunjangan;
      document.getElementById('gaji-total-tunjangan-display').textContent = formatIDR(totalTunjangan);

      const bpjsKT  = parseFloat(document.getElementById('gaji-potongan-bpjs-kt').value) || 0;
      const bpjsKes = parseFloat(document.getElementById('gaji-potongan-bpjs-kes').value) || 0;
      const bpjs    = bpjsKT + bpjsKes;
      const hutang  = parseFloat(document.getElementById('gaji-potongan-hutang').value) || 0;
      const lainnya = parseFloat(document.getElementById('gaji-potongan-lainnya').value) || 0;
      const ketPotongan = (document.getElementById('gaji-potongan-ket').value || '').trim();

      const totalPotongan = bpjs + hutang + lainnya;
      document.getElementById('gaji-admin-potongan').value = totalPotongan;
      document.getElementById('gaji-total-potongan-display').textContent = formatIDR(totalPotongan);

      const thp = (pokok + totalTunjangan) - totalPotongan;
      const thpFormatted = formatIDR(thp);

      document.getElementById('gaji-admin-thp-display').value = thpFormatted;

      let tunjBreakdown = '';
      if (totalTunjangan > 0) {
        const tParts = [];
        if (transport > 0) tParts.push(`Transport: ${formatIDR(transport)}`);
        if (makan > 0)     tParts.push(`Makan: ${formatIDR(makan)}`);
        if (kehadiran > 0) tParts.push(`Hadir: ${formatIDR(kehadiran)}`);
        if (lembur > 0)    tParts.push(`Lembur: ${formatIDR(lembur)}`);
        if (lapangan > 0)  tParts.push(`Lapangan: ${formatIDR(lapangan)}`);
        if (keahlian > 0)  tParts.push(`Keahlian: ${formatIDR(keahlian)}`);
        if (jabatan > 0)   tParts.push(`Jabatan: ${formatIDR(jabatan)}`);
        if (tParts.length > 0) tunjBreakdown = ` [${tParts.join(', ')}]`;
      }

      let potBreakdown = '';
      if (totalPotongan > 0) {
        const parts = [];
        if (bpjsKT > 0)  parts.push(`BPJS KT: ${formatIDR(bpjsKT)}`);
        if (bpjsKes > 0) parts.push(`BPJS Kes: ${formatIDR(bpjsKes)}`);
        if (hutang > 0)  parts.push(`Hutang: ${formatIDR(hutang)}`);
        if (lainnya > 0) parts.push(`Lainnya: ${formatIDR(lainnya)}`);
        if (parts.length > 0) potBreakdown = ` [${parts.join(', ')}]`;
      }

      let rincianText = `Pokok (${formatIDR(pokok)}) + Tunjangan (${formatIDR(totalTunjangan)})${tunjBreakdown} - Total Potongan (${formatIDR(totalPotongan)})${potBreakdown}`;

      document.getElementById('gaji-calc-breakdown').textContent = rincianText;
      document.getElementById('gaji-calc-result').textContent = '= ' + thpFormatted;

      return {
        pokok,
        tunjangan: totalTunjangan,
        tunjanganTransport: transport,
        tunjanganMakan: makan,
        tunjanganKehadiran: kehadiran,
        tunjanganLembur: lembur,
        tunjanganLapangan: lapangan,
        tunjanganKeahlian: keahlian,
        tunjanganJabatan: jabatan,
        potongan: totalPotongan,
        potonganBpjs: bpjs,
        bpjsKT: bpjsKT,
        bpjsKes: bpjsKes,
        potonganHutang: hutang,
        potonganLainnya: lainnya,
        ketPotongan,
        thp
      };
    }

    function resetAdminGajiForm() {
      document.getElementById('form-input-gaji').reset();
      // Set default periode ke bulan & tahun saat ini
      const now = new Date();
      const defaultPeriode = now.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
      document.getElementById('gaji-admin-periode').value = defaultPeriode;
      document.getElementById('gaji-tunjangan-transport').value = "0";
      document.getElementById('gaji-tunjangan-makan').value = "0";
      document.getElementById('gaji-tunjangan-kehadiran').value = "0";
      document.getElementById('gaji-tunjangan-lembur').value = "0";
      document.getElementById('gaji-tunjangan-lapangan').value = "0";
      document.getElementById('gaji-tunjangan-keahlian').value = "0";
      document.getElementById('gaji-tunjangan-jabatan').value = "0";
      document.getElementById('gaji-admin-tunjangan').value = "0";
      document.getElementById('gaji-total-tunjangan-display').textContent = "Rp 0";
      document.getElementById('gaji-potongan-bpjs-kt').value = "0";
      document.getElementById('gaji-potongan-bpjs-kes').value = "0";
      document.getElementById('gaji-potongan-hutang').value = "0";
      document.getElementById('gaji-potongan-lainnya').value = "0";
      document.getElementById('gaji-potongan-ket').value = "";
      document.getElementById('gaji-admin-potongan').value = "0";
      document.getElementById('gaji-total-potongan-display').textContent = "Rp 0";
      const badgeEl = document.getElementById('gaji-emp-master-badge');
      if (badgeEl) badgeEl.innerHTML = 'Pilih karyawan untuk auto-isi tunjangan tetap &amp; BPJS dari MASTER_KARYAWAN.';
      calcAdminGajiTHP();
    }

    async function loadAdminGaji(forceReload = false) {
      const containerEl = document.getElementById('admin-gaji-container');
      containerEl.innerHTML = `
        <div class="loader-box">
          <div class="spinner"></div>
          <p>Membaca data dari sheet <b>GAJI</b>...</p>
        </div>
      `;

      try {
        const res = await MineriumAPI.call('getAdminGaji');
        if (!res || !res.success) {
          containerEl.innerHTML = `
            <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
              ❌ Gagal memuat data sheet GAJI:<br><b>${escapeHtml((res && res.error) || 'Respons tidak valid')}</b>
            </div>
          `;
          return;
        }

        gajiAdminData = {
          loaded: true,
          sheetFound: res.sheetFound !== false,
          sheetName: res.sheetName || 'GAJI',
          items: Array.isArray(res.items) ? res.items : [],
          employees: Array.isArray(res.employees) ? res.employees : [],
          summary: res.summary || {}
        };

        // 1. Update datalist karyawan untuk input autocomplete
        const dl = document.getElementById('adminGajiEmpList');
        if (dl) {
          dl.innerHTML = '';
          gajiAdminData.employees.forEach(e => {
            const opt = document.createElement('option');
            opt.value = e.fullName;
            opt.label = (e.company && e.company !== '-' ? e.company : '') + (e.division && e.division !== '-' ? ' • ' + e.division : '');
            dl.appendChild(opt);
          });
        }

        // 2. Set default periode jika belum ada
        const now = new Date();
        const defaultPeriode = now.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
        const periodeInput = document.getElementById('gaji-admin-periode');
        if (periodeInput && !periodeInput.value) {
          periodeInput.value = defaultPeriode;
        }

        // 3. Update kartu statistik
        const s = gajiAdminData.summary;
        document.getElementById('gaji-stat-total').textContent     = s.totalRecords ?? gajiAdminData.items.length;
        document.getElementById('gaji-stat-thp').textContent       = formatIDR(s.totalTHP ?? 0);
        document.getElementById('gaji-stat-avg').textContent       = formatIDR(s.avgTHP ?? 0);
        document.getElementById('gaji-stat-emp-count').textContent = (gajiAdminData.employees && gajiAdminData.employees.length) || 0;
        document.getElementById('gaji-sheet-label').textContent    = `Sheet: ${gajiAdminData.sheetName}`;

        renderAdminGajiList();
      } catch (err) {
        containerEl.innerHTML = `
          <div class="empty-box" style="color:var(--danger); border-color:#ffcdd2; background:#fff5f5;">
            ⚠️ Gagal memuat data GAJI:<br><b>${escapeHtml(err.message)}</b>
          </div>
        `;
      }
    }

    async function submitAdminGaji() {
      const nama = document.getElementById('gaji-admin-nama').value.trim();
      const periode = document.getElementById('gaji-admin-periode').value.trim();
      const pokokStr = document.getElementById('gaji-admin-pokok').value;

      if (!nama) return alert("Pilih atau ketik nama karyawan terlebih dahulu!");
      if (!pokokStr || isNaN(pokokStr) || parseFloat(pokokStr) < 0) {
        return alert("Gaji pokok (Kolom B) wajib diisi dengan nominal angka yang valid!");
      }

      const calc = calcAdminGajiTHP();
      const btn = document.getElementById('btn-save-gaji');
      const origText = btn.innerHTML;
      btn.innerHTML = '<span>⏳</span> Menyimpan...';
      btn.disabled = true;

      try {
        const payload = {
          fullName: nama,
          periode: periode,
          pokok: calc.pokok,
          tunjangan: calc.tunjangan,
          tunjanganTransport: calc.tunjanganTransport,
          tunjanganMakan: calc.tunjanganMakan,
          tunjanganKehadiran: calc.tunjanganKehadiran,
          tunjanganLembur: calc.tunjanganLembur,
          tunjanganLapangan: calc.tunjanganLapangan,
          tunjanganKeahlian: calc.tunjanganKeahlian,
          tunjanganJabatan: calc.tunjanganJabatan,
          detailTunjangan: {
            transport: calc.tunjanganTransport,
            makan: calc.tunjanganMakan,
            kehadiran: calc.tunjanganKehadiran,
            lembur: calc.tunjanganLembur,
            lapangan: calc.tunjanganLapangan,
            keahlian: calc.tunjanganKeahlian,
            jabatan: calc.tunjanganJabatan
          },
          potongan: calc.potongan,
          potonganBpjs: calc.potonganBpjs,
          bpjsKT: calc.bpjsKT,
          bpjsKes: calc.bpjsKes,
          potonganHutang: calc.potonganHutang,
          potonganLainnya: calc.potonganLainnya,
          ketPotongan: calc.ketPotongan,
          detailPotongan: {
            bpjs: calc.potonganBpjs,
            bpjsKT: calc.bpjsKT,
            bpjsKes: calc.bpjsKes,
            hutang: calc.potonganHutang,
            lainnya: calc.potonganLainnya,
            keterangan: calc.ketPotongan
          },
          thp: calc.thp
        };

        const res = await MineriumAPI.call('saveGaji', payload);
        btn.innerHTML = origText;
        btn.disabled = false;

        if (res && res.success) {
          showAdminToast(`✅ Data gaji ${nama} (${formatIDR(calc.thp)}) berhasil disimpan ke Sheet GAJI!`, 'success');
          resetAdminGajiForm();
          await loadAdminGaji(true);
        } else {
          alert("Gagal menyimpan data gaji: " + ((res && res.error) || 'Terjadi kesalahan'));
        }
      } catch (err) {
        btn.innerHTML = origText;
        btn.disabled = false;
        alert("Gagal menghubungi server: " + err.message);
      }
    }

    function renderAdminGajiList() {
      const containerEl = document.getElementById('admin-gaji-container');
      const query = (document.getElementById('search-admin-gaji').value || '').toLowerCase().trim();

      const filtered = (gajiAdminData.items || []).filter(item => {
        if (!query) return true;
        return (item.fullName && item.fullName.toLowerCase().includes(query))
          || (item.periode && item.periode.toLowerCase().includes(query))
          || (item.company && item.company.toLowerCase().includes(query))
          || (item.division && item.division.toLowerCase().includes(query));
      });

      if (filtered.length === 0) {
        containerEl.innerHTML = `<div class="empty-box">Belum ada data gaji yang tersimpan atau cocok dengan pencarian pada sheet GAJI.</div>`;
        return;
      }

      let tableRows = '';
      let mobileCards = '';

      filtered.forEach((item, idx) => {
        const realIdx = gajiAdminData.items.indexOf(item);
        const subMeta = (item.company && item.company !== '-') || (item.division && item.division !== '-')
          ? `${escapeHtml(item.company || '-')} &bull; ${escapeHtml(item.division || '-')}`
          : `Baris #${item.rowNumber}`;

        let detailTunjanganHtml = '';
        let detailTunjanganMobile = '';
        if (item.detailTunjangan) {
          const t = item.detailTunjangan;
          const tp = [];
          if (t.transport > 0) tp.push(`Trans: ${formatIDR(t.transport)}`);
          if (t.makan > 0)     tp.push(`Makan: ${formatIDR(t.makan)}`);
          if (t.kehadiran > 0) tp.push(`Hadir: ${formatIDR(t.kehadiran)}`);
          if (t.lembur > 0)    tp.push(`Lembur: ${formatIDR(t.lembur)}`);
          if (t.lapangan > 0)  tp.push(`Lapangan: ${formatIDR(t.lapangan)}`);
          if (t.keahlian > 0)  tp.push(`Keahlian: ${formatIDR(t.keahlian)}`);
          if (t.jabatan > 0)   tp.push(`Jabatan: ${formatIDR(t.jabatan)}`);
          if (tp.length > 0) {
            detailTunjanganHtml = `<div style="font-size:0.68rem; color:#2e7d32; margin-top:3px; line-height:1.2;">${escapeHtml(tp.join(' • '))}</div>`;
            detailTunjanganMobile = `<div style="font-size:0.62rem; color:#2e7d32; margin-top:2px;">${escapeHtml(tp.join(', '))}</div>`;
          }
        }

        let detailPotonganHtml = '';
        let detailPotonganMobile = '';
        if (item.detailPotongan) {
          const d = item.detailPotongan;
          const p = [];
          if (d.bpjsKT > 0)  p.push(`BPJS KT: ${formatIDR(d.bpjsKT)}`);
          if (d.bpjsKes > 0) p.push(`BPJS Kes: ${formatIDR(d.bpjsKes)}`);
          if (!d.bpjsKT && !d.bpjsKes && d.bpjs > 0) p.push(`BPJS: ${formatIDR(d.bpjs)}`);
          if (d.hutang > 0)  p.push(`Hutang: ${formatIDR(d.hutang)}`);
          if (d.lainnya > 0) p.push(`Lain: ${formatIDR(d.lainnya)}`);
          if (p.length > 0) {
            detailPotonganHtml = `<div style="font-size:0.68rem; color:#888; margin-top:3px; line-height:1.2;">${escapeHtml(p.join(' • '))}</div>`;
            detailPotonganMobile = `<div style="font-size:0.62rem; color:#c62828; margin-top:2px;">${escapeHtml(p.join(', '))}</div>`;
          }
        }

        tableRows += `
          <tr>
            <td style="color:#888; font-weight:600; width:45px;">${idx + 1}</td>
            <td>
              <div>
                <b style="color:#104C74; font-size:0.9rem;">${escapeHtml(item.fullName)}</b>
                <div style="font-size:0.72rem; color:#777;">${subMeta}</div>
              </div>
            </td>
            <td><span class="metric-pill metric-jam">${formatIDR(item.pokok)}</span></td>
            <td>
              <span class="metric-pill metric-hari" style="color:#2e7d32;">+${formatIDR(item.tunjangan)}</span>
              ${detailTunjanganHtml}
            </td>
            <td>
              <span class="metric-pill metric-lembur" style="color:#c62828;">-${formatIDR(item.potongan)}</span>
              ${detailPotonganHtml}
            </td>
            <td><b style="color:#1b5e20; font-size:0.95rem; font-family:monospace;">${formatIDR(item.thp)}</b></td>
            <td><span class="metric-pill metric-cuti">${escapeHtml(item.periode)}</span></td>
            <td style="font-size:0.75rem; color:#666; white-space:nowrap;">${escapeHtml(item.tanggalInput)}</td>
            <td>
              <button type="button" class="btn-refresh" style="background:#104C74; padding:6px 12px; font-size:0.75rem;" onclick="openAdminSlipModal(${realIdx})">
                📄 Cetak Slip
              </button>
            </td>
          </tr>
        `;

        mobileCards += `
          <div class="emp-card type-hadir">
            <div class="emp-info">
              <div class="emp-top">
                <div>
                  <div class="emp-name">${escapeHtml(item.fullName)}</div>
                  <div class="emp-meta">${subMeta} &bull; Periode: <b>${escapeHtml(item.periode)}</b></div>
                </div>
                <div style="text-align:right;">
                  <span style="font-size:0.68rem; color:#666;">THP</span>
                  <div style="font-weight:800; color:#1b5e20; font-size:0.95rem;">${formatIDR(item.thp)}</div>
                </div>
              </div>

              <div class="emp-reason" style="display:grid; grid-template-columns:repeat(3, 1fr); gap:6px; text-align:center; margin-top:8px;">
                <div style="background:white; padding:6px 4px; border-radius:6px; border:1px solid #e3f2fd;">
                  <div style="font-size:0.65rem; color:#666;">Pokok</div>
                  <div style="font-weight:700; color:#0d47a1;">${formatIDR(item.pokok)}</div>
                </div>
                <div style="background:white; padding:6px 4px; border-radius:6px; border:1px solid #c8e6c9;">
                  <div style="font-size:0.65rem; color:#2e7d32;">Tunjangan</div>
                  <div style="font-weight:700; color:#2e7d32;">+${formatIDR(item.tunjangan)}</div>
                  ${detailTunjanganMobile}
                </div>
                <div style="background:white; padding:6px 4px; border-radius:6px; border:1px solid #ffcdd2;">
                  <div style="font-size:0.65rem; color:#c62828;">Potongan</div>
                  <div style="font-weight:700; color:#c62828;">-${formatIDR(item.potongan)}</div>
                  ${detailPotonganMobile}
                </div>
              </div>

              <div style="margin-top:10px; display:flex; justify-content:space-between; align-items:center;">
                <span style="font-size:0.7rem; color:#777;">Tercatat: ${escapeHtml(item.tanggalInput)}</span>
                <button type="button" class="btn-refresh" style="background:#104C74; padding:6px 12px; font-size:0.75rem;" onclick="openAdminSlipModal(${realIdx})">
                  📄 Cetak Slip
                </button>
              </div>
            </div>
          </div>
        `;
      });

      containerEl.innerHTML = `
        <div class="desktop-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>No</th>
                <th>Nama Karyawan </th>
                <th>Gaji Pokok </th>
                <th>Tunjangan </th>
                <th>Potongan </th>
                <th>Take Home Pay </th>
                <th>Periode Gaji</th>
                <th>Tgl Input</th>
                <th>Aksi</th>
              </tr>
            </thead>
            <tbody>
              ${tableRows}
            </tbody>
          </table>
        </div>
        <div class="mobile-card-list">
          ${mobileCards}
        </div>
      `;
    }

    function openAdminSlipModal(idx) {
      const item = (gajiAdminData.items && gajiAdminData.items[idx]);
      if (!item) return showAdminToast("Data gaji tidak ditemukan", "warn");

      currentAdminSlip = item;

      document.getElementById('adm-slip-company').textContent = item.company && item.company !== '-' ? item.company : 'MINERIUM GROUP';
      document.getElementById('adm-slip-periode').textContent = item.periode || '-';
      document.getElementById('adm-slip-nama').textContent    = item.fullName;
      document.getElementById('adm-slip-pt').textContent      = item.company || 'MINERIUM GROUP';
      document.getElementById('adm-slip-divisi').textContent  = item.division || '-';
      document.getElementById('adm-slip-tgl').textContent     = item.tanggalInput || '-';

      let tbodyHtml = `
        <tr>
          <td><b>Gaji Pokok</b></td>
          <td class="slip-amount-col">${formatIDR(item.pokok)}</td>
        </tr>
      `;

      // Tampilkan rincian tunjangan hanya jika nominal > 0 (khusus Jabatan & Keahlian tidak boleh tampil jika Rp 0)
      if (item.detailTunjangan && (item.detailTunjangan.transport > 0 || item.detailTunjangan.makan > 0 || item.detailTunjangan.kehadiran > 0 || item.detailTunjangan.lembur > 0 || item.detailTunjangan.lapangan > 0 || item.detailTunjangan.keahlian > 0 || item.detailTunjangan.jabatan > 0)) {
        const t = item.detailTunjangan;
        if (t.transport > 0) {
          tbodyHtml += `
            <tr style="background:#fafffa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#2e7d32;">&bull; Tunjangan Transport</td>
              <td class="slip-amount-col" style="color:#2e7d32;">+ ${formatIDR(t.transport)}</td>
            </tr>
          `;
        }
        if (t.makan > 0) {
          tbodyHtml += `
            <tr style="background:#fafffa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#2e7d32;">&bull; Tunjangan Makan</td>
              <td class="slip-amount-col" style="color:#2e7d32;">+ ${formatIDR(t.makan)}</td>
            </tr>
          `;
        }
        if (t.kehadiran > 0) {
          tbodyHtml += `
            <tr style="background:#fafffa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#2e7d32;">&bull; Tunjangan Kehadiran</td>
              <td class="slip-amount-col" style="color:#2e7d32;">+ ${formatIDR(t.kehadiran)}</td>
            </tr>
          `;
        }
        if (t.lembur > 0) {
          tbodyHtml += `
            <tr style="background:#fafffa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#2e7d32;">&bull; Tunjangan Lembur</td>
              <td class="slip-amount-col" style="color:#2e7d32;">+ ${formatIDR(t.lembur)}</td>
            </tr>
          `;
        }
        if (t.lapangan > 0) {
          tbodyHtml += `
            <tr style="background:#fafffa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#2e7d32;">&bull; Tunjangan Lapangan</td>
              <td class="slip-amount-col" style="color:#2e7d32;">+ ${formatIDR(t.lapangan)}</td>
            </tr>
          `;
        }
        if (t.keahlian > 0) {
          tbodyHtml += `
            <tr style="background:#fafffa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#2e7d32;">&bull; Tunjangan Keahlian</td>
              <td class="slip-amount-col" style="color:#2e7d32;">+ ${formatIDR(t.keahlian)}</td>
            </tr>
          `;
        }
        if (t.jabatan > 0) {
          tbodyHtml += `
            <tr style="background:#fafffa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#2e7d32;">&bull; Tunjangan Jabatan</td>
              <td class="slip-amount-col" style="color:#2e7d32;">+ ${formatIDR(t.jabatan)}</td>
            </tr>
          `;
        }
      }

      tbodyHtml += `
        <tr style="background:#f1f8e9; font-weight:700;">
          <td><b>Total Tunjangan</b></td>
          <td class="slip-amount-col" style="color:#2e7d32;">+ ${formatIDR(item.tunjangan)}</td>
        </tr>
      `;

      if (item.detailPotongan && (item.detailPotongan.bpjsKT > 0 || item.detailPotongan.bpjsKes > 0 || item.detailPotongan.bpjs > 0 || item.detailPotongan.hutang > 0 || item.detailPotongan.lainnya > 0)) {
        const d = item.detailPotongan;
        if (d.bpjsKT > 0) {
          tbodyHtml += `
            <tr style="background:#fffafa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#555;">&bull; Potongan BPJS Ketenagakerjaan</td>
              <td class="slip-amount-col" style="color:#c62828;">- ${formatIDR(d.bpjsKT)}</td>
            </tr>
          `;
        }
        if (d.bpjsKes > 0) {
          tbodyHtml += `
            <tr style="background:#fffafa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#555;">&bull; Potongan BPJS Kesehatan</td>
              <td class="slip-amount-col" style="color:#c62828;">- ${formatIDR(d.bpjsKes)}</td>
            </tr>
          `;
        }
        if (!d.bpjsKT && !d.bpjsKes && d.bpjs > 0) {
          tbodyHtml += `
            <tr style="background:#fffafa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#555;">&bull; Potongan BPJS (Kes / TK)</td>
              <td class="slip-amount-col" style="color:#c62828;">- ${formatIDR(d.bpjs)}</td>
            </tr>
          `;
        }
        if (d.hutang > 0) {
          tbodyHtml += `
            <tr style="background:#fffafa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#555;">&bull; Potongan Hutang / Kasbon</td>
              <td class="slip-amount-col" style="color:#c62828;">- ${formatIDR(d.hutang)}</td>
            </tr>
          `;
        }
        if (d.lainnya > 0) {
          const ket = d.keterangan ? ` (${escapeHtml(d.keterangan)})` : '';
          tbodyHtml += `
            <tr style="background:#fffafa; font-size:0.8rem;">
              <td style="padding-left:18px; color:#555;">&bull; Potongan Lainnya${ket}</td>
              <td class="slip-amount-col" style="color:#c62828;">- ${formatIDR(d.lainnya)}</td>
            </tr>
          `;
        }
      }

      tbodyHtml += `
        <tr style="background:#fff5f5; font-weight:700;">
          <td><b>Total Potongan</b></td>
          <td class="slip-amount-col" style="color:#c62828;">- ${formatIDR(item.potongan)}</td>
        </tr>
      `;

      const tbodyEl = document.getElementById('adm-slip-table-body');
      if (tbodyEl) {
        tbodyEl.innerHTML = tbodyHtml;
      } else {
        document.getElementById('adm-slip-pokok').textContent     = formatIDR(item.pokok);
        document.getElementById('adm-slip-tunjangan').textContent = '+ ' + formatIDR(item.tunjangan);
        document.getElementById('adm-slip-potongan').textContent  = '- ' + formatIDR(item.potongan);
      }

      document.getElementById('adm-slip-thp').textContent       = formatIDR(item.thp);
      document.getElementById('adm-slip-sign-emp').textContent  = item.fullName;

      document.getElementById('admin-slip-modal').style.display = 'flex';
    }

    function closeAdminSlipModal() {
      document.getElementById('admin-slip-modal').style.display = 'none';
    }

    function downloadAdminSlipPdf() {
      const element = document.getElementById('admin-slip-content');
      const btn = document.getElementById('btn-admin-download-pdf');
      if (!element) return;

      const empName = (currentAdminSlip && currentAdminSlip.fullName ? currentAdminSlip.fullName : 'Karyawan').replace(/[^a-zA-Z0-9_\s]/g, '').trim();
      const periode = (currentAdminSlip && currentAdminSlip.periode ? currentAdminSlip.periode : 'Bulan').replace(/[^a-zA-Z0-9_\s]/g, '_').trim();
      const filename = `Slip_Gaji_${empName}_${periode}.pdf`;

      if (typeof html2pdf === 'undefined') {
        showAdminToast("Fitur PDF siap, gunakan dialog Print > Save as PDF", "warn");
        window.print();
        return;
      }

      const originalText = btn ? btn.innerHTML : '';
      if (btn) {
        btn.innerHTML = '<span>⏳</span> Menyiapkan PDF...';
        btn.disabled = true;
      }

      const opt = {
        margin:       [10, 10, 10, 10],
        filename:     filename,
        image:        { type: 'jpeg', quality: 0.98 },
        html2canvas:  { scale: 2, useCORS: true, letterRendering: true },
        jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
      };

      html2pdf().set(opt).from(element).save().then(() => {
        if (btn) { btn.innerHTML = originalText; btn.disabled = false; }
        showAdminToast("✅ Slip Gaji berhasil diunduh ke PDF!", "success");
      }).catch((err) => {
        if (btn) { btn.innerHTML = originalText; btn.disabled = false; }
        console.error("html2pdf error:", err);
        showAdminToast("⚠️ Mengalihkan ke dialog cetak PDF bawaan browser", "warn");
        window.print();
      });
    }

    function printAdminSlip() {
      window.print();
    }

    function logoutAdmin() {
      localStorage.removeItem(ADMIN_SESSION_KEY);
      window.location.href = 'index.php';
    }
  </script>
</body>
</html>
