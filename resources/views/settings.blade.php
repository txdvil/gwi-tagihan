<div class="py-3 pr-5">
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
            <a href="#import" class="flex items-center whitespace-nowrap rounded py-2 px-2.5 bg-blue-100 no-underline">
              <svg class="flex-shrink-0 w-4 h-4 mr-2 text-blue-600 fill-current" viewBox="0 0 16 16">
                <path d="M5 9h11v2H5V9zM0 9h3v2H0V9zm5 4h6v2H5v-2zm-5 0h3v2H0v-2zm5-8h7v2H5V5zM0 5h3v2H0V5zm5-4h11v2H5V1zM0 1h3v2H0V1z"></path>
              </svg>
              <span class="text-sm font-medium text-blue-600">Import</span>
            </a>
          </li>
        </ul>
      </div>

      <!-- Panel -->
      <div class="flex-grow p-6">
        <!-- File Upload Form -->
        <div class="w-full" id="import">
          <div class="mb-8">
            <h2 class="m-0 text-2xl font-bold">
              Import Tagihan
            </h2>
          </div>
          <div class="mb-8">
            <form
              x-data="form('import_tagihan', 'import_tagihan_batch')"
              @submit.prevent="send"
              method="POST"
              enctype="multipart/form-data"
            >
              <div class="w-full mb-4 bg-gray-200 rounded-full dark:bg-gray-700">
                <div class="bg-blue-500 text-xs font-medium text-blue-100 text-center p-0.5 leading-none rounded-full" :style="{width: progress + '%'}" x-text="rows + ' / ' + total"></div>
              </div>

              <div class="mb-4">
                <label class="block text-sm font-medium text-gray-700" for="xlsx">
                  Xlsx File
                </label>
                <input type="file" name="xlsx" id="xlsx" class="form-input" accept=".xlsx" required>
              </div>

              <div class="mb-4">
                <?php wp_nonce_field( 'do_import_tagihan' ); ?>
                <button type="submit" class="items-center justify-center px-3 py-2 text-sm font-medium text-white bg-blue-500 border-0 rounded shadow cursor-pointer hover:bg-blue-600">
                  Start
                </button>
              </div>

              <div class="mb-4 text-red-600">
                  <ul>
                    <template x-for="error in errors">
                      <li>
                        <span x-text="'No ' + error.row + ': ' + error.message"></span>
                      </li>
                    </template>
                  </ul>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
