<?php
$pageTitle    = 'Dashboard';
$pageSubtitle = 'Welcome back! Here\'s your kitchen overview.';
require_once '../includes/layout_top.php';


$totalIngredients = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM ingredients"))['c'];

$totalDishes = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM dishes"))['c'];

$totalOrders = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM orders"))['c'];

$todayMovements = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM stock_logs
     WHERE DATE(created_at) = CURDATE()"))['c'];

$lowCount = count($lowStockItems);

$recentLogs = mysqli_fetch_all(mysqli_query($conn,
    "SELECT sl.*, i.name as ing_name, i.unit
     FROM stock_logs sl
     JOIN ingredients i ON sl.ingredient_id = i.id
     ORDER BY sl.created_at DESC LIMIT 8"),
    MYSQLI_ASSOC
);

$recentOrders = mysqli_fetch_all(mysqli_query($conn,
    "SELECT o.*, d.name as dish_name
     FROM orders o
     JOIN dishes d ON o.dish_id = d.id
     ORDER BY o.created_at DESC LIMIT 5"),
    MYSQLI_ASSOC
);
?>

<!-- ══ STATS GRID ══ -->
 <link rel="stylesheet" href="/kitchenkart/pages/assets/css/style.css">
<div class="stats-grid">

  <div class="stat-card">
    <div class="stat-icon stat-icon--orange">
      <i class="bi bi-box-seam-fill"></i>
    </div>
    <div class="stat-info">
      <h3><?= $totalIngredients ?></h3>
      <p>Total Ingredients</p>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon stat-icon--blue">
      <i class="bi bi-egg-fried"></i>
    </div>
    <div class="stat-info">
      <h3><?= $totalDishes ?></h3>
      <p>Menu Items</p>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon stat-icon--green">
      <i class="bi bi-bag-check-fill"></i>
    </div>
    <div class="stat-info">
      <h3><?= $totalOrders ?></h3>
      <p>Total Orders</p>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon <?= $lowCount > 0 ? 'stat-icon--danger' : 'stat-icon--green' ?>">
      <i class="bi bi-exclamation-triangle-fill <?= $lowCount > 0 ? 'pulse' : '' ?>"></i>
    </div>
    <div class="stat-info">
      <h3><?= $lowCount ?></h3>
      <p>Low Stock Alerts</p>
    </div>
  </div>

</div>

<!-- ══ TWO COLUMN LAYOUT ══ -->
<div class="two-col-eq">

  <!-- Recent Stock Activity -->
  <div class="card">
    <div class="card-header">
      <div class="card-title">
        <i class="bi bi-clock-history"></i> Recent Stock Activity
      </div>
      <a href="/kitchenkart/pages/stock_logs.php"
         class="btn btn-ghost btn-sm">View All</a>
    </div>

    <?php if(empty($recentLogs)): ?>
      <div class="empty-state">
        <i class="bi bi-inbox"></i>
        <p>No stock activity recorded yet.</p>
      </div>
    <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Ingredient</th>
            <th>Change</th>
            <th>Type</th>
            <th>Time</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($recentLogs as $log):
            $changeClass = $log['change_qty'] > 0 ? 'text-success' : 'text-danger';
            $badgeClass  = $log['type'] === 'stock_in' ? 'badge-success' :
                          ($log['type'] === 'wastage'  ? 'badge-warning' : 'badge-danger');
          ?>
          <tr>
            <td><strong><?= htmlspecialchars($log['ing_name']) ?></strong></td>
            <td>
              <span class="fw-bold <?= $changeClass ?>">
                <?= $log['change_qty'] > 0 ? '+' : '' ?>
                <?= $log['change_qty'] ?> <?= $log['unit'] ?>
              </span>
            </td>
            <td>
              <span class="badge <?= $badgeClass ?>">
                <?= ucfirst(str_replace('_', ' ', $log['type'])) ?>
              </span>
            </td>
            <td class="td-muted">
              <?= date('d M, h:i A', strtotime($log['created_at'])) ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
  <div>

    <!-- Recent Orders -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">
          <i class="bi bi-receipt"></i> Recent Orders
        </div>
        <a href="/kitchenkart/pages/orders.php"
           class="btn btn-ghost btn-sm">+ New Order</a>
      </div>

      <?php if(empty($recentOrders)): ?>
        <div class="empty-state">
          <i class="bi bi-bag-x"></i>
          <p>No orders placed yet.</p>
        </div>
      <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Dish</th>
              <th>Qty</th>
              <th>Total</th>
              <th>Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($recentOrders as $order): ?>
            <tr>
              <td><strong><?= htmlspecialchars($order['dish_name']) ?></strong></td>
              <td>
                <span class="badge badge-gray">x<?= $order['qty'] ?></span>
              </td>
              <td class="text-success fw-bold">
                ₹<?= number_format($order['total_price'], 2) ?>
              </td>
              <td class="td-muted">
                <?= date('d M, h:i A', strtotime($order['created_at'])) ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>
    </div>

    <!-- Low Stock Alert Panel -->
    <?php if($lowCount > 0): ?>
    <div class="card card--danger-border">
      <div class="card-header">
        <div class="card-title text-danger">
          <i class="bi bi-exclamation-triangle-fill pulse"></i>
          Critical Stock Items
        </div>
        <a href="/kitchenkart/pages/stock_add.php"
           class="btn btn-sm btn-primary">
          <i class="bi bi-plus-lg"></i> Restock
        </a>
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Ingredient</th>
              <th>Current Stock</th>
              <th>Min Required</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($lowStockItems as $ls): ?>
            <tr>
              <td><strong><?= htmlspecialchars($ls['name']) ?></strong></td>
              <td class="text-danger fw-bold">
                <?= $ls['stock_qty'] ?> <?= $ls['unit'] ?>
              </td>
              <td class="td-muted">
                <?= $ls['min_threshold'] ?> <?= $ls['unit'] ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div class="card">
      <div class="card-title">
        <i class="bi bi-lightning-fill"></i> Quick Actions
      </div>
      <div class="quick-actions-grid">
        <a href="/kitchenkart/pages/ingredients_add.php"
           class="btn btn-ghost btn-center">
          <i class="bi bi-plus-circle"></i> Add Ingredient
        </a>
        <a href="/kitchenkart/pages/dishes_add.php"
           class="btn btn-ghost btn-center">
          <i class="bi bi-plus-circle"></i> Add Dish
        </a>
        <a href="/kitchenkart/pages/stock_add.php"
           class="btn btn-ghost btn-center">
          <i class="bi bi-arrow-up-circle"></i> Add Stock
        </a>
        <a href="/kitchenkart/pages/orders.php"
           class="btn btn-primary btn-center">
          <i class="bi bi-bag-plus-fill"></i> Place Order
        </a>
      </div>
    </div>

  </div>
</div>

<?php require_once '../includes/layout_bottom.php'; ?>
