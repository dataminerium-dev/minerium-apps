/* ==================================================
   MINERIUM PORTAL - APP LOGIC
   Port dari <script> asli di index.html (GAS).
   Semua google.script.run diganti MineriumAPI.call() (fetch async).
   Fungsi tetap global karena dipanggil lewat atribut onclick di HTML.
   ================================================== */

// --- GLOBAL VARIABLES ---
let currentUserData = null;
let activeCompany = "";
let activeDivision = "";
let workSeconds = 0;
let timerInterval = null;
let isAdminLoginMode = false;

const SESSION_KEY = 'minerium_session_v1';
const ADMIN_SESSION_KEY = 'minerium_admin_session_v1';

// --- HELPER KECIL (keamanan string di innerHTML / onclick) ---
function escapeHtml(str) {
  return String(str == null ? '' : str)
    .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
}
function escapeJsAttr(str) {
  // untuk string di dalam onclick="fn('...')"
  return escapeHtml(String(str == null ? '' : str).replace(/\\/g, '\\\\').replace(/'/g, "\\'"));
}

/**
 * Buka link eksternal setelah proses async TANPA diblokir popup-blocker.
 * Tab dibuka sinkron saat user klik, lalu diarahkan setelah URL didapat
 * (di GAS lama window.open dipanggil di callback, yang sering diblokir di HP).
 */
function openPendingTab() {
  let win = null;
  try {
    win = window.open('', '_blank');
    if (win) win.document.write('<p style="font-family:sans-serif;padding:20px;color:#555">Memuat...</p>');
  } catch (e) { /* abaikan */ }
  return {
    go(url) {
      if (win && !win.closed) { win.location.href = url; }
      else if (!window.open(url, '_blank')) { window.location.href = url; }
    },
    close() { if (win && !win.closed) win.close(); }
  };
}

// --- SAAT APLIKASI DIBUKA (AUTO-RESTORE) ---
window.onload = function() {
  // 1. Cek apakah ada data tersimpan di HP?
  const savedSession = localStorage.getItem(SESSION_KEY);

  if (savedSession) {
    try {
      // 🟢 JIKA ADA: Restore Data
      currentUserData = JSON.parse(savedSession);

      // Render Tampilan Profil
      renderProfile();
      updateDateDisplay();
      switchSection('view-menu');
      initUserNotifications();

      // 🟢 RESTORE STATUS ABSENSI
      if (currentUserData.checkInTime) {
        document.getElementById('box-in').classList.add('filled');
        document.getElementById('time-in').textContent = currentUserData.checkInTime;

        // Logic Smart Timer: Hitung selisih waktu saat ini dengan waktu Check In
        if (!currentUserData.checkOutTime) {
          if (currentUserData.checkInTimestamp) {
            const now = new Date().getTime();
            const selisihDetik = Math.floor((now - currentUserData.checkInTimestamp) / 1000);
            workSeconds = selisihDetik > 0 ? selisihDetik : 0;
          }
          startTimer();
        }
      }

      // Restore Check Out jika sudah
      if (currentUserData.checkOutTime) {
        document.getElementById('box-out').classList.add('filled');
        document.getElementById('time-out').textContent = currentUserData.checkOutTime;
        const autoNoteEl = document.getElementById('auto-out-note');
        if (autoNoteEl) autoNoteEl.style.display = currentUserData.isAutoCheckout ? 'block' : 'none';
        stopTimer();
      }

      initAutoCheckoutWatcher();

      console.log("Sesi dipulihkan untuk: " + currentUserData.username);
    } catch (e) {
      // Data sesi rusak -> bersihkan agar app tidak macet
      console.warn("Sesi lokal rusak, dihapus.", e);
      localStorage.removeItem(SESSION_KEY);
      currentUserData = null;
      switchSection('view-login');
    }
  }

  // Tetap ambil data terbaru dari spreadsheet untuk dropdown
  loadUserList();
};

async function loadUserList() {
  const input = document.getElementById('userInput');
  try {
    const data = await MineriumAPI.call('getFormData');
    initData(data);
  } catch (err) {
    console.error(err);
    if (input) input.placeholder = 'Gagal memuat user';
    showToast("⚠️ " + err.message, "error");
  }
}

function updateDateDisplay() {
  const options = { weekday: 'long', day: 'numeric', month: 'short' };
  document.getElementById('current-date').textContent = new Date().toLocaleDateString('id-ID', options);
}

function initData(data) {
  const list = document.getElementById('userList');
  if (!list) return;
  list.innerHTML = '';
  ((data && data.users) || []).forEach(u => {
    let opt = document.createElement('option');
    opt.value = u;
    list.appendChild(opt);
  });
}

// --- LOGIN SYSTEM (KARYAWAN & ADMIN) ---
function toggleAdminLogin() {
  isAdminLoginMode = !isAdminLoginMode;

  const subtitle = document.getElementById('loginSubtitle');
  const badge = document.getElementById('adminModeBadge');
  const userInput = document.getElementById('userInput');
  const passInput = document.getElementById('inputPass');
  const btnLogin = document.getElementById('btnLogin');
  const toggleLink = document.getElementById('toggleAdminLink');
  const loginError = document.getElementById('loginError');

  if (loginError) loginError.style.display = 'none';

  if (isAdminLoginMode) {
    if (subtitle) subtitle.textContent = "Monitoring Kehadiran & Operasional HR";
    if (badge) badge.style.display = 'block';
    if (userInput) {
      userInput.placeholder = "Username Admin (cth: admin)...";
      userInput.removeAttribute('list');
    }
    if (passInput) passInput.placeholder = "Masukkan Password / PIN Admin";
    if (btnLogin) {
      btnLogin.textContent = "MASUK DASHBOARD ADMIN";
      btnLogin.style.background = "#0B3553";
    }
    if (toggleLink) toggleLink.innerHTML = "← Kembali ke Login Karyawan";
  } else {
    if (subtitle) subtitle.textContent = "Masuk untuk memulai shift";
    if (badge) badge.style.display = 'none';
    if (userInput) {
      userInput.placeholder = "Ketik atau pilih user...";
      userInput.setAttribute('list', 'userList');
    }
    if (passInput) passInput.placeholder = "Masukkan PIN";
    if (btnLogin) {
      btnLogin.textContent = "MASUK";
      btnLogin.style.background = "var(--primary)";
    }
    if (toggleLink) toggleLink.innerHTML = "🔐 Masuk sebagai Admin";
  }
}

async function handleLogin() {
  const user = document.getElementById('userInput').value.trim();
  const pass = document.getElementById('inputPass').value;
  if (!user || !pass) return alert("Lengkapi data login!");

  const loginError = document.getElementById('loginError');
  loginError.style.display = 'none';
  document.getElementById('btnLogin').style.display = 'none';
  document.getElementById('loaderLogin').style.display = 'block';

  try {
    if (isAdminLoginMode) {
      const res = await MineriumAPI.call('loginAdmin', { username: user, password: pass });
      if (res && res.success) {
        localStorage.setItem(ADMIN_SESSION_KEY, JSON.stringify(res.data));
        const targetPage = (res.data && res.data.targetPage) ? res.data.targetPage : 'admin_index.html';
        window.location.href = targetPage;
        return;
      } else {
        loginError.textContent = (res && res.message) || "Kredensial Admin tidak valid!";
        loginError.style.display = 'block';
      }
      return;
    }

    const res = await MineriumAPI.call('loginUser', { username: user, password: pass });

    if (res && res.success) {
      currentUserData = res.data;

      // Simpan sesi login awal
      saveSession();

      renderProfile();
      updateDateDisplay();
      switchSection('view-menu');
      initUserNotifications();
      initAutoCheckoutWatcher();
    } else {
      loginError.textContent = "Password Salah!";
      loginError.style.display = 'block';
    }
  } catch (err) {
    alert("Login gagal: " + err.message);
  } finally {
    document.getElementById('btnLogin').style.display = 'block';
    document.getElementById('loaderLogin').style.display = 'none';
  }
}

// Tekan Enter di kolom PIN = klik MASUK
document.addEventListener('DOMContentLoaded', () => {
  const passInput = document.getElementById('inputPass');
  if (passInput) passInput.addEventListener('keydown', e => { if (e.key === 'Enter') handleLogin(); });
});

// --- FUNGSI PENYIMPAN MEMORI HP ---
function saveSession() {
  if (currentUserData) {
    localStorage.setItem(SESSION_KEY, JSON.stringify(currentUserData));
  }
}

// --- LOGOUT SYSTEM ---
function logout() {
  // Hapus data dari HP
  localStorage.removeItem(SESSION_KEY);
  currentUserData = null;
  activeCompany = "";
  activeDivision = "";

  // Reset Tampilan
  document.getElementById('box-in').classList.remove('filled');
  document.getElementById('time-in').textContent = "-- : --";
  document.getElementById('box-out').classList.remove('filled');
  document.getElementById('time-out').textContent = "-- : --";
  const autoNoteEl = document.getElementById('auto-out-note');
  if (autoNoteEl) autoNoteEl.style.display = 'none';
  stopTimer();
  stopAutoCheckoutWatcher();
  document.getElementById('work-timer').textContent = "00:00:00";
  workSeconds = 0;
  document.getElementById('inputPass').value = "";
  stopNotifPolling();

  switchSection('view-login');
}

// --- AUTO CHECK-OUT SISTEM PUKUL 17:30 ---
const AUTO_CHECKOUT_LIMIT_MIN = 17 * 60 + 30; // 17:30 (1050 menit)
let autoCheckoutInterval = null;
let autoCheckoutSyncBusy = false;

function getJakartaTimeInfo_() {
  try {
    const now = new Date();
    const parts = new Intl.DateTimeFormat('en-GB', {
      timeZone: 'Asia/Jakarta',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
      hour: '2-digit',
      minute: '2-digit',
      hour12: false
    }).formatToParts(now);
    const map = {};
    parts.forEach(p => { map[p.type] = p.value; });
    const hh = parseInt(map.hour, 10) || 0;
    const mm = parseInt(map.minute, 10) || 0;
    return {
      ymd: `${map.year}-${map.month}-${map.day}`,
      hour: hh,
      minute: mm,
      totalMinutes: hh * 60 + mm
    };
  } catch (e) {
    const d = new Date();
    return {
      ymd: `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`,
      hour: d.getHours(),
      minute: d.getMinutes(),
      totalMinutes: d.getHours() * 60 + d.getMinutes()
    };
  }
}

function parseHHMMToMinutes_(timeStr) {
  const m = String(timeStr || '').trim().match(/^(\d{1,2}):(\d{2})/);
  if (!m) return -1;
  return (parseInt(m[1], 10) || 0) * 60 + (parseInt(m[2], 10) || 0);
}

function formatSecondsToHHMMSS_(sec) {
  const safe = Math.max(0, Math.floor(sec || 0));
  const h = Math.floor(safe / 3600).toString().padStart(2, '0');
  const m = Math.floor((safe % 3600) / 60).toString().padStart(2, '0');
  const s = (safe % 60).toString().padStart(2, '0');
  return `${h}:${m}:${s}`;
}

function applyCheckoutStateUI_(checkoutTimeStr, isAuto, showNotice) {
  const outTime = checkoutTimeStr || '17:30';
  document.getElementById('box-out').classList.add('filled');
  document.getElementById('time-out').textContent = outTime;
  const autoNoteEl = document.getElementById('auto-out-note');
  if (autoNoteEl) autoNoteEl.style.display = isAuto ? 'block' : 'none';

  stopTimer();

  if (currentUserData) {
    currentUserData.checkOutTime = outTime;
    currentUserData.isAutoCheckout = !!isAuto;
    if (isAuto && currentUserData.checkInTime) {
      const inMin = parseHHMMToMinutes_(currentUserData.checkInTime);
      const outMin = parseHHMMToMinutes_(outTime);
      if (inMin >= 0 && outMin > inMin) {
        workSeconds = (outMin - inMin) * 60;
        const timerEl = document.getElementById('work-timer');
        if (timerEl) timerEl.textContent = formatSecondsToHHMMSS_(workSeconds);
      }
    }
    saveSession();
  }

  if (showNotice) {
    if (isAuto) {
      showToast('⏰ Batas waktu 17:30 tercapai. Sistem melakukan Auto Check-Out otomatis pukul 17:30.', 'warn');
    } else {
      showToast('👋 Check Out Berhasil!');
    }
  }
}

async function syncUserAutoCheckoutWithServer(showNotice = false) {
  if (!currentUserData || !currentUserData.fullName || autoCheckoutSyncBusy) return false;
  autoCheckoutSyncBusy = true;
  try {
    const res = await MineriumAPI.call('syncUserAutoCheckout', {
      username: currentUserData.username,
      fullName: currentUserData.fullName,
      company: activeCompany || currentUserData.company || '-'
    });

    if (res && res.success) {
      if (res.checkedIn && res.checkInTime && !currentUserData.checkInTime) {
        currentUserData.checkInTime = res.checkInTime;
        document.getElementById('box-in').classList.add('filled');
        document.getElementById('time-in').textContent = res.checkInTime;
        saveSession();
      }

      if (res.checkedOut && res.checkOutTime) {
        const wasAlreadyOut = !!currentUserData.checkOutTime;
        applyCheckoutStateUI_(res.checkOutTime, !!res.autoCheckout, showNotice && !wasAlreadyOut);
        return true;
      }
    }
    return false;
  } catch (err) {
    console.warn('Sinkronisasi auto check-out gagal:', err);
    return false;
  } finally {
    autoCheckoutSyncBusy = false;
  }
}

function checkLocalAutoCheckoutCutoff_(showNotice = true) {
  if (!currentUserData || !currentUserData.checkInTime || currentUserData.checkOutTime) return;
  const nowInfo = getJakartaTimeInfo_();
  const inMin = parseHHMMToMinutes_(currentUserData.checkInTime);
  if (nowInfo.totalMinutes >= AUTO_CHECKOUT_LIMIT_MIN && (inMin < 0 || inMin < AUTO_CHECKOUT_LIMIT_MIN)) {
    syncUserAutoCheckoutWithServer(showNotice);
  }
}

function initAutoCheckoutWatcher() {
  stopAutoCheckoutWatcher();
  if (!currentUserData) return;

  // Sinkronisasi awal dengan DB_ABSENSI (memastikan jika sudah >= 17:30 langsung ter-checkout 17:30)
  syncUserAutoCheckoutWithServer(false);

  // Pantau setiap 15 detik agar tepat pukul 17:30 otomatis Check-Out di DB_ABSENSI & UI user
  autoCheckoutInterval = setInterval(() => {
    if (!currentUserData) return;
    checkLocalAutoCheckoutCutoff_(true);
  }, 15000);
}

function stopAutoCheckoutWatcher() {
  if (autoCheckoutInterval) {
    clearInterval(autoCheckoutInterval);
    autoCheckoutInterval = null;
  }
}

// --- ABSENSI ---
function handleAbsen(type) {
  const timeIn = document.getElementById('time-in').textContent;
  const timeOut = document.getElementById('time-out').textContent;

  if (type === 'IN' && timeIn !== "-- : --") return showToast("Anda sudah Check In!", "warn");
  if (type === 'OUT' && timeIn === "-- : --") return showToast("Belum Check In!", "error");
  if (type === 'OUT' && timeOut !== "-- : --") return showToast("Sudah Check Out!", "warn");

  // Khusus Check-Out: jika sudah pukul 17:30 atau lebih (dan Check-In sebelum 17:30), langsung proses Auto Check-Out 17:30
  if (type === 'OUT') {
    const nowInfo = getJakartaTimeInfo_();
    const inMin = parseHHMMToMinutes_(timeIn);
    if (nowInfo.totalMinutes >= AUTO_CHECKOUT_LIMIT_MIN && (inMin < 0 || inMin < AUTO_CHECKOUT_LIMIT_MIN)) {
      const loaderOut = document.getElementById('loader-out');
      if (loaderOut && loaderOut.style.display === 'flex') return;
      if (loaderOut) loaderOut.style.display = 'flex';
      syncUserAutoCheckoutWithServer(true).finally(() => {
        if (loaderOut) loaderOut.style.display = 'none';
      });
      return;
    }
  }

  if (!navigator.geolocation) return alert("Browser tidak support GPS");
  const loaderId = type === 'IN' ? 'loader-in' : 'loader-out';
  const loader = document.getElementById(loaderId);
  if (loader.style.display === 'flex') return; // cegah double-tap
  loader.style.display = 'flex';

  navigator.geolocation.getCurrentPosition(async (position) => {
    const coords = position.coords.latitude + "," + position.coords.longitude;
    try {
      const res = await MineriumAPI.call('processAbsensi', {
        username: currentUserData.username,
        fullName: currentUserData.fullName,
        company: activeCompany,
        type: type,
        coords: coords
      });

      if (res && res.success) {
        if (type === 'OUT') {
          applyCheckoutStateUI_(res.time, !!res.autoCheckout, true);
        } else {
          updateAbsenUI(type, res.time);
          currentUserData.checkInTime = res.time;
          currentUserData.checkInTimestamp = new Date().getTime();
          currentUserData.checkOutTime = null;
          currentUserData.isAutoCheckout = false;
          saveSession(); // <--- PENTING: Simpan perubahan status ke HP
        }
      } else {
        alert("Gagal menyimpan: " + (res && res.error));
      }
    } catch (err) {
      alert("Gagal menyimpan: " + err.message);
    } finally {
      loader.style.display = 'none';
    }
  }, (error) => {
    loader.style.display = 'none';
    alert("Gagal ambil lokasi! Izinkan browser akses GPS.");
  }, { enableHighAccuracy: true, timeout: 10000 });
}

// --- FITUR RESTORE MANUAL ---
async function openRestoreModal() {
  if (!currentUserData) return;

  // Gunakan modal yang sudah ada, tapi ubah judulnya
  const modal = document.getElementById('gform-modal');
  const list = document.getElementById('history-list');
  const title = modal.querySelector('h3');
  const inputBar = document.getElementById('new-folder-input'); // Sembunyikan input arsip
  const btnAction = document.getElementById('gform-button');    // Sembunyikan tombol arsip

  // Ubah Tampilan Modal jadi Mode Restore
  title.textContent = "⏱️ Riwayat Hari Ini";
  title.style.color = "#FF9F43"; // Warna beda biar sadar ini bukan arsip
  inputBar.style.display = 'none';
  btnAction.style.display = 'none';
  list.innerHTML = '<div class="loader" style="display:block"><div class="spinner"></div></div>';
  modal.style.display = 'flex';

  // Panggil Backend
  let logs;
  try {
    logs = await MineriumAPI.call('getTodayAbsensiHistory', { fullName: currentUserData.fullName });
  } catch (error) {
    // Backend tidak bisa dihubungi / error total
    list.innerHTML = `<p style='text-align:center; color:red; padding:20px;'>⚠️ Koneksi Gagal:<br>${escapeHtml(error.message)}</p>`;
    return;
  }
  logs = Array.isArray(logs) ? logs : [];

  // Cek jika Backend mengirim sinyal Error
  if (logs.length > 0 && logs[0].error) {
    list.innerHTML = `<p style='text-align:center; color:red; padding:20px;'>❌ Error Backend:<br>${escapeHtml(logs[0].message)}</p>`;
    return;
  }

  if (logs.length === 0) {
    list.innerHTML = "<p style='text-align:center; color:#999; padding:20px;'>Belum ada data absen hari ini.</p>";
    return;
  }

  let html = "";
  logs.forEach(log => {
    let badgeColor = log.type === 'IN' ? '#e8f5e9' : '#ffebee';
    let textColor = log.type === 'IN' ? '#2e7d32' : '#c62828';

    html += `
      <div class="history-item">
        <div style="display:flex; align-items:center; gap:10px;">
          <span style="background:${badgeColor}; color:${textColor}; padding:4px 8px; border-radius:5px; font-weight:bold; font-size:0.8rem;">${escapeHtml(log.type)}</span>
          <span style="font-weight:600;">${escapeHtml(log.time)}${log.autoCheckout ? ' <small style="color:#e65100;">(Auto 17:30)</small>' : ''}</span>
        </div>
        ${log.type === 'IN' ? `<button class="history-btn" onclick="restoreCheckIn('${escapeJsAttr(log.time)}')" style="background:#2A7BB3;">Pulihkan</button>` : '<span style="font-size:0.8rem; color:#999">Recorded</span>'}
      </div>
    `;
  });
  list.innerHTML = html;
}

// Fungsi Eksekusi Pemulihan
function restoreCheckIn(timeStr) {
  if (!currentUserData) return;

  if (confirm("Pulihkan sesi Check In jam " + timeStr + "?")) {
    // 1. Update Data Lokal
    currentUserData.checkInTime = timeStr;

    // 2. Kalkulasi Ulang Timestamp untuk Timer (PENTING)
    const now = new Date();
    const [hours, minutes] = timeStr.split(':');
    now.setHours(hours);
    now.setMinutes(minutes);
    now.setSeconds(0);

    currentUserData.checkInTimestamp = now.getTime();
    currentUserData.checkOutTime = null; // Reset checkout kalau ada (asumsi mau checkout ulang)

    // 3. Simpan & Render Ulang
    saveSession();

    // Update UI Manual
    document.getElementById('box-in').classList.add('filled');
    document.getElementById('time-in').textContent = timeStr;
    document.getElementById('box-out').classList.remove('filled');
    document.getElementById('time-out').textContent = "-- : --";

    // Hitung ulang timer yang sedang berjalan
    const currentTime = new Date().getTime();
    const selisihDetik = Math.floor((currentTime - currentUserData.checkInTimestamp) / 1000);
    workSeconds = selisihDetik > 0 ? selisihDetik : 0;
    startTimer();

    // Tutup Modal & Beri Feedback
    closeGFormModal();

    // KEMBALIKAN TAMPILAN MODAL KE ASAL (Supaya menu arsip tidak rusak)
    setTimeout(() => {
      document.getElementById('new-folder-input').style.display = 'block';
      document.getElementById('gform-button').style.display = 'block';
      document.querySelector('#gform-modal h3').style.color = 'var(--primary)';
    }, 500);

    showToast("✅ Sesi berhasil dipulihkan!");
    // Cek ulang status Check-Out dari DB_ABSENSI (agar tidak bisa melewati batas Auto Check-Out 17:30)
    syncUserAutoCheckoutWithServer(true);
  }
}

function updateAbsenUI(type, timeStr) {
  if (type === 'IN') {
    document.getElementById('box-in').classList.add('filled');
    document.getElementById('time-in').textContent = timeStr;
    showToast("✅ Check In Berhasil!");
    startTimer();
  } else {
    document.getElementById('box-out').classList.add('filled');
    document.getElementById('time-out').textContent = timeStr;
    showToast("👋 Check Out Berhasil!");
    stopTimer();
  }
}

function startTimer() {
  if (timerInterval) return;
  timerInterval = setInterval(() => {
    workSeconds++;
    const h = Math.floor(workSeconds / 3600).toString().padStart(2, '0');
    const m = Math.floor((workSeconds % 3600) / 60).toString().padStart(2, '0');
    const s = (workSeconds % 60).toString().padStart(2, '0');
    document.getElementById('work-timer').textContent = `${h}:${m}:${s}`;
  }, 1000);
}
function stopTimer() { clearInterval(timerInterval); timerInterval = null; }

function renderProfile() {
  // 1. Render Nama & Foto
  document.getElementById('card-name').textContent = currentUserData.fullName;
  document.getElementById('card-img').src = currentUserData.photoUrl;

  // 2. LOGIKA PT (Dropdown vs Badge)
  const ptWrapper = document.getElementById('pt-wrapper');
  ptWrapper.innerHTML = '';
  const company = String(currentUserData.company || '');

  if (company.includes(',')) {
    // Jika Multi PT -> Buat Dropdown
    const arr = company.split(',').map(s => s.trim());

    // Set default ke pilihan pertama atau yg sudah aktif
    if (!activeCompany || !arr.includes(activeCompany)) activeCompany = arr[0];

    const sel = document.createElement('select');
    sel.className = 'profile-select';

    arr.forEach(a => {
      let opt = new Option(a, a);
      if (a === activeCompany) opt.selected = true; // Tandai yg aktif
      sel.add(opt);
    });

    // Saat diganti, update variabel activeCompany
    sel.onchange = (e) => {
      activeCompany = e.target.value;
      showToast("🏢 Pindah ke PT: " + activeCompany);
    };
    ptWrapper.appendChild(sel);
  } else {
    // Jika Single PT -> Buat Badge Biasa
    activeCompany = company;
    const ptBadge = document.createElement('span');
    ptBadge.className = 'pt-badge';
    ptBadge.textContent = activeCompany;
    ptWrapper.appendChild(ptBadge);
  }

  // 3. LOGIKA DIVISI (Dropdown vs Badge)
  const divWrapper = document.getElementById('div-wrapper');
  divWrapper.innerHTML = '';
  const division = String(currentUserData.division || '');

  if (division && division.includes(',')) {
    // Jika Multi Divisi -> Buat Dropdown
    const arr = division.split(',').map(s => s.trim());

    // Set default ke pilihan pertama
    if (!activeDivision || !arr.includes(activeDivision)) activeDivision = arr[0];

    const sel = document.createElement('select');
    sel.className = 'profile-select';
    sel.style.background = "rgba(255,255,255,0.15)";

    arr.forEach(a => {
      let opt = new Option(a, a);
      if (a === activeDivision) opt.selected = true;
      sel.add(opt);
    });

    // Saat diganti, update variabel activeDivision
    sel.onchange = (e) => {
      activeDivision = e.target.value;
      showToast("📂 Pindah ke Divisi: " + activeDivision);
    };
    divWrapper.appendChild(sel);
  } else {
    // Jika Single Divisi
    activeDivision = division || "-";
    const divBadge = document.createElement('span');
    divBadge.className = 'pt-badge';
    divBadge.style.background = "rgba(255,255,255,0.1)";
    divBadge.textContent = activeDivision;
    divWrapper.appendChild(divBadge);
  }
}

function showToast(msg, type = 'success') {
  const t = document.createElement('div'); t.className = 'toast'; t.textContent = msg;
  t.style.background = type === 'success' ? '#4CAF50' : type === 'warn' ? '#FF9800' : '#F44336';
  document.body.appendChild(t);
  setTimeout(() => t.remove(), 3000);
}

function switchSection(id) { document.querySelectorAll('.section').forEach(s => s.classList.remove('active')); document.getElementById(id).classList.add('active'); }
function goToMenu() { switchSection('view-menu'); closeGFormModal(); }

// --- ARSIP DOKUMEN (GOOGLE FORM) ---
async function openGFormModal() {
  if (!currentUserData) return;

  // --- RESET UI KEMBALI KE MODE ARSIP ---
  const title = document.querySelector('#gform-modal h3');
  title.textContent = "📁 Arsip Dokumen";
  title.style.color = "var(--primary)";

  document.getElementById('new-folder-input').style.display = 'block'; // Munculkan input lagi
  document.getElementById('gform-button').style.display = 'block';     // Munculkan tombol lagi

  document.getElementById('gform-modal').style.display = 'flex';
  const list = document.getElementById('history-list');
  list.innerHTML = "<div class='loader' style='display:block'><div class='spinner'></div></div>";

  let folders;
  try {
    folders = await MineriumAPI.call('getUserFolderHistory', {
      username: currentUserData.username,
      company: activeCompany
    });
  } catch (err) {
    list.innerHTML = `<p style='text-align:center; color:red; padding:20px;'>⚠️ ${escapeHtml(err.message)}</p>`;
    return;
  }
  folders = Array.isArray(folders) ? folders : [];

  let h = "";
  if (folders.length > 0) {
    folders.forEach(f => {
      const name = String(f.folderName);
      h += `<div class="history-item">
              <div style="display:flex; flex-direction:column;">
                  <span style="font-weight:500;">${escapeHtml(name.replace(/_/g, " / "))}</span>
                  <span style="font-size:0.75rem; color:#888;">Dipakai: ${escapeHtml(f.lastUsed)} (${escapeHtml(f.usageCount)}x)</span>
              </div>
              <button class="history-btn" onclick="document.getElementById('new-folder-input').value='${escapeJsAttr(name)}'">Pilih</button>
            </div>`;
    });
  } else {
    h = "<p style='text-align:center; color:#999; padding:20px;'>Belum ada riwayat folder.</p>";
  }
  list.innerHTML = h;
}

function closeGFormModal() { document.getElementById('gform-modal').style.display = 'none'; }

async function openGoogleForm() {
  const folder = document.getElementById('new-folder-input').value;
  const btn = document.getElementById('gform-button');
  if (btn.disabled) return;
  btn.textContent = "Memproses...";
  btn.disabled = true;

  const tab = openPendingTab(); // buka tab sinkron agar tidak diblokir
  try {
    const res = await MineriumAPI.call('generateGoogleFormLink', {
      userData: { ...currentUserData, company: activeCompany }, // sama seperti versi GAS
      folderName: folder
    });
    if (res && res.success) {
      tab.go(res.formUrl);
    } else if (res && res.fallbackUrl) {
      showToast("⚠️ Prefill gagal, membuka form kosong", "warn");
      tab.go(res.fallbackUrl);
    } else {
      tab.close();
      showToast("❌ " + ((res && res.error) || "Gagal membuat link form"), "error");
    }
  } catch (err) {
    tab.close();
    showToast("❌ " + err.message, "error");
  } finally {
    btn.textContent = "BUKA GOOGLE FORM";
    btn.disabled = false;
  }
}

// --- JADWAL EMAIL ---
async function goToEmail() {
  document.getElementById('pic-status').textContent = currentUserData.username;
  switchSection('view-email');
  document.getElementById('dropzoneText').textContent = "📂 Klik / Tarik File ke sini";
  document.getElementById('emailLink').value = "";
  document.getElementById('emailFile').value = "";
  document.getElementById('largeFilePrompt').style.display = 'none';

  const sel = document.getElementById('clientSelect');
  sel.innerHTML = '<option>Memuat...</option>';
  try {
    const res = await MineriumAPI.call('getClientByPIC', { picName: currentUserData.username });
    sel.innerHTML = '<option>Pilih...</option>';
    (Array.isArray(res) ? res : []).forEach(c => {
      // FORMAT: Nama - PT
      let opt = new Option(c.nama + " - " + c.perusahaan, c.email);
      opt.setAttribute('data-name', c.nama);
      sel.add(opt);
    });
  } catch (err) {
    sel.innerHTML = '<option>Pilih...</option>';
    showToast("⚠️ Gagal memuat klien: " + err.message, "error");
  }
}

function autoFillEmail() { document.getElementById('emailTo').value = document.getElementById('clientSelect').value; }

async function updateDropzoneUI() {
  const file = document.getElementById('emailFile').files[0];
  const linkIn = document.getElementById('emailLink');
  const dzText = document.getElementById('dropzoneText');
  const prompt = document.getElementById('largeFilePrompt');
  prompt.style.display = 'none';
  if (!file) return;

  const sizeMB = file.size / (1024 * 1024);
  if (sizeMB > 25) {
    dzText.textContent = "❌ File Terlalu Besar (>25MB)";
    try {
      const res = await MineriumAPI.call('getOrCreateFolderURL', {
        asalPT: activeCompany, divisi: "EMAIL_ATTACHMENTS", folderCustom: file.name
      });
      if (res && res.success) {
        document.getElementById('folderLink').href = res.folderUrl;
        prompt.style.display = 'block';
        linkIn.focus();
      }
    } catch (err) {
      showToast("⚠️ " + err.message, "error");
    }
  } else {
    dzText.textContent = "📄 " + file.name + ` (${sizeMB.toFixed(1)} MB)`;
    linkIn.placeholder = "Otomatis terisi setelah upload...";
  }
}

async function submitEmail() {
  const tgl = document.getElementById('inputDate').value;
  const jam = document.getElementById('inputTime').value;
  const sel = document.getElementById('clientSelect');
  const fileInput = document.getElementById('emailFile');
  let link = document.getElementById('emailLink').value;

  if (!tgl || !jam) return alert("Pilih Tanggal & Jam Kirim!");

  const selectedOpt = sel.options[sel.selectedIndex];
  const namaKlien = selectedOpt ? (selectedOpt.getAttribute('data-name') || selectedOpt.text) : "";

  const btn = document.getElementById('btnSendEmail');
  const loader = document.getElementById('loaderEmail');
  btn.style.display = 'none'; loader.style.display = 'block';

  try {
    // 1. Upload file ke Drive (jika ada & belum ada link)
    if (fileInput.files.length > 0 && !link) {
      const file = fileInput.files[0];
      if (file.size / (1024 * 1024) <= 25) {
        const base64 = await getBase64(file);
        try {
          const res = await MineriumAPI.call('processUpload', {
            fileData: base64, fileName: file.name, mimeType: file.type || 'application/octet-stream',
            asalPT: activeCompany, folderCustom: "Email Attachments"
          }, { timeout: 300000 }); // upload besar butuh waktu lebih lama
          if (res && res.success) {
            link = res.fileUrl;
            document.getElementById('emailLink').value = link;
          } else {
            showToast("⚠️ Upload gagal: " + ((res && res.error) || ''), "warn");
          }
        } catch (err) {
          showToast("⚠️ Upload gagal: " + err.message, "warn");
        }
      }
    }

    // 2. Masukkan ke antrian email
    const data = {
      to: document.getElementById('emailTo').value,
      clientName: namaKlien,
      subject: document.getElementById('emailSubject').value,
      message: document.getElementById('emailBody').value,
      fileLink: link,
      senderName: currentUserData.username,
      tgl: tgl,
      jam: jam
    };
    const res = await MineriumAPI.call('queueEmailFeature', data);
    if (res && res.success) { showToast("Masuk Antrian!"); goToMenu(); }
    else { alert("Gagal: " + (res && res.error)); }
  } catch (err) {
    alert("Gagal: " + err.message);
  } finally {
    btn.style.display = 'block'; loader.style.display = 'none';
  }
}

function getBase64(file) { return new Promise((r, j) => { const x = new FileReader(); x.readAsDataURL(file); x.onload = () => r(x.result.split(',')[1]); x.onerror = e => j(e); }); }

// --- FITUR BUKA DRIVE DIVISI ---
async function openMyDivisionDrive() {
  if (!currentUserData) return showToast("❌ Data user belum siap");

  // Gunakan activeDivision & activeCompany (BUKAN data mentah currentUserData)
  const targetDiv = activeDivision;
  const targetPT = activeCompany;

  showToast(`🔄 Buka Drive: ${targetDiv} (${targetPT})...`);

  const tab = openPendingTab();
  try {
    const res = await MineriumAPI.call('getMyDivisionFolder', { division: targetDiv, company: targetPT });
    if (res && res.success) {
      tab.go(res.url);
    } else {
      tab.close();
      showToast("❌ " + (res && res.message), "error");
    }
  } catch (err) {
    tab.close();
    showToast("❌ " + err.message, "error");
  }
}

// --- FITUR SUB-MENU DOKUMEN ---
function openDocMenu() {
  document.getElementById('doc-menu-modal').style.display = 'flex';
}

function closeDocMenu() {
  document.getElementById('doc-menu-modal').style.display = 'none';
}

function selectArsip() {
  closeDocMenu();     // 1. Tutup menu pilihan
  setTimeout(() => {  // 2. Beri jeda dikit biar mulus
    openGFormModal(); // 3. Panggil fungsi Arsip yang asli
  }, 100);
}

function selectDrive() {
  closeDocMenu();        // 1. Tutup menu pilihan
  openMyDivisionDrive(); // 2. Panggil fungsi Drive yang asli
}

// --- FITUR FORM LEMBUR ---
function openLemburModal() {
  if (!currentUserData) return showToast("Silakan login terlebih dahulu", "warn");

  // Default tanggal hari ini (format YYYY-MM-DD untuk input date HTML5)
  const today = new Date();
  const yyyy = today.getFullYear();
  const mm = String(today.getMonth() + 1).padStart(2, '0');
  const dd = String(today.getDate()).padStart(2, '0');
  document.getElementById('lembur-tanggal').value = `${yyyy}-${mm}-${dd}`;

  // Reset input form
  document.getElementById('lembur-durasi').value = "";
  document.getElementById('lembur-keterangan').value = "";

  document.getElementById('btnSubmitLembur').style.display = 'block';
  document.getElementById('loaderLembur').style.display = 'none';
  document.getElementById('lembur-modal').style.display = 'flex';
}

function closeLemburModal() {
  document.getElementById('lembur-modal').style.display = 'none';
}

async function submitLembur() {
  if (!currentUserData) return showToast("Silakan login terlebih dahulu", "warn");

  const tanggal = document.getElementById('lembur-tanggal').value;
  const durasiVal = document.getElementById('lembur-durasi').value;
  const keterangan = document.getElementById('lembur-keterangan').value.trim();

  if (!tanggal) return alert("Pilih tanggal lembur!");
  if (!durasiVal || isNaN(durasiVal) || parseFloat(durasiVal) <= 0) {
    return alert("Masukkan durasi lembur yang valid (angka jam lebih dari 0)!");
  }
  if (!keterangan) return alert("Isi keterangan pekerjaan lembur!");

  const durasiNumber = parseFloat(durasiVal);

  const btn = document.getElementById('btnSubmitLembur');
  const loader = document.getElementById('loaderLembur');
  btn.style.display = 'none';
  loader.style.display = 'block';

  try {
    const payload = {
      username: currentUserData.username,
      fullName: currentUserData.fullName,
      company: activeCompany || currentUserData.company,
      division: activeDivision || currentUserData.division || "-",
      tanggal: tanggal,
      durasi: durasiNumber, // Angka murni sesuai instruksi
      keterangan: keterangan
    };

    const res = await MineriumAPI.call('processLembur', payload);

    if (res && res.success) {
      showToast(`✅ Lembur ${durasiNumber} jam berhasil dicatat! Menunggu approval Manager Departement.`);
      closeLemburModal();
      checkUserNotifications(false);
    } else {
      alert("Gagal menyimpan lembur: " + ((res && res.error) || "Terjadi kesalahan"));
    }
  } catch (err) {
    alert("Gagal menyimpan lembur: " + err.message);
  } finally {
    btn.style.display = 'block';
    loader.style.display = 'none';
  }
}

// --- FITUR INFORMASI & PENGAJUAN CUTI ---

let currentCutiInfo = { jatah: 0, terpakai: 0, sisa: 0, loaded: false };

async function openCutiModal() {
  if (!currentUserData) return showToast("Silakan login terlebih dahulu", "warn");

  const modal = document.getElementById('cuti-modal');
  const loading = document.getElementById('cuti-loading');
  const dataView = document.getElementById('cuti-data-view');
  const notFound = document.getElementById('cuti-not-found');

  modal.style.display = 'flex';
  loading.style.display = 'block';
  dataView.style.display = 'none';
  notFound.style.display = 'none';

  // Default tanggal mulai & selesai: hari ini
  const today = new Date();
  const yyyy = today.getFullYear();
  const mm = String(today.getMonth() + 1).padStart(2, '0');
  const dd = String(today.getDate()).padStart(2, '0');
  const todayStr = `${yyyy}-${mm}-${dd}`;

  document.getElementById('cuti-tgl-mulai').value = todayStr;
  document.getElementById('cuti-tgl-selesai').value = todayStr;
  document.getElementById('cuti-durasi-hari').value = "1";
  document.getElementById('cuti-alasan').value = "";
  document.getElementById('btnSubmitCuti').style.display = 'block';
  document.getElementById('loaderCuti').style.display = 'none';

  document.getElementById('cuti-user-badge').textContent = currentUserData.fullName;

  try {
    const res = await MineriumAPI.call('getUserCuti', { fullName: currentUserData.fullName });
    loading.style.display = 'none';

    if (res && res.success && !res.notFound) {
      currentCutiInfo = {
        jatah: res.jatah || 0,
        terpakai: res.terpakai || 0,
        sisa: res.sisa || 0,
        loaded: true
      };
      document.getElementById('cuti-val-jatah').textContent = currentCutiInfo.jatah;
      document.getElementById('cuti-val-terpakai').textContent = currentCutiInfo.terpakai;
      document.getElementById('cuti-val-sisa').textContent = currentCutiInfo.sisa;
      dataView.style.display = 'block';
    } else {
      currentCutiInfo = { jatah: 0, terpakai: 0, sisa: 0, loaded: false };
      notFound.style.display = 'block';
    }
  } catch (err) {
    loading.style.display = 'none';
    notFound.style.display = 'block';
    notFound.innerHTML = `⚠️ Gagal memuat data cuti: ${escapeHtml(err.message)}`;
  }
}

function closeCutiModal() {
  document.getElementById('cuti-modal').style.display = 'none';
}

function autoCalcCutiDays() {
  const tglMulai = document.getElementById('cuti-tgl-mulai').value;
  const tglSelesai = document.getElementById('cuti-tgl-selesai').value;
  if (!tglMulai || !tglSelesai) return;

  const d1 = new Date(tglMulai);
  const d2 = new Date(tglSelesai);

  if (d2 < d1) {
    document.getElementById('cuti-tgl-selesai').value = tglMulai;
    document.getElementById('cuti-durasi-hari').value = "1";
    return;
  }

  const diffTime = Math.abs(d2.getTime() - d1.getTime());
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
  document.getElementById('cuti-durasi-hari').value = diffDays;
}

async function submitCuti() {
  if (!currentUserData) return showToast("Silakan login terlebih dahulu", "warn");

  const tglMulai = document.getElementById('cuti-tgl-mulai').value;
  const tglSelesai = document.getElementById('cuti-tgl-selesai').value;
  const durasiVal = document.getElementById('cuti-durasi-hari').value;
  const alasan = document.getElementById('cuti-alasan').value.trim();

  if (!tglMulai || !tglSelesai) return alert("Pilih tanggal mulai dan tanggal selesai cuti!");
  if (!durasiVal || isNaN(durasiVal) || parseFloat(durasiVal) <= 0) {
    return alert("Masukkan jumlah hari cuti yang valid (angka minimal 1 hari)!");
  }
  if (!alasan) return alert("Isi keterangan / alasan pengajuan cuti!");

  const durasiHari = parseFloat(durasiVal);

  if (currentCutiInfo.loaded && durasiHari > currentCutiInfo.sisa) {
    return alert(`Pengajuan ditolak! Jumlah hari cuti (${durasiHari} hari) melebihi sisa cuti Anda (${currentCutiInfo.sisa} hari).`);
  }

  const btn = document.getElementById('btnSubmitCuti');
  const loader = document.getElementById('loaderCuti');
  btn.style.display = 'none';
  loader.style.display = 'block';

  try {
    const payload = {
      fullName: currentUserData.fullName,
      company: activeCompany || currentUserData.company,
      division: activeDivision || currentUserData.division || "-",
      tanggalMulai: tglMulai,
      tanggalSelesai: tglSelesai,
      jumlahHari: durasiHari,
      keterangan: alasan
    };

    const res = await MineriumAPI.call('processPengajuanCuti', payload);

    if (res && res.success) {
      showToast(`✅ Pengajuan cuti ${durasiHari} hari terkirim! Menunggu approval Manager Departement.`);
      if (typeof res.sisa !== 'undefined') {
        currentCutiInfo.sisa = res.sisa;
        currentCutiInfo.terpakai = res.terpakai;
        document.getElementById('cuti-val-sisa').textContent = res.sisa;
        document.getElementById('cuti-val-terpakai').textContent = res.terpakai;
      }
      closeCutiModal();
      checkUserNotifications(false);
    } else {
      alert("Gagal mengajukan cuti: " + ((res && res.error) || "Terjadi kesalahan"));
    }
  } catch (err) {
    alert("Gagal mengajukan cuti: " + err.message);
  } finally {
    btn.style.display = 'block';
    loader.style.display = 'none';
  }
}

// =========================================================================
// --- FITUR FORM PENGAJUAN IZIN KEHADIRAN ---
// =========================================================================

function isIzinClockType_(jenis) {
  return jenis === 'Izin Datang Terlambat' || jenis === 'Izin Pulang Cepat' || jenis === 'Lupa Absen';
}

function openIzinModal() {
  if (!currentUserData) return showToast("Silakan login terlebih dahulu", "warn");

  const today = new Date();
  const yyyy = today.getFullYear();
  const mm = String(today.getMonth() + 1).padStart(2, '0');
  const dd = String(today.getDate()).padStart(2, '0');
  const todayStr = `${yyyy}-${mm}-${dd}`;

  const comp = activeCompany || currentUserData.company || '-';
  const div = activeDivision || currentUserData.division || '-';

  document.getElementById('izin-user-badge').textContent = currentUserData.fullName;
  document.getElementById('izin-user-meta').textContent = `${comp} • Divisi: ${div}`;

  document.getElementById('izin-jenis').value = 'Sakit';
  document.getElementById('izin-tgl-mulai').value = todayStr;
  document.getElementById('izin-tgl-selesai').value = todayStr;
  document.getElementById('izin-jumlah-hari').value = '1';
  document.getElementById('izin-jam').value = '';
  document.getElementById('izin-keterangan').value = '';
  clearIzinFile();
  onIzinJenisChange();

  document.getElementById('btnSubmitIzin').style.display = 'block';
  document.getElementById('loaderIzin').style.display = 'none';
  document.getElementById('izin-modal').style.display = 'flex';
}

function closeIzinModal() {
  document.getElementById('izin-modal').style.display = 'none';
}

function onIzinJenisChange() {
  const jenis = document.getElementById('izin-jenis').value;
  const selesaiWrap = document.getElementById('izin-tgl-selesai-wrap');
  const hariWrap = document.getElementById('izin-hari-wrap');
  const jamWrap = document.getElementById('izin-jam-wrap');
  const jamLabel = document.getElementById('izin-jam-label');

  if (isIzinClockType_(jenis)) {
    selesaiWrap.style.display = 'none';
    hariWrap.style.display = 'none';
    jamWrap.style.display = 'block';

    const tglMulai = document.getElementById('izin-tgl-mulai').value;
    if (tglMulai) document.getElementById('izin-tgl-selesai').value = tglMulai;
    document.getElementById('izin-jumlah-hari').value = '1';

    if (jenis === 'Izin Datang Terlambat') {
      jamLabel.textContent = 'Estimasi Jam Tiba / Masuk';
    } else if (jenis === 'Izin Pulang Cepat') {
      jamLabel.textContent = 'Rencana Jam Pulang';
    } else {
      jamLabel.textContent = 'Jam Kehadiran Sebenarnya (Masuk / Pulang)';
    }
  } else {
    selesaiWrap.style.display = 'block';
    hariWrap.style.display = 'block';
    jamWrap.style.display = 'none';
    document.getElementById('izin-jam').value = '';
    autoCalcIzinDays();
  }
}

function autoCalcIzinDays() {
  const jenis = document.getElementById('izin-jenis').value;
  const tglMulai = document.getElementById('izin-tgl-mulai').value;
  if (!tglMulai) return;

  if (isIzinClockType_(jenis)) {
    document.getElementById('izin-tgl-selesai').value = tglMulai;
    document.getElementById('izin-jumlah-hari').value = '1';
    return;
  }

  const tglSelesai = document.getElementById('izin-tgl-selesai').value;
  if (!tglSelesai) return;

  const d1 = new Date(tglMulai);
  const d2 = new Date(tglSelesai);

  if (d2 < d1) {
    document.getElementById('izin-tgl-selesai').value = tglMulai;
    document.getElementById('izin-jumlah-hari').value = '1';
    return;
  }

  const diffTime = Math.abs(d2.getTime() - d1.getTime());
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1;
  document.getElementById('izin-jumlah-hari').value = diffDays;
}

function onIzinFileChange() {
  const input = document.getElementById('izin-lampiran');
  const label = document.getElementById('izin-file-label');
  const clearWrap = document.getElementById('izin-clear-file-wrap');
  const file = input && input.files && input.files[0];

  if (!file) {
    clearIzinFile();
    return;
  }

  const sizeMB = file.size / (1024 * 1024);
  if (sizeMB > 5) {
    alert('Ukuran file bukti maksimal 5 MB! Silakan pilih foto atau PDF yang lebih kecil.');
    clearIzinFile();
    return;
  }

  const sizeStr = sizeMB >= 1 ? `${sizeMB.toFixed(1)} MB` : `${Math.max(1, Math.round(file.size / 1024))} KB`;
  label.textContent = `📄 ${file.name} (${sizeStr})`;
  label.style.color = 'var(--primary)';
  label.style.fontWeight = '600';
  if (clearWrap) clearWrap.style.display = 'block';
}

function clearIzinFile() {
  const input = document.getElementById('izin-lampiran');
  const label = document.getElementById('izin-file-label');
  const clearWrap = document.getElementById('izin-clear-file-wrap');
  if (input) input.value = '';
  if (label) {
    label.textContent = '📎 Klik untuk lampirkan Foto / PDF Bukti (Opsional)';
    label.style.color = '#666';
    label.style.fontWeight = '400';
  }
  if (clearWrap) clearWrap.style.display = 'none';
}

async function submitIzinKehadiran() {
  if (!currentUserData) return showToast("Silakan login terlebih dahulu", "warn");

  const jenisIzin = document.getElementById('izin-jenis').value;
  const tglMulai = document.getElementById('izin-tgl-mulai').value;
  const isClock = isIzinClockType_(jenisIzin);
  const tglSelesai = isClock ? tglMulai : document.getElementById('izin-tgl-selesai').value;
  const hariVal = isClock ? '1' : document.getElementById('izin-jumlah-hari').value;
  const jamTerkait = isClock ? document.getElementById('izin-jam').value.trim() : '';
  const keterangan = document.getElementById('izin-keterangan').value.trim();
  const fileInput = document.getElementById('izin-lampiran');
  const file = fileInput && fileInput.files && fileInput.files[0];

  if (!jenisIzin) return alert('Pilih jenis izin kehadiran!');
  if (!tglMulai || !tglSelesai) return alert('Pilih tanggal izin kehadiran!');
  if (isClock && !jamTerkait) return alert('Masukkan jam terkait untuk ' + jenisIzin + '!');

  const jumlahHari = parseFloat(hariVal);
  if (!isClock && (isNaN(jumlahHari) || jumlahHari <= 0)) {
    return alert('Masukkan jumlah hari izin yang valid (minimal 1 hari)!');
  }
  if (!keterangan) return alert('Isi keterangan / alasan pengajuan izin kehadiran!');

  const btn = document.getElementById('btnSubmitIzin');
  const loader = document.getElementById('loaderIzin');
  btn.style.display = 'none';
  loader.style.display = 'block';

  try {
    const payload = {
      username: currentUserData.username,
      fullName: currentUserData.fullName,
      company: activeCompany || currentUserData.company || '-',
      division: activeDivision || currentUserData.division || '-',
      jenisIzin: jenisIzin,
      tanggalMulai: tglMulai,
      tanggalSelesai: tglSelesai,
      jumlahHari: isClock ? 1 : jumlahHari,
      jamTerkait: jamTerkait || '-',
      keterangan: keterangan
    };

    let callOpts = {};
    if (file) {
      payload.fileData = await getBase64(file);
      payload.fileName = file.name;
      payload.mimeType = file.type || 'application/octet-stream';
      callOpts = { timeout: 180000 };
    }

    const res = await MineriumAPI.call('processIzinKehadiran', payload, callOpts);

    if (res && res.success) {
      showToast(`✅ Pengajuan ${jenisIzin} berhasil dikirim! Menunggu approval Manager Departement.`);
      closeIzinModal();
      checkUserNotifications(false);
    } else {
      alert('Gagal mengajukan izin: ' + ((res && res.error) || 'Terjadi kesalahan'));
    }
  } catch (err) {
    const msg = String((err && err.message) || err);
    if (msg.indexOf('Action tidak dikenal') !== -1) {
      alert('Backend Google Apps Script belum diperbarui ke versi terbaru. Silakan perbarui Code.gs di Apps Script lalu pilih Deploy > Manage deployments > New version.');
    } else {
      alert('Gagal mengajukan izin: ' + msg);
    }
  } finally {
    btn.style.display = 'block';
    loader.style.display = 'none';
  }
}

// =========================================================================
// --- FITUR PELAPORAN KARYAWAN (KHUSUS INDEX.HTML -> GM_HR_INDEX.HTML) ---
// =========================================================================

function openPelaporanModal() {
  if (!currentUserData) return showToast("Silakan login terlebih dahulu", "warn");

  const comp = activeCompany || currentUserData.company || '-';
  const div = activeDivision || currentUserData.division || '-';

  const badgeEl = document.getElementById('pelaporan-user-badge');
  const metaEl = document.getElementById('pelaporan-user-meta');
  if (badgeEl) badgeEl.textContent = currentUserData.fullName;
  if (metaEl) metaEl.textContent = `${comp} • Divisi: ${div}`;

  const descEl = document.getElementById('pelaporan-deskripsi');
  if (descEl) descEl.value = '';
  clearPelaporanFile();

  document.getElementById('btnSubmitPelaporan').style.display = 'block';
  document.getElementById('loaderPelaporan').style.display = 'none';
  document.getElementById('pelaporan-modal').style.display = 'flex';
}

function closePelaporanModal() {
  const modal = document.getElementById('pelaporan-modal');
  if (modal) modal.style.display = 'none';
}

function onPelaporanFileChange() {
  const input = document.getElementById('pelaporan-lampiran');
  const label = document.getElementById('pelaporan-file-label');
  const previewWrap = document.getElementById('pelaporan-preview-wrap');
  const clearWrap = document.getElementById('pelaporan-clear-file-wrap');
  const file = input && input.files && input.files[0];

  if (!file) {
    clearPelaporanFile();
    return;
  }

  const isImg = (file.type && file.type.startsWith('image/')) || /\.(png|jpe?g|gif|webp|bmp|heic|heif)$/i.test(file.name);
  const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);
  if (!isImg && !isPdf) {
    alert('Format file tidak didukung! Silakan unggah file Gambar (JPG/PNG/WEBP) atau PDF.');
    clearPelaporanFile();
    return;
  }

  const sizeMB = file.size / (1024 * 1024);
  if (sizeMB > 8) {
    alert('Ukuran file lampiran maksimal 8 MB! Silakan pilih gambar atau PDF yang lebih kecil.');
    clearPelaporanFile();
    return;
  }

  const sizeStr = sizeMB >= 1 ? `${sizeMB.toFixed(1)} MB` : `${Math.max(1, Math.round(file.size / 1024))} KB`;
  if (label) {
    label.textContent = `${isPdf ? '📄' : '🖼️'} ${file.name} (${sizeStr})`;
    label.style.color = 'var(--primary)';
    label.style.fontWeight = '600';
  }
  if (clearWrap) clearWrap.style.display = 'block';

  if (previewWrap) {
    if (isImg) {
      const reader = new FileReader();
      reader.onload = function (ev) {
        previewWrap.innerHTML = `<img src="${ev.target.result}" alt="Pratinjau Lampiran" style="max-width:100%; max-height:160px; border-radius:8px; border:1px solid #dce4ec; object-fit:contain; background:#fff;">`;
        previewWrap.style.display = 'block';
      };
      reader.readAsDataURL(file);
    } else {
      previewWrap.innerHTML = `<div style="display:inline-flex; align-items:center; gap:6px; background:#fff3e0; color:#e65100; border:1px solid #ffe0b2; padding:6px 12px; border-radius:8px; font-size:0.76rem; font-weight:600;">📄 Dokumen PDF siap dikirim</div>`;
      previewWrap.style.display = 'block';
    }
  }
}

function clearPelaporanFile() {
  const input = document.getElementById('pelaporan-lampiran');
  const label = document.getElementById('pelaporan-file-label');
  const previewWrap = document.getElementById('pelaporan-preview-wrap');
  const clearWrap = document.getElementById('pelaporan-clear-file-wrap');
  if (input) input.value = '';
  if (label) {
    label.textContent = '📎 Klik untuk unggah Gambar (JPG/PNG) atau PDF';
    label.style.color = '#666';
    label.style.fontWeight = '400';
  }
  if (previewWrap) {
    previewWrap.innerHTML = '';
    previewWrap.style.display = 'none';
  }
  if (clearWrap) clearWrap.style.display = 'none';
}

async function submitPelaporan() {
  if (!currentUserData) return showToast("Silakan login terlebih dahulu", "warn");

  const deskripsi = (document.getElementById('pelaporan-deskripsi').value || '').trim();
  const fileInput = document.getElementById('pelaporan-lampiran');
  const file = fileInput && fileInput.files && fileInput.files[0];

  if (!deskripsi) return alert('Isi deskripsi pelaporan terlebih dahulu!');

  const btn = document.getElementById('btnSubmitPelaporan');
  const loader = document.getElementById('loaderPelaporan');
  btn.style.display = 'none';
  loader.style.display = 'block';

  try {
    const payload = {
      username: currentUserData.username,
      fullName: currentUserData.fullName,
      company: activeCompany || currentUserData.company || '-',
      division: activeDivision || currentUserData.division || '-',
      deskripsi: deskripsi
    };

    let callOpts = {};
    if (file) {
      payload.fileData = await getBase64(file);
      payload.fileName = file.name;
      payload.mimeType = file.type || (/\.pdf$/i.test(file.name) ? 'application/pdf' : 'image/jpeg');
      callOpts = { timeout: 180000 };
    }

    const res = await MineriumAPI.call('processPelaporan', payload, callOpts);

    if (res && res.success) {
      showToast('✅ Pelaporan berhasil dikirim ke GM & HR!');
      closePelaporanModal();
    } else {
      alert('Gagal mengirim pelaporan: ' + ((res && res.error) || 'Terjadi kesalahan'));
    }
  } catch (err) {
    const msg = String((err && err.message) || err);
    if (msg.indexOf('Action tidak dikenal') !== -1) {
      alert('Backend Google Apps Script belum diperbarui ke versi terbaru. Silakan perbarui Code.gs di Apps Script lalu pilih Deploy > Manage deployments > New version.');
    } else {
      alert('Gagal mengirim pelaporan: ' + msg);
    }
  } finally {
    btn.style.display = 'block';
    loader.style.display = 'none';
  }
}

// =========================================================================
// --- FITUR NOTIFIKASI & LOG PESAN STATUS PENGAJUAN CUTI / IZIN ---
// =========================================================================

let userNotificationsList = [];
let notifPollInterval = null;
const toastedNotifIds = new Set();

function getNotifStorageKey() {
  const uid = (currentUserData && (currentUserData.username || currentUserData.fullName)) || 'guest';
  return 'minerium_read_notifs_' + String(uid).toLowerCase().replace(/\s+/g, '_');
}

function getReadNotifsSet() {
  try {
    const raw = localStorage.getItem(getNotifStorageKey());
    const arr = raw ? JSON.parse(raw) : [];
    return new Set(Array.isArray(arr) ? arr : []);
  } catch (e) {
    return new Set();
  }
}

function saveReadNotifsSet(setObj) {
  try {
    localStorage.setItem(getNotifStorageKey(), JSON.stringify(Array.from(setObj)));
  } catch (e) {}
}

function initUserNotifications() {
  stopNotifPolling();
  if (!currentUserData) return;
  checkUserNotifications(false);
  // Cek berkala setiap 45 detik agar ketika Admin menyetujui cuti, notif langsung muncul
  notifPollInterval = setInterval(() => {
    if (currentUserData) checkUserNotifications(false);
  }, 45000);
}

function stopNotifPolling() {
  if (notifPollInterval) {
    clearInterval(notifPollInterval);
    notifPollInterval = null;
  }
  const banner = document.getElementById('notif-approval-banner');
  if (banner) banner.style.display = 'none';
  const badge = document.getElementById('notif-unread-badge');
  if (badge) badge.style.display = 'none';
}

async function checkUserNotifications(showLoaderInModal = false) {
  if (!currentUserData || !currentUserData.fullName) return;

  const listContainer = document.getElementById('notif-list-container');
  if (showLoaderInModal && listContainer) {
    listContainer.innerHTML = `
      <div class="loader" style="display:block; padding:25px 0;">
        <div class="spinner"></div>
        <p style="margin-top:8px; font-size:0.82rem; color:#666;">Memperbarui pesan notifikasi...</p>
      </div>
    `;
  }

  try {
    const res = await MineriumAPI.call('getUserNotifications', { fullName: currentUserData.fullName });
    if (res && res.success && Array.isArray(res.notifications)) {
      userNotificationsList = res.notifications;
      updateNotifUI();
    }
  } catch (err) {
    console.warn("Gagal memeriksa notifikasi user:", err);
    if (showLoaderInModal && listContainer) {
      listContainer.innerHTML = `<p style="text-align:center; color:#c62828; padding:20px; font-size:0.82rem;">⚠️ Gagal memuat notifikasi: ${escapeHtml(err.message)}</p>`;
    }
  }
}

function isUserNotifAutoRejected_(item) {
  if (!item || item.status !== 'DITOLAK') return false;
  if (item.isAutoRejected) return true;
  const info = String(item.approvalInfo || '').toLowerCase();
  return info.includes('ditolak otomatis') || info.includes('1x24 jam') || info.includes('tidak melakukan tindakan');
}

function updateNotifUI() {
  const readSet = getReadNotifsSet();
  const unreadItems = userNotificationsList.filter(n => !readSet.has(n.notifId));

  // 1. Update Badge Angka di Icon Pesan Atas
  const badgeEl = document.getElementById('notif-unread-badge');
  if (badgeEl) {
    if (unreadItems.length > 0) {
      badgeEl.textContent = unreadItems.length;
      badgeEl.style.display = 'flex';
    } else {
      badgeEl.style.display = 'none';
    }
  }

  // 2. Cek apakah ada pengajuan yang baru DISETUJUI (atau DITOLAK) dan belum dibaca
  const unreadDecision = unreadItems.find(n => n.status === 'DISETUJUI' || n.status === 'DITOLAK');
  const bannerEl = document.getElementById('notif-approval-banner');

  if (bannerEl) {
    if (unreadDecision) {
      const isApproved = unreadDecision.status === 'DISETUJUI';
      const isAutoRej = isUserNotifAutoRejected_(unreadDecision);
      const isLembur = unreadDecision.type === 'lembur';
      const isIzin = unreadDecision.type === 'izin';
      const rejectorLabel = unreadDecision.rejectedBy || 'Admin';
      const approverLabel = unreadDecision.approvedBy || 'GM & HR';
      bannerEl.classList.toggle('banner-rejected', !isApproved);
      document.getElementById('notif-banner-icon').textContent = isApproved ? '🎉' : (isAutoRej ? '⏰' : '📢');
      document.getElementById('notif-banner-title').textContent = isApproved
        ? (isLembur ? 'Pengajuan Lembur Anda Disetujui!' : (isIzin ? 'Pengajuan Izin Kehadiran Disetujui!' : 'Pengajuan Cuti / Izin Anda Disetujui!'))
        : (isAutoRej
            ? 'Pengajuan Ditolak Otomatis (Batas 1x24 Jam)'
            : (isLembur
                ? `Pengajuan Lembur Ditolak oleh ${rejectorLabel}`
                : (isIzin
                    ? `Pengajuan Izin Ditolak oleh ${rejectorLabel}`
                    : `Pengajuan Cuti / Izin Ditolak oleh ${rejectorLabel}`)));
      document.getElementById('notif-banner-text').textContent = unreadDecision.message + ' (Klik untuk lihat pesan)';
      bannerEl.style.display = 'flex';

      if (!toastedNotifIds.has(unreadDecision.notifId)) {
        toastedNotifIds.add(unreadDecision.notifId);
        showToast(
          isApproved
            ? (isLembur
                ? `🎉 Pengajuan Lembur (${unreadDecision.durasi || 0} jam) telah DISETUJUI oleh ${approverLabel}!`
                : (isIzin
                    ? `🎉 Pengajuan ${unreadDecision.jenisIzin || 'Izin Kehadiran'} telah DISETUJUI oleh ${approverLabel}!`
                    : `🎉 Pengajuan Cuti/Izin (${unreadDecision.jumlahHari || 1} hari) telah DISETUJUI oleh ${approverLabel}!`))
            : (isAutoRej
                ? `⏰ Pengajuan ditolak otomatis sistem (${rejectorLabel}).`
                : (isLembur
                    ? `❌ Pengajuan Lembur Anda DITOLAK oleh ${rejectorLabel}.`
                    : (isIzin
                        ? `❌ Pengajuan ${unreadDecision.jenisIzin || 'Izin Kehadiran'} Anda DITOLAK oleh ${rejectorLabel}.`
                        : `❌ Pengajuan Cuti/Izin Anda DITOLAK oleh ${rejectorLabel}.`))),
          isApproved ? 'success' : 'warn'
        );
      }
    } else {
      bannerEl.style.display = 'none';
    }
  }

  // 3. Render daftar pesan di dalam modal
  renderNotifModalList();
}

function renderNotifModalList() {
  const listContainer = document.getElementById('notif-list-container');
  const summaryLabel = document.getElementById('notif-summary-label');
  if (!listContainer) return;

  const readSet = getReadNotifsSet();
  if (summaryLabel) {
    const unreadCnt = userNotificationsList.filter(n => !readSet.has(n.notifId)).length;
    summaryLabel.textContent = unreadCnt > 0
      ? `${unreadCnt} pesan baru belum dibaca (Total: ${userNotificationsList.length})`
      : `Total ${userNotificationsList.length} riwayat pesan notifikasi`;
  }

  if (userNotificationsList.length === 0) {
    listContainer.innerHTML = `
      <div style="text-align:center; padding:35px 15px; color:#888; font-size:0.85rem;">
        <div style="font-size:2.2rem; margin-bottom:8px;">📭</div>
        Belum ada pesan notifikasi atau riwayat pengajuan cuti/lembur.
      </div>
    `;
    return;
  }

  let html = '';
  userNotificationsList.forEach(item => {
    const isUnread = !readSet.has(item.notifId);
    const st = item.status || 'MENUNGGU';
    const isAutoRej = isUserNotifAutoRejected_(item);
    const statusLabel = st === 'DISETUJUI'
      ? '✓ DISETUJUI'
      : (st === 'DITOLAK'
          ? (isAutoRej ? '⏰ DITOLAK OTOMATIS' : (item.rejectedBy ? `✕ DITOLAK (${escapeHtml(item.rejectedBy)})` : '✕ DITOLAK'))
          : (st === 'MENUNGGU_GM_HR' ? '📨 MENUNGGU GM & HR' : '⏳ MENUNGGU MANAGER'));
    const isLembur = item.type === 'lembur';
    const isIzin = item.type === 'izin';

    let metaLeft = '';
    if (isLembur) {
      metaLeft = `<span>⏱️ Tgl Lembur: <b>${escapeHtml(item.tanggal || '-')}</b> (${escapeHtml(item.durasi || 0)} Jam)</span>`;
    } else if (isIzin) {
      const detailDurasi = (item.jamTerkait && item.jamTerkait !== '-')
        ? `Jam ${escapeHtml(item.jamTerkait)}`
        : `${escapeHtml(item.jumlahHari || 1)} hari`;
      metaLeft = `<span>📝 ${escapeHtml(item.jenisIzin || 'Izin')}: <b>${escapeHtml(item.periode || '-')}</b> (${detailDurasi})</span>`;
    } else {
      metaLeft = `<span>📅 Periode: <b>${escapeHtml(item.periode || '-')}</b> (${escapeHtml(item.jumlahHari || 1)} hari)</span>`;
    }

    const lampiranHtml = (isIzin && item.lampiranUrl && item.lampiranUrl !== '-' && /^https?:\/\//i.test(item.lampiranUrl))
      ? `<div style="margin-bottom:6px;"><a href="${escapeHtml(item.lampiranUrl)}" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation();" style="font-size:0.72rem; color:var(--accent); font-weight:600; text-decoration:underline;">📎 Lihat Lampiran Bukti</a></div>`
      : '';

    let slaUserHtml = '';
    if ((st === 'MENUNGGU' || st === 'MENUNGGU_GM_HR') && item.expiresAtMs > 0) {
      const remainMs = item.expiresAtMs - Date.now();
      if (remainMs > 0) {
        const totalMin = Math.ceil(remainMs / 60000);
        const hrs = Math.floor(totalMin / 60);
        const mins = totalMin % 60;
        const slaTarget = st === 'MENUNGGU_GM_HR' ? 'GM & HR' : 'Manager Departement';
        slaUserHtml = `<div style="font-size:0.7rem; color:#e65100; margin-bottom:6px;">⏰ Batas approval ${slaTarget}: sisa ${hrs} jam ${mins} menit (auto-tolak jika 1x24 jam tanpa tindakan)</div>`;
      }
    }

    const infoBoxHtml = item.approvalInfo
      ? (isAutoRej
          ? `<div style="font-size:0.72rem; color:#b71c1c; background:#ffebee; padding:5px 8px; border-radius:6px; margin-bottom:6px;">🤖 <b>Catatan Sistem:</b> ${escapeHtml(item.approvalInfo)}</div>`
          : (st === 'DITOLAK'
              ? `<div style="font-size:0.72rem; color:#b71c1c; background:#ffebee; padding:5px 8px; border-radius:6px; margin-bottom:6px;">❌ <b>Info Penolakan:</b> ${escapeHtml(item.approvalInfo)}</div>`
              : `<div style="font-size:0.72rem; color:#104C74; background:#eef6fc; padding:5px 8px; border-radius:6px; margin-bottom:6px;">📌 <b>Info Approval:</b> ${escapeHtml(item.approvalInfo)}</div>`))
      : '';

    html += `
      <div class="notif-card status-${escapeHtml(st)} ${isUnread ? 'unread' : ''}" onclick="markSingleNotifRead('${escapeJsAttr(item.notifId)}')">
        <div class="notif-card-header">
          <div class="notif-card-title">
            ${isUnread ? '<span class="notif-new-dot">BARU</span>' : ''}
            <span>${escapeHtml(item.title)}</span>
          </div>
          <span class="notif-status-pill pill-${escapeHtml(st)}">${statusLabel}</span>
        </div>
        <div class="notif-card-msg">${escapeHtml(item.message)}</div>
        ${lampiranHtml}
        ${slaUserHtml}
        ${infoBoxHtml}
        <div class="notif-card-meta">
          ${metaLeft}
          <span>🕒 Diajukan: ${escapeHtml(item.tglPengajuan || '-')}</span>
        </div>
      </div>
    `;
  });

  listContainer.innerHTML = html;
}

function openNotifModal() {
  if (!currentUserData) return showToast("Silakan login terlebih dahulu", "warn");
  const modal = document.getElementById('notif-modal');
  if (modal) modal.style.display = 'flex';
  renderNotifModalList();
  checkUserNotifications(userNotificationsList.length === 0);
}

function closeNotifModal() {
  const modal = document.getElementById('notif-modal');
  if (modal) modal.style.display = 'none';
  // Saat pengguna menutup kotak pesan setelah membukanya, tandai pesan yang tampil sebagai sudah dibaca
  markAllNotifsRead();
}

function markSingleNotifRead(notifId) {
  const readSet = getReadNotifsSet();
  readSet.add(notifId);
  saveReadNotifsSet(readSet);
  updateNotifUI();
}

function markAllNotifsRead() {
  const readSet = getReadNotifsSet();
  userNotificationsList.forEach(n => readSet.add(n.notifId));
  saveReadNotifsSet(readSet);
  updateNotifUI();
}

// =========================================================================
// --- FITUR GAJI KARYAWAN & UNDUH SLIP GAJI PDF (PORTAL KARYAWAN) ---
// =========================================================================

let userGajiData = { items: [], latest: null };
let currentSlipItem = null;

function formatIDR(val) {
  const n = typeof val === 'number' ? val : parseFloat(val) || 0;
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    minimumFractionDigits: 0,
    maximumFractionDigits: 0
  }).format(n).replace(/\s+/g, ' ');
}

