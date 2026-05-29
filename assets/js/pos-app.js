/** PosUltra — كاشير مع خصم، دون اتصال، واستعادة السلة */
let cart = [];
let lastInvoice = null;
const posBranchId = window.POS_BRANCH_ID;

function persistCart() {
  OfflineStore.saveCart(posBranchId, cart, {
    discountType: document.getElementById('cart-discount-type')?.value,
    discountValue: document.getElementById('cart-discount-value')?.value,
    paymentMethod: document.getElementById('payment-method')?.value,
    paid: document.getElementById('customer-paid')?.value,
  });
}

function restoreCart() {
  const saved = OfflineStore.loadCart(posBranchId);
  if (saved.cart?.length) {
    cart = saved.cart;
    if (saved.extras) {
      const e = saved.extras;
      if (e.discountType) document.getElementById('cart-discount-type').value = e.discountType;
      if (e.discountValue) document.getElementById('cart-discount-value').value = e.discountValue;
      if (e.paymentMethod) document.getElementById('payment-method').value = e.paymentMethod;
      if (e.paid) document.getElementById('customer-paid').value = e.paid;
    }
    renderCart();
  }
}

function cartSubtotal() {
  return cart.reduce((s, i) => s + i.price * i.quantity - (i.line_discount || 0), 0);
}

function cartInvoiceDiscount() {
  const type = document.getElementById('cart-discount-type').value;
  const val = parseFloat(document.getElementById('cart-discount-value').value) || 0;
  const sub = cartSubtotal();
  if (type === 'percent') return Math.min(sub, sub * Math.min(val, 100) / 100);
  return Math.min(sub, val);
}

function cartGrandTotal() {
  return Math.max(0, cartSubtotal() - cartInvoiceDiscount());
}

function addToCart(product) {
  if (!product?.barcode || isNaN(product.price)) return;
  product.line_discount = product.line_discount || 0;
  const ex = cart.find((i) => i.id === product.id);
  if (ex) {
    if (ex.quantity >= product.stock) { alert(`الحد الأقصى ${product.stock}`); return; }
    ex.quantity++;
  } else {
    if (product.stock <= 0) { alert('نفد من المخزون'); return; }
    cart.push({ ...product, quantity: 1, line_discount: 0 });
  }
  renderCart();
}

function updateQuantity(id, q) {
  const item = cart.find((i) => i.id === id);
  if (!item) return;
  const qty = parseInt(q);
  if (isNaN(qty) || qty <= 0) return removeFromCart(id);
  if (qty > item.stock) { alert(`المتاح ${item.stock}`); item.quantity = item.stock; }
  else item.quantity = qty;
  renderCart();
}

function updateLineDiscount(id, val) {
  const item = cart.find((i) => i.id === id);
  if (item) { item.line_discount = Math.max(0, parseFloat(val) || 0); renderCart(); }
}

function removeFromCart(id) { cart = cart.filter((i) => i.id !== id); renderCart(); }
function clearCart() { cart = []; OfflineStore.clearCart(posBranchId); renderCart(); }

