<?php
$pageTitle    = 'Order Status';
$pageSubtitle = 'Completed and served orders history';
require_once '../includes/layout_top.php';

// Date filter
$filterDate = $_GET['date'] ?? date('Y-m-d'); // default: aaj
$filterDate = mysqli_real_escape_string($conn, $filterDate);

// Served/completed orders fetch
$orders = mysqli_fetch_all(mysqli_query($conn,
    "SELECT o.*, d.name AS dish_name, d.category
     FROM orders o
     JOIN dishes d ON o.dish_id = d.id
     WHERE o.status = 'served'
       AND DATE(o.created_at) = '$filterDate'
     ORDER BY o.created_at DESC"),
    MYSQLI_ASSOC
);

// Stats for the day
$totalServed = count($orders);
$totalRevenue = array_sum(array_column($orders, 'total_price'));
$totalQty     = array_sum(array_column($orders, 'qty'));
?>

<!-- Date Filter -->
<div class="card" style="margin-bottom:20px">
  <div class="card-title" style="margin-bottom:14px">
    <i class="bi bi-funnel-fill" style="color:var(--primary)"></i>
    Filter by Date
  </div>
  <form method="GET"
        style="display:flex; gap:12px; align-items:flex-end; flex-wrap:wrap">
    <div style="flex:1; min-width:200px">
      <label class="form-label">Select Date</label>
      <input type="date" name="date" class="form-control"
             value="<?= htmlspecialchars($filterDate) ?>">
    </div>
    <div style="display:flex; gap:8px">
      <button type="submit" class="btn btn-primary">
        <i class="bi bi-search"></i> Filter
      </button>
      <a href="?date=<?= date('Y-m-d') ?>"
         class="btn btn-ghost">
        <i class="bi bi-calendar-check"></i> Today
      </a>
    </div>
  </form>
</div>

<!-- Day Stats -->
<div class="stats-grid" style="margin-bottom:20px">
  <div class="stat-card">
    <div class="stat-icon"
         style="background:#f0fdf4; color:#22c55e">
      <i class="bi bi-bag-check-fill"></i>
    </div>
    <div class="stat-info">
      <h3><?= $totalServed ?></h3>
      <p>Orders Served</p>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon"
         style="background:#eff6ff; color:#3b82f6">
      <i class="bi bi-stack"></i>
    </div>
    <div class="stat-info">
      <h3><?= $totalQty ?></h3>
      <p>Total Items Served</p>
    </div>
  </div>
  <div class="stat-card">
    <div class="stat-icon"
         style="background:#fff7ed; color:#f97316">
      <i class="bi bi-currency-rupee"></i>
    </div>
    <div class="stat-info">
      <h3>₹<?= number_format($totalRevenue, 2) ?></h3>
      <p>Day Revenue</p>
    </div>
  </div>
</div>

<!-- Orders Table -->
<div class="card">
  <div class="card-header">
    <div class="card-title">
      <i class="bi bi-check-circle-fill"
         style="color:#22c55e"></i>
      Completed Orders —
      <span style="color:var(--primary)">
        <?= date('d M Y', strtotime($filterDate)) ?>
      </span>
    </div>
    <span class="badge badge-success">
      <?= $totalServed ?> order(s)
    </span>
  </div>

  <?php if(empty($orders)): ?>
    <div class="empty-state">
      <i class="bi bi-calendar-x"
         style="font-size:36px"></i>
      <p>No completed orders found for
        <strong><?= date('d M Y',
          strtotime($filterDate)) ?></strong>.
      </p>
    </div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Token</th>
          <th>Dish</th>
          <th>Category</th>
          <th>Qty</th>
          <th>Amount</th>
          <th>Note</th>
          <th>Table</th>
          <th>Served At</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($orders as $i => $o): ?>
        <tr>
          <td class="td-muted"><?= $i + 1 ?></td>
          <td>
            <span style="font-weight:700;
                         color:var(--primary)">
              <?= htmlspecialchars($o['token'] ?? '—') ?>
            </span>
          </td>
          <td>
            <strong>
              <?= htmlspecialchars($o['dish_name']) ?>
            </strong>
          </td>
          <td>
            <span class="badge badge-info">
              <?= htmlspecialchars($o['category']) ?>
            </span>
          </td>
          <td>
            <span class="badge badge-gray">
              ×<?= (int)$o['qty'] ?>
            </span>
          </td>
          <td style="font-weight:700; color:#22c55e">
            ₹<?= number_format($o['total_price'], 2) ?>
          </td>
          <td class="td-muted" style="font-size:12px">
            <?= !empty($o['note'])
                ? htmlspecialchars($o['note'])
                : '<span style="color:#e2e8f0">—</span>' ?>
          </td>
          <td class="td-muted">
            <?= !empty($o['table_no'])
                ? 'Table ' . htmlspecialchars($o['table_no'])
                : '—' ?>
          </td>
          <td class="td-muted">
            <?= date('h:i A', strtotime($o['created_at'])) ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>

      <!-- Footer total row -->
      <tfoot>
        <tr style="background:#f8fafc; font-weight:700">
          <td colspan="5"
              style="text-align:right; color:var(--muted);
                     font-size:13px">
            Day Total:
          </td>
          <td style="color:#22c55e; font-size:15px">
            ₹<?= number_format($totalRevenue, 2) ?>
          </td>
          <td colspan="3"></td>
        </tr>
      </tfoot>
    </table>
  </div>
  <?php endif; ?>
</div>

<?php require_once '../includes/layout_bottom.php'; ?>
