const MENU_FILE = "Awana_Seafood_Menu_Ordering_System.csv";
const STORAGE_KEY = "awana-seafood-orders-v1";
const DRAFT_KEY = "awana-seafood-draft-v1";
const CUSTOM_TYPES = new Set(["Market / Custom", "Set / Custom"]);

const state = {
  menu: [],
  category: "All",
  cart: [],
  orders: [],
  editingId: null,
  activeItem: null,
  orderNo: "",
  noticeTimer: null
};

const $ = (selector) => document.querySelector(selector);
const money = (amount) => `RM ${Number(amount || 0).toFixed(2)}`;
const cleanNumber = (value) => {
  const parsed = Number(value);
  return Number.isFinite(parsed) && parsed >= 0 ? parsed : 0;
};

function parseCsv(text) {
  const rows = [];
  let row = [];
  let field = "";
  let quoted = false;
  for (let index = 0; index < text.length; index += 1) {
    const character = text[index];
    if (quoted) {
      if (character === '"' && text[index + 1] === '"') {
        field += '"';
        index += 1;
      } else if (character === '"') {
        quoted = false;
      } else {
        field += character;
      }
    } else if (character === '"') {
      quoted = true;
    } else if (character === ",") {
      row.push(field);
      field = "";
    } else if (character === "\n") {
      row.push(field.replace(/\r$/, ""));
      rows.push(row);
      row = [];
      field = "";
    } else {
      field += character;
    }
  }
  if (field.length || row.length) {
    row.push(field.replace(/\r$/, ""));
    rows.push(row);
  }
  return rows;
}

function parseMenu(csv) {
  const rows = parseCsv(csv.replace(/^\uFEFF/, ""));
  const headingIndex = rows.findIndex((row) => row[0] === "Item Code");
  if (headingIndex < 0) throw new Error("The menu CSV is missing its Item Code header.");
  const indexes = new Map(rows[headingIndex].map((heading, index) => [heading, index]));
  const required = ["Item Code", "Menu Category", "Item Name (POS)", "Unit Price (RM)", "Pricing Type", "Availability", "Description / Included Variants"];
  const missing = required.filter((heading) => !indexes.has(heading));
  if (missing.length) throw new Error(`The menu CSV is missing columns: ${missing.join(", ")}.`);
  const items = rows.slice(headingIndex + 1)
    .filter((row) => row.length >= required.length && row[indexes.get("Item Code")].trim())
    .map((row) => {
      const priceText = row[indexes.get("Unit Price (RM)")].replace(/RM\s*/i, "").replace(/,/g, "").trim();
      const price = Number(priceText);
      if (!Number.isFinite(price)) throw new Error(`Invalid menu price for ${row[indexes.get("Item Code")]}.`);
      return {
        code: row[indexes.get("Item Code")].trim(),
        category: row[indexes.get("Menu Category")].trim(),
        name: row[indexes.get("Item Name (POS)")].trim(),
        price,
        pricingType: row[indexes.get("Pricing Type")].trim(),
        available: row[indexes.get("Availability")].trim().toLowerCase() === "available",
        description: row[indexes.get("Description / Included Variants")].trim()
      };
    })
    .filter((item) => item.available);
  if (!items.length) throw new Error("No available menu items were found in the CSV.");
  return items;
}

function showNotice(message, isError = false, persistent = false) {
  const notice = $("#notice");
  notice.textContent = message;
  notice.classList.toggle("error", isError);
  notice.hidden = false;
  window.clearTimeout(state.noticeTimer);
  if (!persistent) {
    state.noticeTimer = window.setTimeout(() => { notice.hidden = true; }, 5000);
  }
}