function angkaTerbilang(nominal) {
  let n = Math.abs(Math.floor(typeof nominal === 'number' ? nominal : parseFloat(nominal) || 0));
  if (n === 0) return "Nol Rupiah";

  const huruf = ["", "Satu", "Dua", "Tiga", "Empat", "Lima", "Enam", "Tujuh", "Delapan", "Sembilan", "Sepuluh", "Sebelas"];
  
  function bagi(angka) {
    if (angka < 12) {
      return huruf[angka];
    } else if (angka < 20) {
      return bagi(angka - 10) + " Belas";
    } else if (angka < 100) {
      return bagi(Math.floor(angka / 10)) + " Puluh " + bagi(angka % 10);
    } else if (angka < 200) {
      return "Seratus " + bagi(angka - 100);
    } else if (angka < 1000) {
      return bagi(Math.floor(angka / 100)) + " Ratus " + bagi(angka % 100);
    } else if (angka < 2000) {
      return "Seribu " + bagi(angka - 1000);
    } else if (angka < 1000000) {
      return bagi(Math.floor(angka / 1000)) + " Ribu " + bagi(angka % 1000);
    } else if (angka < 1000000000) {
      return bagi(Math.floor(angka / 1000000)) + " Juta " + bagi(angka % 1000000);
    } else if (angka < 1000000000000) {
      return bagi(Math.floor(angka / 1000000000)) + " Miliar " + bagi(angka % 1000000000);
    } else {
      return bagi(Math.floor(angka / 1000000000000)) + " Triliun " + bagi(angka % 1000000000000);
    }
  }

  return (bagi(n).replace(/\s+/g, " ").trim()) + " Rupiah";
}

