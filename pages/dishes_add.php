<?php
$pageTitle    = 'Add / Edit Dish';
$pageSubtitle = 'Add a new dish or update an existing menu item';
require_once '../includes/layout_top.php';

//Edit Mode Check
$editMode = false;
$dish     = ['name' => '', 'category' => '', 'price' => ''];
$editId   = (int)($_GET['edit'] ?? 0);

if ($editId > 0) {
    $found = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT * FROM dishes WHERE id = $editId LIMIT 1"
    ));
    if ($found) {
        $editMode = true;
        $dish     = $found;
    }
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = trim($_POST['name']     ?? '');
    $category = trim($_POST['category'] ?? '');
    $price    = (float)($_POST['price'] ?? 0);
    $id       = (int)($_POST['edit_id'] ?? 0);

    if (empty($name)) {
        $error = 'Dish name is required.';
    } elseif (empty($category)) {
        $error = 'Please select a category.';
    } elseif ($price <= 0) {
        $error = 'Please enter a valid selling price.';
    } else {
        $name     = mysqli_real_escape_string($conn, $name);
        $category = mysqli_real_escape_string($conn, $category);

        if ($id > 0) {
            // Update existing dish
            mysqli_query($conn,
                "UPDATE dishes
                 SET name='$name', category='$category', price=$price
                 WHERE id = $id"
            );
            $_SESSION['success'] = "\"$name\" has been updated successfully.";
            header('Location: /kitchenkart/pages/dishes.php');
            exit;
        } else {
            //  Duplicate check
            $exists = mysqli_fetch_assoc(mysqli_query($conn,
                "SELECT id FROM dishes WHERE name='$name' LIMIT 1"));

            if ($exists) {
                $error = "\"$name\" already exists in your menu.";
            } else {
                mysqli_query($conn,
                    "INSERT INTO dishes (name, category, price)
                     VALUES ('$name', '$category', $price)"
                );
                $newId = mysqli_insert_id($conn);
                $_SESSION['success'] = "\"$name\" added successfully. Now configure its recipe.";
                header("Location: /kitchenkart/pages/recipes.php?dish_id=" . $newId . "&new=1");
                exit;
            }
        }
    }
}

// Use POST values on validation error, otherwise use existing dish data
$val = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $dish;

$categories = [
    'Starter', 'Main Course', 'Breads',
    'Rice', 'Dessert', 'Beverages',
    'Chinese', 'Tandoor', 'South Indian', 'Other'
];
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
      <?php if($editMode): ?>
        <i class="bi bi-pencil-fill"></i>
        Editing —
        <span style="color:var(--primary)">
          <?= htmlspecialchars($dish['name']) ?>
        </span>
      <?php else: ?>
        <i class="bi bi-plus-circle-fill"></i> Add New Dish
      <?php endif; ?>
    </div>

    <form method="POST">
      <?php if($editMode): ?>
        <input type="hidden" name="edit_id" value="<?= $dish['id'] ?>">
      <?php endif; ?>

      <div class="form-group">
        <label class="form-label">
          Dish Name <span class="req">*</span>
        </label>
        <input type="text" name="name" class="form-control"
               placeholder="e.g. Paneer Tikka, Dal Makhani, Veg Biryani"
               value="<?= htmlspecialchars($val['name'] ?? '') ?>"
               required autofocus>
      </div>

      <div class="form-grid">

        <div class="form-group">
          <label class="form-label">
            Category <span class="req">*</span>
          </label>
          <select name="category" class="form-control" required>
            <option value="">-- Select Category --</option>
            <?php foreach($categories as $cat):
              $sel = ($val['category'] ?? '') === $cat ? 'selected' : '';
            ?>
              <option value="<?= $cat ?>" <?= $sel ?>>
                <?= $cat ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">
            Selling Price (₹) <span class="req">*</span>
          </label>
          <input type="number" name="price" class="form-control"
                 step="0.01" min="0.01"
                 placeholder="e.g. 280"
                 value="<?= $val['price'] ?? '' ?>"
                 required>
          <div class="form-hint">
            Enter the menu price for this dish
          </div>
        </div>

      </div>

      <!-- Info box — only for new dish -->
      <?php if(!$editMode): ?>
      <div class="alert alert-info" style="margin-bottom:20px">
        <i class="bi bi-info-circle-fill"></i>
        <div>
          After saving, you will be redirected to the
          <strong>Recipe page</strong> where you can configure
          the ingredients and quantities for this dish.
        </div>
      </div>
      <?php else: ?>
      <div class="alert alert-warning" style="margin-bottom:20px">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <div>
          Updating this dish will not affect its existing recipe or orders.
        </div>
      </div>
      <?php endif; ?>

      <div style="display:flex; gap:10px">
        <button type="submit" class="btn btn-primary">
          <?php if($editMode): ?>
            <i class="bi bi-check-lg"></i> Update Dish
          <?php else: ?>
            <i class="bi bi-arrow-right-circle-fill"></i>
            Save & Configure Recipe →
          <?php endif; ?>
        </button>
        <a href="/kitchenkart/pages/dishes.php"
           class="btn btn-ghost">
          <i class="bi bi-x-lg"></i> Cancel
        </a>
      </div>

    </form>
  </div>
</div>

<?php require_once '../includes/layout_bottom.php'; ?>
