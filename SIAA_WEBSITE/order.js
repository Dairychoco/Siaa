// R88 Trading — order.js (Shopee-style Product Slide-Up Sheet, Cart & Delivery Address Checkout)
(function () {
  const catalog = window.R88_CATALOG || {};
  const CART_KEY = 'r88_order_cart_v1';

  let activeCategory = 'All';
  let currentProduct = null;
  let selectedVariant = null;
  let cart = loadCart();

  function loadCart() {
    try {
      const saved = JSON.parse(sessionStorage.getItem(CART_KEY) || '[]');
      return Array.isArray(saved) ? saved : [];
    } catch (e) {
      return [];
    }
  }

  function saveCart() {
    try {
      sessionStorage.setItem(CART_KEY, JSON.stringify(cart));
    } catch (e) {}
  }

  // If URL has ?ordered=ORD-..., clear the cart after successful checkout
  if (window.location.search.includes('ordered=')) {
    cart = [];
    saveCart();
  }

  // -------------------------------------------------------
  // Catalog Filtering (Category tabs + Search)
  // -------------------------------------------------------
  function applyCatalogFilter() {
    const searchEl = document.getElementById('orderProductSearch');
    const q = searchEl ? searchEl.value.trim().toLowerCase() : '';
    const cards = document.querySelectorAll('#shopGrid .shop-card');
    let shown = 0;

    cards.forEach((card) => {
      const catOk = activeCategory === 'All' || card.dataset.category === activeCategory;
      const textOk = !q || (card.dataset.search || '').includes(q);
      const show = catOk && textOk;
      card.hidden = !show;
      if (show) shown++;
    });

    const noMatch = document.getElementById('shopNoMatch');
    if (noMatch) noMatch.hidden = shown > 0;
  }

  window.filterShopCategory = function (cat) {
    activeCategory = cat || 'All';
    document.querySelectorAll('.order-tabs button').forEach((btn) => {
      const act = btn.dataset.orderCategory === activeCategory;
      btn.classList.toggle('active', act);
      btn.setAttribute('aria-selected', String(act));
    });
    applyCatalogFilter();
  };

  // -------------------------------------------------------
  // Shopee-Style Bottom Slide-Up Product Sheet
  // -------------------------------------------------------
  const sheet = document.getElementById('productSheet');
  const sheetImg = document.getElementById('sheetImg');
  const sheetCat = document.getElementById('sheetCat');
  const sheetTitle = document.getElementById('sheetTitle');
  const sheetStock = document.getElementById('sheetStock');
  const sheetSku = document.getElementById('sheetSku');
  const sheetDesc = document.getElementById('sheetDesc');
  const sheetVariants = document.getElementById('sheetVariants');
  const sheetQtyInput = document.getElementById('sheetQtyInput');
  const sheetQtyHint = document.getElementById('sheetQtyHint');
  const sheetAddBtn = document.getElementById('sheetAddCartBtn');
  const sheetOrderBtn = document.getElementById('sheetOrderNowBtn');

  function selectVariant(variant, chipBtn) {
    selectedVariant = variant;
    sheetVariants.querySelectorAll('.variant-chip').forEach((b) => {
      const act = b === chipBtn;
      b.classList.toggle('active', act);
      b.setAttribute('aria-checked', String(act));
    });

    if (variant.image) sheetImg.src = variant.image;
    sheetStock.textContent = variant.qty + ' units in stock';
    sheetSku.textContent = 'SKU: ' + variant.sku;
    if (variant.desc) sheetDesc.textContent = variant.desc;

    sheetQtyInput.disabled = false;
    sheetQtyInput.min = '1';
    sheetQtyInput.max = String(variant.qty);
    let cur = parseInt(sheetQtyInput.value || '1', 10);
    if (isNaN(cur) || cur < 1) cur = 1;
    if (cur > variant.qty) cur = variant.qty;
    sheetQtyInput.value = String(cur);

    sheetQtyHint.textContent = 'Max available: ' + variant.qty;
    sheetAddBtn.disabled = false;
    sheetOrderBtn.disabled = false;
  }

  window.openProductSheet = function (productKey) {
    const prod = catalog[productKey];
    if (!prod || !sheet) return;

    currentProduct = prod;
    selectedVariant = null;

    sheetImg.src = prod.image;
    sheetImg.alt = prod.name;
    sheetCat.textContent = prod.category;
    sheetTitle.textContent = prod.name;
    sheetStock.textContent = prod.totalStock + ' total units available';
    sheetSku.textContent = prod.variants.length + (prod.variants.length === 1 ? ' size option' : ' size options');
    sheetDesc.textContent = prod.desc;

    sheetVariants.innerHTML = '';
    prod.variants.forEach((v, idx) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'variant-chip';
      btn.setAttribute('role', 'radio');
      btn.setAttribute('aria-checked', 'false');
      btn.textContent = v.name;
      btn.addEventListener('click', () => selectVariant(v, btn));
      sheetVariants.appendChild(btn);

      // Auto-select if there is only 1 size option
      if (prod.variants.length === 1 && idx === 0) {
        selectVariant(v, btn);
      }
    });

    if (prod.variants.length > 1) {
      sheetQtyInput.value = '1';
      sheetQtyInput.disabled = true;
      sheetQtyHint.textContent = 'Select a size above first';
      sheetAddBtn.disabled = true;
      sheetOrderBtn.disabled = true;
    }

    sheet.hidden = false;
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => sheet.classList.add('active'));
  };

  window.closeProductSheet = function () {
    if (!sheet) return;
    sheet.classList.remove('active');
    document.body.style.overflow = '';
    setTimeout(() => {
      if (!sheet.classList.contains('active')) sheet.hidden = true;
    }, 240);
  };

  window.stepSheetQty = function (delta) {
    if (!selectedVariant || sheetQtyInput.disabled) return;
    const max = selectedVariant.qty;
    let val = parseInt(sheetQtyInput.value || '1', 10) + delta;
    if (isNaN(val) || val < 1) val = 1;
    if (val > max) val = max;
    sheetQtyInput.value = String(val);
  };

  window.addSheetToCart = function (openCheckoutNow) {
    if (!currentProduct || !selectedVariant) return;
    let qty = parseInt(sheetQtyInput.value || '1', 10);
    if (isNaN(qty) || qty < 1) qty = 1;
    if (qty > selectedVariant.qty) qty = selectedVariant.qty;

    const existing = cart.find((item) => item.id === selectedVariant.id);
    if (existing) {
      existing.qty = Math.min(selectedVariant.qty, existing.qty + qty);
      existing.max = selectedVariant.qty;
    } else {
      cart.push({
        id: selectedVariant.id,
        sku: selectedVariant.sku,
        name: selectedVariant.name,
        category: currentProduct.category,
        image: selectedVariant.image || currentProduct.image,
        qty: qty,
        max: selectedVariant.qty,
      });
    }

    saveCart();
    renderCart();
    closeProductSheet();

    if (openCheckoutNow) {
      setTimeout(openCartDrawer, 250);
    } else {
      showToast('Added ' + qty + '× ' + selectedVariant.name + ' to cart');
    }
  };

  // -------------------------------------------------------
  // Cart & Delivery Address Checkout Drawer
  // -------------------------------------------------------
  const cartDrawer = document.getElementById('cartDrawer');
  const cartBadge = document.getElementById('cartBadge');
  const floatingBar = document.getElementById('floatingCartBar');
  const floatingCount = document.getElementById('floatingCartCount');
  const floatingUnits = document.getElementById('floatingCartUnits');
  const cartEmpty = document.getElementById('cartEmptyState');
  const cartList = document.getElementById('cartItemsList');
  const checkoutSubmitBtn = document.getElementById('checkoutSubmitBtn');

  function renderCart() {
    const totalItems = cart.length;
    const totalUnits = cart.reduce((sum, i) => sum + i.qty, 0);

    if (cartBadge) cartBadge.textContent = String(totalItems);
    if (floatingBar) floatingBar.hidden = totalItems === 0;
    if (floatingCount) floatingCount.textContent = totalItems + (totalItems === 1 ? ' product in cart' : ' products in cart');
    if (floatingUnits) floatingUnits.textContent = totalUnits + (totalUnits === 1 ? ' total unit' : ' total units');
    if (cartEmpty) cartEmpty.hidden = totalItems > 0;
    if (checkoutSubmitBtn) {
      checkoutSubmitBtn.disabled = totalItems === 0;
      checkoutSubmitBtn.textContent = totalItems > 0
        ? 'Place Order (' + totalUnits + (totalUnits === 1 ? ' unit)' : ' units)')
        : 'Add items to cart first';
    }

    if (!cartList) return;
    cartList.innerHTML = '';

    cart.forEach((item, index) => {
      const li = document.createElement('li');
      li.className = 'cart-item';

      li.innerHTML =
        '<img class="cart-item-img" src="' + escapeHtml(item.image) + '" alt="">' +
        '<div class="cart-item-info">' +
          '<strong>' + escapeHtml(item.name) + '</strong>' +
          '<small>SKU: ' + escapeHtml(item.sku) + ' &middot; Max ' + item.max + '</small>' +
          '<div class="cart-item-controls">' +
            '<div class="mini-stepper">' +
              '<button type="button" data-act="dec" aria-label="Decrease">&minus;</button>' +
              '<span>' + item.qty + '</span>' +
              '<button type="button" data-act="inc" aria-label="Increase">+</button>' +
            '</div>' +
            '<button type="button" class="cart-remove-btn" data-act="rm">Remove</button>' +
          '</div>' +
        '</div>';

      li.querySelector('[data-act="dec"]').addEventListener('click', () => {
        if (item.qty > 1) {
          item.qty--;
        } else {
          cart.splice(index, 1);
        }
        saveCart();
        renderCart();
      });

      li.querySelector('[data-act="inc"]').addEventListener('click', () => {
        if (item.qty < item.max) {
          item.qty++;
          saveCart();
          renderCart();
        }
      });

      li.querySelector('[data-act="rm"]').addEventListener('click', () => {
        cart.splice(index, 1);
        saveCart();
        renderCart();
      });

      cartList.appendChild(li);
    });
  }

  window.openCartDrawer = function () {
    if (!cartDrawer) return;
    renderCart();
    cartDrawer.hidden = false;
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => cartDrawer.classList.add('active'));
  };

  window.closeCartDrawer = function () {
    if (!cartDrawer) return;
    cartDrawer.classList.remove('active');
    document.body.style.overflow = '';
    setTimeout(() => {
      if (!cartDrawer.classList.contains('active')) cartDrawer.hidden = true;
    }, 240);
  };

  function escapeHtml(str) {
    return String(str || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }

  let toastTimer = null;
  function showToast(msg) {
    const toast = document.getElementById('shopToast');
    if (!toast) return;
    toast.textContent = msg;
    toast.hidden = false;
    requestAnimationFrame(() => toast.classList.add('show'));
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
      toast.classList.remove('show');
      setTimeout(() => { toast.hidden = true; }, 220);
    }, 2400);
  }

  // Bind search, Escape key, and checkout submit
  const searchEl = document.getElementById('orderProductSearch');
  if (searchEl) searchEl.addEventListener('input', applyCatalogFilter);

  if (sheetQtyInput) {
    sheetQtyInput.addEventListener('change', () => {
      if (!selectedVariant) return;
      let val = parseInt(sheetQtyInput.value || '1', 10);
      if (isNaN(val) || val < 1) val = 1;
      if (val > selectedVariant.qty) val = selectedVariant.qty;
      sheetQtyInput.value = String(val);
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (sheet && !sheet.hidden) closeProductSheet();
      else if (cartDrawer && !cartDrawer.hidden) closeCartDrawer();
    }
  });

  const orderForm = document.getElementById('orderForm');
  if (orderForm) {
    orderForm.addEventListener('submit', (e) => {
      if (cart.length === 0) {
        e.preventDefault();
        return;
      }
      const holder = document.getElementById('orderSelections');
      holder.innerHTML = '';
      cart.forEach((item) => {
        [['item_id[]', item.id], ['item_qty[]', item.qty]].forEach(([name, value]) => {
          const input = document.createElement('input');
          input.type = 'hidden';
          input.name = name;
          input.value = String(value);
          holder.appendChild(input);
        });
      });
    });
  }

  renderCart();
})();