function newOrderNumber() {
  const date = new Date();
  const day = `${date.getFullYear()}${String(date.getMonth() + 1).padStart(2, "0")}${String(date.getDate()).padStart(2, "0")}`;
  const storageKey = `awana-order-sequence-${day}`;
  const previous = Number(localStorage.getItem(storageKey) || 0);
  if (!Number.isSafeInteger(previous) || previous < 0) throw new Error("Could not read the order number sequence from this browser.");
  const next = previous + 1;
  localStorage.setItem(storageKey, String(next));
  return `ORD-${day}-${String(next).padStart(3, "0")}`;
}

function readOrders() {
  const stored = localStorage.getItem(STORAGE_KEY);
  if (!stored) return [];
  const orders = JSON.parse(stored);
  if (!Array.isArray(orders)) throw new Error("Saved order history has an unexpected format.");
  return orders;
}

function loadDraft() {
  const saved = localStorage.getItem(DRAFT_KEY);
  if (!saved) return null;
  const draft = JSON.parse(saved);
  if (!draft || !Array.isArray(draft.cart)) throw new Error("The saved draft has an unexpected format.");
  return draft;
}

function saveDraft() {
  try {
    const draft = {
      cart: state.cart,
      orderNo: state.orderNo,
      orderType: $("#order-type").value,
      customerName: $("#customer-name").value,
      customerPhone: $("#customer-phone").value,
      discount: $("#discount").value,
      fee: $("#fee").value,
      amountPaid: $("#amount-paid").value
    };
    localStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
  } catch (error) {
    showNotice(`Could not save this draft in the browser: ${error.message}`, true);
  }
}

function getTotals() {
  const subtotal = state.cart.reduce((sum, line) => sum + line.price * line.quantity, 0);
  const discountPercent = Math.min(cleanNumber($("#discount").value), 100);
  const discount = subtotal * discountPercent / 100;
  const fee = cleanNumber($("#fee").value);
  const total = Math.max(0, subtotal - discount + fee);
  const paid = cleanNumber($("#amount-paid").value);
  return { subtotal, discount, fee, total, paid, balance: Math.max(0, total - paid), change: Math.max(0, paid - total) };
}

function renderCategories() {
  const categories = ["All", ...new Set(state.menu.map((item) => item.category))];
  $("#categories").innerHTML = categories.map((category) => `
    <button class="category-chip ${category === state.category ? "active" : ""}" type="button" data-category="${escapeAttribute(category)}">${escapeHtml(category)}</button>
  `).join("");
}

function renderMenu() {
  const search = $("#menu-search").value.trim().toLowerCase();
  const sort = $("#sort-menu").value;
  const matching = state.menu.filter((item) => {
    const matchesCategory = state.category === "All" || item.category === state.category;
    const matchesSearch = !search || `${item.name} ${item.code} ${item.category} ${item.description}`.toLowerCase().includes(search);
    return matchesCategory && matchesSearch;
  });
  if (sort === "name") matching.sort((a, b) => a.name.localeCompare(b.name));
  if (sort === "price-low") matching.sort((a, b) => a.price - b.price || a.name.localeCompare(b.name));
  if (sort === "price-high") matching.sort((a, b) => b.price - a.price || a.name.localeCompare(b.name));
  $("#category-title").textContent = search ? "Search results" : state.category === "All" ? "All dishes" : state.category;
  $("#category-eyebrow").textContent = search ? "MENU SEARCH" : "OUR MENU";
  $("#menu-count").textContent = `${matching.length} ${matching.length === 1 ? "item" : "items"}`;
  $("#menu-grid").innerHTML = matching.length ? matching.map((item) => {
    const custom = CUSTOM_TYPES.has(item.pricingType);
    return `
      <article class="menu-card">
        <div>
          <span class="card-code">${escapeHtml(item.code)} · ${escapeHtml(item.category)}</span>
          <h3 class="card-name">${escapeHtml(item.name)}</h3>
          <span class="card-description">${escapeHtml(item.description)}</span>
          ${custom ? '<span class="custom-badge">CUSTOM PRICE</span>' : ""}
        </div>
        <div class="card-bottom">
          <span class="card-price">${custom ? "Enter price" : money(item.price)}</span>
          <button class="add-button" type="button" data-add="${escapeAttribute(item.code)}" aria-label="Add ${escapeAttribute(item.name)}">+</button>
        </div>
      </article>
    `;
  }).join("") : '<div class="empty-results">No menu items match. Try another search or category.</div>';
}

