<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$old = $old ?? [];
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-8">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <h1 class="h4">Supplier registration</h1>
          <p class="text-muted small">Register your company to participate in Built Environs Ltd tenders. Your account is reviewed before approval.</p>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>

          <form method="post" enctype="multipart/form-data" action="<?= $base ?>index.php?route=supplier_register_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <div class="row g-3">
              <div class="col-md-8">
                <label class="form-label">Company name *</label>
                <input class="form-control" name="company_name" required value="<?= htmlspecialchars($old['name'] ?? '') ?>">
              </div>
              <div class="col-md-4">
                <label class="form-label">Registration number</label>
                <input class="form-control" name="registration_no" value="<?= htmlspecialchars($old['regNo'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Email *</label>
                <input type="email" class="form-control" name="email" required value="<?= htmlspecialchars($old['email'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Phone</label>
                <input class="form-control" name="phone" value="<?= htmlspecialchars($old['phone'] ?? '') ?>">
              </div>
              <div class="col-12">
                <label class="form-label">Address</label>
                <textarea class="form-control" name="address" rows="2"><?= htmlspecialchars($old['address'] ?? '') ?></textarea>
              </div>
              <div class="col-md-6">
                <label class="form-label">Password * <small class="text-muted">(min 8 characters)</small></label>
                <input type="password" class="form-control" name="password" required minlength="8">
              </div>
              <div class="col-md-6">
                <label class="form-label">Documents <small class="text-muted">(PDF, image or Word, max 5 MB each)</small></label>
                <input type="file" class="form-control" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
              </div>
            </div>
            <div class="d-flex gap-2 mt-4">
              <button type="submit" class="btn btn-primary">Register</button>
              <a class="btn btn-outline-secondary" href="<?= $base ?>index.php?route=login">Back to sign in</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
