// Filter dan detail dashboard jadwal mekanik.
const filterTanggalJadwal = document.getElementById('tglJadwal');
if (filterTanggalJadwal) {
  filterTanggalJadwal.addEventListener('change', function () {
    this.form.requestSubmit();
  });
}

document.addEventListener('click', function (e) {
  const tombolSesi = e.target.closest('[data-detail]');
  if (!tombolSesi || !window.bootstrap) return;
  const detail = JSON.parse(tombolSesi.dataset.detail);
  const isi = document.getElementById('detailJadwalIsi');
  let html = `<dl class="row mb-0">
    <dt class="col-5">Mekanik</dt><dd class="col-7">${detail.mekanik}</dd>
    <dt class="col-5">Tanggal</dt><dd class="col-7">${detail.tanggal}</dd>
    <dt class="col-5">Sesi</dt><dd class="col-7">${detail.sesi}</dd>
    <dt class="col-5">Jam pelayanan</dt><dd class="col-7">${detail.mulai}–${detail.selesai}</dd>
    <dt class="col-5">Status</dt><dd class="col-7">${detail.status}</dd>`;
  if (detail.status === 'Tersedia') {
    html += '<dt class="col-12"><span class="text-secondary">Sesi belum memiliki penugasan.</span></dt>';
  } else {
    html += `<dt class="col-5">Pelanggan</dt><dd class="col-7">${detail.pelanggan}</dd>
      <dt class="col-5">Kendaraan</dt><dd class="col-7">${detail.kendaraan}</dd>
      <dt class="col-5">Plat nomor</dt><dd class="col-7">${detail.plat_nomor}</dd>
      <dt class="col-5">Jenis pekerjaan</dt><dd class="col-7">${detail.jenis === 'Online' ? 'Booking Servis' : 'Walk-In'}</dd>
      <dt class="col-5">Sumber</dt><dd class="col-7">${detail.sumber}</dd>
      <dt class="col-5">Nomor WO</dt><dd class="col-7">${detail.no_wo}</dd>
      <dt class="col-5">Status penugasan</dt><dd class="col-7">${detail.status_pengerjaan}</dd>`;
  }
  html += '</dl>';
  isi.innerHTML = html;
  bootstrap.Modal.getOrCreateInstance(document.getElementById('detailJadwalMekanik')).show();
});

function escJadwal(text) {
  const el = document.createElement('span');
  el.textContent = text == null ? '' : String(text);
  return el.innerHTML;
}

function labelStatusJadwal(status) {
  return status === 'Terjadwal' ? 'Tidak Tersedia' : status;
}

async function muatJadwalDashboard(tgl) {
  const wadah = document.getElementById('daftarJadwalMekanik');
  if (!wadah) return;
  try {
    const response = await fetch((window.daDashboardBaseUrl || '') + 'dashboard/jadwal-mekanik?tgl=' + encodeURIComponent(tgl), {
      headers: {'X-Requested-With': 'XMLHttpRequest'}
    });
    if (!response.ok) throw new Error('Gagal memuat jadwal.');
    const data = await response.json();
    window.jadwalMekanikTerakhir = data.jadwal;
    const ringkasan = { 'Tersedia': 0, 'Terjadwal': 0, 'Sedang Servis': 0 };
    data.jadwal.forEach(function (m) {
      ['Tersedia','Terjadwal','Sedang Servis'].forEach(function (status) {
        if (m.sesi.some(function (s) { return s.status === status; })) ringkasan[status]++;
      });
    });
    document.querySelectorAll('[data-ringkasan-status]').forEach(function (el) {
      el.textContent = ringkasan[el.dataset.ringkasanStatus] || 0;
    });
    wadah.innerHTML = data.jadwal.map(function (m) {
      const sesi = m.sesi.map(function (s) {
        const kelas = s.status === 'Tersedia' ? 'tersedia' : (s.status === 'Terjadwal' ? 'terjadwal' : 'servis');
        const ikon = s.status === 'Tersedia' ? 'check-circle-fill' : (s.status === 'Terjadwal' ? 'calendar-check-fill' : 'wrench-adjustable-circle-fill');
        const detail = s.detail
          ? `<span class="da-sesi-pelanggan">${escJadwal(s.detail.pelanggan)}</span><small>${escJadwal(s.detail.kendaraan)}</small>`
          : '<span class="da-sesi-pelanggan">Belum ada penugasan</span>';
        return `<div class="col-6 col-xl-3"><div class="da-sesi da-sesi-${kelas}">
          <span class="da-sesi-jam">${escJadwal(s.mulai)}–${escJadwal(s.selesai)}</span>
          <span class="da-sesi-badge"><i class="bi bi-${ikon}"></i>${escJadwal(labelStatusJadwal(s.status))}</span>${detail}</div></div>`;
      }).join('');
      return `<div class="col-12"><article class="card da-panel da-kartu-jadwal">
        <div class="card-header d-flex align-items-center gap-2"><i class="bi bi-person-workspace"></i><h3 class="h5 mb-0">${escJadwal(m.nama)}</h3></div>
        <div class="card-body"><div class="row g-2">${sesi}</div></div></article></div>`;
    }).join('');
  } catch (error) {
    console.error(error);
  }
}

