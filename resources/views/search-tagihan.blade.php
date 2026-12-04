<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" integrity="sha384-xOolHFLEh07PJGoPkLv1IbcEPTNtaed2xpHsD9ESMhqIYd0nLMwNLD69Npy4HI+N" crossorigin="anonymous">
<link rel="stylesheet" href="{{ plugin_dir_url(dirname(__DIR__, 1)) . 'dist/front.css' }}">

<!-- Grid alternative to above !-->
<div
  x-data="htmlAjax('search_tagihan')"
  class="container"
>
  <!-- Grid header !-->
  <div class="d-flex">
    <div class="pb-2">
      <label for="search">{{ $title }}</label>
      <div class="input-group">
        <label for="search" class="input-group-text">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-search" viewBox="0 0 16 16"><path d="M11.742 10.344a6.5 6.5 0 1 0-1.397 1.398h-.001c.03.04.062.078.098.115l3.85 3.85a1 1 0 0 0 1.415-1.414l-3.85-3.85a1.007 1.007 0 0 0-.115-.1zM12 6.5a5.5 5.5 0 1 1-11 0 5.5 5.5 0 0 1 11 0z"></path></svg>
        </label>
        <input @input.debounce.1000ms="fetch($event.target.value)" type="text" class="form-control" id="search" name="search" placeholder="{{ $placeholder }}" aria-describedby="tagihan-search">
      </div>
    </div>
  </div>

  <!-- Grid body !-->
  <div x-html="html"></div>

  <template x-if="!html">
    <div class="col">{{ $not_found }}</div>
  </template>

  <input x-ref="nonce" type="hidden" name="nonce" value="{{ wp_create_nonce('gwi-tagihan-search') }}">
</div>

<script src="{{ plugin_dir_url(dirname(__DIR__, 1)) . 'dist/search.js' }}" defer></script>
