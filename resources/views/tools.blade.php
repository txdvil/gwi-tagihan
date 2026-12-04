<div
  x-data="{ tab: 'import' }"
  class="py-3 pr-5"
>
  <div class="mb-8">
    <h1 class="text-2xl font-bold">
      Tagihan
    </h1>
  </div>

  <div class="mb-8 bg-white rounded-sm shadow-lg">
    <div class="flex flex-col md:flex-row">
      <!-- Sidebar -->
      <div class="flex px-3 py-6 overflow-x-auto border-b md:border-b-0 md:border-r md:overflow-auto border-slate-200 md:block">
        <div class="text-xs font-semibold uppercase text-slate-500">Navigasi Tagihan</div>
        <ul class="flex flex-wrap mr-3 md:block md:mr-0">
          <li class="mr-3 md:mr-0 md:mb-0.5">
            <a
              @click="tab = 'import'"
              href="#import"
              class="flex items-center whitespace-nowrap rounded py-2 px-2.5 bg-blue-100 no-underline"
              :class="{ 'bg-blue-100': tab === 'import' }"
            >
              <svg class="flex-shrink-0 w-4 h-4 mr-2 text-blue-600 fill-current" viewBox="0 0 16 16"><path d="M5 9h11v2H5V9zM0 9h3v2H0V9zm5 4h6v2H5v-2zm-5 0h3v2H0v-2zm5-8h7v2H5V5zM0 5h3v2H0V5zm5-4h11v2H5V1zM0 1h3v2H0V1z"></path></svg>
              <span class="text-sm font-medium text-blue-600">Import</span>
            </a>
          </li>

          <li class="mr-3 md:mr-0 md:mb-0.5">
            <a
              @click="tab = 'broadcast'"
              href="#broadcast"
              class="flex items-center whitespace-nowrap rounded py-2 px-2.5 no-underline"
              :class="{ 'bg-blue-100': tab === 'broadcast' }"
            >
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="flex-shrink-0 w-4 h-4 mr-2 text-blue-600 fill-current"><path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/></svg>
              <span class="text-sm font-medium text-blue-600">Broadcast</span>
            </a>
          </li>
        </ul>
      </div>

      <!-- Panel -->
      <div class="flex-grow p-6">
        <div x-show="tab === 'import'">
          @include('tools.import')
        </div>

        <div
          x-show="tab === 'broadcast'">
          @include('tools.broadcast')
        </div>
      </div>
    </div>
  </div>
</div>