async function muatMekanikTersedia() {
  const tgl = document.getElementById('jadwalTanggalBooking');
  const slotInput = document.getElementById('jadwalSesiBooking');
  const wadah = document.getElementById('daftarMekanikBooking');
  const mekanikInput = document.getElementById('jadwalMekanikBooking');
  const pesan = document.getElementById('pesanMekanikBooking');
  const tombol = document.getElementById('tombolSetujuiBooking');
  if (!tgl || !slotInput || !wadah) return;
  wadah.innerHTML = '<div class="col-12"><div class="da-loading-mekanik">Memuat ketersediaan mekanik...</div></div>';
  mekanikInput.value = '';
  perbaruiRingkasanBooking();
  pesan.classList.add('d-none');
  tombol.disabled = true;
  try {
    const response = await fetch((window.daDashboardBaseUrl || '') + 'dashboard/jadwal-mekanik?tgl=' + encodeURIComponent(tgl.value), {
      headers: {'X-Requested-With': 'XMLHttpRequest'}
    });
    if (!response.ok) throw new Error('Gagal memuat mekanik.');
    const data = await response.json();
    wadah.innerHTML = data.jadwal.map(function (m) {
      const sesi = m.sesi.find(function (s) { return Number(s.id) === Number(slotInput.value); });
      const status = sesi ? sesi.status : 'Tersedia';
      const dapatDipilih = status === 'Tersedia';
      const kelas = status === 'Tersedia' ? 'tersedia' : (status === 'Terjadwal' ? 'terjadwal' : 'servis');
      const ikon = status === 'Tersedia' ? 'check-circle-fill' : (status === 'Terjadwal' ? 'calendar-check-fill' : 'wrench-adjustable-circle-fill');
      const detail = sesi && sesi.detail
        ? `<span>${escJadwal(sesi.detail.pelanggan)}</span><small>${escJadwal(sesi.detail.kendaraan)} · ${escJadwal(sesi.detail.jenis_kedatangan === 'Online' ? 'Booking Servis' : 'Walk-In')}</small>`
        : '<span>Belum ada penugasan</span>';
      return `<div class="col-md-6"><button type="button" class="da-mekanik-pilih da-mekanik-${kelas}" data-mekanik-id="${m.id}" data-mekanik-nama="${escJadwal(m.nama)}" ${dapatDipilih ? '' : 'disabled'}>
        <span class="da-mekanik-avatar"><i class="bi bi-person-fill"></i></span>
        <span class="da-mekanik-info"><strong>${escJadwal(m.nama)}</strong><small><i class="bi bi-${ikon}"></i> ${escJadwal(labelStatusJadwal(status))}</small><span class="da-mekanik-detail">${detail}</span></span>
      </button></div>`;
    }).join('');
    const tersedia = data.jadwal.filter(function (m) {
      const sesi = m.sesi.find(function (s) { return Number(s.id) === Number(slotInput.value); });
      return sesi && sesi.status === 'Tersedia';
    });
    if (!tersedia.length) {
      pesan.textContent = 'Tidak ada mekanik yang tersedia pada sesi ini. Silakan pilih sesi lainnya.';
      pesan.classList.remove('d-none');
      return;
    }
    pesan.classList.add('d-none');
  } catch (error) {
    wadah.innerHTML = '<div class="col-12"><div class="alert alert-danger mb-0">Gagal memuat ketersediaan mekanik.</div></div>';
  }
}

