<div class="card-page text-center">
  <div class="eyebrow mb-2">Error <?= (int) $code ?></div>
  <h1 class="h3 mb-3"><?= e($message) ?></h1>
  <?php $u = current_user(); ?>
  <a class="btn btn-primary" href="<?= e(url($u ? home_for($u) : '/')) ?>"><?= $u ? 'Kembali ke halaman utama Anda' : 'Kembali ke beranda' ?></a>
</div>
