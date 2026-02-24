// INGREDIENTS PAGE — Delete Confirm


document.addEventListener('DOMContentLoaded', function() {

    // Delete confirmation — data-confirm attribute wale links
    document.querySelectorAll('a[data-confirm]').forEach(function(link) {
        link.addEventListener('click', function(e) {
            var msg = this.getAttribute('data-confirm');
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

});


//STOCK ADD PAGE


let currentUnit = '';
let currentStock = 0;
let entryType = 'stock_in';

function updateCurrentStock(select) {
    const opt = select.options[select.selectedIndex];
    currentStock = parseFloat(opt.dataset.stock) || 0;
    currentUnit = opt.dataset.unit || '';
    const threshold = parseFloat(opt.dataset.threshold) || 0;
    const box = document.getElementById('stockInfoBox');

    if (select.value) {
        box.classList.remove('hidden');
        document.getElementById('currentStockVal').textContent =
            currentStock + ' ' + currentUnit;
        document.getElementById('thresholdVal').textContent =
            threshold + ' ' + currentUnit;
        document.getElementById('afterAddVal').textContent =
            currentStock + ' ' + currentUnit;
    } else {
        box.classList.add('hidden');
    }
    updateAfterVal();
}

function updateAfterVal() {
    const qty = parseFloat(
        document.getElementById('addQtyInput').value) || 0;
    const after = entryType === 'stock_in' ?
        currentStock + qty :
        currentStock - qty;
    const el = document.getElementById('afterAddVal');
    if (el) {
        el.textContent = after.toFixed(2) + ' ' + currentUnit;
        el.style.color = after < 0 ? '#ef4444' : '#22c55e';
    }
}

function onTypeChange(select) {
    entryType = select.value;
    const label = document.getElementById('qtyLabel');
    label.innerHTML = entryType === 'stock_in' ?
        'Quantity to Add <span class="req">*</span>' :
        'Quantity to Deduct <span class="req">*</span>';
    updateAfterVal();
}

// Auto-select preselected ingredient on page load
window.addEventListener('DOMContentLoaded', function() {
    const sel = document.getElementById('ingSelect');
    if (sel && sel.value) updateCurrentStock(sel);
});


// STOCK LOGS PAGE


document.addEventListener('DOMContentLoaded', function() {

    var filterForm = document.querySelector('.logs-filter-form');
    if (!filterForm) return;

    filterForm.querySelectorAll('select').forEach(function(sel) {
        sel.addEventListener('change', function() {
            filterForm.submit();
        });
    });

});

// DISHES PAGE — Delete Confirm


document.addEventListener('DOMContentLoaded', function() {

    // Delete confirmation — data-confirm wale links
    document.querySelectorAll('a[data-confirm]').forEach(function(link) {
        link.addEventListener('click', function(e) {
            var msg = this.getAttribute('data-confirm');
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });

});




// KITCHEN DISPLAY (KDS)


// ── Live Clock ──
function updateKdsClock() {
    var el = document.getElementById('kdsClock');
    if (!el) return;
    el.textContent = new Date().toLocaleString();
}
setInterval(updateKdsClock, 1000);
updateKdsClock();
// Page load time store karo
window._pageLoadedAt = Date.now();

// Page load time store karo
window._pageLoadedAt = Date.now();

// ── Order Timers + Border Color by Age ──
function updateTimers() {
    var cards = document.querySelectorAll('.kds-card');
    var now = Date.now();

    cards.forEach(function(card) {
        var created = parseInt(card.dataset.created, 10);
        if (!created) return;

        var diffMs = now - created;
        if (diffMs < 0) diffMs = 0;

        var diffMin = Math.floor(diffMs / 60000);
        var diffSec = Math.floor((diffMs % 60000) / 1000);

        var tEl = card.querySelector('[data-timer]');
        if (tEl) {
            tEl.textContent = diffMin + 'm ' + diffSec + 's in queue';
        }

        // Border color by age
        if (diffMin >= 10) {
            card.style.border = '1px solid #f97316';
        } else if (diffMin >= 5) {
            card.style.border = '1px solid #eab308';
        } else {
            card.style.border = '1px solid rgba(148,163,184,0.4)';
        }
    });
}
setInterval(updateTimers, 1000);
updateTimers();

// ── Status Update via AJAX ──
function updateKdsStatus(orderId, status) {
    fetch('/kitchenkart/pages/kds_update_status.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(orderId) +
                '&status=' + encodeURIComponent(status)
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res.success) {
                location.reload();
            } else {
                alert(res.message || 'Failed to update status');
            }
        })
        .catch(function() {
            alert('Network error. Please try again.');
        });
}





// DISH ADD / EDIT FORM


document.addEventListener('DOMContentLoaded', function() {

    var dishForm = document.getElementById('dishForm');
    if (!dishForm) return;

    // Price field — negative value allow na ho
    var priceInput = dishForm.querySelector('input[name="price"]');
    if (priceInput) {
        priceInput.addEventListener('input', function() {
            if (parseFloat(this.value) < 0) {
                this.value = '';
            }
        });
    }

    // Dish name — trim spaces on blur
    var nameInput = dishForm.querySelector('input[name="name"]');
    if (nameInput) {
        nameInput.addEventListener('blur', function() {
            this.value = this.value.trim();
        });
    }

    // Submit button — double click prevent
    dishForm.addEventListener('submit', function() {
        var submitBtn = this.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.7';
        }
    });

});