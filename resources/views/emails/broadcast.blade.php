@php
  // Nilai dari file Excel format email; nominal bisa angka atau teks "Rp 1.100.000"
  $rp = function ($v) {
      $v = \GwiTagihan\Includes\QiscusWhatsApp::format_amount($v);
      return $v === '' ? 'Rp 0' : 'Rp ' . $v;
  };
  $num = function ($v) {
      $f = \GwiTagihan\Includes\QiscusWhatsApp::format_amount($v);
      return (float) str_replace('.', '', $f);
  };

  $va_clean  = preg_replace('/\D+/', '', (string) $va);
  $va_spaced = trim(chunk_split($va_clean, 4, ' '));
  $bank_name = is_array($bank ?? null) && !empty($bank['name']) ? ucfirst(strtolower($bank['name'])) : '';
  $sisa_num  = $num($sisa_yg_harus_dibayar);
  $lunas     = $sisa_num <= 0;
  $kew_num   = $num($jumlah_kewajiban);
  $bayar_num = $num($jumlah_pembayaran);
  $pct       = $kew_num > 0 ? (int) min(100, max(0, round($bayar_num / $kew_num * 100))) : ($lunas ? 100 : 0);
  $bulan     = \GwiTagihan\Includes\QiscusWhatsApp::format_month($inv_sd_bulan);
  $kse_url   = home_url('/tagihan/' . $va_clean . '/');
  $wa_admin  = \GwiTagihan\Includes\QiscusWhatsApp::normalize_phone(\GwiTagihan\Includes\QiscusWhatsApp::settings()['admin_wa'] ?? '');
  $social    = \GwiTagihan\Admin\AjaxActions::social_defaults();

  $rows = [
      ['Tunggakan tahun sebelumnya', (trim((string) $ket_tunggakan) !== '' && trim((string) $ket_tunggakan) !== '---') ? $ket_tunggakan : '', $tunggakan],
      ['Uang Pangkal', '', $up],
      ['Uang Kegiatan', '', $uk],
      ['Uang Sarpras', '', $ut],
      ['Dana Partisipasi', 'Juli', $dpp],
      ['Dana Partisipasi bulanan', trim('@ ' . $rp($tarif_dpp_per_bln) . ($ket_bulan_dpp !== '' ? ' · ' . $ket_bulan_dpp : '')), $jumlah_dpp_terutang],
  ];

  $font = "font-family:'Segoe UI',Helvetica,Arial,sans-serif;";
@endphp
<!DOCTYPE html>
<html lang="id" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<meta name="format-detection" content="telephone=no">
<title>Informasi Tagihan Sekolah</title>
<style>
  @media only screen and (max-width:620px){
    .kse-wrap{width:100%!important}
    .kse-pad{padding-left:16px!important;padding-right:16px!important}
    .kse-amount{font-size:32px!important}
    .kse-va{font-size:21px!important;letter-spacing:.03em!important}
    .kse-col{display:block!important;width:100%!important;text-align:left!important;padding:0 0 8px 0!important}
  }
</style>
</head>
<body style="margin:0;padding:0;background:#F3F5F9;{{ $font }}">
<div style="display:none;max-height:0;overflow:hidden;opacity:0">
  {{ $lunas ? 'Tagihan ' . $nama . ' sudah lunas.' : 'Sisa tagihan ' . $nama . ': ' . $rp($sisa_yg_harus_dibayar) . ' s/d ' . $bulan . '.' }}
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#F3F5F9">
<tr><td align="center" style="padding:24px 12px">