function perbaruiRingkasanBooking() {
  const tanggal = document.getElementById('jadwalTanggalBooking');
  const slot = document.getElementById('jadwalSesiBooking');
  const mekanik = document.getElementById('jadwalMekanikBooking');
  const kendaraan = document.getElementById('detailKendaraan');
  const sesiInfo = {
    1: 'Sesi 1 · 08.00–10.00',
    2: 'Sesi 2 · 10.00–13.00',
    3: 'Sesi 3 · 13.00–15.00',
    4: 'Sesi 4 · 15.00–17.00',
  };
  const aktif = document.querySelector('[data-sesi].active');
  if (aktif) aktif.classList.remove('active');
  const sesiAktif = document.querySelector('[data-sesi="' + (slot ? slot.value : '1') + '"]');
  if (sesiAktif) sesiAktif.classList.add('active');
  if (tanggal) document.getElementById('ringkasanTanggal').textContent = tanggal.value ? tanggal.value.split('-').reverse().join('/') : '-';
  if (slot) document.getElementById('ringkasanSesi').textContent = sesiInfo[slot.value] || '-';
  document.getElementById('ringkasanMekanik').textContent = mekanik && mekanik.value
    ? document.querySelector('[data-mekanik-id="' + mekanik.value + '"]')?.dataset.mekanikNama || '-'
    : 'Belum dipilih';
  document.getElementById('ringkasanKendaraan').textContent = kendaraan ? kendaraan.textContent : '-';
}

document.addEventListener('click', function (e) {
  const tombol = e.target.closest('[data-buka-booking]');
  if (!tombol || !window.bootstrap) return;
  document.getElementById('detailNoBooking').textContent = tombol.dataset.noWo;
  document.getElementById('detailPelanggan').textContent = tombol.dataset.pelanggan;
  document.getElementById('detailKendaraan').textContent = tombol.dataset.kendaraan;
  document.getElementById('detailPlat').textContent = tombol.dataset.plat;
  document.getElementById('detailKeluhan').textContent = tombol.dataset.keluhan;
  document.getElementById('detailStatus').textContent = tombol.dataset.status;
  document.getElementById('jadwalTanggalBooking').value = tombol.dataset.tanggal;
  document.getElementById('jadwalSesiBooking').value = tombol.dataset.slot || '1';
  document.getElementById('jadwalMekanikBooking').value = '';
  document.getElementById('prioritasBooking').value = 'Normal';
  document.getElementById('formSetujuiBooking').action = (window.daDashboardBaseUrl || '') + 'servis/' + tombol.dataset.id + '/tugaskan';
  perbaruiRingkasanBooking();
  muatMekanikTersedia();
  bootstrap.Modal.getOrCreateInstance(document.getElementById('detailBookingMasuk')).show();
});

document.addEventListener('click', function (e) {
  const sesi = e.target.closest('[data-sesi]');
  if (!sesi) return;
  document.querySelectorAll('[data-sesi]').forEach(function (el) { el.classList.remove('active'); });
  sesi.classList.add('active');
  document.getElementById('jadwalSesiBooking').value = sesi.dataset.sesi;
  document.getElementById('jadwalMekanikBooking').value = '';
  perbaruiRingkasanBooking();
  muatMekanikTersedia();
});

document.addEventListener('click', function (e) {
  const mekanik = e.target.closest('[data-mekanik-id]');
  if (!mekanik || mekanik.disabled) return;
  document.querySelectorAll('[data-mekanik-id]').forEach(function (el) { el.classList.remove('active'); });
  mekanik.classList.add('active');
  document.getElementById('jadwalMekanikBooking').value = mekanik.dataset.mekanikId;
  perbaruiRingkasanBooking();
  document.getElementById('tombolSetujuiBooking').disabled = false;
});

const filterJadwalDashboard = document.getElementById('tglJadwalDashboard');
if (filterJadwalDashboard) {
  filterJadwalDashboard.addEventListener('change', function () {
    muatJadwalDashboard(this.value);
  });
}
const jadwalTanggalBooking = document.getElementById('jadwalTanggalBooking');
const jadwalSesiBooking = document.getElementById('jadwalSesiBooking');
if (jadwalTanggalBooking) jadwalTanggalBooking.addEventListener('change', muatMekanikTersedia);
if (jadwalSesiBooking) jadwalSesiBooking.addEventListener('change', muatMekanikTersedia);

setInterval(function () {
  const tgl = document.getElementById('tglJadwalDashboard');
  if (tgl) muatJadwalDashboard(tgl.value);
}, 30000);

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
// Perbarui harga dan ringkasan estimasi dari Master Data Jasa/Sparepart.
function formatRupiahEstimasi(value) {
  return new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
  }).format(Number(value || 0));
}

