/* ==================================================
   MINERIUM PORTAL - API CLIENT
   Pengganti google.script.run -> fetch() ke GAS Web App (atau api.php proxy).

   Contoh:
     const res = await MineriumAPI.call('loginUser', { username, password });
   `res` adalah nilai return ASLI dari fungsi di Code.gs
   (mis. { success: true, data: {...} }), jadi logika lama tetap sama.
   ================================================== */
const MineriumAPI = (() => {
  const cfg = window.MINERIUM_CONFIG || {};

  function isConfigured() {
    return !!cfg.endpoint && cfg.endpoint.indexOf('ISI_URL') === -1;
  }

  /**
   * @param {string} action   Nama route di API_ROUTES (Code.gs)
   * @param {object} payload  Data yang dikirim
   * @param {object} [opts]   { timeout: ms }
   */
  async function call(action, payload = {}, opts = {}) {
    if (!isConfigured()) {
      throw new Error('URL Web App GAS belum diisi di config.php');
    }
    if (/\/dev(\?|$)/.test(cfg.endpoint)) {
      // URL /dev hanya bisa diakses oleh editor script yang login di tab script.google.com;
      // fetch() dari domain lain selalu ditolak (401 tanpa header CORS).
      throw new Error('URL /dev tidak bisa dipakai dari luar Google. Gunakan URL /exec (Deploy > New deployment, akses: Anyone).');
    }

    const controller = new AbortController();
    const timeoutMs = opts.timeout || cfg.timeout || 60000;
    const timer = setTimeout(() => controller.abort(), timeoutMs);

    const body = { action, payload };
    if (cfg.apiKey) body.apiKey = cfg.apiKey;

    let response;
    try {
      response = await fetch(cfg.endpoint, {
        method: 'POST',
        // text/plain = "simple request" -> tanpa CORS preflight (wajib untuk GAS)
        headers: { 'Content-Type': 'text/plain;charset=utf-8' },
        body: JSON.stringify(body),
        redirect: 'follow',
        signal: controller.signal
      });
    } catch (err) {
      if (err.name === 'AbortError') throw new Error('Request timeout (' + Math.round(timeoutMs / 1000) + ' detik)');
      // TypeError dari fetch = jaringan putus ATAU GAS menolak (akses Web App bukan "Anyone")
      throw new Error('Tidak dapat terhubung ke server. Periksa koneksi internet, dan pastikan Web App di-deploy dengan akses "Anyone".');
    } finally {
      clearTimeout(timer);
    }

    let json;
    try {
      json = await response.json();
    } catch (e) {
      throw new Error('Respons server tidak valid (HTTP ' + response.status + ')');
    }

    if (!json || json.ok !== true) {
      throw new Error((json && json.error) || ('Server error (HTTP ' + response.status + ')'));
    }
    return json.data;
  }

  return { call, isConfigured };
})();