async function goToGaji() {
  if (!currentUserData) return showToast("Silakan login terlebih dahulu", "warn");

  document.getElementById('gaji-user-name').textContent = currentUserData.fullName;
  document.getElementById('gaji-user-meta').textContent = (activeCompany || currentUserData.company || '-') + 
    (activeDivision || currentUserData.division ? ' • ' + (activeDivision || currentUserData.division) : '');

  switchSection('view-gaji');
  await loadUserGaji();
}

async function loadUserGaji() {
  const loader = document.getElementById('loader-gaji');
  const emptyBox = document.getElementById('empty-gaji');
  const latestCard = document.getElementById('gaji-latest-card');
  const historySec = document.getElementById('gaji-history-section');

  loader.style.display = 'block';
  emptyBox.style.display = 'none';
  latestCard.style.display = 'none';
  historySec.style.display = 'none';

  try {
    const res = await MineriumAPI.call('getUserGaji', { fullName: currentUserData.fullName });
    loader.style.display = 'none';

    if (res && res.success && Array.isArray(res.items) && res.items.length > 0) {
      userGajiData = {
        items: res.items,
        latest: res.latest || res.items[0]
      };
      renderUserGaji();
    } else {
      userGajiData = { items: [], latest: null };
      emptyBox.style.display = 'block';
    }
  } catch (err) {
    loader.style.display = 'none';
    emptyBox.style.display = 'block';
    emptyBox.innerHTML = `
      <div style="font-size:2.5rem; margin-bottom:6px;">⚠️</div>
      <div style="font-weight:600; color:#c62828; margin-bottom:4px;">Gagal Memuat Gaji</div>
      <p style="font-size:0.8rem;">${escapeHtml(err.message)}</p>
    `;
  }
}

