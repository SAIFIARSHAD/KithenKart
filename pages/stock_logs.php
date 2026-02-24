<?php
$pageTitle    = 'Stock Logs';
$pageSubtitle = 'Complete history of all stock movements';
require_once '../includes/layout_top.php';
echo '<link rel="stylesheet" href="/kitchenkart/pages/assets/css/style.css">';


// ── Filters ──
$filterType = $_GET['type'] ?? '';
$filterIng  = (int)($_GET['ing'] ?? 0);
$filterDate = $_GET['date'] ?? '';

$where = ['1=1'];
if ($filterType && in_array($filterType, ['stock_in','deducted','wastage'])) {
    $where[] = "sl.type = '$filterType'";
}
if ($filterIng > 0) {
    $where[] = "sl.ingredient_id = $filterIng";
}
if ($filterDate) {
    $filterDate = mysqli_real_escape_string($conn, $filterDate);
    $where[]    = "DATE(sl.created_at) = '$filterDate'";
}
$whereSQL = implode(' AND ', $where);

$logs = mysqli_fetch_all(mysqli_query($conn,
    "SELECT sl.*, i.name as ing_name, i.unit
     FROM stock_logs sl
     JOIN ingredients i ON sl.ingredient_id = i.id
     WHERE $whereSQL
     ORDER BY sl.created_at DESC
     LIMIT 100"),
    MYSQLI_ASSOC
);

$allIngredients = getAllIngredients($conn);

//  Summary Stats 
$totalIn = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM stock_logs
     WHERE type='stock_in'"))['c'];
$totalDed = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM stock_logs
     WHERE type='deducted'"))['c'];
$totalWaste = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM stock_logs
     WHERE type='wastage'"))['c'];
$todayCount = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) as c FROM stock_logs
     WHERE DATE(created_at) = CURDATE()"))['c'];
?>

<!-- SUMMARY STATS -->
<div class="stats-grid logs-stats-grid">

  <div class="stat-card">
    <div class="stat-icon stat-icon--green">
      <i class="bi bi-arrow-up-circle-fill"></i>
    </div>
    <div class="stat-info">
      <h3><?= $totalIn ?></h3>
      <p>Stock In Entries</p>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon stat-icon--danger">
      <i class="bi bi-arrow-down-circle-fill"></i>
    </div>
    <div class="stat-info">
      <h3><?= $totalDed ?></h3>
      <p>Order Deductions</p>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon stat-icon--yellow">
      <i class="bi bi-trash-fill"></i>
    </div>
    <div class="stat-info">
      <h3><?= $totalWaste ?></h3>
      <p>Wastage Entries</p>
    </div>
  </div>

  <div class="stat-card">
    <div class="stat-icon stat-icon--blue">
      <i class="bi bi-calendar-check"></i>
    </div>
    <div class="stat-info">
      <h3><?= $todayCount ?></h3>
      <p>Today's Movements</p>
    </div>
  </div>

</div>

<!-- FILTERS -->
<div class="card logs-filter-card">
  <div class="card-title logs-filter-title">
    <i class="bi bi-funnel-fill logs-filter-icon"></i>
    Filter Logs
  </div>
  <form method="GET" class="logs-filter-form">

    <div class="logs-filter-field">
      <label class="form-label">Type</label>
      <select name="type" class="form-control">
        <option value="">All Types</option>
        <option value="stock_in"
          <?= $filterType === 'stock_in' ? 'selected' : '' ?>>
          Stock In
        </option>
        <option value="deducted"
          <?= $filterType === 'deducted' ? 'selected' : '' ?>>
          Deducted
        </option>
        <option value="wastage"
          <?= $filterType === 'wastage'  ? 'selected' : '' ?>>
          Wastage
        </option>
      </select>
    </div>

    <div class="logs-filter-field">
      <label class="form-label">Ingredient</label>
      <select name="ing" class="form-control">
        <option value="">All Ingredients</option>
        <?php foreach($allIngredients as $ing):
          $sel = $filterIng == $ing['id'] ? 'selected' : '';
        ?>
          <option value="<?= $ing['id'] ?>" <?= $sel ?>>
            <?= htmlspecialchars($ing['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="logs-filter-field">
      <label class="form-label">Date</label>
      <input type="date" name="date" class="form-control"
             value="<?= htmlspecialchars($filterDate) ?>">
    </div>

    <div class="logs-filter-btns">
      <button type="submit" class="btn btn-primary">
        <i class="bi bi-search"></i> Apply
      </button>
      <a href="/kitchenkart/pages/stock_logs.php"
         class="btn btn-ghost">
        <i class="bi bi-x-lg"></i> Reset
      </a>
    </div>

  </form>
</div>

<!-- LOGS TABLE -->
<div class="card">
  <div class="card-header">
    <div class="card-title">
      <i class="bi bi-clock-history"></i> Stock Movement History
    </div>
    <span class="badge badge-gray">
      <?= count($logs) ?> record(s)
    </span>
  </div>

  <?php if(empty($logs)): ?>
    <div class="empty-state">
      <i class="bi bi-inbox"></i>
      <p>No stock log entries found for the selected filters.</p>
    </div>
  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Ingredient</th>
          <th>Change</th>
          <th>Type</th>
          <th>Reason</th>
          <th>Date & Time</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($logs as $i => $log):
          $changeClass = $log['change_qty'] > 0 ? 'change--positive' : 'change--negative';
          $badgeClass  = $log['type'] === 'stock_in' ? 'badge-success' :
                        ($log['type'] === 'wastage'  ? 'badge-warning' : 'badge-danger');
          $labels = [
              'stock_in' => '➕ Stock In',
              'deducted' => '➖ Deducted',
              'wastage'  => '🗑 Wastage',
          ];
        ?>
        <tr>
          <td class="td-muted"><?= $i + 1 ?></td>
          <td>
            <strong><?= htmlspecialchars($log['ing_name']) ?></strong>
          </td>
          <td>
            <span class="log-change <?= $changeClass ?>">
              <?= $log['change_qty'] > 0 ? '+' : '' ?>
              <?= $log['change_qty'] ?> <?= $log['unit'] ?>
            </span>
          </td>
          <td>
            <span class="badge <?= $badgeClass ?>">
              <?= $labels[$log['type']] ?? ucfirst($log['type']) ?>
            </span>
          </td>
          <td class="log-reason">
            <?= htmlspecialchars($log['reason']) ?>
          </td>
          <td class="td-muted">
            <?= date('d M Y, h:i A', strtotime($log['created_at'])) ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<script src="/kitchenkart/pages/assets/js/script.js"></script>
<?php require_once '../includes/layout_bottom.php'; ?>
