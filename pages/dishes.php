<?php
$pageTitle    = 'Dishes';
$pageSubtitle = 'Manage your full menu and dish configurations';
require_once '../includes/layout_top.php';
echo '<link rel="stylesheet" href="/kitchenkart/pages/assets/css/style.css">';

// ── Delete Handler ──
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    $ordered = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT COUNT(*) as c FROM orders
         WHERE dish_id = $id"))['c'];

    if ($ordered > 0) {
        $_SESSION['error'] = 'This dish has existing orders and cannot be deleted.';
    } else {
        mysqli_query($conn, "DELETE FROM dishes WHERE id = $id");
        $_SESSION['success'] = 'Dish deleted successfully.';
    }
    header('Location: /kitchenkart/pages/dishes.php');
    exit;
}

$dishes = getAllDishes($conn);
?>

<div class="card">
  <div class="card-header">
    <div class="card-title">
      <i class="bi bi-egg-fried"></i> All Dishes
      <span class="badge badge-gray badge-count">
        <?= count($dishes) ?>
      </span>
    </div>
    <a href="/kitchenkart/pages/dishes_add.php"
       class="btn btn-primary">
      <i class="bi bi-plus-lg"></i> Add Dish
    </a>
  </div>

  <?php if(empty($dishes)): ?>
    <div class="empty-state">
      <i class="bi bi-egg-fried"></i>
      <p>No dishes found.<br>
        <a href="/kitchenkart/pages/dishes_add.php"
           class="empty-state-link">
          Add your first dish →
        </a>
      </p>
    </div>

  <?php else: ?>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>#</th>
          <th>Dish Name</th>
          <th>Category</th>
          <th>Price</th>
          <th>Recipe Status</th>
          <th>Servings Available</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($dishes as $i => $dish):

          // Count recipe ingredients
          $recipeCount = mysqli_fetch_assoc(mysqli_query($conn,
              "SELECT COUNT(*) as c FROM recipe_items
               WHERE dish_id = {$dish['id']}"))['c'];

          // Calculate max servings from current stock
          $canMake = null;
          if ($recipeCount > 0) {
              $recipe = mysqli_fetch_all(mysqli_query($conn,
                  "SELECT ri.qty_required, i.stock_qty
                   FROM recipe_items ri
                   JOIN ingredients i ON ri.ingredient_id = i.id
                   WHERE ri.dish_id = {$dish['id']}"),
                  MYSQLI_ASSOC);

              $canMake = PHP_INT_MAX;
              foreach($recipe as $r) {
                  if ($r['qty_required'] > 0) {
                      $canMake = min($canMake,
                          floor($r['stock_qty'] / $r['qty_required']));
                  }
              }
              if ($canMake === PHP_INT_MAX) $canMake = 0;
          }

          // Total orders placed for this dish
          $totalOrdered = mysqli_fetch_assoc(mysqli_query($conn,
              "SELECT COALESCE(SUM(qty), 0) as t FROM orders
               WHERE dish_id = {$dish['id']}"))['t'];

          // Servings color class
          $servingsClass = ($canMake === null) ? ''
                         : ($canMake == 0     ? 'servings--danger'
                         : ($canMake < 5      ? 'servings--warning'
                                              : 'servings--success'));

          // Category badge
          $catColors = [
              'Starter'      => 'badge-warning',
              'Main Course'  => 'badge-success',
              'Breads'       => 'badge-info',
              'Rice'         => 'badge-purple',
              'Dessert'      => 'badge-danger',
              'Beverages'    => 'badge-info',
              'Chinese'      => 'badge-warning',
              'Tandoor'      => 'badge-danger',
              'South Indian' => 'badge-purple',
              'Other'        => 'badge-gray',
          ];
          $catClass = $catColors[$dish['category']] ?? 'badge-gray';
        ?>
        <tr>
          <td class="td-muted"><?= $i + 1 ?></td>

          <!-- Dish Name + Orders -->
          <td>
            <div class="dish-name">
              <?= htmlspecialchars($dish['name']) ?>
            </div>
            <div class="dish-orders">
              <?= $totalOrdered ?> order(s) placed
            </div>
          </td>

          <!-- Category -->
          <td>
            <span class="badge <?= $catClass ?>">
              <?= htmlspecialchars($dish['category']) ?>
            </span>
          </td>

          <!-- Price -->
          <td>
            <span class="dish-price">
              ₹<?= number_format($dish['price'], 2) ?>
            </span>
          </td>

          <!-- Recipe Status -->
          <td>
            <?php if($recipeCount > 0): ?>
              <span class="badge badge-success">
                <i class="bi bi-check-circle-fill"></i>
                <?= $recipeCount ?> ingredient(s)
              </span>
            <?php else: ?>
              <span class="badge badge-danger">
                <i class="bi bi-x-circle-fill"></i> Not Configured
              </span>
            <?php endif; ?>
          </td>

          <!-- Servings Available -->
          <td>
            <?php if($canMake === null): ?>
              <span class="td-muted">— No recipe</span>
            <?php else: ?>
              <span class="dish-servings <?= $servingsClass ?>">
                <?= $canMake ?>
                <span class="servings-label">servings</span>
              </span>
            <?php endif; ?>
          </td>

          <!-- Actions -->
          <td>
            <div class="action-btns">

              <!-- Configure Recipe -->
              <a href="/kitchenkart/pages/recipes.php?dish_id=<?= $dish['id'] ?>"
                 class="btn btn-edit btn-sm"
                 title="Configure Recipe">
                <i class="bi bi-journal-richtext"></i>
              </a>

              <!-- Edit Dish -->
              <a href="/kitchenkart/pages/dishes_add.php?edit=<?= $dish['id'] ?>"
                 class="btn btn-edit btn-sm"
                 title="Edit Dish">
                <i class="bi bi-pencil-fill"></i>
              </a>

              <!-- Delete Dish -->
              <a href="?delete=<?= $dish['id'] ?>"
                 class="btn btn-danger btn-sm"
                 data-confirm="Are you sure you want to delete '<?= htmlspecialchars($dish['name']) ?>'?"
                 title="Delete Dish">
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
