<?php
/** @var string $content */
/** @var string $base */
/** @var string $appName */
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($appName) ?> - Access</title>
  <link href="<?= $base ?>assets/css/bootstrap.min.css" rel="stylesheet">
  <link href="<?= $base ?>assets/css/style.css" rel="stylesheet">
</head>
<body class="access-body">
  <main class="access-shell">
    <?= $content ?>
  </main>
</body>
</html>
