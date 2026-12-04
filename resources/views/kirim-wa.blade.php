<div class="py-3 pr-5">
  <div class="mb-6">
    <h1 class="text-2xl font-bold">Kirim WA</h1>
    <p class="text-sm text-slate-600">Kirim informasi tagihan ke orang tua lewat WhatsApp (dan email untuk file format email). Pengaturan template ada di Tagihan &rarr; Pengaturan.</p>
  </div>
  <div class="p-6 mb-8 bg-white rounded-sm shadow-lg">
    @include('tools.broadcast')
  </div>
  <div id="gwi-log" class="mb-8">
    {!! \GwiTagihan\Includes\WaMessageLog::render_admin() !!}
  </div>
</div>
