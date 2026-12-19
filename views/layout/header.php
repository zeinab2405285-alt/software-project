<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?> | SIS</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/teacher.css">
<link rel="stylesheet" href="assets/css/portal.css">
</head>
<body>
<div class="app-shell">
  <aside class="sidebar" id="sidebar">
    <div class="brand"><div class="brand-mark">S</div><div><strong>Campus SIS</strong><small><?= e(ucfirst($role)) ?> Portal</small></div></div>
    <div class="nav-label">MAIN MENU</div>
    <nav aria-label="Main menu">
      <?php foreach ($menu as $key => [$label, $icon]): ?>
        <a class="nav-item <?= $page === $key ? 'active' : '' ?>" href="app.php?page=<?= e($key) ?>">
          <span><?= $icon ?></span><?= e($label) ?>
          <?php if (!empty($badges[$key])): ?><i><?= (int)$badges[$key] ?></i><?php endif ?>
        </a>
      <?php endforeach ?>
    </nav>
    <div class="sidebar-bottom">
      <div class="admin-avatar"><?= e(initials($user['name'])) ?></div>
      <div class="admin-details"><strong><?= e($user['name']) ?></strong><small><?= e($user['email']) ?></small></div>
      <a class="nav-item logout" style="width:auto;padding:8px" href="logout.php" title="Log out" aria-label="Log out">⎋</a>
    </div>
  </aside>
  <div class="main-area">
    <header class="topbar">
      <div class="topbar-left">
        <button class="mobile-menu" type="button" id="menuToggle" aria-label="Open menu" aria-controls="sidebar">☰</button>
        <div><div class="eyebrow">STUDENT INFORMATION SYSTEM</div><h1><?= e($title) ?></h1></div>
      </div>
      <div class="topbar-right">
        <span class="today"><?= e(date('l, j F Y')) ?></span>
        <div class="top-avatar" title="<?= e($user['name']) ?>"><?= e(initials($user['name'])) ?></div>
      </div>
    </header>
    <main class="page-content">
      <?php if ($flash): ?>
        <div class="box <?= $flash['type'] === 'error' ? 'error' : 'success' ?>" role="status" data-flash><?= e($flash['message']) ?></div>
      <?php endif ?>