function renderCart() {
  const quantity = state.cart.reduce((sum, item) => sum + item.quantity, 0);
  $("#cart-count").textContent = String(quantity);
  $("#order-number").textContent = state.orderNo;
  $("#cart-list").innerHTML = state.cart.length ? state.cart.map((line) => `
    <div class="cart-item">
      <div class="cart-item-main">
        <div class="cart-item-name" title="${escapeAttribute(line.name)}">${escapeHtml(line.name)}</div>
        <div class="cart-item-info">${money(line.price)} each${line.notes ? ` · ${escapeHtml(line.notes)}` : ""}</div>
      </div>
      <span class="cart-item-price">${money(line.price * line.quantity)}</span>
      <div class="cart-item-actions">
        <div class="quantity-control">
          <button type="button" data-decrease="${escapeAttribute(line.id)}" aria-label="Decrease ${escapeAttribute(line.name)} quantity">−</button>
          <span>${line.quantity}</span>
          <button type="button" data-increase="${escapeAttribute(line.id)}" aria-label="Increase ${escapeAttribute(line.name)} quantity">+</button>
        </div>
        <div>
          <button class="cart-action" type="button" data-edit="${escapeAttribute(line.id)}">Edit</button>
          <button class="cart-action" type="button" data-remove="${escapeAttribute(line.id)}">Remove</button>
        </div>
      </div>
    </div>
  `).join("") : `
    <div class="empty-cart">
      <span class="empty-cart-icon" aria-hidden="true">＋</span>
      <strong>Your order is empty</strong>
      <span>Add dishes from the menu to get started.</span>
    </div>
  `;
  const totals = getTotals();
  $("#subtotal").textContent = money(totals.subtotal);
  $("#discount-amount").textContent = `− ${money(totals.discount)}`;
  $("#fee-amount").textContent = `+ ${money(totals.fee)}`;
  $("#grand-total").textContent = money(totals.total);
  const hasChange = totals.paid > totals.total;
  $("#balance-label").textContent = hasChange ? "Change due" : "Balance due";
  $("#balance").textContent = money(hasChange ? totals.change : totals.balance);
  $(".balance-row").classList.toggle("paid", totals.balance === 0 && totals.total > 0);
  $("#complete-order").disabled = state.cart.length === 0;
  $("#payment-hint").textContent = state.cart.length ? (totals.balance > 0 ? `${money(totals.balance)} remaining to be paid.` : "Ready to complete this order.") : "Add an item to begin.";
}

function renderHistory() {
  $("#history-count").textContent = String(state.orders.length);
  $("#history-list").innerHTML = state.orders.length ? [...state.orders].reverse().map((order) => `
    <article class="history-card">
      <div>
        <h3>${escapeHtml(order.orderNo)}</h3>
        <p>${escapeHtml(new Date(order.createdAt).toLocaleString())}</p>
      </div>
      <div>
        <p>${escapeHtml(order.orderType)} · ${escapeHtml(order.customerName || "Walk-in customer")}</p>
        <p>${order.items.reduce((sum, item) => sum + item.quantity, 0)} items</p>
      </div>
      <div>
        <strong class="history-total">${money(order.total)}</strong>
        <p>${escapeHtml(order.paymentStatus)}</p>
      </div>
      <div>
        <span class="history-status ${order.paymentStatus === "Unpaid" ? "unpaid" : ""}">${escapeHtml(order.paymentStatus)}</span>
        <button class="button button-quiet" type="button" data-receipt="${escapeAttribute(order.orderNo)}">Receipt</button>
      </div>
    </article>
  `).join("") : '<div class="history-empty"><strong>No orders yet</strong>Completed orders will be saved here on this device.</div>';
}

