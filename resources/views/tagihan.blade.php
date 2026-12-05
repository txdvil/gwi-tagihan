<style>
.kse{--kse-navy:#0F2A4A;--kse-ink:#0F172A;--kse-muted:#475569;--kse-line:#EEF2F7;--kse-green:#15803D;font-size:15px;line-height:1.5;color:var(--kse-ink);display:flex;flex-direction:column;gap:20px;margin:20px 0}
.kse *{box-sizing:border-box}
.kse-card{background:#fff;border-radius:16px;box-shadow:0 1px 3px rgba(15,23,42,.08),0 0 0 1px rgba(15,23,42,.04);padding:24px}
.kse-row{display:flex;flex-wrap:wrap;gap:20px;align-items:flex-start}
.kse-num{font-variant-numeric:tabular-nums;white-space:nowrap}
.kse-label{font-size:13px;font-weight:600;color:var(--kse-muted)}
.kse h2.kse-title{margin:0 0 8px;font-size:20px;font-weight:700;color:var(--kse-navy);line-height:1.3}
.kse-badge{font-size:12px;font-weight:700;padding:4px 10px;border-radius:999px;letter-spacing:.02em}
.kse-badge.is-lunas{background:#DCFCE7;color:#166534}.kse-badge.is-belum{background:#FFEDD5;color:#9A3412}
.kse-amount{font-weight:800;font-size:clamp(30px,6vw,46px);line-height:1.1;color:var(--kse-navy)}.kse-amount.is-lunas{color:var(--kse-green)}
.kse-bar{height:10px;border-radius:999px;background:#E2E8F0;overflow:hidden}.kse-bar>span{display:block;height:100%;background:var(--kse-green);border-radius:999px}
.kse-item{display:flex;justify-content:space-between;align-items:center;gap:16px;padding:12px 0;border-bottom:1px solid var(--kse-line)}
.kse-item small{display:block;font-size:13px;color:var(--kse-muted)}
.kse-total{display:flex;justify-content:space-between;gap:16px;padding-top:14px;font-weight:700;font-size:16px}
.kse-avatar{width:48px;height:48px;flex:0 0 48px;border-radius:12px;background:#E8EEF7;color:var(--kse-navy);font-weight:800;font-size:18px;display:flex;align-items:center;justify-content:center}
.kse-pay{background:var(--kse-navy);color:#fff}.kse-pay .kse-label{color:#C7D4E6}
.kse-va{font-weight:700;font-size:clamp(20px,3vw,26px);letter-spacing:.06em}
.kse-btn{min-height:44px;padding:0 18px;border-radius:10px;font-weight:600;font-size:15px;font-family:inherit;display:inline-flex;align-items:center;gap:8px;cursor:pointer;text-decoration:none;border:1.5px solid #CBD5E1;background:#fff;color:var(--kse-navy)}
.kse-btn:hover{border-color:var(--kse-navy);color:var(--kse-navy)}
.kse-btn.is-ghost{background:transparent;border-color:#5B7BA6;color:#fff}.kse-btn.is-ghost:hover{border-color:#fff;color:#fff}
.kse-btn.is-wa{background:var(--kse-green);border-color:var(--kse-green);color:#fff}.kse-btn.is-wa:hover{background:#166534;color:#fff}
.kse-check{width:36px;height:36px;flex:0 0 36px;border-radius:999px;background:#DCFCE7;color:var(--kse-green);display:flex;align-items:center;justify-content:center}
.kse-empty{padding:16px 0;color:var(--kse-muted)}
@media print{.kse-search,.kse-actions,header,footer,.site-header,.site-footer{display:none!important}.kse-card{box-shadow:none;border:1px solid #ddd}.kse-pay{background:#fff;color:#000;border:1px solid #ddd}.kse-pay .kse-label{color:#333}}
</style>

<div class="kse">

  {{-- Ringkasan --}}
  <div class="kse-card kse-row" style="align-items:center;gap:24px">
    <div style="flex:1 1 280px;display:flex;flex-direction:column;gap:6px">
      <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <span class="kse-label">Sisa yang harus dibayar</span>
        <span class="kse-badge {{ $lunas ? 'is-lunas' : 'is-belum' }}">{{ $lunas ? 'LUNAS' : 'BELUM LUNAS' }}</span>
      </div>
      <div class="kse-amount kse-num {{ $lunas ? 'is-lunas' : '' }}">{{ \GwiTagihan\Includes\TagihanData::rupiah($sisa) }}</div>
      <div style="font-size:13px;color:#475569">
        @if ($lunas)
          Terima kasih, semua kewajiban sampai saat ini sudah dibayar.
        @else
          Batas akhir pembayaran tanggal 10 bulan berjalan.
        @endif
      </div>
    </div>
    <div style="flex:1 1 300px;display:flex;flex-direction:column;gap:10px">
      <div class="kse-bar" role="progressbar" aria-valuenow="{{ $paid_pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Persentase sudah dibayar"><span style="width:{{ $paid_pct }}%"></span></div>
      <div style="display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;font-size:13px">
        <div><div style="color:#475569">Sudah dibayar</div><div class="kse-num" style="font-weight:700;font-size:16px;color:#15803D">{{ \GwiTagihan\Includes\TagihanData::rupiah($total_pembayaran) }}</div></div>
        <div style="text-align:right"><div style="color:#475569">Total kewajiban</div><div class="kse-num" style="font-weight:700;font-size:16px">{{ \GwiTagihan\Includes\TagihanData::rupiah($total_kewajiban) }}</div></div>
      </div>
    </div>
  </div>

  {{-- Siswa & cara bayar --}}
  <div class="kse-row" style="align-items:stretch">
    <div class="kse-card" style="flex:1 1 320px;display:flex;flex-direction:column;gap:16px">
      <div style="display:flex;align-items:center;gap:14px">
        <div class="kse-avatar" aria-hidden="true">{{ $initials }}</div>
        <div style="min-width:0">
          <div style="font-weight:700;font-size:17px">{{ $nama }}</div>
          <div style="font-size:13px;color:#475569">{{ $jenjang }} · Kelas {{ $kelas }}@if($tahun_ajaran) · TA {{ $tahun_ajaran }}@endif</div>
          @if (!empty($arsip))<div style="display:inline-block;margin-top:4px;font-size:12px;font-weight:600;padding:2px 8px;border-radius:999px;background:#F1F5F9;color:#475569">Data arsip · siswa sudah lulus/pindah</div>@endif
        </div>
      </div>
      <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px 16px;font-size:14px">
        <div><div style="color:#475569;font-size:12px">Periode</div><div style="font-weight:600">{{ $start_date }}@if($end_date) – {{ $end_date }}@endif</div></div>
        <div><div style="color:#475569;font-size:12px">Diperbarui</div><div style="font-weight:600">{{ $diperbarui }}</div></div>
      </div>
    </div>

    <div class="kse-card kse-pay" style="flex:1 1 320px;display:flex;flex-direction:column;gap:14px">
      <div class="kse-label">Bayar melalui Virtual Account{{ $bank ? ' Bank ' . $bank : '' }}</div>
      <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        <div class="kse-va kse-num">{{ $va_spaced }}</div>
        <button type="button" class="kse-btn is-ghost kse-actions" data-va="{{ $va }}"
          onclick="var b=this;navigator.clipboard&&navigator.clipboard.writeText(b.dataset.va).then(function(){var t=b.lastChild.textContent;b.lastChild.textContent=' Tersalin';setTimeout(function(){b.lastChild.textContent=t},1500)})">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"></rect><path d="M5 15V5a2 2 0 0 1 2-2h10"></path></svg> Salin</button>
      </div>
      <div style="font-size:13px;color:#DCE5F2">Batas pembayaran tanggal 10 setiap bulan.</div>
    </div>
  </div>

  {{-- Rincian --}}
  <div class="kse-row">
    <section class="kse-card" style="flex:3 1 420px;min-width:0">
      <h2 class="kse-title">Rincian Kewajiban</h2>
      @foreach ($kewajiban as $k)
        <div class="kse-item">
          <div style="min-width:0"><div style="font-weight:600">{{ $k['jenis'] }}</div>@if($k['periode'] !== '')<small>{{ $k['periode'] }}</small>@endif</div>
          <div class="kse-num" style="font-weight:600;{{ $k['jumlah'] > 0 ? '' : 'color:#64748B' }}">{{ \GwiTagihan\Includes\TagihanData::rupiah($k['jumlah']) }}</div>
        </div>
      @endforeach
      <div class="kse-total"><span>Total kewajiban</span><span class="kse-num">{{ \GwiTagihan\Includes\TagihanData::rupiah($total_kewajiban) }}</span></div>
    </section>

    <section class="kse-card" style="flex:2 1 320px;min-width:0">
      <h2 class="kse-title">Riwayat Pembayaran</h2>
      @forelse ($pembayaran as $p)
        <div class="kse-item" style="justify-content:flex-start;gap:12px">
          <div class="kse-check" aria-hidden="true"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 12l5 5 9-10"></path></svg></div>
          <div style="flex:1 1 auto;min-width:0"><div style="font-weight:600">{{ $p['tanggal'] }}</div><small>Diterima via VA</small></div>
          <div class="kse-num" style="font-weight:700;color:#15803D">{{ \GwiTagihan\Includes\TagihanData::rupiah($p['jumlah']) }}</div>
        </div>
      @empty
        <div class="kse-empty">Belum ada pembayaran tercatat.</div>
      @endforelse
      <div class="kse-total"><span>Total dibayar</span><span class="kse-num" style="color:#15803D">{{ \GwiTagihan\Includes\TagihanData::rupiah($total_pembayaran) }}</span></div>
    </section>
  </div>

  {{-- Bantuan --}}
  <div class="kse-card kse-row" style="align-items:center;justify-content:space-between;gap:16px;padding:20px 24px">
    <div style="flex:1 1 320px;font-size:14px;color:#334155">Nama atau data salah, atau ada pertanyaan? Hubungi <strong>Admin TU SKKKJ</strong>. Abaikan pemberitahuan ini jika sudah melunasi.</div>
    <div class="kse-actions" style="display:flex;flex-wrap:wrap;gap:10px">
      @if ($admin_wa)
        <a class="kse-btn is-wa" href="https://wa.me/{{ $admin_wa }}?text={{ rawurlencode('Halo Admin TU, saya ingin bertanya tentang tagihan ' . $nama . ' (VA ' . $va . ').') }}" target="_blank" rel="noopener">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M4 20l1.3-4A8 8 0 1 1 8 18.7z"></path></svg> Chat Admin TU</a>
      @endif
      <button type="button" class="kse-btn" onclick="window.print()">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M8 14h8v7H8z"></path></svg> Cetak / Simpan PDF</button>
    </div>
  </div>

</div>
