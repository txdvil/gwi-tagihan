<style>
.kse-search{background:#fff;border-radius:16px;box-shadow:0 8px 24px rgba(15,42,74,.10),0 0 0 1px rgba(15,23,42,.04);padding:20px;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;margin:8px 0 4px}
.kse-search *{box-sizing:border-box}
.kse-search label{display:block;font-size:13px;font-weight:600;color:#334155;margin:0 0 6px}
.kse-search input[type=text]{width:100%;height:48px;border:1.5px solid #CBD5E1;border-radius:10px;padding:0 14px;font-size:18px;letter-spacing:.04em;color:#0F172A;background:#fff;font-family:inherit}
.kse-search input[type=text]:focus{outline:none;border-color:#0F2A4A;box-shadow:0 0 0 3px rgba(15,42,74,.15)}
.kse-search button{height:48px;padding:0 24px;border:0;border-radius:10px;background:#0F2A4A;color:#fff;font-weight:600;font-size:15px;font-family:inherit;display:inline-flex;align-items:center;gap:8px;cursor:pointer}
.kse-search button:hover{background:#1D4E89}
.kse-search button[disabled]{opacity:.7;cursor:wait}
.kse-msg{margin:12px 0;padding:14px 16px;border-radius:12px;background:#FFF7ED;color:#9A3412;font-size:14px}
.kse-hint{flex:1 1 100%;font-size:13px;color:#475569;margin:0}
</style>

<div x-data="{ q: '', busy: false, searched: false }">
  <div x-data="htmlAjax('search_tagihan')">
    <div class="kse-search">
      <div style="flex:1 1 260px">
        <label for="kse-va">{{ $title }}</label>
        <input x-ref="q" x-model="q" type="text" inputmode="numeric" autocomplete="off" id="kse-va" name="search"
          placeholder="{{ $placeholder }}"
          @keydown.enter.prevent="if (q.replace(/\D/g,'').length >= 16) { busy = true; searched = true; fetch(q).finally(() => busy = false) }">
      </div>
      <button type="button" :disabled="busy || q.replace(/\D/g,'').length < 16"
        @click="busy = true; searched = true; fetch(q).finally(() => busy = false)">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-3.5-3.5"></path></svg>
        <span x-text="busy ? 'Mencari…' : 'Cek Tagihan'">Cek Tagihan</span>
      </button>
      <p class="kse-hint">Masukkan 16 digit Nomor Virtual Account (VA) murid, lalu tekan Enter atau Cek Tagihan.</p>
    </div>

    <div x-html="html"></div>

    <template x-if="searched && !busy && !html">
      <div class="kse-msg" role="status">{{ $not_found }}</div>
    </template>

    <input x-ref="nonce" type="hidden" name="nonce" value="{{ wp_create_nonce('gwi-tagihan-search') }}">
  </div>
</div>

<script src="{{ plugin_dir_url(dirname(__DIR__, 1)) . 'dist/search.js' }}" defer></script>
