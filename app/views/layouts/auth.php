<?php
$base = rtrim(\App\Core\App::config()['app']['url'], '/') . '/';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($appName) ?> - Sign in</title>
  <link href="<?= $base ?>assets/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $base ?>assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-light">
  <?= $content ?>
  <script src="<?= $base ?>assets/js/bootstrap.bundle.min.js"></script>
  <script src="<?= $base ?>assets/js/index.js"></script>
</body>
</html>
