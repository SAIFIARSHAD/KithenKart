<?php
$pageTitle    = 'Recipe Management';
$pageSubtitle = 'Define ingredients & quantities for each dish';
require_once '../includes/layout_top.php';

$ingredients = getAllIngredients($conn);
$dishes      = getAllDishes($conn);
$error       = '';

$selectedDishId = (int)($_GET['dish_id'] ?? $_POST['dish_id'] ?? 0);
$isNew          = isset($_GET['new']);

//  Save Recipe 
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_recipe'])) {
    $dish_id    = (int)$_POST['dish_id'];
    $ing_ids    = $_POST['ingredient_id'] ?? [];
    $quantities = $_POST['qty_required']  ?? [];

    if ($dish_id <= 0) {
        $error = 'Please select a dish first!';
    } elseif (empty($ing_ids)) {
        $error = 'Please add at least one ingredient!';
    } else {
        mysqli_query($conn, "DELETE FROM recipe_items WHERE dish_id = $dish_id");

        $saved    = 0;
        $dupCheck = [];
        foreach ($ing_ids as $idx => $ing_id) {
            $ing_id = (int)$ing_id;
            $qty    = (float)($quantities[$idx] ?? 0);
            if ($ing_id > 0 && $qty > 0 && !in_array($ing_id, $dupCheck)) {
                mysqli_query($conn,
                    "INSERT INTO recipe_items (dish_id, ingredient_id, qty_required)
                     VALUES ($dish_id, $ing_id, $qty)"
                );
                $saved++;
                $dupCheck[] = $ing_id;
            }
        }

        $_SESSION['success'] = "Recipe saved successfully! $saved ingredient(s) configured.";
        header("Location: /kitchenkart/pages/recipes.php?dish_id=" . $dish_id);
        exit;
    }
}

if (isset($_GET['remove_item'])) {
    $itemId = (int)$_GET['remove_item'];
    mysqli_query($conn, "DELETE FROM recipe_items WHERE id = $itemId");
    $_SESSION['success'] = 'Ingredient removed from recipe.';
    header("Location: /kitchenkart/pages/recipes.php?dish_id=" . $selectedDishId);
    exit;
}

//  Fetch Selected Dish + Its Recipe 
$selectedDish   = null;
$existingRecipe = [];

if ($selectedDishId > 0) {
    $selectedDish = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM dishes WHERE id = $selectedDishId LIMIT 1"
    ));
    $existingRecipe = mysqli_fetch_all(mysqli_query($conn,
        "SELECT ri.*, i.name as ing_name, i.unit, i.stock_qty
         FROM recipe_items ri
         JOIN ingredients i ON ri.ingredient_id = i.id
         WHERE ri.dish_id = $selectedDishId
         ORDER BY i.name ASC"),
        MYSQLI_ASSOC
    );
}

// Build ingredient options HTML for JS dynamic rows
$ingOptionsHTML = '';
foreach ($ingredients as $ing) {
    $ingOptionsHTML .= "<option value='{$ing['id']}' data-unit='{$ing['unit']}'>"
        . htmlspecialchars($ing['name'])
        . " ({$ing['unit']})</option>";
}
?>

<!--  Alerts  -->
<?php if($error): ?>
  <div class="alert alert-danger fade-in">
    <i class="bi bi-x-circle-fill"></i>
    <div><?= htmlspecialchars($error) ?></div>
  </div>
<?php endif; ?>

<?php if($isNew && $selectedDish): ?>
  <div class="alert alert-info fade-in">
    <i class="bi bi-info-circle-fill"></i>
    <div>
      <strong>"<?= htmlspecialchars($selectedDish['name']) ?>"</strong>
      has been added successfully! Configure its recipe below.
    </div>
  </div>
<?php endif; ?>

