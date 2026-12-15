const el = id => document.getElementById(id);
const power = el('power');
const send = type => chrome.runtime.sendMessage({type});
const activeTab = async () => (await chrome.tabs.query({active:true,currentWindow:true}))[0];
const tabMessage = (id,type) => chrome.tabs.sendMessage(id,{type}).catch(()=>null);
let busy = false;
let error = '';
let reloadId;
let lastStatus = '';

el('version').textContent = 'v' + chrome.runtime.getManifest().version;

function show(state, title, hint, enabled = false) {
  document.body.dataset.state = state;
  power.disabled = busy;
  const label = enabled ? 'Putuskan koneksi' : 'Hubungkan ke EDUVA';
  power.setAttribute('aria-label', label);
  power.setAttribute('aria-pressed', String(enabled));
  power.title = label;
  el('reload').hidden = !reloadId || enabled;
  if (lastStatus !== title + hint) {
    el('status').textContent = title;
    el('hint').textContent = hint;
    lastStatus = title + hint;
  }
}

async function refresh() {
  if (busy) return;
  const status = await send('status');
  if (busy) return;
  el('site').textContent = status.site ? new URL(status.site).host : guardServer.host;
  const {exam,verified,connected} = status;
  el('exam').hidden = !connected || !exam;
  if (connected && exam) {
    el('title').textContent = exam.title;
    const age = Math.max(0,Math.floor((Date.now()-verified)/1000));
    const seconds = Math.max(0,Math.floor(exam.remaining)-age);
    el('time').textContent = exam.remaining == null ? 'Siap' : exam.remaining < 0 ? 'Bebas'
      : Math.floor(seconds/60) + ':' + String(seconds%60).padStart(2,'0');
    el('time').classList.toggle('urgent',exam.remaining > 0 && seconds <= 300);
    el('count').textContent = exam.count + ' / ' + exam.limit;
    el('count').classList.toggle('urgent',exam.count > 0);
    el('sync').textContent = age + ' dtk lalu';
    const newer = exam.version?.localeCompare(chrome.runtime.getManifest().version, 'en', {numeric:true}) > 0;
    el('update').hidden = !newer;
    el('shield').textContent = !status.live ? 'Perlindungan layar siap' :
      exam.reference ? 'Watermark ' + exam.reference + ' · Pelindung soal aktif' :
      'Pelindung soal aktif · Server belum mendukung log pintasan layar';
  }
  if (status.enabled && status.error) {
    show('off','Koneksi gagal',status.error + ' Tekan daya untuk memutuskan.',true);
  } else if (status.connected) {
    error = '';
    show('on',status.live ? 'Pengawasan aktif' : 'Terhubung',
      status.live ? 'Putuskan koneksi untuk menjeda pengerjaan. Timer ujian tetap berjalan.'
        : 'Guard siap. Tekan tombol daya untuk memutuskan koneksi.',true);
  } else if (status.enabled) {
    show('wait','Menghubungkan','Menunggu konfirmasi server. Tekan daya untuk membatalkan.',true);
  } else {
    show('off',error ? 'Belum tersambung' : 'Tidak terhubung',
      error || 'Buka halaman ujian, lalu tekan tombol daya untuk menghubungkan Guard.');
  }
}

power.onclick = async () => {
  const enabled = power.getAttribute('aria-pressed') === 'true';
  busy = true;
  error = '';
  reloadId = null;
  show('wait',enabled ? 'Memutuskan' : 'Menghubungkan',enabled ? 'Menghentikan Guard...' : 'Izinkan akses tab jika diminta Chrome.');
  try {
    if (enabled) {
      await send('stop');
      return;
    }
    if (!await chrome.permissions.request({permissions:['tabs']})) {
      error = 'Izin tab ditolak. Tekan daya lagi dan izinkan akses tab.';
      return;
    }
    const tab = await activeTab();
    const url = new URL(tab.url);
    if (!guardOrigins.has(url.origin)) {
      error = 'Buka ujian di ' + guardServer.host + ' atau unduh Guard dari situs EDUVA yang kamu gunakan.';
      return;
    }
    el('site').textContent = url.host;
    if (!/^\/kuis\/\d+\/kerjakan$/.test(url.pathname)) {
      error = 'Pilih ujian di kelas dan buka halaman pengerjaan terlebih dahulu.';
      return;
    }
    if (!await tabMessage(tab.id,'probe')) {
      if (!chrome.scripting?.executeScript) {
        error = 'Versi lama masih aktif. Muat ulang EDUVA Guard di chrome://extensions, lalu buka ulang tab ujian.';
        return;
      }
      // An already-open exam tab may predate the installation or update.
      try {
        await chrome.scripting.executeScript({
          target: {tabId:tab.id},
          files: ['sites.js', 'shield.js', 'bridge.js']
        });
      } catch {
        error = 'Periksa izin akses situs EDUVA di detail ekstensi Chrome, lalu muat ulang tab ujian.';
        reloadId = tab.id;
        return;
      }
      if (!await tabMessage(tab.id,'probe')) {
        error = 'Halaman ujian belum siap. Muat ulang dan pastikan kamu masih login.';
        reloadId = tab.id;
        return;
      }
    }
    if (!await tabMessage(tab.id,'enable')) error = 'Tidak bisa menghubungkan tab. Coba muat ulang halaman ujian.';
  } catch {
    error = 'Tidak dapat mengakses tab. Buka halaman ujian di Chrome dan coba lagi.';
  } finally {
    busy = false;
    update();
  }
};

el('reload').onclick = () => chrome.tabs.reload(reloadId);
function update() {
  refresh().catch(()=>show('off','Guard tidak merespons','Muat ulang ekstensi lewat chrome://extensions.'));
}
update();
setInterval(update, 600);
