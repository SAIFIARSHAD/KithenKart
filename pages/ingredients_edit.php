<?php
$pageTitle    = 'Edit Ingredient';
$pageSubtitle = 'Update ingredient details and stock information';
require_once '../includes/layout_top.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) {
    header('Location: /kitchenkart/pages/ingredients.php');
    exit;
}

$ingredient = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT * FROM ingredients WHERE id = $id LIMIT 1"
));
if (!$ingredient) {
    $_SESSION['error'] = 'Ingredient not found.';
    header('Location: /kitchenkart/pages/ingredients.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $unit      = trim($_POST['unit'] ?? '');
    $stock_qty = (float)($_POST['stock_qty'] ?? 0);
    $min_thr   = (float)($_POST['min_threshold'] ?? 0);

    if (empty($name) || empty($unit)) {
        $error = 'Ingredient name and unit are required.';
    } else {
        $name = mysqli_real_escape_string($conn, $name);
        $unit = mysqli_real_escape_string($conn, $unit);

        // Detect stock change and log it
        $oldStock = (float)$ingredient['stock_qty'];
        $diff     = $stock_qty - $oldStock;

        mysqli_query($conn,
            "UPDATE ingredients
             SET name='$name', unit='$unit',
                 stock_qty=$stock_qty, min_threshold=$min_thr
             WHERE id = $id"
        );

        if (abs($diff) > 0.001) {
            $type   = $diff > 0 ? 'stock_in' : 'wastage';
            $reason = mysqli_real_escape_string($conn,
                'Manual adjustment: ' . ($diff > 0 ? '+' : '') . round($diff, 2)
            );
            mysqli_query($conn,
                "INSERT INTO stock_logs (ingredient_id, change_qty, type, reason)
                 VALUES ($id, $diff, '$type', '$reason')"
            );
        }

        $_SESSION['success'] = "\"$name\" has been updated successfully.";
        header('Location: /kitchenkart/pages/ingredients.php');
        exit;
    }
}

// Use POST values on error, otherwise use existing data
$val = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $ingredient;
?>

<?php if($error): ?>
  <div class="alert alert-danger fade-in">
    <i class="bi bi-x-circle-fill"></i>
    <div><?= htmlspecialchars($error) ?></div>
  </div>
<?php endif; ?>

<div style="max-width:640px">
  <div class="card">
    <div class="card-title" style="margin-bottom:20px">
      <i class="bi bi-pencil-fill"></i>
      Editing —
      <span style="color:var(--primary)">
        <?= htmlspecialchars($ingredient['name']) ?>
      </span>
    </div>

    <form method="POST">

      <div class="form-group">
        <label class="form-label">
          Ingredient Name <span class="req">*</span>
        </label>
        <input type="text" name="name" class="form-control"
               value="<?= htmlspecialchars($val['name']) ?>"
               required autofocus>
      </div>

      <div class="form-grid">

        <div class="form-group">
          <label class="form-label">
            Unit <span class="req">*</span>
          </label>
          <select name="unit" class="form-control" required>
            <?php
            $units = [
                'grams'  => 'Grams (g)',
                'kg'     => 'Kilogram (kg)',
                'ml'     => 'Millilitre (ml)',
                'litre'  => 'Litre (L)',
                'pcs'    => 'Pieces (pcs)',
                'dozen'  => 'Dozen',
                'packet' => 'Packet'
            ];
            foreach($units as $uVal => $uLabel):
                $sel = $val['unit'] === $uVal ? 'selected' : '';
            ?>
              <option value="<?= $uVal ?>" <?= $sel ?>>
                <?= $uLabel ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">
            Current Stock <span class="req">*</span>
          </label>
          <input type="number" name="stock_qty" class="form-control"
                 step="0.01" min="0"
                 value="<?= $val['stock_qty'] ?>"
                 required>
          <div class="form-hint">
            Any change in stock quantity will be logged automatically
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">
            Min Threshold
            <span style="font-size:11px; color:var(--muted);
                         font-weight:400">(Alert Level)</span>
          </label>
          <input type="number" name="min_threshold" class="form-control"
                 step="0.01" min="0"
                 value="<?= $val['min_threshold'] ?>">
          <div class="form-hint">
            Alert triggers when stock falls below this value
          </div>
        </div>

      </div>

      <!-- Stock Change Warning -->
      <div id="stockWarning" style="display:none"
           class="alert alert-warning fade-in">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div>
          Stock quantity has been modified —
          a log entry will be created automatically upon saving.
        </div>
      </div>

      <div style="display:flex; gap:10px">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-lg"></i> Update Ingredient
        </button>
        <a href="/kitchenkart/pages/ingredients.php"
           class="btn btn-ghost">
          <i class="bi bi-x-lg"></i> Cancel
        </a>
      </div>

    </form>
  </div>

  <!-- Stock History -->
  <?php
  $logs = mysqli_fetch_all(mysqli_query($conn,
      "SELECT * FROM stock_logs
       WHERE ingredient_id = $id
       ORDER BY created_at DESC LIMIT 10"),
      MYSQLI_ASSOC);
  ?>

  <?php if(!empty($logs)): ?>
  <div class="card">
    <div class="card-header">
      <div class="card-title">
        <i class="bi bi-clock-history"></i> Stock History
      </div>
      <span class="badge badge-gray">
        Last <?= count($logs) ?> entries
      </span>
    </div>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Change</th>
            <th>Type</th>
            <th>Reason</th>
            <th>Date & Time</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach($logs as $log): ?>
          <tr>
            <td>
              <span style="font-weight:700;
                color:<?= $log['change_qty'] > 0 ? '#22c55e' : '#ef4444' ?>">
                <?= $log['change_qty'] > 0 ? '+' : '' ?><?= $log['change_qty'] ?>
                <?= $ingredient['unit'] ?>
              </span>
            </td>
            <td>
              <span class="badge
                <?= $log['type'] === 'stock_in' ? 'badge-success' :
                   ($log['type'] === 'wastage'  ? 'badge-warning' :
                                                  'badge-danger') ?>">
                <?= ucfirst(str_replace('_', ' ', $log['type'])) ?>
              </span>
            </td>
            <td class="td-muted">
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
  </div>
  <?php endif; ?>

</div>

<script>
const originalStock = <?= (float)$ingredient['stock_qty'] ?>;
document.querySelector('[name=stock_qty]')
        .addEventListener('input', function () {
    const warn = document.getElementById('stockWarning');
    warn.style.display =
        parseFloat(this.value) !== originalStock ? 'flex' : 'none';
});
</script>

<?php require_once '../includes/layout_bottom.php'; ?>
