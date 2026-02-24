<?php
$pageTitle    = 'Ingredients';
$pageSubtitle = 'Manage all raw materials and their stock levels';
require_once '../includes/layout_top.php';

// Delete Handler 
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $used = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) as c FROM recipe_items
         WHERE ingredient_id = $id"))['c'];

    if ($used > 0) {
        $_SESSION['error'] = "This ingredient is used in one or more recipes. Remove it from those recipes first.";
    } else {
        mysqli_query($conn, "DELETE FROM ingredients WHERE id = $id");
        $_SESSION['success'] = 'Ingredient deleted successfully.';
    }
    header('Location: /kitchenkart/pages/ingredients.php');
    exit;
}

$ingredients = getAllIngredients($conn);
?>
<link rel="stylesheet" href="/kitchenkart/pages/assets/css/style.css">
<div class="card">
  <div class="card-header">
    <div class="card-title">
      <i class="bi bi-box-seam-fill"></i> All Ingredients
      <span class="badge badge-gray badge-count">
        <?= count($ingredients) ?>
      </span>
    </div>
    <a href="/kitchenkart/pages/ingredients_add.php"
       class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Add Ingredient
    </a>
  </div>

  <?php if(empty($ingredients)): ?>
    <div class="empty-state">
      <i class="bi bi-box-seam"></i>
      <p>No ingredients found.<br>
        <a href="/kitchenkart/pages/ingredients_add.php"
           class="empty-state-link">
          Add your first ingredient →
        </a>
      </p>
    </div>

  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Name</th>
          <th>Unit</th>
          <th>Current Stock</th>
          <th>Min Threshold</th>
          <th>Stock Level</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($ingredients as $i => $item):
          $pct = $item['min_threshold'] > 0
               ? ($item['stock_qty'] / ($item['min_threshold'] * 2)) * 100
               : 100;
          $pct      = min(100, max(0, $pct));
          $isLow    = $item['stock_qty'] <= $item['min_threshold'];
          $isMedium = !$isLow && $pct < 75;

          
          $stockQtyClass = $isLow ? 'stock-qty--danger' : 'stock-qty--normal';
          $barClass      = $isLow ? 'bar--danger' : ($isMedium ? 'bar--warning' : 'bar--success');
        ?>
        <tr>
          <td class="td-muted"><?= $i + 1 ?></td>

          <!-- Name + Date -->
          <td>
            <div class="ing-name">
              <?= htmlspecialchars($item['name']) ?>
            </div>
            <div class="ing-date">
              Added on <?= date('d M Y', strtotime($item['created_at'])) ?>
            </div>
          </td>

          <!-- Unit -->
          <td>
            <span class="badge badge-info">
              <?= htmlspecialchars($item['unit']) ?>
            </span>
          </td>

          <!-- Current Stock -->
          <td>
            <span class="stock-qty <?= $stockQtyClass ?>">
              <?= $item['stock_qty'] ?>
            </span>
            <span class="stock-unit">
              <?= $item['unit'] ?>
            </span>
          </td>

          <!-- Min Threshold -->
          <td class="td-muted">
            <?= $item['min_threshold'] ?> <?= $item['unit'] ?>
          </td>

          <!-- Progress Bar -->
          <td class="stock-level-cell">
            <div class="stock-pct-label">
              <?= round($pct) ?>% of safe level
            </div>
            <div class="progress-wrap">
              <div class="progress-bar <?= $barClass ?>"
                   style="width:<?= $pct ?>%">
              </div>
            </div>
          </td>

          <!-- Status Badge -->
          <td>
            <?php if($isLow): ?>
              <span class="badge badge-danger pulse">
                <i class="bi bi-exclamation-triangle-fill"></i> Critical
              </span>
            <?php elseif($isMedium): ?>
              <span class="badge badge-warning">
                <i class="bi bi-dash-circle"></i> Moderate
              </span>
            <?php else: ?>
              <span class="badge badge-success">
                <i class="bi bi-check-circle-fill"></i> Sufficient
              </span>
            <?php endif; ?>
          </td>

          <!-- Actions -->
          <td>
            <div class="action-btns">

              <!-- Edit -->
              <a href="/kitchenkart/pages/ingredients_edit.php?id=<?= $item['id'] ?>"
                 class="btn btn-edit btn-sm"
                 title="Edit Ingredient">
                <i class="bi bi-pencil-fill"></i>
              </a>

              <!-- Add Stock -->
              <a href="/kitchenkart/pages/stock_add.php?ing=<?= $item['id'] ?>"
                 class="btn btn-sm btn-stock"
                 title="Add Stock">
                <i class="bi bi-plus-lg"></i>
              </a>

              <!-- Delete -->
              <a href="?delete=<?= $item['id'] ?>"
                 class="btn btn-danger btn-sm"
                 data-confirm="Are you sure you want to delete '<?= htmlspecialchars($item['name']) ?>'?"
                 title="Delete Ingredient">
                <i class="bi bi-trash-fill"></i>
              </a>

            </div>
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
