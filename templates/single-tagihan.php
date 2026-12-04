<?php
/**
 * Halaman /tagihan/{va}/ dengan tampilan Kartu Sekolah Elektronik (KSE).
 * Memakai header & footer tema, tanpa penulis, tanggal, komentar
 * atau navigasi ke tagihan siswa lain.
 */
if (! defined('ABSPATH')) {
    exit;
}

get_header();

$kse_page = \GwiTagihan\General\SingleTemplate::kse_page_url();

while (have_posts()) :
    the_post();
    $data = \GwiTagihan\Includes\TagihanData::build((int) get_the_ID());
    ?>
<div class="gwi-kse-page" style="background:#F3F5F9">
  <div style="background:#0F2A4A;color:#fff;padding:48px 16px 56px">
    <div style="max-width:1080px;margin:0 auto">
      <nav aria-label="Breadcrumb" style="font-size:14px;color:#C7D4E6;margin-bottom:10px">
        <a href="<?php echo esc_url(home_url('/')); ?>" style="color:#C7D4E6;text-decoration:none">Home</a>
        &nbsp;/&nbsp;
        <?php if ($kse_page) : ?>
          <a href="<?php echo esc_url($kse_page); ?>" style="color:#C7D4E6;text-decoration:none">Kartu Sekolah Elektronik</a>
        <?php else : ?>
          Kartu Sekolah Elektronik
        <?php endif; ?>
      </nav>
      <h1 style="margin:0;color:#fff;font-size:clamp(28px,4.5vw,44px);line-height:1.15;font-weight:800">Kartu Sekolah Elektronik</h1>
    </div>
  </div>

  <div style="max-width:1080px;margin:0 auto;padding:12px 16px 48px">
    <?php echo \GwiTagihan\General\SingleTemplate::render($data); // phpcs:ignore -- HTML dari template Blade yang sudah di-escape ?>

    <?php if ($kse_page) : ?>
      <p style="margin:8px 0 0;font-size:14px">
        <a href="<?php echo esc_url($kse_page); ?>" style="color:#0F2A4A;font-weight:600">&larr; Cek tagihan dengan No VA lain</a>
      </p>
    <?php endif; ?>
  </div>
</div>
    <?php
endwhile;

get_footer();