<table role="presentation" class="kse-wrap" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px">

  {{-- Kepala --}}
  <tr><td class="kse-pad" style="background:#0F2A4A;border-radius:16px;padding:28px 32px;{{ $font }}">
    <div style="font-size:12px;letter-spacing:.08em;color:#C7D4E6;text-transform:uppercase">Sekolah Kristen Kalam Kudus Jayapura</div>
    <div style="font-size:26px;font-weight:800;color:#FFFFFF;line-height:1.25;margin-top:6px">Informasi Tagihan Sekolah</div>
    <div style="font-size:14px;color:#DCE5F2;margin-top:6px">Tahun Ajaran {{ $thn_ajar }} · Jayapura, {{ $tgk_inv }}</div>
  </td></tr>

  {{-- Ringkasan --}}
  <tr><td class="kse-pad" style="padding:16px 16px 0">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FFFFFF;border-radius:16px;box-shadow:0 8px 24px rgba(15,42,74,.10)">
      <tr><td style="padding:24px;{{ $font }}">
        <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
          <td style="font-size:13px;font-weight:600;color:#475569;padding-right:10px;{{ $font }}">Sisa yang harus dibayar s/d {{ $bulan }}</td>
          <td><span style="display:inline-block;white-space:nowrap;font-size:12px;font-weight:700;padding:4px 10px;border-radius:999px;background:{{ $lunas ? '#DCFCE7' : '#FFEDD5' }};color:{{ $lunas ? '#166534' : '#9A3412' }};{{ $font }}">{{ $lunas ? 'LUNAS' : 'BELUM LUNAS' }}</span></td>
        </tr></table>
        <div class="kse-amount" style="font-size:40px;font-weight:800;line-height:1.15;color:{{ $lunas ? '#15803D' : '#0F2A4A' }};margin:6px 0 4px">{{ $rp($sisa_yg_harus_dibayar) }}</div>
        <div style="font-size:13px;color:#475569">{{ $lunas ? 'Terima kasih, semua kewajiban sampai saat ini sudah dibayar.' : 'Batas akhir pembayaran tanggal 10 bulan berjalan.' }}</div>

        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:18px">
          <tr><td style="background:#E2E8F0;border-radius:999px;height:10px;line-height:10px;font-size:0">
            <table role="presentation" width="{{ max(1, $pct) }}%" cellpadding="0" cellspacing="0" border="0"><tr><td style="background:#15803D;border-radius:999px;height:10px;line-height:10px;font-size:0">&nbsp;</td></tr></table>
          </td></tr>
        </table>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin-top:10px"><tr>
          <td style="font-size:13px;color:#475569;{{ $font }}">Sudah dibayar<br><strong style="font-size:16px;color:#15803D">{{ $rp($jumlah_pembayaran) }}</strong></td>
          <td align="right" style="font-size:13px;color:#475569;{{ $font }}">Total kewajiban<br><strong style="font-size:16px;color:#0F172A">{{ $rp($jumlah_kewajiban) }}</strong></td>
        </tr></table>
      </td></tr>
    </table>
  </td></tr>

  {{-- Siswa --}}
  <tr><td class="kse-pad" style="padding:16px 16px 0">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FFFFFF;border-radius:16px">
      <tr><td style="padding:20px 24px;{{ $font }}">
        <div style="font-size:13px;color:#475569">Kepada Yth. Orang tua/wali dari</div>
        <div style="font-size:18px;font-weight:700;color:#0F172A;margin-top:2px">{{ $nama }}</div>
        <div style="font-size:14px;color:#475569">Kelas {{ $kelas }}</div>
      </td></tr>
    </table>
  </td></tr>

  {{-- Cara bayar --}}
  <tr><td class="kse-pad" style="padding:16px 16px 0">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#0F2A4A;border-radius:16px">
      <tr><td style="padding:22px 24px;{{ $font }}">
        <div style="font-size:13px;font-weight:600;color:#C7D4E6">Bayar melalui Virtual Account{{ $bank_name ? ' Bank ' . $bank_name : '' }}</div>
        <div class="kse-va" style="font-size:26px;font-weight:700;letter-spacing:.06em;color:#FFFFFF;margin:8px 0 4px;white-space:nowrap">{{ $va_spaced }}</div>
        <div style="font-size:13px;color:#DCE5F2">a/n {{ $nama }} · batas pembayaran tanggal 10 setiap bulan</div>
      </td></tr>
    </table>
  </td></tr>

  {{-- Rincian --}}
  <tr><td class="kse-pad" style="padding:16px 16px 0">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FFFFFF;border-radius:16px">
      <tr><td style="padding:22px 24px 8px;{{ $font }}">
        <div style="font-size:19px;font-weight:700;color:#0F2A4A">Rincian Kewajiban s/d {{ $bulan }}</div>
      </td></tr>
      <tr><td style="padding:0 24px 20px">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
          @foreach ($rows as $r)
            <tr>
              <td style="padding:11px 0;border-bottom:1px solid #EEF2F7;font-size:15px;color:#0F172A;{{ $font }}">
                <strong style="font-weight:600">{{ $r[0] }}</strong>
                @if ($r[1] !== '')<br><span style="font-size:13px;color:#475569">{{ $r[1] }}</span>@endif
              </td>
              <td align="right" style="padding:11px 0;border-bottom:1px solid #EEF2F7;font-size:15px;font-weight:600;white-space:nowrap;color:{{ $num($r[2]) > 0 ? '#0F172A' : '#64748B' }};{{ $font }}">{{ $rp($r[2]) }}</td>
            </tr>
          @endforeach
          <tr>
            <td style="padding:14px 0 6px;font-size:16px;font-weight:700;color:#0F172A;{{ $font }}">Total kewajiban</td>
            <td align="right" style="padding:14px 0 6px;font-size:16px;font-weight:700;white-space:nowrap;color:#0F172A;{{ $font }}">{{ $rp($jumlah_kewajiban) }}</td>
          </tr>
          <tr>
            <td style="padding:6px 0;font-size:16px;font-weight:700;color:#15803D;{{ $font }}">Sudah dibayar</td>
            <td align="right" style="padding:6px 0;font-size:16px;font-weight:700;white-space:nowrap;color:#15803D;{{ $font }}">− {{ $rp($jumlah_pembayaran) }}</td>
          </tr>
          <tr>
            <td style="padding:12px 0 0;border-top:2px solid #0F2A4A;font-size:17px;font-weight:800;color:#0F2A4A;{{ $font }}">Yang harus dibayar</td>
            <td align="right" style="padding:12px 0 0;border-top:2px solid #0F2A4A;font-size:17px;font-weight:800;white-space:nowrap;color:#0F2A4A;{{ $font }}">{{ $rp($sisa_yg_harus_dibayar) }}</td>
          </tr>
        </table>
      </td></tr>
    </table>
  </td></tr>

  {{-- Tombol --}}
  <tr><td class="kse-pad" style="padding:20px 16px 0" align="center">
    <table role="presentation" cellpadding="0" cellspacing="0" border="0" align="center"><tr>
      <td style="background:#0F2A4A;border-radius:10px">
        <a href="{{ $kse_url }}" target="_blank" style="display:inline-block;padding:14px 26px;font-size:15px;font-weight:700;color:#FFFFFF;text-decoration:none;{{ $font }}">Lihat Tagihan Lengkap (KSE)</a>
      </td>
    </tr></table>
  </td></tr>

  {{-- Konfirmasi & penutup --}}
  <tr><td class="kse-pad" style="padding:20px 16px 0">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#FFFFFF;border-radius:16px">
      <tr><td style="padding:22px 24px;font-size:14px;line-height:1.6;color:#334155;{{ $font }}">
        <div style="font-weight:700;color:#0F172A;margin-bottom:10px">Konfirmasi pembayaran atau ada pertanyaan?</div>
        <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
          @if ($wa_admin)
          <td class="kse-col" style="padding-right:10px">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td style="background:#15803D;border-radius:10px">
              <a href="https://wa.me/{{ $wa_admin }}?text={{ rawurlencode('Halo Admin TU, saya ingin konfirmasi pembayaran untuk ' . $nama . ' (VA ' . $va_clean . ').') }}" target="_blank" style="display:inline-block;padding:11px 18px;font-size:14px;font-weight:700;color:#FFFFFF;text-decoration:none;{{ $font }}">WhatsApp Admin TU</a>
            </td></tr></table>
          </td>
          @endif
          <td class="kse-col">
            <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td style="border:1.5px solid #CBD5E1;border-radius:10px">
              <a href="mailto:finance.sekolah@kalamkudusjayapura.sch.id?subject={{ rawurlencode('Konfirmasi Pembayaran ' . $nama . ' (VA ' . $va_clean . ')') }}" style="display:inline-block;padding:10px 18px;font-size:14px;font-weight:700;color:#0F2A4A;text-decoration:none;{{ $font }}">Email Keuangan</a>
            </td></tr></table>
          </td>
        </tr></table>
        <p style="margin:16px 0 0">Apabila penulisan nama siswa salah, harap konfirmasi melalui salah satu kontak di atas. Abaikan pemberitahuan ini jika sudah melunasi.</p>
        <p style="margin:12px 0 0">Atas perhatian dan kerja sama Bapak/Ibu, kami ucapkan terima kasih.</p>
        <p style="margin:16px 0 0">Hormat kami,<br><strong style="color:#0F172A">Emilia Montolalu</strong><br><em>Head of Finance</em></p>
      </td></tr>
    </table>
  </td></tr>

  {{-- Kaki --}}
  <tr><td class="kse-pad" align="center" style="padding:22px 16px 8px;font-size:13px;color:#475569;{{ $font }}">
    <a href="{{ $social['web'] }}" style="color:#0F2A4A;text-decoration:none;font-weight:600">Website</a> &nbsp;·&nbsp;
    <a href="{{ $social['ig'] }}" style="color:#0F2A4A;text-decoration:none;font-weight:600">Instagram</a> &nbsp;·&nbsp;
    <a href="{{ $social['fb'] }}" style="color:#0F2A4A;text-decoration:none;font-weight:600">Facebook</a> &nbsp;·&nbsp;
    <a href="{{ $social['tk'] }}" style="color:#0F2A4A;text-decoration:none;font-weight:600">TikTok</a> &nbsp;·&nbsp;
    <a href="{{ $social['yt'] }}" style="color:#0F2A4A;text-decoration:none;font-weight:600">YouTube</a>
    <div style="margin-top:10px;font-size:12px;color:#64748B">Email ini dikirim oleh Sekolah Kristen Kalam Kudus Jayapura.<br>Jl. Ardipura 1 No.50 Polimak, Jayapura</div>
  </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