function openItemDialog(item, line = null) {
  state.activeItem = item;
  state.editingId = line ? line.id : null;
  $("#dialog-item-name").textContent = item.name;
  $("#dialog-description").textContent = item.description || `${item.category} · ${item.code}`;
  const custom = CUSTOM_TYPES.has(item.pricingType);
  $("#custom-price-field").hidden = !custom;
  $("#custom-price").required = custom;
  $("#custom-price").value = line ? String(line.price) : "";
  $("#dialog-price").textContent = custom ? "Price set by staff" : `Unit price · ${money(item.price)}`;
  $("#item-quantity").value = line ? String(line.quantity) : "1";
  $("#item-notes").value = line ? line.notes : "";
  $("#save-item").textContent = line ? "Save changes" : "Add to order";
  $("#item-dialog-error").textContent = "";
  $("#item-dialog").showModal();
  (custom ? $("#custom-price") : $("#item-quantity")).focus();
}

function saveItem(event) {
  event.preventDefault();
  const item = state.activeItem;
  if (!item) return;
  const custom = CUSTOM_TYPES.has(item.pricingType);
  const price = custom ? Number($("#custom-price").value) : item.price;
  const quantity = Number($("#item-quantity").value);
  if (custom && (!Number.isFinite(price) || price <= 0)) {
    $("#item-dialog-error").textContent = "Enter an agreed price greater than RM 0.00.";
    $("#custom-price").focus();
    return;
  }
  if (!Number.isInteger(quantity) || quantity < 1 || quantity > 99) {
    $("#item-dialog-error").textContent = "Quantity must be a whole number between 1 and 99.";
    $("#item-quantity").focus();
    return;
  }
  const line = {
    id: state.editingId || `${item.code}-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`,
    code: item.code,
    name: item.name,
    category: item.category,
    pricingType: item.pricingType,
    price,
    quantity,
    notes: $("#item-notes").value.trim()
  };
  if (state.editingId) {
    state.cart = state.cart.map((existing) => existing.id === state.editingId ? line : existing);
  } else {
    state.cart.push(line);
  }
  $("#item-dialog").close();
  renderCart();
  saveDraft();
}

function completeOrder() {
  if (!state.cart.length) return;
  const totals = getTotals();
  const order = {
    orderNo: state.orderNo,
    createdAt: new Date().toISOString(),
    orderType: $("#order-type").value,
    customerName: $("#customer-name").value.trim(),
    customerPhone: $("#customer-phone").value.trim(),
    items: state.cart.map((item) => ({ ...item })),
    subtotal: totals.subtotal,
    discountPercent: Math.min(cleanNumber($("#discount").value), 100),
    discount: totals.discount,
    fee: totals.fee,
    total: totals.total,
    paid: totals.paid,
    balance: totals.balance,
    change: totals.change,
    paymentStatus: totals.balance === 0 ? "Paid" : totals.paid > 0 ? "Partially paid" : "Unpaid"
  };
  try {
    const updatedOrders = [...state.orders, order];
    localStorage.setItem(STORAGE_KEY, JSON.stringify(updatedOrders));
    localStorage.removeItem(DRAFT_KEY);
    state.orders = updatedOrders;
  } catch (error) {
    showNotice(`Order was not completed because it could not be saved: ${error.message}`, true, true);
    return;
  }
  showReceipt(order);
  state.cart = [];
  $("#customer-name").value = "";
  $("#customer-phone").value = "";
  $("#discount").value = "0";
  $("#fee").value = "0";
  $("#amount-paid").value = "0";
  try {
    state.orderNo = newOrderNumber();
    saveDraft();
  } catch (error) {
    state.orderNo = "NEW ORDER";
    showNotice(`Order saved, but the next order number could not be generated: ${error.message}`, true, true);
  }
  renderCart();
  renderHistory();
}

