// R88 Trading — order.js (Organized category tabs with blank 1st tab, search, and live order summary)
function showOrderCategory(cat) {
  document.querySelectorAll('.order-panel').forEach((panel) => {
    panel.hidden = panel.dataset.orderPanel !== cat;
  });

  document.querySelectorAll('.order-tabs button').forEach((btn) => {
    const isActive = btn.dataset.orderCategory === cat;
    btn.classList.toggle('active', isActive);
    btn.setAttribute('aria-selected', String(isActive));
  });

  const searchWrap = document.getElementById('orderSearchWrap');
  const searchInput = document.getElementById('orderProductSearch');
  if (searchWrap) {
    searchWrap.hidden = cat === '__blank__';
  }
  if (searchInput) {
    searchInput.value = '';
    filterActiveCategory('');
  }
}

function filterActiveCategory(term) {
  const q = (term || '').trim().toLowerCase();
  const activePanel = document.querySelector('.order-panel:not([hidden]):not(.order-blank-panel)');
  if (!activePanel) return;

  let shown = 0;
  activePanel.querySelectorAll('.order-card').forEach((card) => {
    const name = card.dataset.productName || '';
    const opts = Array.from(card.querySelectorAll('.size-select option'))
      .map((o) => (o.textContent || '').toLowerCase())
      .join(' ');
    const match = !q || name.includes(q) || opts.includes(q);
    card.hidden = !match;
    if (match) shown++;
  });

  const noMatch = activePanel.querySelector('.order-no-match');
  if (noMatch) noMatch.hidden = shown > 0;
}

function syncOrderProduct(select) {
  const card = select.closest('.order-card');
  const qty = card.querySelector('.product-qty');
  const clearBtn = card.querySelector('.card-clear-btn');
  const chosen = select.options[select.selectedIndex];

  if (!select.value) {
    qty.disabled = true;
    qty.value = '1';
    qty.removeAttribute('max');
    card.classList.remove('is-selected');
    if (clearBtn) clearBtn.hidden = true;
  } else {
    const maxStock = parseInt((chosen && chosen.dataset.max) || '9999', 10);
    qty.disabled = false;
    if (maxStock > 0) {
      qty.max = String(maxStock);
      if (parseInt(qty.value, 10) > maxStock) qty.value = String(maxStock);
    }
    if (!qty.value || parseInt(qty.value, 10) < 1) qty.value = '1';
    card.classList.add('is-selected');
    if (clearBtn) clearBtn.hidden = false;
    qty.focus();
  }

  updateOrderSummary();
}

function clearOrderCard(btn) {
  const card = btn.closest('.order-card');
  const select = card.querySelector('.size-select');
  select.value = '';
  syncOrderProduct(select);
}

function updateOrderSummary() {
  const summary = document.getElementById('orderSummary');
  const list = document.getElementById('orderSummaryList');
  const countEl = document.getElementById('orderSummaryCount');
  if (!summary || !list || !countEl) return;

  list.innerHTML = '';
  let count = 0;
  let totalUnits = 0;

  document.querySelectorAll('.order-card').forEach((card) => {
    const select = card.querySelector('.size-select');
    const qtyInput = card.querySelector('.product-qty');
    if (!select || !select.value || qtyInput.disabled) return;

    const chosen = select.options[select.selectedIndex];
    const label = (chosen && chosen.dataset.label) || (chosen ? chosen.textContent : '');
    const qty = Math.max(1, parseInt(qtyInput.value || '1', 10));
    count++;
    totalUnits += qty;

    const li = document.createElement('li');
    const left = document.createElement('span');
    left.className = 'summary-item-label';
    left.innerHTML = '<span class="summary-qty">' + qty + '&times;</span> ' + label.replace(/</g, '&lt;');

    const rm = document.createElement('button');
    rm.type = 'button';
    rm.className = 'summary-remove';
    rm.setAttribute('aria-label', 'Remove ' + label);
    rm.textContent = 'Remove';
    rm.addEventListener('click', () => {
      select.value = '';
      syncOrderProduct(select);
    });

    li.appendChild(left);
    li.appendChild(rm);
    list.appendChild(li);
  });

  summary.hidden = count === 0;
  countEl.textContent = count + (count === 1 ? ' item' : ' items') + ' (' + totalUnits + ' units)';
}

(function () {
  const searchInput = document.getElementById('orderProductSearch');
  if (searchInput) {
    searchInput.addEventListener('input', (e) => filterActiveCategory(e.target.value));
  }

  const form = document.getElementById('orderForm');
  if (form) {
    form.addEventListener('submit', () => {
      const holder = document.getElementById('orderSelections');
      holder.innerHTML = '';
      document.querySelectorAll('.size-select').forEach((s) => {
        const q = s.closest('.order-card').querySelector('.product-qty');
        if (!s.value || q.disabled) return;
        [
          ['item_id[]', s.value],
          ['item_qty[]', q.value],
        ].forEach(([name, value]) => {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = name;
          input.value = value;
          holder.appendChild(input);
        });
      });
    });
  }
})();
