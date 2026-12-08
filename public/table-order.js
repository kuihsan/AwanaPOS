const config = window.tableOrder;
const form = document.querySelector("#customer-order-form");
const menu = document.querySelector("#customer-menu");
const notice = document.querySelector("#customer-notice");
const submit = document.querySelector("#customer-submit");
const storageKey = `awana-table-pending-${config.table}`;
let pending = null;
let sending = false;

function showNotice(message, error = false) {
  notice.textContent = message;
  notice.classList.toggle("error", error);
  notice.hidden = false;
}

function updateTotal() {
  let total = 0;
  for (const card of menu.children) {
    total += Number(card.dataset.price) * Number(card.querySelector('input[type="number"]').value || 0);
  }
  document.querySelector("#customer-total").textContent = `Total: RM ${total.toFixed(2)}`;
}

function setLocked(locked) {
  for (const input of menu.querySelectorAll("input")) input.disabled = locked;
  submit.disabled = sending;
  submit.textContent = pending ? "Retry sending order" : "Send order";
}

for (const item of config.menu) {
  const card = document.createElement("article");
  card.className = "menu-card";
  card.dataset.price = item.price;
  card.dataset.search = `${item.name} ${item.code} ${item.category}`.toLowerCase();
  const heading = document.createElement("h2");
  heading.textContent = item.name;
  const details = document.createElement("span");
  details.textContent = `${item.category} · ${item.code} · RM ${item.price.toFixed(2)}`;
  const quantityLabel = document.createElement("label");
  quantityLabel.className = "field-label";
  quantityLabel.textContent = "Quantity";
  const quantity = document.createElement("input");
  quantity.type = "number";
  quantity.min = "0";
  quantity.max = "99";
  quantity.step = "1";
  quantity.value = "0";
  quantity.dataset.code = item.code;
  quantity.addEventListener("input", updateTotal);
  quantityLabel.append(quantity);
  const notesLabel = document.createElement("label");
  notesLabel.className = "field-label";
  notesLabel.textContent = "Preparation notes (optional)";
  const notes = document.createElement("input");
  notes.type = "text";
  notes.maxLength = 1000;
  notesLabel.append(notes);
  card.append(heading, details, quantityLabel, notesLabel);
  menu.append(card);
}

document.querySelector("#customer-search").addEventListener("input", (event) => {
  const search = event.target.value.trim().toLowerCase();
  for (const card of menu.children) card.hidden = !card.dataset.search.includes(search);
});

try {
  const saved = sessionStorage.getItem(storageKey);
  if (saved) {
    pending = JSON.parse(saved);
    if (!pending || !Array.isArray(pending.items) || typeof pending.requestId !== "string") throw new Error("Invalid saved order.");
    showNotice("An order may already have been sent. Retry to confirm its status before placing another order.", true);
  }
} catch (error) {
  showNotice(`Unable to restore the pending order: ${error.message}. Please ask staff before ordering.`, true);
  sending = true;
}
setLocked(Boolean(pending) || sending);

form.addEventListener("submit", async (event) => {
  event.preventDefault();
  if (sending) return;
  if (!pending) {
    const items = [];
    for (const card of menu.children) {
      const quantity = card.querySelector('input[type="number"]');
      const value = Number(quantity.value);
      if (!Number.isInteger(value) || value < 0 || value > 99) {
        showNotice("Quantities must be whole numbers between 0 and 99.", true);
        return;
      }
      if (value) items.push({ code: quantity.dataset.code, quantity: value, notes: card.querySelector('input[type="text"]').value.trim() });
    }
    if (!items.length) {
      showNotice("Choose at least one dish.", true);
      return;
    }
    pending = { requestId: config.requestId, items };
    try {
      sessionStorage.setItem(storageKey, JSON.stringify(pending));
    } catch (error) {
      pending = null;
      showNotice(`Unable to save the order for safe retry: ${error.message}`, true);
      return;
    }
  }
  sending = true;
  setLocked(true);
  try {
    const response = await fetch(config.orderUrl, {
      method: "POST",
      headers: { "Content-Type": "application/json", "Accept": "application/json", "X-CSRF-TOKEN": document.querySelector('meta[name="csrf-token"]').content },
      body: JSON.stringify(pending)
    });
    const result = await response.json();
    if (!response.ok) {
      if (response.status === 422) {
        sessionStorage.removeItem(storageKey);
        pending = null;
      }
      throw new Error(result.errors ? Object.values(result.errors).flat().join(" ") : (result.message || `Server error (${response.status}).`));
    }
    sessionStorage.removeItem(storageKey);
    pending = null;
    config.requestId = result.nextRequestId;
    form.reset();
    updateTotal();
    showNotice(`Order ${result.orderNo} sent to staff. Total: RM ${Number(result.total).toFixed(2)}. Please pay staff.`);
  } catch (error) {
    showNotice(`Could not confirm your order: ${error.message} ${pending ? "Retry or ask staff before ordering again." : "Please correct your order and try again."}`, true);
  } finally {
    sending = false;
    setLocked(Boolean(pending));
  }
});