function showReceipt(order) {
  const created = new Date(order.createdAt);
  $("#receipt-content").innerHTML = `
    <div class="receipt-paper">
      <div class="receipt-brand">
        <h2>AWANA SEAFOOD</h2>
        <p>Rasa Asli Thailand</p>
        <p>For reservations: 010-4475502</p>
      </div>
      <hr class="receipt-separator">
      <div class="receipt-meta"><span>Order</span><strong>${escapeHtml(order.orderNo)}</strong></div>
      <div class="receipt-meta"><span>Date</span><span>${escapeHtml(created.toLocaleString())}</span></div>
      <div class="receipt-meta"><span>Type</span><span>${escapeHtml(order.orderType)}</span></div>
      <div class="receipt-meta"><span>Customer</span><span>${escapeHtml(order.customerName || "Walk-in customer")}</span></div>
      ${order.customerPhone ? `<div class="receipt-meta"><span>Contact</span><span>${escapeHtml(order.customerPhone)}</span></div>` : ""}
      <hr class="receipt-separator">
      ${order.items.map((item) => `
        <div class="receipt-line">
          <span><strong>${escapeHtml(item.quantity)} × ${escapeHtml(item.name)}</strong>${item.notes ? `<small>${escapeHtml(item.notes)}</small>` : ""}</span>
          <span>${money(item.price * item.quantity)}</span>
        </div>
      `).join("")}
      <hr class="receipt-separator">
      <div class="receipt-total-row"><span>Subtotal</span><span>${money(order.subtotal)}</span></div>
      ${order.discount ? `<div class="receipt-total-row"><span>Discount (${order.discountPercent}%)</span><span>− ${money(order.discount)}</span></div>` : ""}
      ${order.fee ? `<div class="receipt-total-row"><span>Delivery / packaging</span><span>+ ${money(order.fee)}</span></div>` : ""}
      <div class="receipt-total-row grand"><span>Total</span><span>${money(order.total)}</span></div>
      <div class="receipt-total-row"><span>Amount paid</span><span>${money(order.paid)}</span></div>
      <div class="receipt-total-row"><span>${order.change ? "Change" : "Balance due"}</span><span>${money(order.change || order.balance)}</span></div>
      <div class="receipt-total-row"><span>Payment status</span><strong>${escapeHtml(order.paymentStatus)}</strong></div>
      <hr class="receipt-separator">
      <div class="receipt-brand"><p>Thank you. Selamat menjamu selera!</p></div>
    </div>
  `;
  $("#receipt-dialog").showModal();
  $("#history-count").textContent = String(state.orders.length);
}

function showView(view) {
  $("#ordering-view").hidden = view !== "ordering";
  $("#history-view").hidden = view !== "history";
}

function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, (character) => ({
    "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;"
  })[character]);
}

