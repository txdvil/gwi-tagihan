<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">
<link rel="stylesheet" href="{{ plugin_dir_url(dirname(__DIR__, 1)) . 'dist/front.css' }}">

<div class="row">
	<div class="col-md-12">
		<div class="mb-4 callout callout-info bg-callout-info">
			<div class="row">
				<label class="col-md-2">Tahun Ajaran</label>
				<div class="col-md-4">{{ $tahun_ajaran }}</div>
				<label class="col-md-2">Start Date</label>
				<div class="col-md-4">{{ $start_date }}</div>
			</div>
			<div class="row">
				<label class="col-md-2">No VA</label>
				<div class="col-md-4">{{ $va }}</div>
				<label class="col-md-2">End Date</label>
				<div class="col-md-4">{{ $end_date }}</div>
			</div>
			<div class="row">
				<label class="col-md-2">Nama Siswa</label>
				<div class="col-md-4">{{ $nama }}</div>
				<label class="col-md-2">Diperbarui</label>
				<div class="col-md-4">{{ $tgl_cetak }}</div>
			</div>
			<div class="row">
				<label class="col-md-2">Jenjang</label>
				<div class="col-md-4">{{ $jenjang }}</div>
			</div>
			<div class="row">
				<label class="col-md-2">Kelas</label>
				<div class="col-md-4">{{ $kelas }}</div>
			</div>
		</div>

      <table>
        <thead>
          <tr>
            <th colspan="3"><h3>Detail Kewajiban</h3></th>
          </tr>
          <tr>
            <th>Jenis</th>
            <th>Periode</th>
            <th>Jumlah</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td colspan="2" class="border-bottom-0 border-right-0">Tunggakan tahun sebelumnya</td>
            <td class="text-right">{{ number_format($tunggakan, 0, ',', '.') }}</td>
          </tr>
          <tr>
            <td colspan="3">Ket Tunggakan : {{ $ket_tunggakan }}</td>
          </tr>
          <tr>
            <td colspan="2" class="border-bottom-0 border-right-0">Uang Pangkal</td>
            <td class="text-right">{{ number_format($up, 0, ',', '.') }}</td>
          </tr>
          <tr>
            <td colspan="2" class="border-bottom-0 border-right-0">Uang Kegiatan</td>
            <td class="text-right">{{ number_format($uk, 0, ',', '.') }}</td>
          </tr>
          <tr>
            <td colspan="2" class="border-bottom-0 border-right-0">Uang Sarpras</td>
            <td class="text-right">{{ number_format($ut, 0, ',', '.') }}</td>
          </tr>
          <tr>
            <td colspan="3" class="py-3"></td>
          </tr>
          @foreach($kewajiban as $k)
            <tr>
              <td>Dana Partisipasi</td>
              <td>{{ isset($k['kewajiban_period_date']) ? $k['kewajiban_period_date'] : '' }}</td>
              <td class="text-right">{{ isset($k['kewajiban_period_amount']) ? number_format($k['kewajiban_period_amount'], 0, ',', '.') : 0 }}</td>
            </tr>
          @endforeach
          @if ($total_piutang)
            <tr>
              <td>Dana Partisipasi</td>
              <td>{{ $ket_bulan_piutang ?: '' }}</td>
              <td class="text-right">{{ $total_piutang ? number_format($total_piutang, 0, ',', '.') : 0 }}</td>
            </tr>
          @endif
          <tr>
            <td colspan="2" class="border-right-0 font-weight-bold bg-callout-info">Total Kewajiban</td>
            <td class="text-right font-weight-bold bg-callout-info">{{ number_format($total_kewajiban, 0, ',', '.') }}</td>
          </tr>
          <tr>
            <td colspan="3" class="py-3"></td>
          </tr>
        </tbody>

        <thead>
          <tr>
            <th colspan="3"><h3>Detail Pembayaran</h3></th>
          </tr>
          <tr>
            <th colspan="2">Tanggal Bayar</th>
            <th>Jumlah</th>
          </tr>
        </thead>
        <tbody>
          @foreach($pembayaran as $p)
          <tr>
            @if (isset($p['pembayaran_period_amount']))
              <td colspan="2">{{ isset($p['pembayaran_period_date']) ? $p['pembayaran_period_date'] : '' }}</td>
              <td class="text-right">{{ isset($p['pembayaran_period_amount']) ? number_format($p['pembayaran_period_amount'], 0, ',', '.') : '' }}</td>
            @else
              <td colspan="3" class="py-3 border-bottom-0"></td>
            @endif
          </tr>
          @endforeach
          <tr>
            <td colspan="2" class="border-right-0 font-weight-bold bg-callout-info">Total Pembayaran</td>
            <td class="text-right font-weight-bold bg-callout-info">{{ number_format($total_pembayaran, 0, ',', '.') }}</td>
          </tr>
          <tr>
            <td colspan="3" class="py-3 text-center font-weight-bold"><h4>Yang harus dibayar</h4></td>
          </tr>
          <tr>
            <td colspan="3" class="text-center font-weight-bold bg-callout-info">{{ number_format($sisa_kewajiban, 0, ',', '.') }}</td>
          </tr>
        </tbody>
      </table>

      <div class="footnote">
        <p>
          <small>
            <strong>NB. </strong><br>
            Apabila penulisan nama salah, segera konfirmasi.<br>
            Abaikan pemberitahuan ini jika sudah melunasi.
          </small>
        </p>
    </div>
	</div>
</div>