<!-- Main Layout -->
<div class="two-col">

  <!-- LEFT PANEL -->
  <div>

    <!-- Dish Selector -->
    <div class="card">
      <div class="card-title" style="margin-bottom:14px">
        <i class="bi bi-egg-fried"></i> Select a Dish
      </div>
      <form method="GET" action="">
        <select name="dish_id" class="form-control"
                onchange="this.form.submit()">
          <option value="">-- Choose a Dish --</option>
          <?php foreach($dishes as $d):
            $sel = $selectedDishId == $d['id'] ? 'selected' : '';
            $rc  = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT COUNT(*) as c FROM recipe_items
                 WHERE dish_id = {$d['id']}"))['c'];
          ?>
            <option value="<?= $d['id'] ?>" <?= $sel ?>>
              <?= htmlspecialchars($d['name']) ?>
              (<?= $rc > 0 ? "$rc ingredient(s) set" : 'Recipe pending' ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <!-- Recipe Configuration Form -->
    <?php if($selectedDishId > 0 && $selectedDish): ?>
    <div class="card">
      <div class="card-title" style="margin-bottom:4px">
        <i class="bi bi-journal-plus" style="color:#3b82f6"></i>
        Configure Recipe
      </div>
      <p style="font-size:13px; color:var(--muted); margin-bottom:18px">
        Define ingredients and required quantities per serving for
        <strong style="color:var(--primary)">
          <?= htmlspecialchars($selectedDish['name']) ?>
        </strong>
      </p>

      <form method="POST" id="recipeForm">
        <input type="hidden" name="dish_id" value="<?= $selectedDishId ?>">
        <input type="hidden" name="save_recipe" value="1">

        <!-- Column Headers -->
        <div class="recipe-row-header">
          <span>Ingredient</span>
          <span>Quantity per Serving</span>
          <span></span>
        </div>

        <!-- Ingredient Rows -->
        <div id="recipeRows">
          <div class="recipe-row fade-in">
            <select name="ingredient_id[]" class="form-control"
                    onchange="showUnit(this)" required>
              <option value="">-- Select Ingredient --</option>
              <?= $ingOptionsHTML ?>
            </select>
            <div style="display:flex; align-items:center; gap:6px">
              <input type="number" name="qty_required[]"
                     class="form-control" step="0.01"
                     min="0.01" placeholder="e.g. 150" required>
              <span class="unit-tag"
                    style="font-size:12px; color:var(--muted);
                           min-width:34px; font-weight:500"></span>
            </div>
            <button type="button" onclick="removeRecipeRow(this)"
                    class="btn btn-danger btn-sm"
                    style="padding:7px 10px">
              <i class="bi bi-x-lg"></i>
            </button>
          </div>
        </div>

        <!-- Add Row -->
        
        <button type="button"
                onclick="addRecipeRow()"
                class="btn btn-ghost btn-sm"
                style="margin-bottom:18px">
        <i class="bi bi-plus-circle-fill"
            style="color:var(--primary)"></i>
        Add Ingredient Row
        </button>


        <div class="divider"></div>

        <button type="submit" class="btn btn-primary btn-block">
          <i class="bi bi-save-fill"></i> &nbsp; Save Recipe Configuration
        </button>
      </form>
    </div>
    <?php endif; ?>

    <!-- No Dishes State -->
    <?php if(empty($dishes)): ?>
    <div class="card" style="text-align:center; padding:32px">
      <i class="bi bi-egg-fried"
         style="font-size:40px; color:#e2e8f0; display:block;
                margin-bottom:12px"></i>
      <p style="color:var(--muted)">No dishes available.</p>
      <a href="/kitchenkart/pages/dishes_add.php"
         class="btn btn-primary" style="margin-top:12px">
        <i class="bi bi-plus"></i> Add First Dish
      </a>
    </div>
    <?php endif; ?>

  </div>

  <!-- RIGHT PANEL -->
  <div>

    <?php if($selectedDishId > 0 && $selectedDish): ?>

    <!-- Saved Recipe Table -->
    <div class="card">
      <div class="card-header">
        <div class="card-title">
          <i class="bi bi-journal-check" style="color:#22c55e"></i>
          Saved Recipe
        </div>
        <?php if(!empty($existingRecipe)): ?>
          <span class="badge badge-success">
            <?= count($existingRecipe) ?> ingredient(s)
          </span>
        <?php endif; ?>
      </div>

      <?php if(empty($existingRecipe)): ?>
        <div class="empty-state" style="padding:36px">
          <i class="bi bi-journal-x"></i>
          <p>No recipe configured yet.<br>
             Use the form on the left to add ingredients.
          </p>
        </div>

      <?php else: ?>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Ingredient</th>
                <th>Required / Serving</th>
                <th>Available Stock</th>
                <th>Servings Possible</th>
                <th></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach($existingRecipe as $item):
                $plates = $item['qty_required'] > 0
                        ? floor($item['stock_qty'] / $item['qty_required'])
                        : '∞';
                $pColor = $plates == 0 ? '#ef4444'
                        : ($plates < 5 ? '#f59e0b' : '#22c55e');
              ?>
              <tr>
                <td><strong><?= htmlspecialchars($item['ing_name']) ?></strong></td>
                <td>
                  <span style="color:var(--info); font-weight:600">
                    <?= $item['qty_required'] ?> <?= $item['unit'] ?>
                  </span>
                </td>
                <td>
                  <span style="font-weight:600;
                    color:<?= $item['stock_qty'] <= 0 ? '#ef4444' : '#22c55e' ?>">
                    <?= $item['stock_qty'] ?> <?= $item['unit'] ?>
                  </span>
                </td>
                <td>
                  <span style="font-weight:700; font-size:15px;
                               color:<?= $pColor ?>">
                    <?= $plates ?>
                  </span>
                </td>
                <td>
                  <a href="?dish_id=<?= $selectedDishId ?>&remove_item=<?= $item['id'] ?>"
                     class="btn btn-danger btn-sm"
                     data-confirm="Remove '<?= htmlspecialchars($item['ing_name']) ?>' from this recipe?">
                    <i class="bi bi-x-lg"></i>
                  </a>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Servings Summary Box -->
        <?php
          $minPlates = PHP_INT_MAX;
          foreach($existingRecipe as $item) {
              if($item['qty_required'] > 0) {
                  $p = floor($item['stock_qty'] / $item['qty_required']);
                  $minPlates = min($minPlates, $p);
              }
          }
          if($minPlates === PHP_INT_MAX) $minPlates = 0;
          $boxColor = $minPlates == 0 ? '#ef4444'
                    : ($minPlates < 5  ? '#f59e0b' : '#22c55e');
        ?>
        <div class="plates-box"
             style="background:<?= $boxColor ?>15;
                    border:1.5px solid <?= $boxColor ?>30;
                    margin-top:18px">
          <div style="font-size:40px; line-height:1">🍽</div>
          <div>
            <div style="font-size:12px; color:var(--muted); font-weight:500">
              Estimated servings from current stock
            </div>
            <div style="font-size:30px; font-weight:800;
                        color:<?= $boxColor ?>; line-height:1.1;
                        margin-top:2px">
              <?= $minPlates ?>
              <span style="font-size:16px; font-weight:600">
                servings
              </span>
            </div>
            <div style="font-size:12px; color:var(--muted); margin-top:3px">
              of <strong><?= htmlspecialchars($selectedDish['name']) ?></strong>
            </div>
          </div>
          <?php if($minPlates == 0): ?>
          <div style="margin-left:auto">
            <a href="/kitchenkart/pages/stock_add.php"
               class="btn btn-primary btn-sm">
              <i class="bi bi-plus-lg"></i> Restock Now
            </a>
          </div>
          <?php endif; ?>
        </div>

      <?php endif; ?>
    </div>

    <!-- Inventory Stock Overview -->
    <div class="card">
      <div class="card-title" style="margin-bottom:16px">
        <i class="bi bi-boxes" style="color:#8b5cf6"></i>
        Inventory Stock Overview
      </div>

      <?php if(empty($ingredients)): ?>
        <div class="empty-state" style="padding:24px">
          <i class="bi bi-box-seam"></i>
          <p>No ingredients found.</p>
        </div>
      <?php else: ?>
      <div class="table-wrap">
        <table>
          <thead>
            <tr>
              <th>Ingredient</th>
              <th>Current Stock</th>
              <th>Stock Level</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($ingredients as $ing):
              $pct = $ing['min_threshold'] > 0
                   ? ($ing['stock_qty'] / ($ing['min_threshold'] * 2)) * 100
                   : 100;
              $pct    = min(100, max(0, $pct));
              $isLow  = $ing['stock_qty'] <= $ing['min_threshold'];
              $isMid  = !$isLow && $pct < 75;
              $barClr = $isLow ? '#ef4444' : ($isMid ? '#f59e0b' : '#22c55e');
            ?>
            <tr>
              <td><strong><?= htmlspecialchars($ing['name']) ?></strong></td>
              <td style="font-weight:600;
                         color:<?= $isLow ? '#ef4444' : 'var(--text)' ?>">
                <?= $ing['stock_qty'] ?> <?= $ing['unit'] ?>
              </td>
              <td style="min-width:100px">
                <div style="font-size:11px; color:var(--muted);
                            margin-bottom:3px">
                  <?= round($pct) ?>%
                </div>
                <div class="progress-wrap">
                  <div class="progress-bar"
                       style="width:<?= $pct ?>%;
                              background:<?= $barClr ?>">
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
      <?php endif; ?>
    </div>

    <?php else: ?>

    <!-- No Dish Selected State -->
    <div class="card" style="text-align:center; padding:64px 24px">
      <i class="bi bi-arrow-left-circle"
         style="font-size:54px; color:#e2e8f0;
                display:block; margin-bottom:16px"></i>
      <p style="color:var(--muted); font-size:15px; line-height:1.7">
        Select a dish from the left panel<br>
        to view or configure its recipe.
      </p>
      <div style="margin-top:22px; display:flex;
                  gap:10px; justify-content:center">
        <a href="/kitchenkart/pages/dishes_add.php"
           class="btn btn-primary">
          <i class="bi bi-plus"></i> New Dish
        </a>
        <a href="/kitchenkart/pages/dishes.php"
           class="btn btn-ghost">
          <i class="bi bi-list-ul"></i> Browse Dishes
        </a>
      </div>
    </div>

    <?php endif; ?>

  </div>
</div>

<script>
// Store ingredient options for dynamic rows
const ingOptions = `<option value="">-- Select Ingredient --</option><?= addslashes($ingOptionsHTML) ?>`;

function addRecipeRow() {
    const container = document.getElementById('recipeRows');

    const row = document.createElement('div');
    row.className = 'recipe-row fade-in';
    row.innerHTML = `
        <select name="ingredient_id[]" class="form-control"
                onchange="showUnit(this)" required>
            ${ingOptions}
        </select>
        <div style="display:flex; align-items:center; gap:6px">
            <input type="number" name="qty_required[]"
                   class="form-control" step="0.01"
                   min="0.01" placeholder="e.g. 150" required>
            <span class="unit-tag"
                  style="font-size:12px; color:var(--muted);
                         min-width:34px; font-weight:500"></span>
        </div>
        <button type="button" onclick="removeRecipeRow(this)"
                class="btn btn-danger btn-sm"
                style="padding:7px 10px">
            <i class="bi bi-x-lg"></i>
        </button>
    `;

    container.appendChild(row);
}

function removeRecipeRow(btn) {
    const container = document.getElementById('recipeRows');
    const rows      = container.querySelectorAll('.recipe-row');

  
    if (rows.length <= 1) {
        alert('At least one ingredient row is required.');
        return;
    }

    btn.closest('.recipe-row').remove();
}

function showUnit(select) {
    const opt  = select.options[select.selectedIndex];
    const unit = opt?.dataset?.unit || '';
    const tag  = select.closest('.recipe-row')?.querySelector('.unit-tag');
    if (tag) tag.textContent = unit;
}


document.querySelectorAll('.recipe-row select').forEach(sel => {
    sel.addEventListener('change', () => showUnit(sel));
});
</script>


<?php require_once '../includes/layout_bottom.php'; ?>
