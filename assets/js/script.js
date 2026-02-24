document.addEventListener('DOMContentLoaded', function() {

    //  Auto hide alerts after 4s
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 4000);
    });

    // Confirm delete
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm || 'Are you sure?')) {
                e.preventDefault();
            }
        });
    });

    //  Active nav highlight 
    const path = window.location.pathname;
    document.querySelectorAll('.nav-item').forEach(item => {
        if (item.getAttribute('href') && path.includes(item.getAttribute('href').split('/').pop())) {
            item.classList.add('active');
        }
    });

});

// Recipe Form: Add Row

function addRecipeRow(ingredientOptions) {
    const container = document.getElementById('recipeRows');
    const idx = container.querySelectorAll('.recipe-row').length;
    const row = document.createElement('div');
    row.className = 'recipe-row fade-in';
    row.innerHTML = `
    <select name="ingredient_id[]" class="form-control" required>
      <option value="">-- Select Ingredient --</option>
      ${ingredientOptions}
    </select>
    <input type="number" name="qty_required[]"
           class="form-control" step="0.01"
           min="0.01" placeholder="Qty" required>
    <button type="button" onclick="removeRecipeRow(this)"
            class="btn btn-danger btn-sm" style="padding:6px 10px">
      <i class="bi bi-x-lg"></i>
    </button>`;
    container.appendChild(row);
}

// Recipe Form: Remove Row 
function removeRecipeRow(btn) {
    const rows = document.querySelectorAll('.recipe-row');
    if (rows.length <= 1) {
        showToast('Kam se kam ek ingredient required hai!', 'warning');
        return;
    }
    btn.closest('.recipe-row').remove();
}

// Order Page: Update Total
function updateOrderTotal() {
    const select = document.getElementById('dishSelect');
    const qty = parseInt(document.getElementById('qtyInput') ? .value) || 1;
    const opt = select ? .options[select.selectedIndex];
    const price = parseFloat(opt ? .dataset ? .price) || 0;
    const total = document.getElementById('totalDisplay');
    if (total) total.value = '₹' + (price * qty).toFixed(2);
}

// Order Page: Recipe Preview
function updateRecipePreview(dishId, qty, recipes) {
    const box = document.getElementById('recipePreview');
    if (!box) return;

    if (!dishId || !recipes[dishId]) {
        box.innerHTML = `<div class="empty-state">
      <i class="bi bi-journal-x"></i>
      <p>No recipe set for this dish.<br>
         <a href="/kitchenkart/pages/recipes.php"
            style="color:var(--primary)">Set recipe →</a>
      </p></div>`;
        return;
    }

    const items = recipes[dishId];
    let html = `<table><thead><tr>
    <th>Ingredient</th><th>Needed</th>
    <th>Available</th><th>Status</th>
  </tr></thead><tbody>`;

    items.forEach(item => {
        const needed = (item.qty_required * qty).toFixed(2);
        const avail = parseFloat(item.stock_qty);
        const ok = avail >= needed;
        html += `<tr>
      <td><strong>${item.ing_name}</strong></td>
      <td>${needed} ${item.unit}</td>
      <td style="color:${ok ? 'var(--success)' : 'var(--danger)'}; font-weight:600">
        ${avail} ${item.unit}
      </td>
      <td><span class="badge ${ok ? 'badge-success' : 'badge-danger'}">
        ${ok ? '✓ OK' : '⚠ Low'}
      </span></td>
    </tr>`;
    });

    html += '</tbody></table>';
    box.innerHTML = html;
}

// Toast Notification
function showToast(msg, type = 'success') {
    const colors = {
        success: { bg: '#f0fdf4', color: '#16a34a', border: '#bbf7d0', icon: 'bi-check-circle-fill' },
        danger: { bg: '#fef2f2', color: '#dc2626', border: '#fecaca', icon: 'bi-x-circle-fill' },
        warning: { bg: '#fffbeb', color: '#b45309', border: '#fde68a', icon: 'bi-exclamation-triangle-fill' },
        info: { bg: '#eff6ff', color: '#1d4ed8', border: '#bfdbfe', icon: 'bi-info-circle-fill' },
    };
    const c = colors[type] || colors.success;

    const toast = document.createElement('div');
    toast.style.cssText = `
    position:fixed; bottom:24px; right:24px; z-index:9999;
    background:${c.bg}; color:${c.color};
    border:1px solid ${c.border};
    padding:14px 20px; border-radius:12px;
    font-size:14px; font-family:'Inter',sans-serif;
    box-shadow:0 8px 24px rgba(0,0,0,0.12);
    display:flex; align-items:center; gap:10px;
    animation:fadeIn 0.3s ease;
    max-width:320px;
  `;
    toast.innerHTML = `<i class="bi ${c.icon}" style="font-size:16px"></i> ${msg}`;
    document.body.appendChild(toast);
    setTimeout(() => {
        toast.style.opacity = '0';
        toast.style.transition = 'opacity 0.4s';
        setTimeout(() => toast.remove(), 400);
    }, 3500);
}