function renderCart() {
  const tbody = document.getElementById('cart-table-body');
  const emptyRow = document.getElementById('empty-cart-row');
  tbody.querySelectorAll('tr:not(#empty-cart-row)').forEach((tr) => tr.remove());
  if (!cart.length) {
    emptyRow.style.display = '';
    document.getElementById('cart-total-price').innerText = '0.00 د.م';
    document.getElementById('cart-subtotal').innerText = '0.00';
    document.getElementById('total-items-count').innerText = '0';
    calculateChange();
    persistCart();
    renderCartMobile();
    return;
  }
  emptyRow.style.display = 'none';
  let count = 0;
  cart.forEach((item) => {
    count += item.quantity;
    const line = item.price * item.quantity - (item.line_discount || 0);
    const tr = document.createElement('tr');
    tr.className = 'border-b hover:bg-gray-50 text-sm';
    tr.innerHTML = `
      <td class="py-2 px-2"><b>${item.name}</b><br><span class="text-xs font-mono text-gray-400">${item.barcode}</span></td>
      <td class="text-center">${item.price.toFixed(2)}</td>
      <td class="text-center"><input type="number" min="0" step="0.01" value="${(item.line_discount||0).toFixed(2)}" onchange="updateLineDiscount(${item.id},this.value)" class="w-14 border rounded text-xs text-center" title="خصم السطر"></td>
      <td class="text-center">
        <button type="button" onclick="updateQuantity(${item.id},${item.quantity-1})" class="px-2 py-1 bg-gray-200 rounded touch-target">-</button>
        <input type="number" value="${item.quantity}" onchange="updateQuantity(${item.id},this.value)" class="w-12 text-center border rounded mx-0.5">
        <button type="button" onclick="updateQuantity(${item.id},${item.quantity+1})" class="px-2 py-1 bg-gray-200 rounded touch-target">+</button>
      </td>
      <td class="text-center font-bold text-blue-600">${line.toFixed(2)}</td>
      <td class="text-center"><button type="button" onclick="removeFromCart(${item.id})" class="text-red-500 touch-target"><i class="fa-solid fa-xmark"></i></button></td>`;
    tbody.appendChild(tr);
  });
  document.getElementById('cart-subtotal').innerText = cartSubtotal().toFixed(2);
  document.getElementById('cart-total-price').innerText = cartGrandTotal().toFixed(2) + ' د.م';
  document.getElementById('total-items-count').innerText = count;
  calculateChange();
  persistCart();
  renderCartMobile();
}

/** عرض السلة كبطاقات على الهاتف */
function renderCartMobile() {
  const wrap = document.getElementById('cart-mobile-list');
  const emptyEl = document.getElementById('cart-mobile-empty');
  if (!wrap) return;
  wrap.querySelectorAll('.pos-cart-card').forEach((el) => el.remove());
  if (!cart.length) {
    if (emptyEl) emptyEl.style.display = '';
    return;
  }
  if (emptyEl) emptyEl.style.display = 'none';
  cart.forEach((item) => {
    const line = item.price * item.quantity - (item.line_discount || 0);
    const card = document.createElement('div');
    card.className = 'pos-cart-card';
    card.innerHTML = `
      <div class="flex justify-between items-start gap-2 mb-2">
        <div class="min-w-0">
          <div class="font-bold text-gray-800 truncate">${item.name}</div>
          <div class="text-xs font-mono text-gray-400">${item.barcode}</div>
        </div>
        <button type="button" onclick="removeFromCart(${item.id})" class="text-red-500 shrink-0 touch-target"><i class="fa-solid fa-trash"></i></button>
      </div>
      <div class="grid grid-cols-2 gap-2 text-sm mb-2">
        <div><span class="text-gray-500 text-xs">السعر</span><div class="font-bold">${item.price.toFixed(2)} د.م</div></div>
        <div><span class="text-gray-500 text-xs">المجموع</span><div class="font-bold text-blue-600">${line.toFixed(2)} د.م</div></div>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <label class="text-xs text-gray-500">خصم:</label>
        <input type="number" min="0" step="0.01" value="${(item.line_discount||0).toFixed(2)}" onchange="updateLineDiscount(${item.id},this.value)" class="w-20 border rounded p-1.5 text-center">
        <div class="flex items-center gap-1 mr-auto">
          <button type="button" onclick="updateQuantity(${item.id},${item.quantity-1})" class="w-10 h-10 bg-gray-200 rounded-lg font-bold touch-target">-</button>
          <input type="number" value="${item.quantity}" onchange="updateQuantity(${item.id},this.value)" class="w-12 text-center border rounded p-1.5">
          <button type="button" onclick="updateQuantity(${item.id},${item.quantity+1})" class="w-10 h-10 bg-gray-200 rounded-lg font-bold touch-target">+</button>
        </div>
      </div>`;
    wrap.appendChild(card);
  });
}

