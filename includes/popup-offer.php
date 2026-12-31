<?php
try {
    $today = date('Y-m-d');
    $stmt = db()->prepare("SELECT * FROM popup_offers WHERE is_active = 1 AND (start_date IS NULL OR start_date <= ?) AND (end_date IS NULL OR end_date >= ?) ORDER BY id DESC LIMIT 1");
    $stmt->execute([$today, $today]);
    $popup = $stmt->fetch();
} catch (Throwable $e) {
    $popup = null;
}
if ($popup):
?>
<div class="modal fade" id="popupOfferModal" tabindex="-1"
     data-once="<?= (int)$popup['show_once_per_session'] ?>"
     data-offer-id="<?= (int)$popup['id'] ?>">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 rounded-4 overflow-hidden shadow-lg">
      <button type="button" class="btn-close position-absolute top-0 end-0 m-3 bg-white p-2 rounded-circle z-3" data-bs-dismiss="modal"></button>
      <?php if (!empty($popup['image'])): ?>
        <img src="<?= e(media_url($popup['image'])) ?>" loading="lazy" class="w-100" style="height:220px;object-fit:cover;" alt="<?= e(img_alt($popup, 'alt_text', 'title')) ?>">
      <?php endif; ?>
      <div class="modal-body p-4 text-center" style="background:var(--bg-ivory);">
        <span class="section-eyebrow">Exclusive Invitation</span>
        <h3 class="font-serif mb-2"><?= e(field($popup, 'title')) ?></h3>
        <p class="text-muted mb-4"><?= e(field($popup, 'text')) ?></p>
        <a href="<?= e(url($popup['button_link'] ?: 'book.php')) ?>" class="btn btn-luxury px-4">
          <?= e(field($popup, 'button_text')) ?>
        </a>
      </div>
    </div>
  </div>
</div>
<?php endif; ?>
