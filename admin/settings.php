<?php
$adminTitle = 'Site Settings';
require_once __DIR__ . '/includes/layout.php';
require_admin_role(['super_admin']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf() && !empty($_POST['settings'])) {
    $stmt = db()->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
    foreach ($_POST['settings'] as $k => $v) {
        $stmt->execute([$k, trim((string)$v)]);
    }
    if ($logo = handle_upload($_FILES['site_logo_file'] ?? [], 'brand')) {
        $stmt->execute(['site_logo', $logo]);
    }
    if ($fav = handle_upload($_FILES['site_favicon_file'] ?? [], 'brand', ['png', 'webp', 'jpg'])) {
        $stmt->execute(['site_favicon', $fav]);
    }
    flash('success', 'All site settings saved!');
    redirect('admin/settings.php');
}
$s = all_settings();
?>

<form method="post" enctype="multipart/form-data" class="row g-4">
  <?= csrf_field() ?>
  <div class="col-md-6">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h5>Brand, Colours &amp; Assets</h5>
      <div class="row g-2 mb-2">
        <div class="col-6"><label class="small">Site Name (EN)</label><input type="text" name="settings[site_name_en]" value="<?= e($s['site_name_en'] ?? '') ?>" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">Site Name (HI)</label><input type="text" name="settings[site_name_hi]" value="<?= e($s['site_name_hi'] ?? '') ?>" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">Upload Logo</label><input type="file" name="site_logo_file" accept="image/*" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">Upload Favicon</label><input type="file" name="site_favicon_file" accept="image/*" class="form-control form-control-sm"></div>
        <div class="col-4"><label class="small">Primary Gold</label><input type="color" name="settings[primary_color]" value="<?= e($s['primary_color'] ?? '#C59B6D') ?>" class="form-control form-control-color w-100"></div>
        <div class="col-4"><label class="small">Rose Accent</label><input type="color" name="settings[accent_color]" value="<?= e($s['accent_color'] ?? '#B76E79') ?>" class="form-control form-control-color w-100"></div>
        <div class="col-4"><label class="small">Dark Base</label><input type="color" name="settings[dark_color]" value="<?= e($s['dark_color'] ?? '#1F1B18') ?>" class="form-control form-control-color w-100"></div>
      </div>

      <h6 class="mt-3">Social Links, Instagram &amp; Footer</h6>
      <div class="row g-2">
        <div class="col-4"><input type="url" name="settings[social_instagram]" value="<?= e($s['social_instagram'] ?? '') ?>" placeholder="Instagram URL" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="url" name="settings[social_facebook]" value="<?= e($s['social_facebook'] ?? '') ?>" placeholder="Facebook URL" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="url" name="settings[social_youtube]" value="<?= e($s['social_youtube'] ?? '') ?>" placeholder="YouTube URL" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="settings[instagram_handle]" value="<?= e($s['instagram_handle'] ?? '@LumiereLuxe') ?>" placeholder="@Handle" class="form-control form-control-sm"></div>
        <div class="col-8"><input type="text" name="settings[instagram_feed_images]" value="<?= e($s['instagram_feed_images'] ?? '') ?>" placeholder="Instagram image URLs (| separated)" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="settings[footer_about_en]" value="<?= e($s['footer_about_en'] ?? '') ?>" placeholder="Footer Text EN" class="form-control form-control-sm"></div>
        <div class="col-6"><input type="text" name="settings[footer_about_hi]" value="<?= e($s['footer_about_hi'] ?? '') ?>" placeholder="Footer Text HI" class="form-control form-control-sm"></div>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h5>Booking Rules, Tax &amp; Invoice Details</h5>
      <div class="row g-2 mb-3">
        <div class="col-4"><label class="small">Slot Interval (min)</label><input type="number" name="settings[slot_interval_minutes]" value="<?= e($s['slot_interval_minutes'] ?? '30') ?>" class="form-control form-control-sm"></div>
        <div class="col-4"><label class="small">Cancel Window (hrs)</label><input type="number" name="settings[cancellation_window_hours]" value="<?= e($s['cancellation_window_hours'] ?? '6') ?>" class="form-control form-control-sm"></div>
        <div class="col-4"><label class="small">Tax / GST (%)</label><input type="number" name="settings[tax_percent]" value="<?= e($s['tax_percent'] ?? '18') ?>" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">GST Number</label><input type="text" name="settings[gst_number]" value="<?= e($s['gst_number'] ?? '') ?>" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">Invoice Footer Note</label><input type="text" name="settings[invoice_footer]" value="<?= e($s['invoice_footer'] ?? '') ?>" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">Advance Type</label><select name="settings[global_advance_type]" class="form-select form-select-sm"><option value="percent" <?= ($s['global_advance_type']??'')==='percent'?'selected':'' ?>>Percentage (%)</option><option value="fixed" <?= ($s['global_advance_type']??'')==='fixed'?'selected':'' ?>>Fixed (₹)</option></select></div>
        <div class="col-6"><label class="small">Advance Value</label><input type="number" name="settings[global_advance_value]" value="<?= e($s['global_advance_value'] ?? '25') ?>" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">Loyalty Earn / ₹100</label><input type="number" name="settings[loyalty_earn_per_100]" value="<?= e($s['loyalty_earn_per_100'] ?? '5') ?>" class="form-control form-control-sm"></div>
        <div class="col-6"><label class="small">1 Point Value (₹)</label><input type="number" step="0.1" name="settings[loyalty_point_value_inr]" value="<?= e($s['loyalty_point_value_inr'] ?? '1') ?>" class="form-control form-control-sm"></div>
      </div>

      <h6>Razorpay &amp; SMTP</h6>
      <div class="row g-2">
        <div class="col-4"><input type="text" name="settings[razorpay_key_id]" value="<?= e($s['razorpay_key_id'] ?? '') ?>" placeholder="Razorpay Key ID" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="password" name="settings[razorpay_key_secret]" value="<?= e($s['razorpay_key_secret'] ?? '') ?>" placeholder="Key Secret" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="password" name="settings[razorpay_webhook_secret]" value="<?= e($s['razorpay_webhook_secret'] ?? '') ?>" placeholder="Webhook Secret" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="settings[smtp_host]" value="<?= e($s['smtp_host'] ?? '') ?>" placeholder="SMTP Host" class="form-control form-control-sm"></div>
        <div class="col-2"><input type="text" name="settings[smtp_port]" value="<?= e($s['smtp_port'] ?? '587') ?>" placeholder="Port" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="text" name="settings[smtp_user]" value="<?= e($s['smtp_user'] ?? '') ?>" placeholder="SMTP User" class="form-control form-control-sm"></div>
        <div class="col-3"><input type="password" name="settings[smtp_pass]" value="<?= e($s['smtp_pass'] ?? '') ?>" placeholder="SMTP Pass" class="form-control form-control-sm"></div>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h5>SMS Provider Credentials</h5>
      <div class="row g-2">
        <div class="col-4"><select name="settings[sms_provider]" class="form-select form-select-sm"><option value="msg91" <?= ($s['sms_provider']??'')==='msg91'?'selected':'' ?>>MSG91</option><option value="twilio" <?= ($s['sms_provider']??'')==='twilio'?'selected':'' ?>>Twilio</option><option value="textlocal" <?= ($s['sms_provider']??'')==='textlocal'?'selected':'' ?>>Textlocal</option></select></div>
        <div class="col-4"><input type="text" name="settings[sms_api_key]" value="<?= e($s['sms_api_key'] ?? '') ?>" placeholder="API Key" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="settings[sms_sender_id]" value="<?= e($s['sms_sender_id'] ?? '') ?>" placeholder="Sender ID" class="form-control form-control-sm"></div>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card border-0 rounded-4 shadow-sm p-4">
      <h5>WhatsApp API Credentials</h5>
      <div class="row g-2">
        <div class="col-4"><select name="settings[whatsapp_provider]" class="form-select form-select-sm"><option value="meta_cloud" <?= ($s['whatsapp_provider']??'')==='meta_cloud'?'selected':'' ?>>Meta Cloud</option><option value="interakt" <?= ($s['whatsapp_provider']??'')==='interakt'?'selected':'' ?>>Interakt</option><option value="twilio" <?= ($s['whatsapp_provider']??'')==='twilio'?'selected':'' ?>>Twilio</option></select></div>
        <div class="col-4"><input type="text" name="settings[whatsapp_api_key]" value="<?= e($s['whatsapp_api_key'] ?? '') ?>" placeholder="Access Token" class="form-control form-control-sm"></div>
        <div class="col-4"><input type="text" name="settings[whatsapp_phone_id]" value="<?= e($s['whatsapp_phone_id'] ?? '') ?>" placeholder="Phone ID" class="form-control form-control-sm"></div>
      </div>
    </div>
  </div>

  <div class="col-12">
    <button type="submit" class="btn btn-dark btn-lg rounded-pill px-5">Save All Settings</button>
  </div>
</form>
  </main></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