function renderUserGaji() {
  const latestCard = document.getElementById('gaji-latest-card');
  const historySec = document.getElementById('gaji-history-section');
  const historyList = document.getElementById('gaji-history-list');

  const latest = userGajiData.latest;
  if (!latest) return;

  // 1. Tampilkan kartu ringkasan gaji terbaru
  document.getElementById('gaji-hero-period').textContent    = latest.periode || 'Bulan Terakhir';
  document.getElementById('gaji-hero-thp').textContent       = formatIDR(latest.thp);
  document.getElementById('gaji-hero-pokok').textContent     = formatIDR(latest.pokok);
  document.getElementById('gaji-hero-tunjangan').textContent = '+' + formatIDR(latest.tunjangan);
  document.getElementById('gaji-hero-potongan').textContent  = '-' + formatIDR(latest.potongan);
  latestCard.style.display = 'block';

  // 2. Tampilkan riwayat semua periode gaji yang ada di sheet GAJI
  let html = '';
  userGajiData.items.forEach((item, idx) => {
    let tunjDetailText = '';
    if (item.detailTunjangan) {
      const t = [];
      if (item.detailTunjangan.transport > 0) t.push(`Trans: ${formatIDR(item.detailTunjangan.transport)}`);
      if (item.detailTunjangan.makan > 0)     t.push(`Makan: ${formatIDR(item.detailTunjangan.makan)}`);
      if (item.detailTunjangan.kehadiran > 0) t.push(`Hadir: ${formatIDR(item.detailTunjangan.kehadiran)}`);
      if (item.detailTunjangan.lembur > 0)    t.push(`Lembur: ${formatIDR(item.detailTunjangan.lembur)}`);
      if (item.detailTunjangan.lapangan > 0)      t.push(`Lapangan: ${formatIDR(item.detailTunjangan.lapangan)}`);
      if (item.detailTunjangan.resiko > 0)        t.push(`Resiko: ${formatIDR(item.detailTunjangan.resiko)}`);
      if (item.detailTunjangan.tempatTinggal > 0) t.push(`Tempat Tinggal: ${formatIDR(item.detailTunjangan.tempatTinggal)}`);
      if (item.detailTunjangan.keahlian > 0)      t.push(`Keahlian: ${formatIDR(item.detailTunjangan.keahlian)}`);
      if (item.detailTunjangan.jabatan > 0)       t.push(`Jabatan: ${formatIDR(item.detailTunjangan.jabatan)}`);
      if (t.length > 0) {
        tunjDetailText = `<div style="font-size:0.62rem; color:#2e7d32; margin-top:2px;">${escapeHtml(t.join(', '))}</div>`;
      }
    }

    let potDetailText = '';
    if (item.detailPotongan) {
      const p = [];
      if (item.detailPotongan.bpjsKT > 0)  p.push(`BPJS KT: ${formatIDR(item.detailPotongan.bpjsKT)}`);
      if (item.detailPotongan.bpjsKes > 0) p.push(`BPJS Kes: ${formatIDR(item.detailPotongan.bpjsKes)}`);
      if (!item.detailPotongan.bpjsKT && !item.detailPotongan.bpjsKes && item.detailPotongan.bpjs > 0) {
        p.push(`BPJS: ${formatIDR(item.detailPotongan.bpjs)}`);
      }
      if (item.detailPotongan.hutang > 0)  p.push(`Hutang: ${formatIDR(item.detailPotongan.hutang)}`);
      if (item.detailPotongan.lainnya > 0) p.push(`Lain: ${formatIDR(item.detailPotongan.lainnya)}`);
      if (p.length > 0) {
        potDetailText = `<div style="font-size:0.62rem; color:#c62828; margin-top:2px;">${escapeHtml(p.join(', '))}</div>`;
      }
    }

    html += `
      <div class="gaji-history-item">
        <div class="gaji-history-head">
          <div>
            <div class="gaji-history-period">📅 Periode: ${escapeHtml(item.periode || '-')}</div>
            <div style="font-size:0.72rem; color:#777; margin-top:2px;">Tercatat: ${escapeHtml(item.tanggalInput || '-')}</div>
          </div>
          <div class="gaji-history-thp">${formatIDR(item.thp)}</div>
        </div>
        
        <div style="display:grid; grid-template-columns:repeat(3, 1fr); gap:6px; background:#f8fbfe; border:1px solid #e3eef8; padding:8px 10px; border-radius:10px; font-size:0.76rem; margin-bottom:10px;">
          <div>
            <span style="color:#777; font-size:0.68rem;">Gaji Pokok:</span><br>
            <b>${formatIDR(item.pokok)}</b>
          </div>
          <div>
            <span style="color:#2e7d32; font-size:0.68rem;">Tunjangan:</span><br>
            <b style="color:#2e7d32;">+${formatIDR(item.tunjangan)}</b>
            ${tunjDetailText}
          </div>
          <div>
            <span style="color:#c62828; font-size:0.68rem;">Potongan:</span><br>
            <b style="color:#c62828;">-${formatIDR(item.potongan)}</b>
            ${potDetailText}
          </div>
        </div>

        <button type="button" class="btn" style="margin-top:0; padding:9px 12px; font-size:0.8rem; background:var(--primary); display:flex; align-items:center; justify-content:center; gap:6px;" onclick="openSlipGajiModal(${idx})">
          <span>📄</span> Buka &amp; Unduh Slip Gaji (PDF)
        </button>
      </div>
    `;
  });

  historyList.innerHTML = html;
  historySec.style.display = 'block';
}