function perbaruiEstimasi() {
  let subtotalJasa = 0;
  let subtotalSparepart = 0;

  document.querySelectorAll('[data-estimasi-item]').forEach(function (item) {
    const jasa = item.querySelector('[data-estimasi-jasa]');
    const opsiJasa = jasa && jasa.selectedOptions[0];
    const hargaJasa = Number((opsiJasa && opsiJasa.dataset.harga) || 0);

    const sparepart = item.querySelector('[data-estimasi-sparepart]');
    const opsiSparepart = sparepart && sparepart.selectedOptions[0];
    const hargaSparepart = Number((opsiSparepart && opsiSparepart.dataset.harga) || 0);
    const jumlah = Math.max(0, Number(item.querySelector('[data-estimasi-jumlah]').value || 0));
    const nilaiSparepart = sparepart && sparepart.value !== '0' ? hargaSparepart * jumlah : 0;
    const subtotal = hargaJasa + nilaiSparepart;

    item.querySelector('[data-estimasi-harga-jasa]').value = formatRupiahEstimasi(hargaJasa);
    item.querySelector('[data-estimasi-subtotal]').value = formatRupiahEstimasi(subtotal);
    subtotalJasa += hargaJasa;
    subtotalSparepart += nilaiSparepart;
  });

  const total = subtotalJasa + subtotalSparepart;
  document.querySelectorAll('[data-estimasi-subtotal-jasa]').forEach(function (el) {
    el.textContent = formatRupiahEstimasi(subtotalJasa);
  });
  document.querySelectorAll('[data-estimasi-subtotal-sparepart]').forEach(function (el) {
    el.textContent = formatRupiahEstimasi(subtotalSparepart);
  });
  document.querySelectorAll('[data-estimasi-total]').forEach(function (el) {
    el.textContent = formatRupiahEstimasi(total);
  });
}

document.addEventListener('change', function (e) {
  if (e.target.matches('[data-estimasi-jasa], [data-estimasi-sparepart]')) {
    perbaruiEstimasi();
  }
});

document.addEventListener('input', function (e) {
  if (e.target.matches('[data-estimasi-jumlah]')) {
    perbaruiEstimasi();
  }
});

perbaruiEstimasi();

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

// Tampilkan detail kendaraan yang dipilih dan sembunyikan input kendaraan baru
// saat pelanggan memilih data kendaraan miliknya.
const kendaraanId = document.getElementById('kendaraan_id');
if (kendaraanId) {
  const perbaruiKendaraan = function () {
    const pilihan = kendaraanId.selectedOptions[0];
    const baru = !pilihan || pilihan.value === '0';
    document.querySelectorAll('.kendaraan-baru').forEach(function (el) {
      el.classList.toggle('d-none', !baru);
      el.querySelector('input').required = baru;
    });
    const info = document.getElementById('kendaraanOtoma');
    if (baru) {
      info.classList.add('d-none');
      return;
    }
    document.getElementById('kendaraanPlat').textContent = pilihan.dataset.plat || '';
    document.getElementById('kendaraanMerek').textContent = pilihan.dataset.merek || '';
    info.classList.remove('d-none');
  };
  kendaraanId.addEventListener('change', perbaruiKendaraan);
  perbaruiKendaraan();
}

