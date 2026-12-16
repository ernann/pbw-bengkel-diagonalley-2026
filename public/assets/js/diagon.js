// Konfirmasi lewat modal Bootstrap untuk form/tombol ber-atribut data-konfirmasi.
document.addEventListener('submit', function (e) {
  const tombol = e.submitter;
  const pesan = (tombol && tombol.dataset.konfirmasi) || e.target.dataset.konfirmasi;
  if (!pesan || e.target.dataset.yakin || !window.bootstrap) return;
  e.preventDefault();
  const el = document.getElementById('konfirmasi');
  const modal = bootstrap.Modal.getOrCreateInstance(el);
  el.querySelector('.modal-body').textContent = pesan;
  el.querySelector('#konfirmasiYa').onclick = function () {
    e.target.dataset.yakin = '1';
    modal.hide();
    e.target.requestSubmit(tombol);
  };
  modal.show();
});
// Peringatan saat pelanggan menolak item keselamatan.
document.addEventListener('change', function (e) {
  const kotak = e.target.closest('[data-keselamatan]');
  if (kotak) kotak.querySelector('.da-peringatan').classList.toggle('d-none', e.target.value !== 'Tidak');
});
// Tambah baris diagnosis.
document.addEventListener('click', function (e) {
  if (!e.target.closest('#tambahBaris')) return;
  const wadah = document.getElementById('barisDiagnosis');
  const salinan = wadah.firstElementChild.cloneNode(true);
  const n = wadah.children.length;
  salinan.querySelectorAll('input,select').forEach(function (i) {
    i.name = i.name.replace(/baris\[\d+\]/, 'baris[' + n + ']');
    if (i.tagName === 'INPUT') i.value = i.type === 'number' ? 1 : '';
    else i.selectedIndex = i.name.endsWith('[urgensi]') ? 1 : 0;
  });
  wadah.appendChild(salinan);
});
// Muat ulang slot jam saat tanggal booking diganti.
const tglBooking = document.getElementById('tglBooking');
if (tglBooking) tglBooking.addEventListener('change', async function () {
  const html = await (await fetch(tglBooking.dataset.url + '?tgl=' + encodeURIComponent(tglBooking.value))).text();
  const baru = new DOMParser().parseFromString(html, 'text/html').getElementById('slotJam');
  if (baru) document.getElementById('slotJam').innerHTML = baru.innerHTML;
});