function openSlipGajiModal(idx = 0) {
  const item = (userGajiData.items && userGajiData.items[idx]) ? userGajiData.items[idx] : userGajiData.latest;
  if (!item) return showToast("Data gaji belum tersedia", "warn");

  currentSlipItem = item;

  const comp = activeCompany || (currentUserData && currentUserData.company) || 'MINERIUM GROUP';
  const div  = activeDivision || (currentUserData && currentUserData.division) || '-';

  document.getElementById('slip-company').textContent = comp;
  document.getElementById('slip-periode').textContent = item.periode || '-';
  document.getElementById('slip-nama').textContent    = currentUserData ? currentUserData.fullName : item.fullName;
  document.getElementById('slip-pt').textContent      = comp;
  document.getElementById('slip-divisi').textContent  = div;

  const todayStr = new Date().toLocaleDateString('id-ID', {
    day: 'numeric', month: 'long', year: 'numeric'
  });
  document.getElementById('slip-tanggal-cetak').textContent = item.tanggalInput || todayStr;

  let tbodyHtml = `
    <tr>
      <td><b>Gaji Pokok</b> (Kolom B)</td>
      <td class="slip-amount-col">${formatIDR(item.pokok)}</td>
    </tr>
  `;

  // Tampilkan rincian tunjangan hanya jika nominal > 0 (Jabatan & Keahlian tidak ditampilkan jika Rp 0)
  if (item.detailTunjangan && (item.detailTunjangan.transport > 0 || item.detailTunjangan.makan > 0 || item.detailTunjangan.kehadiran > 0 || item.detailTunjangan.lembur > 0 || item.detailTunjangan.lapangan > 0 || item.detailTunjangan.resiko > 0 || item.detailTunjangan.tempatTinggal > 0 || item.detailTunjangan.keahlian > 0 || item.detailTunjangan.jabatan > 0)) {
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
    if (t.resiko > 0) {
      tbodyHtml += `
        <tr style="background:#fafffa; font-size:0.8rem;">
          <td style="padding-left:18px; color:#2e7d32;">&bull; Tunjangan Resiko</td>
          <td class="slip-amount-col" style="color:#2e7d32;">+ ${formatIDR(t.resiko)}</td>
        </tr>
      `;
    }
    if (t.tempatTinggal > 0) {
      tbodyHtml += `
        <tr style="background:#fafffa; font-size:0.8rem;">
          <td style="padding-left:18px; color:#2e7d32;">&bull; Tunjangan Tempat Tinggal</td>
          <td class="slip-amount-col" style="color:#2e7d32;">+ ${formatIDR(t.tempatTinggal)}</td>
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
      <td><b>Total Tunjangan</b> (Kolom C)</td>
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
      <td><b>Total Potongan</b> (Kolom D)</td>
      <td class="slip-amount-col" style="color:#c62828;">- ${formatIDR(item.potongan)}</td>
    </tr>
  `;

  const tbodyEl = document.getElementById('slip-table-body');
  if (tbodyEl) {
    tbodyEl.innerHTML = tbodyHtml;
  } else {
    document.getElementById('slip-val-pokok').textContent     = formatIDR(item.pokok);
    document.getElementById('slip-val-tunjangan').textContent = '+ ' + formatIDR(item.tunjangan);
    document.getElementById('slip-val-potongan').textContent  = '- ' + formatIDR(item.potongan);
  }

  document.getElementById('slip-val-thp').textContent       = formatIDR(item.thp);
  document.getElementById('slip-terbilang').textContent     = "Terbilang: " + angkaTerbilang(item.thp);
  document.getElementById('slip-sign-emp').textContent      = currentUserData ? currentUserData.fullName : item.fullName;

  document.getElementById('slip-gaji-modal').style.display = 'flex';
}

function closeSlipGajiModal() {
  document.getElementById('slip-gaji-modal').style.display = 'none';
}

/**
 * Otomatis mengonversi tampilan dokumen slip gaji menjadi berkas PDF dan mengunduhnya
 */
function downloadSlipPdf() {
  const element = document.getElementById('slip-print-content');
  const btn = document.getElementById('btn-download-pdf');
  if (!element) return;

  const empName = (currentUserData ? currentUserData.fullName : 'Karyawan').replace(/[^a-zA-Z0-9_\s]/g, '').trim();
  const periode = (currentSlipItem && currentSlipItem.periode ? currentSlipItem.periode : 'Bulan').replace(/[^a-zA-Z0-9_\s]/g, '_').trim();
  const filename = `Slip_Gaji_${empName}_${periode}.pdf`;

  if (typeof html2pdf === 'undefined') {
    showToast("Fitur PDF siap, gunakan Cetak > Simpan PDF sebagai alternatif", "warn");
    window.print();
    return;
  }

  const originalText = btn.innerHTML;
  btn.innerHTML = '<span>⏳</span> Menyiapkan PDF...';
  btn.disabled = true;

  const opt = {
    margin:       [10, 10, 10, 10],
    filename:     filename,
    image:        { type: 'jpeg', quality: 0.98 },
    html2canvas:  { scale: 2, useCORS: true, letterRendering: true },
    jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
  };

  html2pdf().set(opt).from(element).save().then(() => {
    btn.innerHTML = originalText;
    btn.disabled = false;
    showToast("✅ Slip Gaji berhasil diunduh ke PDF!");
  }).catch((err) => {
    btn.innerHTML = originalText;
    btn.disabled = false;
    console.error("html2pdf error:", err);
    showToast("⚠️ Mengalihkan ke dialog cetak PDF bawaan browser", "warn");
    window.print();
  });
}

function printSlipGaji() {
  window.print();
}


