<?php
$pageTitle    = 'Add Stock';
$pageSubtitle = 'Restock ingredients and update inventory levels';
require_once '../includes/layout_top.php';

echo '<link rel="stylesheet" href="/kitchenkart/pages/assets/css/style.css">';


$ingredients = getAllIngredients($conn);
$preselected = (int)($_GET['ing'] ?? 0);
$error       = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ingredient_id = (int)($_POST['ingredient_id'] ?? 0);
    $qty           = (float)($_POST['qty']          ?? 0);
    $reason        = trim($_POST['reason']          ?? '');
    $type          = $_POST['type'] ?? 'stock_in';

    if ($ingredient_id <= 0) {
        $error = 'Please select an ingredient.';
    } elseif ($qty <= 0) {
        $error = 'Please enter a valid quantity greater than 0.';
    } elseif (empty($reason)) {
        $error = 'Please provide a reason for this stock entry.';
    } else {
        $reason = mysqli_real_escape_string($conn, $reason);
        $type   = in_array($type, ['stock_in','wastage'])
                ? $type : 'stock_in';

        if ($type === 'stock_in') {
            mysqli_query($conn,
                "UPDATE ingredients
                 SET stock_qty = stock_qty + $qty
                 WHERE id = $ingredient_id"
            );
        } else {
            // Wastage — deduct
            mysqli_query($conn,
                "UPDATE ingredients
                 SET stock_qty = stock_qty - $qty
                 WHERE id = $ingredient_id"
            );
            $qty = -$qty;
        }

        mysqli_query($conn,
            "INSERT INTO stock_logs
                (ingredient_id, change_qty, type, reason)
             VALUES ($ingredient_id, $qty, '$type', '$reason')"
        );

        $_SESSION['success'] = 'Stock updated successfully.';
        header('Location: /kitchenkart/pages/ingredients.php');
        exit;
    }
}
?>

<!--  Error Alert  -->
<?php if($error): ?>
  <div class="alert alert-danger fade-in">
    <i class="bi bi-x-circle-fill"></i>
    <div><?= htmlspecialchars($error) ?></div>
  </div>
<?php endif; ?>

<div class="two-col">

  <!-- LEFT: Form  -->
  <div>
    <div class="card">
      <div class="card-title stock-card-title">
        <i class="bi bi-arrow-up-circle-fill stock-title-icon"></i>
        Stock Entry Form
      </div>

      <form method="POST" id="stockForm">

        <!-- Ingredient Select -->
        <div class="form-group">
          <label class="form-label">
            Ingredient <span class="req">*</span>
          </label>
          <select name="ingredient_id" id="ingSelect"
                  class="form-control" required
                  onchange="updateCurrentStock(this)">
            <option value="">-- Select Ingredient --</option>
            <?php foreach($ingredients as $ing):
              $sel = $preselected == $ing['id'] ? 'selected' : '';
            ?>
              <option value="<?= $ing['id'] ?>"
                      data-stock="<?= $ing['stock_qty'] ?>"
                      data-unit="<?= $ing['unit'] ?>"
                      data-threshold="<?= $ing['min_threshold'] ?>"
                      <?= $sel ?>>
                <?= htmlspecialchars($ing['name']) ?>
                (<?= $ing['stock_qty'] ?> <?= $ing['unit'] ?> in stock)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Current Stock Info Box -->
        <div id="stockInfoBox" class="stock-info-box hidden">
          <div class="stock-info-label">Current Stock Status</div>
          <div class="stock-info-row">
            <div class="stock-info-item">
              <div class="stock-info-key">Available</div>
              <div class="stock-info-val" id="currentStockVal">—</div>
            </div>
            <div class="stock-info-item">
              <div class="stock-info-key">Min Threshold</div>
              <div class="stock-info-val stock-info-val--warning"
                   id="thresholdVal">—</div>
            </div>
            <div class="stock-info-item">
              <div class="stock-info-key">After Adding</div>
              <div class="stock-info-val stock-info-val--success"
                   id="afterAddVal">—</div>
            </div>
          </div>
        </div>

        <!-- Entry Type + Quantity -->
        <div class="form-grid">

          <div class="form-group">
            <label class="form-label">
              Entry Type <span class="req">*</span>
            </label>
            <select name="type" class="form-control"
                    onchange="onTypeChange(this)">
              <option value="stock_in">➕ Stock In (Received)</option>
              <option value="wastage">➖ Wastage / Spoilage</option>
            </select>
          </div>

          <div class="form-group">
            <label class="form-label" id="qtyLabel">
              Quantity to Add <span class="req">*</span>
            </label>
            <input type="number" name="qty" id="addQtyInput"
                   class="form-control" step="0.01"
                   min="0.01" placeholder="e.g. 500"
                   oninput="updateAfterVal()" required>
          </div>

        </div>

        <!-- Reason -->
        <div class="form-group">
          <label class="form-label">
            Reason / Remarks <span class="req">*</span>
          </label>
          <input type="text" name="reason" class="form-control"
                 placeholder="e.g. Morning delivery, Supplier restock..."
                 value="<?= htmlspecialchars($_POST['reason'] ?? '') ?>"
                 required>
          <div class="form-hint">
            This will be recorded in the stock log
          </div>
        </div>

        <div class="divider"></div>

        <button type="submit" class="btn btn-success btn-block">
          <i class="bi bi-check-lg"></i> &nbsp; Update Stock
        </button>

      </form>
    </div>
  </div>

  <!-- RIGHT: Current Inventory -->
  <div>
    <div class="card">
      <div class="card-title inventory-card-title">
        <i class="bi bi-box-seam-fill inventory-title-icon"></i>
        Current Inventory
      </div>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Ingredient</th>
              <th>Stock</th>
              <th>Level</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($ingredients as $ing):
              $pct = $ing['min_threshold'] > 0
                   ? ($ing['stock_qty'] / ($ing['min_threshold'] * 2)) * 100
                   : 100;
              $pct   = min(100, max(0, $pct));
              $isLow = $ing['stock_qty'] <= $ing['min_threshold'];
              $isMid = !$isLow && $pct < 75;

              $stockClass = $isLow ? 'inv-stock--danger' : 'inv-stock--normal';
              $barClass   = $isLow ? 'bar--danger'
                          : ($isMid ? 'bar--warning' : 'bar--success');
            ?>
            <tr>
              <td>
                <strong><?= htmlspecialchars($ing['name']) ?></strong>
              </td>
              <td class="inv-stock <?= $stockClass ?>">
                <?= $ing['stock_qty'] ?> <?= $ing['unit'] ?>
              </td>
              <td class="inv-level-cell">
                <div class="progress-wrap">
                  <div class="progress-bar <?= $barClass ?>"
                       style="width:<?= $pct ?>%">
                  </div>
                </div>
              </td>
              <td>
                <?php if($isLow): ?>
                  <span class="badge badge-danger pulse">⚠ Critical</span>
                <?php elseif($isMid): ?>
                  <span class="badge badge-warning">● Moderate</span>
                <?php else: ?>
                  <span class="badge badge-success">✓ Sufficient</span>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

</div>

<script src="/kitchenkart/pages/assets/js/script.js"></script>
<?php require_once '../includes/layout_bottom.php'; ?>
