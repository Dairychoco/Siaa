const PAGES = {
  Home: null,
  Products: null,
  Orders: null,
}

const nav = document.getElementById('nav');
const home = document.getElementById('home');
const page = document.getElementById('page');
const catView = document.getElementById('catview');
const orderView = document.getElementById('orderview');
const toastEl = document.getElementById('toast');
let toastTimer;
let currentProductCategory = 'Roof';

function toast(msg) {
  toastEl.textContent = msg;
  toastEl.classList.add('on');
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => toastEl.classList.remove('on'), 2200);
}

function go(name) {
  if (name === 'Products') return showCategory('Roof');
  if (name === 'Orders') return showOrders();
  const isHome = name === 'Home';
  home.classList.toggle('show', isHome);
  page.classList.toggle('show', !isHome);
  if (catView) catView.classList.remove('show');
  if (orderView) orderView.classList.remove('show');
  if (!isHome) {
    document.getElementById('pt').textContent = name;
    document.getElementById('pp').textContent = PAGES[name] || '';
  }
  nav.querySelectorAll('button').forEach(b =>
    b.classList.toggle('active', b.textContent === name)
  );
  window.scrollTo(0, 0);
}

// Show the product types of one category (Roofing / Glass / Aluminum)
function showCategory(name) {
  currentProductCategory = name;
  home.classList.remove('show');
  page.classList.remove('show');
  if (orderView) orderView.classList.remove('show');
  catView.classList.add('show');
  catView.querySelectorAll('.cat-group').forEach(g => {
    g.hidden = g.dataset.cat !== name;
  });
  catView.querySelectorAll('.cat-tab').forEach(t => {
    t.classList.toggle('active', t.dataset.cat === name);
  });
  nav.querySelectorAll('button').forEach(b =>
    b.classList.toggle('active', b.textContent === 'Products')
  );
  window.scrollTo(0, 0);
}

// Show the order form
function showOrders() {
  home.classList.remove('show');
  page.classList.remove('show');
  catView.classList.remove('show');
  orderView.classList.add('show');
  nav.querySelectorAll('button').forEach(b =>
    b.classList.toggle('active', b.textContent === 'Orders')
  );
  window.scrollTo(0, 0);
}

// "Available in stock" button: show only items currently in stock
function toggleStockOnly(force) {
  const on = typeof force === 'boolean' ? force : !catView.classList.contains('stock-only');
  catView.classList.toggle('stock-only', on);
  const btn = document.getElementById('stockToggle');
  if (btn) {
    btn.classList.toggle('active', on);
    btn.setAttribute('aria-pressed', String(on));
  }
}

// ---------- Order form: product rows ----------
const itemRows = document.getElementById('itemRows');
const itemTpl = document.getElementById('itemRowTpl');

// Limit the quantity to what is in stock for the chosen product
function syncRow(row) {
  const sel = row.querySelector('.item-select');
  const qty = row.querySelector('.item-qty');
  const opt = sel.options[sel.selectedIndex];
  const max = opt && opt.dataset.max ? parseInt(opt.dataset.max, 10) : null;
  if (max) {
    qty.max = max;
    if (parseInt(qty.value, 10) > max) qty.value = max;
  } else {
    qty.removeAttribute('max');
  }
}

function addItemRow() {
  const row = itemTpl.content.firstElementChild.cloneNode(true);
  itemRows.appendChild(row);
  return row;
}

if (itemRows && itemTpl) {
  itemRows.querySelectorAll('.item-row').forEach(syncRow);

  itemRows.addEventListener('change', e => {
    if (e.target.matches('.item-select, .item-qty')) syncRow(e.target.closest('.item-row'));
  });

  itemRows.addEventListener('click', e => {
    const btn = e.target.closest('.item-remove');
    if (!btn) return;
    const row = btn.closest('.item-row');
    if (itemRows.children.length > 1) {
      row.remove();
    } else {
      row.querySelector('.item-select').value = '';
      row.querySelector('.item-qty').value = 1;
      syncRow(row);
    }
  });

  document.getElementById('addItemRow').addEventListener('click', addItemRow);

  document.querySelector('.order-form').addEventListener('submit', e => {
    const chosen = [...itemRows.querySelectorAll('.item-select')].some(s => s.value);
    if (!chosen) {
      e.preventDefault();
      toast('Please choose at least one product');
    }
  });
}

// "Order this" button on a product card: open the order form with that product selected
function orderItem(id) {
  showOrders();
  if (!itemRows) return;
  const rows = [...itemRows.querySelectorAll('.item-row')];
  let row = rows.find(r => r.querySelector('.item-select').value === String(id));
  if (!row) {
    row = rows.find(r => !r.querySelector('.item-select').value) || addItemRow();
    row.querySelector('.item-select').value = String(id);
  }
  syncRow(row);
  toast('Product added to your order');
}

Object.keys(PAGES).forEach(name => {
  const b = document.createElement('button');
  b.textContent = name;
  b.onclick = () => go(name);
  nav.appendChild(b);
});

go(document.body.dataset.start || 'Home');

// Hero slideshow: rotate background slides every 5 seconds
(function () {
  const slides = document.querySelectorAll('.slide');
  let i = 0;
  if (slides.length < 2) return;
  setInterval(() => {
    slides[i].classList.remove('active');
    i = (i + 1) % slides.length;
    slides[i].classList.add('active');
  }, 5000);
})();