function calculateChange() {
  const total = cartGrandTotal();
  const paid = parseFloat(document.getElementById('customer-paid').value) || 0;
  const el = document.getElementById('customer-change');
  if (!paid || !total) { el.innerText = '0.00 د.م'; return; }
  const ch = paid - total;
  el.innerText = ch.toFixed(2) + ' د.م';
  el.className = ch >= 0 ? 'w-full p-2 bg-green-100 text-green-700 rounded font-bold text-center border' : 'w-full p-2 bg-red-100 text-red-700 rounded font-bold text-center border';
}

async function fetchProductByBarcode(barcode) {
  if (!navigator.onLine) {
    const catalog = await OfflineStore.getCatalog(posBranchId);
    const p = catalog?.find((x) => x.barcode === barcode);
    if (p) addToCart({ id: p.id, name: p.name, barcode: p.barcode, price: parseFloat(p.retail_price), stock: parseInt(p.quantity) });
    else alert('غير موجود في الكاش المحلي');
    return;
  }
  const r = await fetch(`api/check_barcode.php?barcode=${encodeURIComponent(barcode)}`);
  const data = await r.json();
  if (data.status === 'found') {
    const stock = data.branches[posBranchId]?.quantity ?? 0;
    addToCart({ id: data.product_id, name: data.name, barcode: data.barcode, price: parseFloat(data.price), stock });
  } else alert('باركود غير مسجل');
}

async function loadFastProducts(q = '') {
  const grid = document.getElementById('fast-products-grid');
  const url = `api/get_inventory.php?branch_id=${posBranchId}&search=${encodeURIComponent(q)}`;
  let list;
  if (navigator.onLine) {
    const r = await fetch(url);
    const res = await r.json();
    list = res.success ? res.data : [];
    if (list.length) OfflineStore.cacheCatalog(posBranchId, list);
  } else {
    list = (await OfflineStore.getCatalog(posBranchId)) || [];
    if (q) list = list.filter((p) => p.name.includes(q) || p.barcode.includes(q) || (p.category||'').includes(q));
  }
  grid.innerHTML = '';
  if (!list.length) { grid.innerHTML = '<p class="text-gray-400 text-xs col-span-2">لا منتجات</p>'; return; }
  list.slice(0, 12).forEach((prod) => {
    const btn = document.createElement('button');
    btn.className = 'bg-gray-50 border p-2 rounded-lg text-right text-sm h-16';
    btn.onclick = () => addToCart({ id: +prod.id, name: prod.name, barcode: prod.barcode, price: +prod.retail_price, stock: +prod.quantity });
    btn.innerHTML = `<b class="block truncate">${prod.name}</b><span class="text-blue-600 font-bold">${(+prod.retail_price).toFixed(2)}</span>`;
    grid.appendChild(btn);
  });
}

async function loadQuickButtons() {
  const grid = document.getElementById('quick-buttons-grid');
  if (!grid) return;
  try {
    const r = await fetch(`api/quick_buttons.php?branch_id=${posBranchId}`);
    const res = await r.json();
    grid.innerHTML = '';
    (res.data || []).forEach((btn) => {
      const b = document.createElement('button');
      b.className = 'p-2 rounded-lg text-white text-xs font-bold truncate';
      b.style.background = btn.color || '#2563eb';
      b.textContent = btn.label;
      b.onclick = () => {
        if (btn.barcode) {
          fetchProductByBarcode(btn.barcode);
        }
      };
      grid.appendChild(b);
    });
  } catch (_) {}
}

