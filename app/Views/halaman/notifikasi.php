<?= panel('Pemberitahuan terbaru', 'bi-bell') ?>
<div class="list-group list-group-flush">
  <?php foreach ($notif as $n): ?>
    <a class="list-group-item list-group-item-action d-flex justify-content-between gap-3" href="<?= site_url('notifikasi/' . $n['id']) ?>">
      <div><strong><?= esc($n['judul']) ?></strong><div class="small text-secondary"><?= esc($n['pesan']) ?> · <?= esc($n['no_wo'] ?? '') ?> · <?= tgl($n['created_at']) ?></div></div>
      <?php if (! $n['is_read']): ?><span class="badge da-lencana da-merah align-self-center">Baru</span><?php endif ?>
    </a>
  <?php endforeach ?>
</div>
<?= $notif ? '' : '<p class="da-kosong">Belum ada notifikasi.</p>' ?>
<?= tutup() ?>
