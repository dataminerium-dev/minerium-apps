<?php
/* ==================================================
   MINERIUM PORTAL - KONFIGURASI FRONTEND
   ================================================== */

// 1) URL Web App GAS (Deploy > New deployment > Web app > salin URL berakhiran /exec)
//    Contoh: https://script.google.com/macros/s/AKfycbx..../exec
define('GAS_WEB_APP_URL', 'https://script.google.com/macros/s/AKfycbxVgqstddd1i0P6_03Pg5kp8I_Km3pyA_cb65OvlPjT5bov7-rwmz18XrGtfobhV0Py/exec');

// 2) API key - harus SAMA dengan konstanta API_KEY di Code.gs.
//    Biarkan '' jika API_KEY di Code.gs juga dikosongkan.
define('API_KEY', '');

// 3) Mode koneksi:
//    false = Browser memanggil URL GAS langsung via fetch() (paling sederhana).
//            Catatan: API_KEY akan terlihat di source halaman.
//    true  = Browser memanggil api.php (server Anda), lalu PHP meneruskan ke GAS.
//            API_KEY tetap rahasia di server & bebas isu CORS/ad-blocker.
//            Butuh ekstensi PHP cURL (umumnya aktif di cPanel).
define('USE_PROXY', false);

// 4) Versi aset untuk cache-busting. Naikkan setiap kali file CSS/JS diubah.
define('ASSET_VERSION', '2.7.6');

