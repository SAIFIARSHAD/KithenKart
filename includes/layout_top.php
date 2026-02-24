<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/kitchenkart/includes/db.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/kitchenkart/includes/auth.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/kitchenkart/includes/functions.php';
requireLogin();

// ── Central Role Guard ──
$currentPage = basename($_SERVER['PHP_SELF']);
$userRole    = userRole();

//  kds_order_status.php 
$kdsPages = [
    'kds.php',
    'kds_update_status.php',
    'kds_order_status.php'
];

if ($userRole === 'kds' && !in_array($currentPage, $kdsPages, true)) {
    header('Location: /kitchenkart/pages/kds.php');
    exit;
}

$user          = currentUser();
$isKds         = isKDS();
$lowStockItems = getLowStockItems($conn);
$lowCount      = count($lowStockItems);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>KitchenKart — <?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></title>
  <link rel="stylesheet" href="/kitchenkart/assets/css/style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css"
        rel="stylesheet">
</head>
<body>

<?php if(!$isKds): ?>

   <!--   ADMIN / STAFF SIDEBAR -->

<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-logo">
      <div class="brand-icon">🍳</div>
      <div class="brand-text">
        <div class="name">Kitchen<span>Kart</span></div>
        <div class="tagline">Inventory Management</div>
      </div>
    </div>
  </div>

  <nav>
    <div class="nav-section">Overview</div>
    <a href="/kitchenkart/pages/dashboard.php"
       class="nav-item <?= $currentPage==='dashboard.php' ? 'active' : '' ?>">
      <i class="bi bi-speedometer2"></i> Dashboard
    </a>

    <div class="nav-section">Inventory</div>
    <a href="/kitchenkart/pages/ingredients.php"
       class="nav-item <?= in_array($currentPage, [
         'ingredients.php',
         'ingredients_add.php',
         'ingredients_edit.php'
       ]) ? 'active' : '' ?>">
      <i class="bi bi-box-seam-fill"></i> Ingredients
      <?php if($lowCount > 0): ?>
        <span class="nav-badge pulse"><?= $lowCount ?></span>
      <?php endif; ?>
    </a>
    <a href="/kitchenkart/pages/stock_add.php"
       class="nav-item <?= $currentPage==='stock_add.php' ? 'active' : '' ?>">
      <i class="bi bi-plus-circle-fill"></i> Add Stock
    </a>
    <a href="/kitchenkart/pages/stock_logs.php"
       class="nav-item <?= $currentPage==='stock_logs.php' ? 'active' : '' ?>">
      <i class="bi bi-clock-history"></i> Stock Logs
    </a>

    <div class="nav-section">Menu</div>
    <a href="/kitchenkart/pages/dishes.php"
       class="nav-item <?= in_array($currentPage, [
         'dishes.php',
         'dishes_add.php'
       ]) ? 'active' : '' ?>">
      <i class="bi bi-egg-fried"></i> Dishes
    </a>
    <a href="/kitchenkart/pages/recipes.php"
       class="nav-item <?= $currentPage==='recipes.php' ? 'active' : '' ?>">
      <i class="bi bi-journal-richtext"></i> Recipes
    </a>

    <div class="nav-section">Orders</div>
    <a href="/kitchenkart/pages/orders.php"
       class="nav-item <?= $currentPage==='orders.php' ? 'active' : '' ?>">
      <i class="bi bi-bag-check-fill"></i> Place Order
    </a>

    <div class="nav-section">Kitchen</div>
    <a href="/kitchenkart/pages/kds.php"
       class="nav-item <?= $currentPage==='kds.php' ? 'active' : '' ?>">
      <i class="bi bi-display-fill"></i> KDS Screen
    </a>
    <!-- Admin  Order Status link  -->
    <a href="/kitchenkart/pages/kds_order_status.php"
       class="nav-item <?= $currentPage==='kds_order_status.php' ? 'active' : '' ?>">
      <i class="bi bi-check-circle-fill"></i> Order Status
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="/kitchenkart/logout.php"
       class="nav-item" style="color:#f87171">
      <i class="bi bi-box-arrow-left"></i> Logout
    </a>
  </div>
</aside>

<?php else: ?>
  
<!-- KDS SIDEBAR (Minimal) -->

<aside class="sidebar">
  <div class="sidebar-brand">
    <div class="brand-logo">
      <div class="brand-icon">🍳</div>
      <div class="brand-text">
        <div class="name">Kitchen<span>Kart</span></div>
        <div class="tagline">Kitchen Display</div>
      </div>
    </div>
  </div>

  <nav>
    <div class="nav-section">Kitchen</div>
    <a href="/kitchenkart/pages/kds.php"
       class="nav-item <?= $currentPage==='kds.php' ? 'active' : '' ?>">
      <i class="bi bi-display-fill"></i> KDS Screen
    </a>
    <!--  Order Status -->
    <a href="/kitchenkart/pages/kds_order_status.php"
       class="nav-item <?= $currentPage==='kds_order_status.php' ? 'active' : '' ?>">
      <i class="bi bi-check-circle-fill"></i> Order Status
    </a>
  </nav>

  <div class="sidebar-footer">
    <a href="/kitchenkart/logout.php"
       class="nav-item" style="color:#f87171">
      <i class="bi bi-box-arrow-left"></i> Logout
    </a>
  </div>
</aside>
<?php endif; ?>

<!-- MAIN CONTENT   -->
<main class="main">
  <div class="topbar">
    <div class="topbar-title">
      <h1><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
      <p><?= htmlspecialchars($pageSubtitle ?? '') ?></p>
    </div>
    <div class="user-pill">
      <div class="user-avatar">
        <?= strtoupper(substr($user['name'], 0, 1)) ?>
      </div>
      <div class="user-info">
        <div class="uname"><?= htmlspecialchars($user['name']) ?></div>
        <div class="urole"><?= ucfirst($user['role']) ?></div>
      </div>
    </div>
  </div>

  <!-- Low Stock Banner -->
  <?php if(!$isKds && $lowCount > 0): ?>
  <div class="low-stock-banner fade-in">
    <div class="ls-banner-title">
      <i class="bi bi-exclamation-triangle-fill pulse"></i>
      Low Stock Alert — <?= $lowCount ?> item(s) need immediate attention!
    </div>
    <div class="ls-tags">
      <?php foreach($lowStockItems as $ls): ?>
        <span class="badge badge-danger">
          ⚠ <?= htmlspecialchars($ls['name']) ?> —
          <?= $ls['stock_qty'] ?> <?= $ls['unit'] ?> left
        </span>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <!-- Session Success Alert -->
  <?php if(isset($_SESSION['success'])): ?>
    <div class="alert alert-success fade-in">
      <i class="bi bi-check-circle-fill"></i>
      <div><?= htmlspecialchars($_SESSION['success']) ?></div>
    </div>
    <?php unset($_SESSION['success']); ?>
  <?php endif; ?>

  <!-- Session Error Alert -->
  <?php if(isset($_SESSION['error'])): ?>
    <div class="alert alert-danger fade-in">
      <i class="bi bi-x-circle-fill"></i>
      <div><?= htmlspecialchars($_SESSION['error']) ?></div>
    </div>
    <?php unset($_SESSION['error']); ?>
  <?php endif; ?>
