<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<div class="container">
  <div class="row justify-content-center align-items-center" style="min-height:100vh">
    <div class="col-12 col-md-7 col-lg-5">
      <div class="card shadow-sm text-center p-4">
        <div class="display-1 text-success">&#10003;</div>
        <h1 class="h4">Registration submitted</h1>
        <p class="text-muted">Your details have been sent to the procurement team for verification. You will be notified once your account is approved.</p>
        <a class="btn btn-primary" href="<?= $base ?>index.php?route=login">Go to sign in</a>
      </div>
    </div>
  </div>
</div>