document.addEventListener('change', function (e) {
  const pilihanRekening = e.target.closest('[data-rekening-bank]');
  if (pilihanRekening) {
    const option = pilihanRekening.selectedOptions[0];
    const info = pilihanRekening.closest('.modal-body').querySelector('[data-rekening-info]');
    info.querySelector('[data-rekening-bank]').textContent = option.dataset.bank;
    info.querySelector('[data-rekening-nomor]').textContent = option.dataset.nomor;
    info.querySelector('[data-rekening-pemilik]').textContent = option.dataset.pemilik;
    info.querySelector('[data-salin-rekening]').dataset.salinRekening = option.dataset.nomor;
    info.querySelector('[data-salin-notifikasi]').textContent = '';
    const bagianAdmin = pilihanRekening.closest('[data-bagian-bank-admin]');
    if (bagianAdmin) {
      const hiddenRekening = bagianAdmin.querySelector('[data-rekening-id-admin]');
      if (hiddenRekening) hiddenRekening.value = option.value;
    }
  }

  const inputBukti = e.target.closest('[data-bukti-upload]');
  if (!inputBukti) return;
  const file = inputBukti.files && inputBukti.files[0];
  const form = inputBukti.closest('[data-bukti-form]');
  const nama = form.querySelector('[data-bukti-nama]');
  const preview = form.querySelector('[data-bukti-preview]');
  if (preview.dataset.previewUrl) URL.revokeObjectURL(preview.dataset.previewUrl);
  preview.removeAttribute('src');
  preview.dataset.previewUrl = '';
  preview.classList.add('d-none');
  inputBukti.setCustomValidity('');
  nama.textContent = '';
  if (!file) return;

  const ekstensiSah = /\.(jpe?g|png)$/i.test(file.name);
  const tipeSah = ['image/jpeg', 'image/png'].includes(file.type) || (!file.type && ekstensiSah);
  if (!tipeSah) {
    inputBukti.setCustomValidity('Pilih gambar JPG, JPEG, atau PNG.');
    nama.textContent = 'Format file harus JPG, JPEG, atau PNG.';
    return;
  }
  const maxBytes = Number(inputBukti.dataset.maxBytes);
  if (file.size > maxBytes) {
    const maxMb = Math.floor(maxBytes / (1024 * 1024));
    inputBukti.setCustomValidity('Ukuran file maksimal ' + maxMb + ' MB.');
    nama.textContent = 'Ukuran file melebihi ' + maxMb + ' MB.';
    return;
  }

  preview.dataset.previewUrl = URL.createObjectURL(file);
  preview.src = preview.dataset.previewUrl;
  preview.classList.remove('d-none');
  nama.textContent = file.name;
});

document.addEventListener('click', async function (e) {
  const tombol = e.target.closest('[data-salin-rekening]');
  if (!tombol) return;
  const status = document.getElementById(tombol.dataset.salinNotifikasi);
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(tombol.dataset.salinRekening);
    } else {
      const input = document.createElement('textarea');
      input.value = tombol.dataset.salinRekening;
      input.setAttribute('readonly', '');
      input.style.position = 'fixed';
      input.style.opacity = '0';
      document.body.appendChild(input);
      input.select();
      const berhasil = document.execCommand('copy');
      input.remove();
      if (!berhasil) throw new Error('Clipboard tidak tersedia.');
    }
    status.textContent = 'Nomor rekening berhasil disalin.';
  } catch (error) {
    status.textContent = 'Nomor rekening tidak dapat disalin.';
  }
});

document.addEventListener('change', function (e) {
  const metode = e.target.closest('[data-metode-pembayaran-admin]');
  if (!metode) return;
  const modal = metode.closest('.modal-body');
  modal.querySelector('[data-bagian-tunai-admin]').classList.toggle('d-none', metode.value !== 'Tunai');
  modal.querySelector('[data-bagian-qris-admin]').classList.toggle('d-none', metode.value !== 'QRIS');
  modal.querySelector('[data-bagian-bank-admin]').classList.toggle('d-none', metode.value !== 'Transfer Bank');
});

function formatNominalTunai(nilai) {
  return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(nilai || 0));
}

function formatRupiahTunai(nilai) {
  return 'Rp' + formatNominalTunai(nilai);
}

document.addEventListener('focusin', function (e) {
  const uang = e.target.closest('[data-uang-diterima]');
  if (!uang) return;
  uang.value = uang.value.replace(/\D/g, '');
  uang.select();
});

document.addEventListener('input', function (e) {
  const uang = e.target.closest('[data-uang-diterima]');
  if (!uang) return;
  const digit = uang.value.replace(/\D/g, '');
  uang.value = digit;
  const diterima = digit === '' ? 0 : Number(digit);
  const valid = digit !== '' && Number.isFinite(diterima);
  const minimum = Number(uang.dataset.minimum || 0);
  const bagian = uang.closest('[data-bagian-tunai-admin]');
  bagian.querySelector('[data-nominal-tunai]').value = valid ? digit : '';
  uang.setCustomValidity(
    !valid || diterima < minimum
      ? 'Uang diterima harus minimal ' + formatRupiahTunai(minimum) + '.'
      : ''
  );
  bagian.querySelector('[data-kembalian-tunai]').textContent =
    formatRupiahTunai(valid ? Math.max(0, diterima - minimum) : 0);
});

document.addEventListener('focusout', function (e) {
  const uang = e.target.closest('[data-uang-diterima]');
  if (!uang || !uang.value) return;
  const digit = uang.value.replace(/\D/g, '');
  uang.value = digit ? formatNominalTunai(Number(digit)) : '';
});
