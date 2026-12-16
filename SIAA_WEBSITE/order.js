// R88 Trading — order.js (Shopee-style Product Slide-Up Sheet, Direct Order Now, Optional Cart & Address Checkout)
(function () {
  const catalog = window.R88_CATALOG || {};
  const CART_KEY = 'r88_order_cart_v1';

  let activeCategory = 'All';
  let currentProduct = null;
  let selectedVariant = null;
  let cart = loadCart();
  let directOrderItem = null; // When non-null, checkout drawer shows direct single-item Order Now (cart untouched)

  function formatPeso(amount) {
    return '\u20B1' + Number(amount || 0).toLocaleString('en-PH', {
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
  }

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
  const sheetPrice = document.getElementById('sheetPrice');
  const sheetStock = document.getElementById('sheetStock');
  const sheetSku = document.getElementById('sheetSku');
  const sheetDesc = document.getElementById('sheetDesc');
  const sheetVariants = document.getElementById('sheetVariants');
  const sheetQtyInput = document.getElementById('sheetQtyInput');
  const sheetQtyHint = document.getElementById('sheetQtyHint');
  const sheetSubtotalBar = document.getElementById('sheetSubtotalBar');
  const sheetSubtotalVal = document.getElementById('sheetSubtotalVal');
  const sheetAddBtn = document.getElementById('sheetAddCartBtn');
  const sheetOrderBtn = document.getElementById('sheetOrderNowBtn');

  function updateSheetSubtotal() {
    if (!sheetSubtotalBar || !sheetSubtotalVal) return;
    if (!selectedVariant || !(selectedVariant.price > 0)) {
      sheetSubtotalBar.hidden = true;
      return;
    }
    const qty = Math.max(1, parseInt(sheetQtyInput.value || '1', 10));
    sheetSubtotalVal.textContent = formatPeso(selectedVariant.price * qty);
    sheetSubtotalBar.hidden = false;
  }

  function selectVariant(variant, chipBtn) {
    selectedVariant = variant;
    sheetVariants.querySelectorAll('.variant-chip').forEach((b) => {
      const act = b === chipBtn;
      b.classList.toggle('active', act);
      b.setAttribute('aria-checked', String(act));
    });

    if (variant.image) sheetImg.src = variant.image;
    if (sheetPrice) {
      sheetPrice.textContent = variant.price > 0
        ? formatPeso(variant.price) + (variant.unit ? ' / ' + variant.unit : '')
        : '';
    }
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
    updateSheetSubtotal();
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
    if (sheetPrice) {
      if (prod.minPrice !== null && prod.minPrice !== undefined) {
        sheetPrice.textContent = Math.abs(prod.maxPrice - prod.minPrice) < 0.01
          ? formatPeso(prod.minPrice) + (prod.unit ? ' / ' + prod.unit : '')
          : formatPeso(prod.minPrice) + ' – ' + formatPeso(prod.maxPrice);
      } else {
        sheetPrice.textContent = '';
      }
    }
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
      btn.textContent = v.name + (v.price > 0 ? ' · ' + formatPeso(v.price) : '');
      btn.addEventListener('click', () => selectVariant(v, btn));
      sheetVariants.appendChild(btn);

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
      if (sheetSubtotalBar) sheetSubtotalBar.hidden = true;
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
    updateSheetSubtotal();
  };

  function buildSheetItem() {
    if (!currentProduct || !selectedVariant) return null;
    let qty = parseInt(sheetQtyInput.value || '1', 10);
    if (isNaN(qty) || qty < 1) qty = 1;
    if (qty > selectedVariant.qty) qty = selectedVariant.qty;
    return {
      id: selectedVariant.id,
      sku: selectedVariant.sku,
      name: selectedVariant.name,
      category: currentProduct.category,
      image: selectedVariant.image || currentProduct.image,
      price: Number(selectedVariant.price || 0),
      unit: selectedVariant.unit || '',
      qty: qty,
      max: selectedVariant.qty,
    };
  }

  // Optional: Add to Cart
  window.addSheetToCart = function () {
    const item = buildSheetItem();
    if (!item) return;

    const existing = cart.find((c) => c.id === item.id);
    if (existing) {
      existing.qty = Math.min(item.max, existing.qty + item.qty);
      existing.max = item.max;
      existing.price = item.price;
    } else {
      cart.push(item);
    }

    saveCart();
    renderCart();
    closeProductSheet();
    showToast('Added ' + item.qty + '\u00D7 ' + item.name + ' to cart');
  };

  // Direct Order Now (no need to add to cart!)
  window.orderDirectNow = function () {
    const item = buildSheetItem();
    if (!item) return;
    directOrderItem = item;
    closeProductSheet();
    setTimeout(() => openCheckoutDrawer(true), 240);
  };

  // -------------------------------------------------------
  // Checkout Drawer (supports Direct Order OR Cart Checkout)
  // -------------------------------------------------------
  const cartDrawer = document.getElementById('cartDrawer');
  const cartDrawerTitle = document.getElementById('cartDrawerTitle');
  const cartBadge = document.getElementById('cartBadge');
  const fabCartBtn = document.getElementById('floatingCartFab');
  const fabCartBadge = document.getElementById('fabCartBadge');
  const floatingBar = document.getElementById('floatingCartBar');
  const floatingCount = document.getElementById('floatingCartCount');
  const floatingUnits = document.getElementById('floatingCartUnits');
  const cartEmpty = document.getElementById('cartEmptyState');
  const cartList = document.getElementById('cartItemsList');
  const cartTotalBar = document.getElementById('cartTotalBar');
  const cartTotalVal = document.getElementById('cartTotalVal');
  const checkoutSubmitBtn = document.getElementById('checkoutSubmitBtn');

  function activeCheckoutItems() {
    return directOrderItem ? [directOrderItem] : cart;
  }

  function renderCart() {
    // Update persistent Cart badge, floating FAB, & floating bar from actual cart
    const cartCount = cart.length;
    const cartUnits = cart.reduce((s, i) => s + i.qty, 0);
    const cartTotal = cart.reduce((s, i) => s + (Number(i.price || 0) * i.qty), 0);
    if (cartBadge) cartBadge.textContent = String(cartCount);
    if (fabCartBadge) fabCartBadge.textContent = String(cartCount);
    if (fabCartBtn) fabCartBtn.hidden = cartCount > 0;
    if (floatingBar) floatingBar.hidden = cartCount === 0;
    if (floatingCount) {
      floatingCount.textContent = cartCount + (cartCount === 1 ? ' item' : ' items') + (cartTotal > 0 ? ' · ' + formatPeso(cartTotal) : '');
    }
    if (floatingUnits) floatingUnits.textContent = cartUnits + (cartUnits === 1 ? ' total unit' : ' total units');

    // Render active checkout items (Direct Order item OR Cart items)
    const items = activeCheckoutItems();
    const totalUnits = items.reduce((s, i) => s + i.qty, 0);
    const grandTotal = items.reduce((s, i) => s + (Number(i.price || 0) * i.qty), 0);

    if (cartDrawerTitle) {
      cartDrawerTitle.textContent = directOrderItem ? 'Direct Order Checkout' : 'Your Order Cart';
    }
    if (cartEmpty) cartEmpty.hidden = items.length > 0;
    const checkoutFormEl = document.getElementById('orderForm');
    if (checkoutFormEl) {
      checkoutFormEl.hidden = items.length === 0;
      checkoutFormEl.querySelectorAll('input, textarea, button, select').forEach((el) => {
        if (el.id === 'checkoutSubmitBtn') return;
        el.disabled = items.length === 0;
      });
    }
    if (cartTotalBar && cartTotalVal) {
      cartTotalBar.hidden = items.length === 0 || grandTotal <= 0;
      cartTotalVal.textContent = formatPeso(grandTotal);
    }
    if (checkoutSubmitBtn) {
      checkoutSubmitBtn.disabled = items.length === 0;
      checkoutSubmitBtn.textContent = items.length > 0
        ? 'Place Order (' + (grandTotal > 0 ? formatPeso(grandTotal) : totalUnits + ' units') + ')'
        : 'Select a product first';
    }

    if (!cartList) return;
    cartList.innerHTML = '';

    items.forEach((item, index) => {
      const li = document.createElement('li');
      li.className = 'cart-item';
      const lineTotal = Number(item.price || 0) * item.qty;
      const priceText = item.price > 0
        ? formatPeso(item.price) + (item.unit ? ' / ' + item.unit : '') + ' &middot; Subtotal: <b>' + formatPeso(lineTotal) + '</b>'
        : 'SKU: ' + escapeHtml(item.sku);

      li.innerHTML =
        '<img class="cart-item-img" src="' + escapeHtml(item.image) + '" alt="">' +
        '<div class="cart-item-info">' +
          '<strong>' + escapeHtml(item.name) + '</strong>' +
          '<small>' + priceText + '</small>' +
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
        } else if (directOrderItem) {
          directOrderItem = null;
        } else {
          cart.splice(index, 1);
          saveCart();
        }
        renderCart();
      });

      li.querySelector('[data-act="inc"]').addEventListener('click', () => {
        if (item.qty < item.max) {
          item.qty++;
          if (!directOrderItem) saveCart();
          renderCart();
        }
      });

      li.querySelector('[data-act="rm"]').addEventListener('click', () => {
        if (directOrderItem) {
          directOrderItem = null;
        } else {
          cart.splice(index, 1);
          saveCart();
        }
        renderCart();
      });

      cartList.appendChild(li);
    });
  }

  function openCheckoutDrawer(isDirect) {
    if (!cartDrawer) return;
    if (!isDirect) directOrderItem = null;
    renderCart();
    cartDrawer.hidden = false;
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => cartDrawer.classList.add('active'));
  }

  window.openCartDrawer = function () {
    openCheckoutDrawer(false);
  };

  window.closeCartDrawer = function () {
    if (!cartDrawer) return;
    cartDrawer.classList.remove('active');
    document.body.style.overflow = '';
    setTimeout(() => {
      if (!cartDrawer.classList.contains('active')) {
        cartDrawer.hidden = true;
        directOrderItem = null;
      }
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

  const searchEl = document.getElementById('orderProductSearch');
  if (searchEl) searchEl.addEventListener('input', applyCatalogFilter);

  if (sheetQtyInput) {
    sheetQtyInput.addEventListener('input', updateSheetSubtotal);
    sheetQtyInput.addEventListener('change', () => {
      if (!selectedVariant) return;
      let val = parseInt(sheetQtyInput.value || '1', 10);
      if (isNaN(val) || val < 1) val = 1;
      if (val > selectedVariant.qty) val = selectedVariant.qty;
      sheetQtyInput.value = String(val);
      updateSheetSubtotal();
    });
  }

  document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
      if (sheet && !sheet.hidden) closeProductSheet();
      else if (cartDrawer && !cartDrawer.hidden) closeCartDrawer();
    }
  });

  // -------------------------------------------------------
  // TikTok Shop-Style E-Wallet App Authorization (GCash / Maya / ShopeePay)
  // -------------------------------------------------------
  const linkedWallets = Object.assign({}, window.R88_LINKED_WALLETS || {});
  const walletFeedback = document.getElementById('walletLinkFeedback');

  function selectedPayRadio() {
    return document.querySelector('#orderForm input[name="paymentMethod"]:checked');
  }

  function openWalletAuth(radio) {
    if (!radio || radio.getAttribute('data-is-wallet') !== '1') return;
    const prov = radio.value;
    const baseUrl = radio.getAttribute('data-app-url') || ('r88_wallet_auth.php?provider=' + encodeURIComponent(prov));
    const existing = linkedWallets[prov] || '';
    const authUrl = existing ? (baseUrl + '&account=' + encodeURIComponent(existing)) : baseUrl;

    if (walletFeedback) walletFeedback.hidden = true;
    const left = Math.max(0, Math.round((window.screen.width - 460) / 2));
    const top = Math.max(0, Math.round((window.screen.height - 640) / 2));
    const pop = window.open(authUrl, 'r88WalletAuth', 'width=460,height=640,left=' + left + ',top=' + top + ',noopener=no');
    if (!pop) {
      window.location.href = authUrl;
    }
  }

  document.querySelectorAll('#orderForm input[name="paymentMethod"]').forEach((r) => {
    r.addEventListener('change', () => {
      if (walletFeedback) walletFeedback.hidden = true;
      if (r.getAttribute('data-is-wallet') === '1' && !linkedWallets[r.value]) {
        openWalletAuth(r);
      }
    });

    // If user clicks an already-selected unlinked wallet option again, open authorization
    const label = r.closest('.payment-option');
    if (label && r.getAttribute('data-is-wallet') === '1') {
      label.addEventListener('click', (e) => {
        if (e.target.closest('[data-wallet-pill]')) return;
        if (r.checked && !linkedWallets[r.value]) {
          openWalletAuth(r);
        }
      });
    }
  });

  // Clicking the "Link App" or "Linked ✓" pill always opens authorization to link/re-link
  document.querySelectorAll('#orderForm [data-wallet-pill]').forEach((pill) => {
    pill.style.cursor = 'pointer';
    pill.addEventListener('click', (e) => {
      e.preventDefault();
      e.stopPropagation();
      const label = pill.closest('.payment-option');
      const radio = label ? label.querySelector('input[name="paymentMethod"]') : null;
      if (radio) {
        radio.checked = true;
        openWalletAuth(radio);
      }
    });
  });

  window.addEventListener('message', (ev) => {
    if (ev.origin !== window.location.origin) return;
    const d = ev.data || {};
    if (d.type === 'r88_wallet_linked' && d.provider && d.account) {
      linkedWallets[d.provider] = d.account;
      const pill = document.querySelector('[data-wallet-pill="' + d.provider + '"]');
      if (pill) {
        pill.classList.add('is-linked');
        pill.textContent = 'Linked ✓ ' + (d.masked || d.account);
      }
      if (walletFeedback) {
        walletFeedback.className = 'wallet-link-feedback ok';
        walletFeedback.textContent = d.provider + ' account authorized & linked!';
        walletFeedback.hidden = false;
      }
    } else if (d.type === 'r88_wallet_unlinked' && d.provider) {
      delete linkedWallets[d.provider];
      const pill = document.querySelector('[data-wallet-pill="' + d.provider + '"]');
      if (pill) {
        pill.classList.remove('is-linked');
        pill.textContent = 'Link App';
      }
      if (walletFeedback) {
        walletFeedback.className = 'wallet-link-feedback err';
        walletFeedback.textContent = d.provider + ' account unlinked.';
        walletFeedback.hidden = false;
      }
    }
  });

  const orderForm = document.getElementById('orderForm');
  if (orderForm) {
    orderForm.addEventListener('submit', (e) => {
      const items = activeCheckoutItems();
      if (items.length === 0) {
        e.preventDefault();
        return;
      }
      const radio = selectedPayRadio();
      if (radio && radio.getAttribute('data-is-wallet') === '1' && !linkedWallets[radio.value]) {
        e.preventDefault();
        openWalletAuth(radio);
        if (walletFeedback) {
          walletFeedback.className = 'wallet-link-feedback err';
          walletFeedback.textContent = 'Please complete ' + radio.value + ' authorization in the popup before placing your order.';
          walletFeedback.hidden = false;
        }
        return;
      }
      const holder = document.getElementById('orderSelections');
      holder.innerHTML = '';
      items.forEach((item) => {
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

  // Auto-grow checkout textareas (fixed width, no manual resize handle)
  function autoGrowTextarea(ta) {
    if (!ta) return;
    ta.style.height = 'auto';
    ta.style.height = Math.max(64, ta.scrollHeight) + 'px';
  }
  document.querySelectorAll('#orderForm textarea').forEach((ta) => {
    ta.addEventListener('input', () => autoGrowTextarea(ta));
    autoGrowTextarea(ta);
  });

  renderCart();
})();