function buildInvoicePayload() {
  return {
    branch_id: posBranchId,
    client_id: `off-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
    items: cart.map((i) => ({ id: i.id, quantity: i.quantity, price: i.price, line_discount: i.line_discount || 0 })),
    total_amount: cartSubtotal(),
    discount_type: document.getElementById('cart-discount-type').value,
    discount_value: parseFloat(document.getElementById('cart-discount-value').value) || 0,
    payment_method: document.getElementById('payment-method').value,
    paid_amount: parseFloat(document.getElementById('customer-paid').value) || 0,
  };
}

function openCheckoutModal() {
  if (!cart.length) { alert('السلة فارغة'); return; }
  document.getElementById('checkout-modal').classList.replace('hidden', 'flex');
  document.getElementById('checkout-summary').innerText = `الإجمالي: ${cartGrandTotal().toFixed(2)} د.م`;
}

function closeCheckoutModal() {
  document.getElementById('checkout-modal').classList.add('hidden');
  document.getElementById('checkout-modal').classList.remove('flex');
}

async function finalizeSale(andThen) {
  const payload = buildInvoicePayload();
  if (!navigator.onLine) {
    await OfflineStore.enqueueSale(payload);
    lastInvoice = { offline: true, ...payload };
    alert('حُفظت محلياً — ستُزامَن عند عودة الاتصال');
    clearCart();
    closeCheckoutModal();
    if (andThen) andThen();
    return;
  }
  const r = await fetch('api/create_invoice.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload) });
  const result = await r.json();
  if (result.status === 'success') {
    lastInvoice = result;
    clearCart();
    document.getElementById('customer-paid').value = '';
    closeCheckoutModal();
    loadFastProducts();
    if (andThen) andThen(result);
  } else alert(result.message);
}

function submitInvoice() { openCheckoutModal(); }

function openQuickManageModal() {
  if (!window.POS_CAN_MANAGE_QUICK) return;
  document.getElementById('quick-manage-modal').classList.replace('hidden', 'flex');
  renderQuickManageList();
}
function closeQuickManageModal() {
  document.getElementById('quick-manage-modal').classList.replace('flex', 'hidden');
}
async function renderQuickManageList() {
  const list = document.getElementById('quick-manage-list');
  if (!list) return;
  const r = await fetch(`api/quick_buttons.php?branch_id=${posBranchId}`);
  const res = await r.json();
  list.innerHTML = (res.data || []).length === 0
    ? '<p class="text-gray-400 text-sm text-center">لا أزرار بعد</p>'
    : (res.data || []).map(b => `
      <div class="flex justify-between items-center border rounded-lg p-2">
        <span class="text-sm"><span class="inline-block w-3 h-3 rounded" style="background:${b.color}"></span> <b>${b.label}</b> <span class="text-xs text-gray-400 font-mono">${b.barcode||''}</span></span>
        <button type="button" onclick="deleteQuickButton(${b.id})" class="text-red-500 px-2"><i class="fa-solid fa-trash"></i></button>
      </div>`).join('');
}
async function addQuickButton(e) {
  e.preventDefault();
  await fetch('api/quick_buttons.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      action: 'save',
      branch_id: posBranchId,
      label: document.getElementById('qb-label').value,
      barcode: document.getElementById('qb-barcode').value,
      color: document.getElementById('qb-color').value,
      sort_order: 0,
    }),
  });
  document.getElementById('quickAddForm').reset();
  document.getElementById('qb-color').value = '#2563eb';
  renderQuickManageList();
  loadQuickButtons();
}
async function deleteQuickButton(id) {
  if (!confirm('حذف هذا الزر؟')) return;
  await fetch('api/quick_buttons.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ action: 'delete', id, branch_id: posBranchId }),
  });
  renderQuickManageList();
  loadQuickButtons();
}

document.addEventListener('DOMContentLoaded', () => {
  restoreCart();
  OfflineStore.fetchCatalog('api/sync_catalog.php', posBranchId);
  loadFastProducts();
  loadQuickButtons();

  document.getElementById('barcode-search-input').addEventListener('keypress', (e) => {
    if (e.key === 'Enter') { e.preventDefault(); const b = e.target.value.trim(); if (b) { fetchProductByBarcode(b); e.target.value = ''; } }
  });
  document.getElementById('barcode-search-input').addEventListener('input', (e) => loadFastProducts(e.target.value.trim()));
  document.getElementById('cart-discount-type')?.addEventListener('change', renderCart);
  document.getElementById('cart-discount-value')?.addEventListener('input', renderCart);
  document.addEventListener('keydown', (e) => { if (e.key === 'F8') { e.preventDefault(); submitInvoice(); } });

  window.onOfflineSynced = () => loadFastProducts();
});
