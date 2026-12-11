<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$old = $old ?? [];
$selectedCategories = array_map('intval', $old['categories'] ?? []);
?>
<div class="container py-5">
  <div class="row justify-content-center">
    <div class="col-12 col-lg-9">
      <div class="card shadow-sm">
        <div class="card-body p-4">
          <h1 class="h4">Supplier registration</h1>
          <p class="text-muted small">Register your company to participate in Built Environs Ltd procurement activities. A procurement officer must verify and approve your registration before you can bid.</p>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>

          <form method="post" enctype="multipart/form-data" action="<?= $base ?>index.php?route=supplier_register_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <div class="row g-3">
              <div class="col-md-7">
                <label class="form-label">Company name *</label>
                <input class="form-control" name="company_name" required value="<?= htmlspecialchars($old['name'] ?? '') ?>">
              </div>
              <div class="col-md-5">
                <label class="form-label">Company registration number</label>
                <input class="form-control" name="registration_no" value="<?= htmlspecialchars($old['regNo'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Tax information (TIN / tax ID)</label>
                <input class="form-control" name="tax_id" value="<?= htmlspecialchars($old['taxId'] ?? '') ?>" placeholder="e.g. 1002345678">
              </div>
              <div class="col-md-6">
                <label class="form-label">Email *</label>
                <input type="email" class="form-control" name="email" required value="<?= htmlspecialchars($old['email'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Contact phone</label>
                <input class="form-control" name="phone" value="<?= htmlspecialchars($old['phone'] ?? '') ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Password * <small class="text-muted">(at least <?= \App\Core\Security::minLength() ?> characters)</small></label>
                <input type="password" class="form-control" name="password" required minlength="<?= \App\Core\Security::minLength() ?>" maxlength="<?= \App\Core\Security::maxLength() ?>">
              </div>
              <div class="col-12">
                <label class="form-label">Address</label>
                <textarea class="form-control" name="address" rows="2"><?= htmlspecialchars($old['address'] ?? '') ?></textarea>
              </div>

              <div class="col-12">
                <label class="form-label">Product categories <small class="text-muted">(select all that apply)</small></label>
                <div class="row g-2">
                  <?php foreach ($categories as $category): ?>
                    <div class="col-6 col-md-4">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="categories[]" value="<?= (int)$category['id'] ?>" id="cat<?= (int)$category['id'] ?>" <?= in_array((int)$category['id'], $selectedCategories, true) ? 'checked' : '' ?>>
                        <label class="form-check-label small" for="cat<?= (int)$category['id'] ?>"><?= htmlspecialchars($category['name']) ?></label>
                      </div>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>

              <div class="col-md-4">
                <label class="form-label">Company documents <small class="text-muted">(registration, etc.)</small></label>
                <input type="file" class="form-control" name="documents[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
              </div>
              <div class="col-md-4">
                <label class="form-label">Certificates</label>
                <input type="file" class="form-control" name="certificates[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
              </div>
              <div class="col-md-4">
                <label class="form-label">Tax documents</label>
                <input type="file" class="form-control" name="tax_documents[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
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
