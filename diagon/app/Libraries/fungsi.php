<?php

/** Fungsi bantu tampilan. */
function url(string $p): string
{
    [$jalur, $q] = array_pad(explode('?', $p, 2), 2, '');

    return site_url($jalur) . ($q !== '' ? "?$q" : '');
}

function rp($n): string
{
    return 'Rp' . number_format((float) $n, 0, ',', '.');
}

function tgl(?string $t, bool $jam = true): string
{
    return $t ? date($jam ? 'd/m/Y H:i' : 'd/m/Y', strtotime($t)) : '-';
}

function lencana(string $st): string
{
    $k = match ($st) {
        'Completed', 'Paid', 'Setuju', 'Lulus', 'Aman', 'Ready for Pickup', 'Dikonfirmasi' => 'da-hijau',
        'Cancelled', 'Unpaid', 'Tidak', 'Urgent', 'Keselamatan', 'Menipis', 'Dikembalikan', 'Ditolak' => 'da-merah',
        'Waiting', 'Waiting for Parts', 'Partial', 'Tanya', 'Disarankan', 'Menunggu Verifikasi' => 'da-emas',
        default => 'da-perak',
    };

    return '<span class="badge da-lencana ' . $k . '">' . esc($st) . '</span>';
}

function token(): string
{
    return '<input type="hidden" name="_tok" value="' . esc(session('tok')) . '">';
}

/** <option> untuk select. $data: baris berisi id dan nama. */
function opsi(array $data, $pilih = null, string $kolom = 'nama'): string
{
    $h = '';
    foreach ($data as $d) {
        $h .= '<option value="' . (int) $d['id'] . '"' . ((int) $pilih === (int) $d['id'] ? ' selected' : '') . '>' . esc($d[$kolom]) . '</option>';
    }

    return $h;
}

/** Kartu panel standar. */
function panel(string $judul, string $ikon = 'bi-stars', string $kelas = ''): string
{
    return '<section class="card da-panel mb-4 ' . $kelas . '"><div class="card-header"><h2><i class="bi ' . $ikon . '"></i> ' . esc($judul) . '</h2></div><div class="card-body">';
}

function tutup(): string
{
    return '</div></section>';
}

/** Tabel responsif; $baris berisi sel HTML yang sudah di-escape. */
function tabel(array $kepala, array $baris, string $kosong = 'Belum ada data.'): string
{
    if (! $baris) {
        return '<p class="da-kosong"><i class="bi bi-moon-stars"></i> ' . esc($kosong) . '</p>';
    }
    $h = '<div class="table-responsive"><table class="table da-tabel align-middle mb-0"><thead><tr>';
    foreach ($kepala as $k) {
        $h .= '<th>' . esc($k) . '</th>';
    }
    $h .= '</tr></thead><tbody>';
    foreach ($baris as $b) {
        $h .= '<tr><td>' . implode('</td><td>', $b) . '</td></tr>';
    }

    return $h . '</tbody></table></div>';
}

function tabelServis(array $servis, bool $nomorUrut = false): string
{
    $kepala = ['WO', 'Kendaraan', 'Pelanggan', 'Kedatangan', 'Status', 'Mekanik', ''];
    if ($nomorUrut) {
        array_unshift($kepala, 'No.');
    }
    $baris = [];
    $n = 0;
    foreach ($servis as $s) {
        $r = [
            '<strong>' . esc($s['no_wo']) . '</strong>',
            esc($s['merek_model']) . '<div class="small text-secondary">' . esc($s['plat_nomor']) . '</div>',
            esc($s['pelanggan']),
            esc($s['jenis_kedatangan']) . ($s['prioritas'] === 'Urgent' ? ' ' . lencana('Urgent') : ''),
            lencana($s['status']),
            esc($s['mekanik'] ?? '-'),
            '<a class="btn btn-sm btn-outline-primary" href="' . site_url('servis/' . $s['id']) . '">Buka</a>',
        ];
        if ($nomorUrut) {
            array_unshift($r, in_array($s['status'], ['Completed', 'Cancelled'], true) ? '-' : (string) ++$n);
        }
        $baris[] = $r;
    }

    return tabel($kepala, $baris);
}
