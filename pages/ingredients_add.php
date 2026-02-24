<?php
$pageTitle    = 'Add Ingredient';
$pageSubtitle = 'Add a new raw material to your inventory';
require_once '../includes/layout_top.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $unit      = trim($_POST['unit'] ?? '');
    $stock_qty = (float)($_POST['stock_qty'] ?? 0);
    $min_thr   = (float)($_POST['min_threshold'] ?? 0);

    if (empty($name)) {
        $error = 'Ingredient name is required.';
    } elseif (empty($unit)) {
        $error = 'Please select a unit.';
    } else {
        $name = mysqli_real_escape_string($conn, $name);
        $unit = mysqli_real_escape_string($conn, $unit);

        // Duplicate check
        $exists = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT id FROM ingredients
             WHERE name = '$name' LIMIT 1"));

        if ($exists) {
            $error = "\"$name\" already exists in your ingredient list.";
        } else {
            mysqli_query($conn,
                "INSERT INTO ingredients (name, unit, stock_qty, min_threshold)
                 VALUES ('$name', '$unit', $stock_qty, $min_thr)"
            );
            $newId = mysqli_insert_id($conn);

            // Log initial stock if provided
            if ($stock_qty > 0) {
                mysqli_query($conn,
                    "INSERT INTO stock_logs (ingredient_id, change_qty, type, reason)
                     VALUES ($newId, $stock_qty, 'stock_in', 'Opening stock entry')"
                );
            }

            $_SESSION['success'] = "\"$name\" has been added to your inventory successfully.";
            header('Location: /kitchenkart/pages/ingredients.php');
            exit;
        }
    }
}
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
      <i class="bi bi-plus-circle-fill"></i> New Ingredient
    </div>

    <form method="POST" autocomplete="off">

      <div class="form-group">
        <label class="form-label">
          Ingredient Name <span class="req">*</span>
        </label>
        <input type="text" name="name" class="form-control"
               placeholder="e.g. Paneer, Tomatoes, Cooking Oil"
               value="<?= htmlspecialchars($_POST['name'] ?? '') ?>"
               required autofocus>
      </div>

      <div class="form-grid">

        <div class="form-group">
          <label class="form-label">
            Unit <span class="req">*</span>
          </label>
          <select name="unit" class="form-control" required>
            <option value="">-- Select Unit --</option>
            <optgroup label="Weight">
              <option value="grams"  <?= ($_POST['unit']??'')==='grams'  ?'selected':'' ?>>Grams (g)</option>
              <option value="kg"     <?= ($_POST['unit']??'')==='kg'     ?'selected':'' ?>>Kilogram (kg)</option>
            </optgroup>
            <optgroup label="Volume">
              <option value="ml"     <?= ($_POST['unit']??'')==='ml'     ?'selected':'' ?>>Millilitre (ml)</option>
              <option value="litre"  <?= ($_POST['unit']??'')==='litre'  ?'selected':'' ?>>Litre (L)</option>
            </optgroup>
            <optgroup label="Count">
              <option value="pcs"    <?= ($_POST['unit']??'')==='pcs'    ?'selected':'' ?>>Pieces (pcs)</option>
              <option value="dozen"  <?= ($_POST['unit']??'')==='dozen'  ?'selected':'' ?>>Dozen</option>
              <option value="packet" <?= ($_POST['unit']??'')==='packet' ?'selected':'' ?>>Packet</option>
            </optgroup>
          </select>
        </div>

        <div class="form-group">
          <label class="form-label">
            Opening Stock <span class="req">*</span>
          </label>
          <input type="number" name="stock_qty" class="form-control"
                 step="0.01" min="0" placeholder="e.g. 1000"
                 value="<?= $_POST['stock_qty'] ?? 0 ?>"
                 required>
          <div class="form-hint">
            Enter the current available quantity
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">
            Min Threshold
            <span style="font-size:11px; color:var(--muted);
                         font-weight:400">(Alert Level)</span>
          </label>
          <input type="number" name="min_threshold" class="form-control"
                 step="0.01" min="0" placeholder="e.g. 200"
                 value="<?= $_POST['min_threshold'] ?? '' ?>">
          <div class="form-hint">
            A low stock alert will trigger when stock falls below this value
          </div>
        </div>

      </div>

      <!-- Live Preview Box -->
      <div style="background:#f8fafc; border-radius:var(--radius);
                  padding:14px 16px; margin-bottom:20px;
                  border:1.5px dashed var(--border)">
        <div style="font-size:11px; font-weight:700; color:var(--muted);
                    text-transform:uppercase; letter-spacing:0.8px;
                    margin-bottom:8px">
          <i class="bi bi-eye" style="margin-right:4px"></i> Preview
        </div>
        <div style="font-size:13px; color:var(--text); line-height:1.7">
          Stock will be set to
          <strong id="prev_qty">0</strong>
          <strong id="prev_unit">units</strong>
          — low stock alert at
          <strong id="prev_thr" style="color:var(--danger)">0</strong>
        </div>
      </div>

      <div style="display:flex; gap:10px">
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-lg"></i> Save Ingredient
        </button>
        <a href="/kitchenkart/pages/ingredients.php"
           class="btn btn-ghost">
          <i class="bi bi-x-lg"></i> Cancel
        </a>
      </div>

    </form>
  </div>

  <!-- Helper Info -->
  <div style="margin-top:12px; padding:14px 16px;
              background:#eff6ff; border-radius:var(--radius);
              border:1px solid #bfdbfe;
              font-size:13px; color:#1d4ed8;
              display:flex; gap:10px; align-items:flex-start">
    <i class="bi bi-lightbulb-fill" style="margin-top:2px; flex-shrink:0"></i>
    <div>
      <strong>Tip:</strong> Set a meaningful minimum threshold so you
      get notified before stock runs out. For example, if you use
      200g of Paneer daily, set threshold to 400g (2-day buffer).
    </div>
  </div>

</div>

<script>
function updatePreview() {
    const qty  = document.querySelector('[name=stock_qty]').value    || 0;
    const unit = document.querySelector('[name=unit]').value         || 'units';
    const thr  = document.querySelector('[name=min_threshold]').value || 0;

    document.getElementById('prev_qty').textContent  = qty;
    document.getElementById('prev_unit').textContent = unit;
    document.getElementById('prev_thr').textContent  = thr + ' ' + unit;
}

document.querySelector('[name=stock_qty]')
        .addEventListener('input', updatePreview);
document.querySelector('[name=unit]')
        .addEventListener('change', updatePreview);
document.querySelector('[name=min_threshold]')
        .addEventListener('input', updatePreview);
</script>

<?php require_once '../includes/layout_bottom.php'; ?>
