<?php
date_default_timezone_set('Asia/Kolkata');
$pageTitle    = 'Kitchen Display';
$pageSubtitle = 'Live order queue for kitchen staff';
require_once '../includes/layout_top.php';
echo '<link rel="stylesheet" href="/kitchenkart/pages/assets/css/style.css">';

// Only admin + kds role allowed
requireRole('admin', 'kds');

// Fetch active orders (pending / preparing / ready)
$orders = mysqli_fetch_all(mysqli_query($conn,
    "SELECT o.*, d.name AS dish_name, d.category
     FROM orders o
     JOIN dishes d ON o.dish_id = d.id
     WHERE o.status IN ('pending','preparing','ready')
     ORDER BY o.created_at ASC"),
    MYSQLI_ASSOC
);
?>

<div class="kds-wrapper">

  <!-- Header Bar -->
  <div class="kds-header-bar">
    <div>
      <h2 class="kds-title">Kitchen Display</h2>
      <div class="kds-subtitle">Live order queue for the kitchen</div>
    </div>
    <div class="kds-header-right">
      <div class="kds-indicator">
        <div class="kds-dot"></div> Live
      </div>
      <div class="kds-clock" id="kdsClock"></div>
    </div>
  </div>

  <!-- Empty State -->
  <?php if(empty($orders)): ?>
    <div class="empty-state kds-empty">
      <i class="bi bi-emoji-smile kds-empty-icon"></i>
      <p>No active orders in the kitchen right now.</p>
    </div>

  <?php else: ?>

  <!--  Orders Grid  -->
  <div class="kds-grid" id="kdsGrid">

    <?php foreach($orders as $o):

      // Ensure token exists
      if (!$o['token']) {
          $token = 'KK-' . str_pad($o['id'], 3, '0', STR_PAD_LEFT);
          mysqli_query($conn,
              "UPDATE orders SET token='$token' WHERE id={$o['id']}");
          $o['token'] = $token;
      }

      $status    = $o['status'];
date_default_timezone_set('Asia/Kolkata');
$createdTs = strtotime($o['created_at']) * 1000;

      $statusClass = 'kds-status-' . $status;

      $label = [
          'pending'   => 'Pending',
          'preparing' => 'Preparing',
          'ready'     => 'Ready to Serve',
          'served'    => 'Served',
      ][$status] ?? ucfirst($status);
    ?>

      <div class="kds-card"
           data-order-id="<?= $o['id'] ?>"
           data-created="<?= $createdTs ?>"
           data-status="<?= htmlspecialchars($status) ?>">

        <!-- Glow strip -->
        <div class="kds-strip"></div>

        <!-- Card Header -->
        <div class="kds-card-header">
          <div>
            <div class="kds-token">
              <?= htmlspecialchars($o['token']) ?>
              <?php if(!empty($o['table_no'])): ?>
                · Table <?= htmlspecialchars($o['table_no']) ?>
              <?php endif; ?>
            </div>
            <div class="kds-dish">
              <?= htmlspecialchars($o['dish_name']) ?>
              <span class="kds-qty">× <?= (int)$o['qty'] ?></span>
            </div>
            <div class="kds-meta">
              <?= htmlspecialchars($o['category']) ?>
            </div>
          </div>
          <div>
            <span class="kds-badge <?= $statusClass ?>">
              <i class="bi bi-circle-fill kds-badge-dot"></i>
              <?= $label ?>
            </span>
          </div>
        </div>

        <!-- Note -->
        <?php if(!empty($o['note'])): ?>
          <div class="kds-note">
            <i class="bi bi-chat-dots"></i>
            <?= htmlspecialchars($o['note']) ?>
          </div>
        <?php endif; ?>

        <!-- Footer — Timer + Actions -->
        <div class="kds-footer">
          <div class="kds-timer" data-timer>
            <!-- Filled by JS -->
          </div>
          <div class="kds-actions">

            <?php if($status === 'pending'): ?>
              <button class="kds-btn kds-btn-prep"
                      onclick="updateKdsStatus(<?= $o['id'] ?>,'preparing')">
                <i class="bi bi-play-fill"></i> Start
              </button>
            <?php endif; ?>

            <?php if($status === 'pending' || $status === 'preparing'): ?>
              <button class="kds-btn kds-btn-ready"
                      onclick="updateKdsStatus(<?= $o['id'] ?>,'ready')">
                <i class="bi bi-check-lg"></i> Ready
              </button>
            <?php endif; ?>

            <?php if($status === 'ready'): ?>
              <button class="kds-btn kds-btn-served"
                      onclick="updateKdsStatus(<?= $o['id'] ?>,'served')">
                <i class="bi bi-box-arrow-up-right"></i> Served
              </button>
            <?php endif; ?>

          </div>
        </div>

      </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

</div>

<script src="/kitchenkart/pages/assets/js/script.js"></script>
<?php require_once '../includes/layout_bottom.php'; ?>
