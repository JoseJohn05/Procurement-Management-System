<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
$uid = (int)($profile['id'] ?? 0);
$picture = \App\Core\App::auth()->user()['picture'] ?? ($profile['profile_picture'] ?? null);
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div><h1 class="h3 mb-1">My profile</h1><p class="text-muted mb-0">Manage your account details and password</p></div>
</div>

<?php if (isset($_GET['password_required'])): ?><div class="alert alert-warning py-2">Please choose a new password before continuing.</div><?php endif; ?>
<?php if ($saved): ?><div class="alert alert-success py-2">Your profile was updated.</div><?php endif; ?>
<?php if ($message !== ''): ?><div class="alert alert-success py-2"><?= htmlspecialchars($message) ?></div><?php endif; ?>
<?php if ($error !== ''): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div><?php endif; ?>

<div class="row g-4">
  <div class="col-lg-7">
    <div class="card shadow-sm <?= $focus === 'profile' ? 'border-primary' : '' ?>">
      <div class="card-header bg-white"><strong>Personal details</strong></div>
      <div class="card-body">
        <div class="d-flex align-items-center gap-3 mb-4">
          <div class="profile-avatar-wrap">
            <?php if ($picture): ?>
              <img class="profile-avatar" src="<?= $base ?>index.php?route=profile_picture&id=<?= $uid ?>" alt="Profile picture">
            <?php else: ?>
              <span class="profile-avatar profile-avatar--placeholder" aria-hidden="true"><?= strtoupper(substr((string)($profile['name'] ?? '?'), 0, 1)) ?></span>
            <?php endif; ?>
          </div>
          <div>
            <div class="fw-semibold"><?= htmlspecialchars($profile['name'] ?? '') ?></div>
            <div class="small text-muted"><?= htmlspecialchars($roleName) ?><?= $departmentName ? ' &middot; ' . htmlspecialchars($departmentName) : '' ?><?= $supplierName ? ' &middot; ' . htmlspecialchars($supplierName) : '' ?></div>
          </div>
        </div>

        <form method="post" enctype="multipart/form-data" action="<?= $base ?>index.php?route=profile_update_post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
          <div class="row g-3">
            <div class="col-md-6"><label class="form-label">Full name *</label><input class="form-control" name="name" required value="<?= htmlspecialchars($profile['name'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label">Email address *</label><input type="email" class="form-control" name="email" required value="<?= htmlspecialchars($profile['email'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= htmlspecialchars($profile['phone'] ?? '') ?>"></div>
            <div class="col-md-6"><label class="form-label">Current password <small class="text-muted">(required to change email)</small></label><input type="password" class="form-control" name="current_password" autocomplete="current-password"></div>
            <div class="col-md-6"><label class="form-label">Profile picture</label><input type="file" class="form-control" name="profile_picture" accept=".jpg,.jpeg,.png,.gif,.webp"></div>
            <div class="col-12">
              <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remove_picture" value="1" id="removePicture">
                <label class="form-check-label small text-muted" for="removePicture">Remove current picture</label>
              </div>
              <small class="text-muted d-block mt-1">JPG, PNG, GIF or WEBP, maximum 5 MB.</small>
            </div>
          </div>
          <button class="btn btn-primary mt-4" type="submit">Save changes</button>
        </form>

        <?php if ($picture): ?>
          <form class="mt-3" method="post" action="<?= $base ?>index.php?route=profile_picture_remove_post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
            <button class="btn btn-sm btn-outline-danger" type="submit">Remove picture only</button>
          </form>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card shadow-sm <?= $focus === 'password' ? 'border-primary' : '' ?>">
      <div class="card-header bg-white"><strong>Change password</strong></div>
      <div class="card-body">
        <p class="small text-muted">Use at least 8 characters. Your current password is required.</p>
        <form method="post" action="<?= $base ?>index.php?route=password_change_post">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
          <div class="mb-3"><label class="form-label">Current password</label><input type="password" class="form-control" name="current_password" required></div>
          <div class="mb-3"><label class="form-label">New password</label><input type="password" class="form-control" name="new_password" minlength="<?= \App\Core\Security::minLength() ?>" maxlength="<?= \App\Core\Security::maxLength() ?>" required></div>
          <div class="mb-3"><label class="form-label">Confirm new password</label><input type="password" class="form-control" name="confirm_password" minlength="<?= \App\Core\Security::minLength() ?>" maxlength="<?= \App\Core\Security::maxLength() ?>" required></div>
          <button class="btn btn-outline-primary" type="submit">Change password</button>
        </form>
      </div>
    </div>
  </div>
</div>
