/* ==================================================
   MINERIUM PORTAL - KONFIGURASI FRONTEND (STATIS / GITHUB PAGES)
   Pengganti config.php agar berjalan 100% di HTML/JS murni.
   ================================================== */

window.MINERIUM_CONFIG = {
  // 1) URL Web App Google Apps Script (Deploy > Manage deployments > salin URL /exec)
  endpoint: 'https://script.google.com/macros/s/AKfycbxVgqstddd1i0P6_03Pg5kp8I_Km3pyA_cb65OvlPjT5bov7-rwmz18XrGtfobhV0Py/exec',

  // 2) API key - harus SAMA dengan konstanta API_KEY di Code.gs (kosongkan '' jika tidak dipakai)
  apiKey: '',

  // 3) Timeout request dalam milidetik (60 detik)
  timeout: 60000,

  // 4) Versi aset untuk referensi cache-busting
  assetVersion: '2.7.8'
};
