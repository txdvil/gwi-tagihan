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

      <div class="mb-4 font-medium" x-show="message" x-text="message"></div>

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