function escapeAttribute(value) {
  return escapeHtml(value).replace(/`/g, "&#96;");
}

function restoreDraft(draft) {
  state.cart = draft.cart.filter((line) => line && typeof line.name === "string" && Number.isFinite(Number(line.price)) && Number.isInteger(Number(line.quantity)));
  state.orderNo = typeof draft.orderNo === "string" ? draft.orderNo : newOrderNumber();
  $("#order-type").value = ["Dine-In", "Takeaway", "Delivery"].includes(draft.orderType) ? draft.orderType : "Dine-In";
  $("#customer-name").value = draft.customerName || "";
  $("#customer-phone").value = draft.customerPhone || "";
  $("#discount").value = draft.discount || "0";
  $("#fee").value = draft.fee || "0";
  $("#amount-paid").value = draft.amountPaid || "0";
}

function bindEvents() {
  $("#categories").addEventListener("click", (event) => {
    const button = event.target.closest("[data-category]");
    if (!button) return;
    state.category = button.dataset.category;
    renderCategories();
    renderMenu();
  });
  $("#menu-grid").addEventListener("click", (event) => {
    const button = event.target.closest("[data-add]");
    if (!button) return;
    const item = state.menu.find((entry) => entry.code === button.dataset.add);
    if (item) openItemDialog(item);
  });
  $("#cart-list").addEventListener("click", (event) => {
    const button = event.target.closest("button");
    if (!button) return;
    const id = button.dataset.increase || button.dataset.decrease || button.dataset.edit || button.dataset.remove;
    const line = state.cart.find((item) => item.id === id);
    if (!line) return;
    if (button.dataset.increase) line.quantity = Math.min(99, line.quantity + 1);
    if (button.dataset.decrease) {
      line.quantity -= 1;
      if (line.quantity < 1) state.cart = state.cart.filter((item) => item.id !== id);
    }
    if (button.dataset.remove) state.cart = state.cart.filter((item) => item.id !== id);
    if (button.dataset.edit) {
      const item = state.menu.find((entry) => entry.code === line.code);
      if (item) openItemDialog(item, line);
      return;
    }
    renderCart();
    saveDraft();
  });
  $("#item-form").addEventListener("submit", saveItem);
  $("#close-dialog").addEventListener("click", () => $("#item-dialog").close());
  $("#quantity-minus").addEventListener("click", () => {
    $("#item-quantity").value = String(Math.max(1, Number($("#item-quantity").value || 1) - 1));
  });
  $("#quantity-plus").addEventListener("click", () => {
    $("#item-quantity").value = String(Math.min(99, Number($("#item-quantity").value || 1) + 1));
  });
  $("#menu-search").addEventListener("input", renderMenu);
  $("#sort-menu").addEventListener("change", renderMenu);
  $("#history-button").addEventListener("click", () => {
    showView("history");
    renderHistory();
  });
  $("#new-order-button").addEventListener("click", () => showView("ordering"));
  $("#history-list").addEventListener("click", (event) => {
    const button = event.target.closest("[data-receipt]");
    if (!button) return;
    const order = state.orders.find((entry) => entry.orderNo === button.dataset.receipt);
    if (order) showReceipt(order);
  });
  $("#receipt-close").addEventListener("click", () => $("#receipt-dialog").close());
  $("#print-receipt").addEventListener("click", () => window.print());
  $("#complete-order").addEventListener("click", completeOrder);
  $("#clear-order").addEventListener("click", () => {
    if (!state.cart.length && !$("#customer-name").value && !$("#customer-phone").value) return;
    if (!window.confirm("Clear all items and customer details from this order?")) return;
    state.cart = [];
    $("#customer-name").value = "";
    $("#customer-phone").value = "";
    $("#discount").value = "0";
    $("#fee").value = "0";
    $("#amount-paid").value = "0";
    renderCart();
    saveDraft();
  });
  ["order-type", "customer-name", "customer-phone", "discount", "fee", "amount-paid"].forEach((id) => {
    $(`#${id}`).addEventListener("input", () => {
      renderCart();
      saveDraft();
    });
    $(`#${id}`).addEventListener("change", () => {
      renderCart();
      saveDraft();
    });
  });
  document.addEventListener("keydown", (event) => {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === "k") {
      event.preventDefault();
      $("#menu-search").focus();
    }
  });
}

async function initialize() {
  $("#header-date").textContent = new Date().toLocaleDateString(undefined, { weekday: "short", month: "short", day: "numeric" });
  try {
    const response = await fetch(MENU_FILE);
    if (!response.ok) throw new Error(`Menu CSV request failed (${response.status}).`);
    state.menu = parseMenu(await response.text());
    state.orders = readOrders();
    const draft = loadDraft();
    if (draft) restoreDraft(draft);
    else state.orderNo = newOrderNumber();
    bindEvents();
    renderCategories();
    renderMenu();
    renderCart();
    renderHistory();
  } catch (error) {
    showNotice(`Unable to start the ordering system: ${error.message} Check that the menu CSV is beside index.html and open this app through a local web server.`, true, true);
    $("#menu-grid").innerHTML = '<div class="empty-results">Menu could not be loaded.</div>';
    $("#complete-order").disabled = true;
  }
}

initialize();
