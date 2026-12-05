<div class="py-3 pr-5">
  <div class="mb-6">
    <h1 class="text-2xl font-bold">Import KSE</h1>
    <p class="text-sm text-slate-600">Unggah file Excel data Kartu Sekolah Elektronik (rincian kewajiban &amp; pembayaran tiap siswa). Data siswa dengan No VA yang sama akan diperbarui.</p>
  </div>
  {!! \GwiTagihan\Includes\Arsip::missing_box() !!}
  <div class="p-6 mb-8 bg-white rounded-sm shadow-lg">
    @include('tools.import')
  </div>
</div>
