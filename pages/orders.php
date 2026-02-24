<?php
$pageTitle    = 'Place Order';
$pageSubtitle = 'Select a dish and place an order — stock will be deducted automatically';
require_once '../includes/layout_top.php';

$dishes = getAllDishes($conn);
$error  = '';

// Place Order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $dish_id = (int)($_POST['dish_id'] ?? 0);
    $qty     = (int)($_POST['qty']     ?? 1);
    $note    = trim($_POST['note']     ?? '');

    if ($dish_id <= 0) {
        $error = 'Please select a dish.';
    } elseif ($qty < 1) {
        $error = 'Quantity must be at least 1.';
    } else {
        // Check recipe exists
        $recipeCount = mysqli_fetch_assoc(mysqli_query($conn,
            "SELECT COUNT(*) as c FROM recipe_items
             WHERE dish_id = $dish_id"))['c'];

        if ($recipeCount == 0) {
            $error = 'No recipe configured for this dish. Please set up the recipe first.';
        } else {
            // Check stock availability
            $recipe = mysqli_fetch_all(mysqli_query($conn,
                "SELECT ri.*, i.name as ing_name, i.stock_qty, i.unit
                 FROM recipe_items ri
                 JOIN ingredients i ON ri.ingredient_id = i.id
                 WHERE ri.dish_id = $dish_id"),
                MYSQLI_ASSOC
            );

            $stockOk  = true;
            $shortage = [];

            foreach ($recipe as $item) {
                $needed = $item['qty_required'] * $qty;
                if ($item['stock_qty'] < $needed) {
                    $stockOk    = false;
                    $shortage[] = $item['ing_name']
                        . ' (Need: ' . $needed . ' ' . $item['unit']
                        . ', Available: ' . $item['stock_qty'] . ' ' . $item['unit'] . ')';
                }
            }

            if (!$stockOk) {
                $error = 'Insufficient stock for: <br>• ' . implode('<br>• ', $shortage);
            } else {
                // Get dish price
                $dish      = mysqli_fetch_assoc(mysqli_query($conn,
                    "SELECT * FROM dishes WHERE id = $dish_id LIMIT 1"));
                $totalPrice = $dish['price'] * $qty;
                $note       = mysqli_real_escape_string($conn, $note);

                // Insert order
                mysqli_query($conn,
                    "INSERT INTO orders (dish_id, qty, total_price, note)
                     VALUES ($dish_id, $qty, $totalPrice, '$note')"
                );

                // Deduct stock
                deductStock($conn, $dish_id, $qty);

                $_SESSION['success'] =
                    "Order placed successfully! Stock has been updated. 🎉";
                header('Location: /kitchenkart/pages/orders.php');
                exit;
            }
        }
    }
}

//  Recent Orders 
$recentOrders = mysqli_fetch_all(mysqli_query($conn,
    "SELECT o.*, d.name as dish_name, d.category
     FROM orders o
     JOIN dishes d ON o.dish_id = d.id
     ORDER BY o.created_at DESC LIMIT 15"),
    MYSQLI_ASSOC
);


$recipeData = [];
foreach ($dishes as $d) {
    $items = mysqli_fetch_all(mysqli_query($conn,
        "SELECT ri.qty_required, i.name as ing_name,
                i.stock_qty, i.unit
         FROM recipe_items ri
         JOIN ingredients i ON ri.ingredient_id = i.id
         WHERE ri.dish_id = {$d['id']}"),
        MYSQLI_ASSOC
    );
    if (!empty($items)) {
        $recipeData[$d['id']] = $items;
    }
}
?>

<?php if($error): ?>
  <div class="alert alert-danger fade-in">
    <i class="bi bi-x-circle-fill"></i>
    <div><?= $error ?></div>
  </div>
<?php endif; ?>

<div class="two-col">

  <!-- LEFT: Order Form  -->
  <div>
    <div class="card">
      <div class="card-title" style="margin-bottom:20px">
        <i class="bi bi-bag-plus-fill" style="color:var(--primary)"></i>
        New Order
      </div>

      <form method="POST" id="orderForm">
        <input type="hidden" name="place_order" value="1">

        <div class="form-group">
          <label class="form-label">
            Select Dish <span class="req">*</span>
          </label>
          <select name="dish_id" id="dishSelect"
                  class="form-control" required
                  onchange="onDishChange(this)">
            <option value="">-- Choose a Dish --</option>
            <?php foreach($dishes as $d):
              $rc = isset($recipeData[$d['id']]) ? count($recipeData[$d['id']]) : 0;
            ?>
              <option value="<?= $d['id'] ?>"
                      data-price="<?= $d['price'] ?>"
                      data-name="<?= htmlspecialchars($d['name']) ?>"
                      <?= $rc == 0 ? 'style="color:#94a3b8"' : '' ?>>
                <?= htmlspecialchars($d['name']) ?>
                (₹<?= number_format($d['price'], 2) ?>)
                <?= $rc == 0 ? '— No Recipe' : '' ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-grid">
          <div class="form-group">
            <label class="form-label">
              Quantity <span class="req">*</span>
            </label>
            <input type="number" name="qty" id="qtyInput"
                   class="form-control" min="1"
                   value="1" required
                   oninput="onQtyChange()">
          </div>

          <div class="form-group">
            <label class="form-label">Total Amount</label>
            <input type="text" id="totalDisplay"
                   class="form-control"
                   value="₹0.00" readonly
                   style="background:#f8fafc;
                          font-weight:700; color:#22c55e">
          </div>
        </div>

        <div class="form-group">
          <label class="form-label">Note
            <span style="font-size:11px; color:var(--muted);
                         font-weight:400">(Optional)</span>
          </label>
          <input type="text" name="note" class="form-control"
                 placeholder="e.g. Extra spicy, No onion...">
        </div>

        <!-- Recipe Preview -->
        <div style="margin-bottom:18px">
          <div style="font-size:12px; font-weight:700;
                      color:var(--muted); text-transform:uppercase;
                      letter-spacing:0.8px; margin-bottom:10px">
            <i class="bi bi-journal-check"
               style="color:var(--primary)"></i>
            Ingredients Required
          </div>
          <div id="recipePreview"
               style="background:#f8fafc;
                      border-radius:var(--radius);
                      border:1.5px dashed var(--border);
                      min-height:80px">
            <div class="empty-state" style="padding:24px">
              <i class="bi bi-arrow-up-circle"
                 style="font-size:28px"></i>
              <p>Select a dish to preview ingredient usage.</p>
            </div>
          </div>
        </div>

        <div class="divider"></div>

        <button type="submit" class="btn btn-primary btn-block"
                id="placeOrderBtn" disabled>
          <i class="bi bi-bag-check-fill"></i>
          &nbsp; Confirm & Place Order
        </button>
      </form>
    </div>
  </div>

  <!-- RIGHT: Recent Orders  -->
  <div>
    <div class="card">
      <div class="card-header">
        <div class="card-title">
          <i class="bi bi-receipt-cutoff"></i> Recent Orders
        </div>
        <span class="badge badge-gray">
          Last <?= count($recentOrders) ?> records
        </span>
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
              <th>#</th>
              <th>Dish</th>
              <th>Qty</th>
              <th>Amount</th>
              <th>Note</th>
              <th>Date & Time</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach($recentOrders as $i => $order): ?>
            <tr>
              <td class="td-muted"><?= $i + 1 ?></td>
              <td>
                <strong>
                  <?= htmlspecialchars($order['dish_name']) ?>
                </strong>
                <div style="font-size:11px; color:#94a3b8; margin-top:1px">
                  <?= htmlspecialchars($order['category']) ?>
                </div>
              </td>
              <td>
                <span class="badge badge-info">
                  x<?= $order['qty'] ?>
                </span>
              </td>
              <td style="font-weight:700; color:#22c55e">
                ₹<?= number_format($order['total_price'], 2) ?>
              </td>
              <td class="td-muted">
                <?= $order['note']
                    ? htmlspecialchars($order['note'])
                    : '<span style="color:#e2e8f0">—</span>' ?>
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
  </div>

</div>

<script>
const recipeData = <?= json_encode($recipeData) ?>;

function onDishChange(select) {
    const dishId = select.value;
    const opt    = select.options[select.selectedIndex];
    const price  = parseFloat(opt.dataset.price) || 0;
    const qty    = parseInt(document.getElementById('qtyInput').value) || 1;
    const btn    = document.getElementById('placeOrderBtn');

    // Update total
    document.getElementById('totalDisplay').value =
        '₹' + (price * qty).toFixed(2);

    // Enable/disable button
    btn.disabled = !dishId || !recipeData[dishId];

    // Update preview
    renderPreview(dishId, qty);
}

function onQtyChange() {
    const select = document.getElementById('dishSelect');
    const opt    = select.options[select.selectedIndex];
    const price  = parseFloat(opt?.dataset?.price) || 0;
    const qty    = parseInt(document.getElementById('qtyInput').value) || 1;
    const dishId = select.value;

    document.getElementById('totalDisplay').value =
        '₹' + (price * qty).toFixed(2);

    renderPreview(dishId, qty);
}

function renderPreview(dishId, qty) {
    const box = document.getElementById('recipePreview');
    if (!dishId || !recipeData[dishId]) {
        box.innerHTML = `
          <div class="empty-state" style="padding:24px">
            <i class="bi bi-journal-x" style="font-size:28px"></i>
            <p>${!dishId
                ? 'Select a dish to preview ingredient usage.'
                : 'No recipe configured for this dish.'
            }</p>
          </div>`;
        return;
    }

    const items = recipeData[dishId];
    let allOk   = true;
    let html    = `<div style="padding:4px 0">
      <table style="width:100%">
        <thead>
          <tr>
            <th>Ingredient</th>
            <th>Required</th>
            <th>Available</th>
            <th>Status</th>
          </tr>
        </thead><tbody>`;

    items.forEach(item => {
        const needed = (item.qty_required * qty).toFixed(2);
        const avail  = parseFloat(item.stock_qty);
        const ok     = avail >= needed;
        if (!ok) allOk = false;

        html += `<tr>
          <td><strong>${item.ing_name}</strong></td>
          <td style="color:var(--info); font-weight:600">
            ${needed} ${item.unit}
          </td>
          <td style="font-weight:600;
               color:${ok ? '#22c55e' : '#ef4444'}">
            ${avail} ${item.unit}
          </td>
          <td>
            <span class="badge ${ok ? 'badge-success' : 'badge-danger'}">
              ${ok ? '✓ OK' : '⚠ Short'}
            </span>
          </td>
        </tr>`;
    });

    html += `</tbody></table></div>`;

    // Stock warning
    if (!allOk) {
        html += `<div style="padding:10px 14px; background:#fef2f2;
                      border-top:1px solid #fecaca;
                      font-size:13px; color:#dc2626;
                      display:flex; gap:8px; align-items:center">
          <i class="bi bi-exclamation-triangle-fill"></i>
          Insufficient stock — order cannot be placed.
        </div>`;
        document.getElementById('placeOrderBtn').disabled = true;
    } else {
        document.getElementById('placeOrderBtn').disabled = false;
    }

    box.innerHTML = html;
}
</script>

<?php require_once '../includes/layout_bottom.php'; ?>
