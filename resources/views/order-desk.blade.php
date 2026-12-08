<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#17251f">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Awana Seafood | Order Desk</title>
  <link rel="stylesheet" href="{{ asset('styles.css') }}">
  <script src="{{ asset('app.js') }}" defer></script>
</head>
<body>
  <div class="app-shell">
    <header class="topbar">
      <a class="brand" href="#" aria-label="Awana Seafood home">
        <span class="brand-mark" aria-hidden="true">A</span>
        <span>
          <strong>AWANA <span>SEAFOOD</span></strong>
          <small>Rasa Asli Thailand</small>
        </span>
      </a>
      <div class="topbar-right">
        <span class="open-indicator"><i></i> Order desk</span>
        <span class="header-date" id="header-date"></span>
      </div>
    </header>

    <main>
      <div class="notice" id="notice" role="status" aria-live="polite" hidden></div>

      <section id="ordering-view">
        <div class="page-heading">
          <div>
            <p class="eyebrow">COUNTER & TAKEAWAY</p>
            <h1>Take an order</h1>
            <p class="muted">Choose from the menu, customize, and send it through.</p>
          </div>
          <div>
            <a class="button button-quiet" href="{{ route('table.qr') }}">Table QR codes</a>
            <button class="button button-quiet" id="history-button" type="button">
              <span class="history-icon" aria-hidden="true">↺</span> Order history
              <span class="history-count" id="history-count">0</span>
            </button>
          </div>
        </div>

        <div class="workspace">
          <section class="catalog-panel" aria-label="Menu">
            <div class="catalog-tools">
              <label class="search-box">
                <span aria-hidden="true">⌕</span>
                <input id="menu-search" type="search" placeholder="Search dishes or item code" autocomplete="off">
                <kbd>Ctrl K</kbd>
              </label>
              <label class="sort-select">
                <span class="sr-only">Sort menu</span>
                <select id="sort-menu">
                  <option value="popular">Recommended</option>
                  <option value="name">Name A–Z</option>
                  <option value="price-low">Price: low to high</option>
                  <option value="price-high">Price: high to low</option>
                </select>
              </label>
            </div>

            <div class="category-strip" id="categories" aria-label="Menu categories"></div>
            <div class="menu-heading">
              <div>
                <p class="eyebrow" id="category-eyebrow">OUR MENU</p>
                <h2 id="category-title">All dishes</h2>
              </div>
              <span class="item-count" id="menu-count"></span>
            </div>
            <div class="menu-grid" id="menu-grid" aria-live="polite"></div>
          </section>

          <aside class="order-panel" aria-label="Current order">
            <div class="order-panel-heading">
              <div>
                <p class="eyebrow">CURRENT ORDER</p>
                <h2>Order <span id="order-number"></span></h2>
              </div>
              <button class="icon-button" id="clear-order" type="button" aria-label="Clear current order" title="Clear order">×</button>
            </div>

            <div class="order-meta">
              <label class="field-label">Order type
                <select id="order-type">
                  <option value="Dine-In">Dine-In</option>
                  <option value="Takeaway">Takeaway</option>
                  <option value="Delivery">Delivery</option>
                </select>
              </label>
              <label class="field-label">Table / customer
                <input id="customer-name" type="text" placeholder="e.g. Table 01">
              </label>
              <label class="field-label">Contact / phone
                <input id="customer-phone" type="tel" placeholder="Optional">
              </label>
            </div>

            <div class="cart-title">
              <h3>Items <span class="cart-count" id="cart-count">0</span></h3>
              <span class="muted">Tap an item to edit</span>
            </div>
            <div class="cart-list" id="cart-list">
              <div class="empty-cart">
                <span class="empty-cart-icon" aria-hidden="true">＋</span>
                <strong>Your order is empty</strong>
                <span>Add dishes from the menu to get started.</span>
              </div>
            </div>

            <div class="totals">
              <div class="total-row"><span>Subtotal</span><strong id="subtotal">RM 0.00</strong></div>
              <label class="adjustment-row">
                <span>Discount <small>%</small></span>
                <input id="discount" type="number" min="0" max="100" step="0.5" value="0" aria-label="Discount percentage">
                <strong id="discount-amount">− RM 0.00</strong>
              </label>
              <label class="adjustment-row">
                <span>Delivery / packaging</span>
                <input id="fee" type="number" min="0" step="0.5" value="0" aria-label="Delivery or packaging fee in ringgit">
                <strong id="fee-amount">+ RM 0.00</strong>
              </label>
              <div class="grand-total"><span>Total payable</span><strong id="grand-total">RM 0.00</strong></div>
              <label class="payment-row">
                <span>Amount paid</span>
                <span class="money-input"><b>RM</b><input id="amount-paid" type="number" min="0" step="0.01" value="0" aria-label="Amount paid"></span>
              </label>
              <div class="total-row balance-row"><span id="balance-label">Balance due</span><strong id="balance">RM 0.00</strong></div>
            </div>
            <button class="button button-primary checkout-button" id="complete-order" type="button" disabled>
              Complete order <span aria-hidden="true">→</span>
            </button>
            <p class="payment-hint" id="payment-hint">Add an item to begin.</p>
          </aside>
        </div>
      </section>

      <section id="history-view" hidden>
        <div class="page-heading">
          <div>
            <p class="eyebrow">ORDER DESK</p>
            <h1>Order history</h1>
            <p class="muted">Orders saved on this server.</p>
          </div>
          <button class="button button-quiet" id="new-order-button" type="button">← Back to menu</button>
        </div>
        <div class="history-panel" id="history-list"></div>
      </section>
    </main>

    <footer>
      <span>AWANA SEAFOOD</span>
      <span>For reservations & enquiries <a href="tel:0104475502">010-4475502</a></span>
    </footer>
  </div>

  <dialog id="item-dialog" class="item-dialog">
    <form id="item-form">
      <div class="dialog-top">
        <p class="eyebrow">CUSTOMIZE ITEM</p>
        <button class="icon-button" id="close-dialog" type="button" aria-label="Close">×</button>
      </div>
      <h2 id="dialog-item-name"></h2>
      <p class="dialog-description" id="dialog-description"></p>
      <div class="dialog-price" id="dialog-price"></div>
      <label class="field-label custom-price-field" id="custom-price-field" hidden>
        Agreed price <span class="required-mark">*</span>
        <span class="money-input"><b>RM</b><input id="custom-price" type="number" min="0.01" step="0.01" placeholder="Enter price" required></span>
        <small>Enter the price agreed with the customer.</small>
      </label>
      <label class="field-label">Quantity
        <div class="quantity-input">
          <button id="quantity-minus" type="button" aria-label="Decrease quantity">−</button>
          <input id="item-quantity" type="number" min="1" max="99" value="1" required>
          <button id="quantity-plus" type="button" aria-label="Increase quantity">+</button>
        </div>
      </label>
      <label class="field-label">Preparation / variant notes
        <textarea id="item-notes" rows="3" placeholder="e.g. Stim limau, extra pedas, iced"></textarea>
      </label>
      <p class="item-dialog-error" id="item-dialog-error" role="alert"></p>
      <button class="button button-primary dialog-submit" id="save-item" type="submit">Add to order</button>
    </form>
  </dialog>

  <dialog id="receipt-dialog" class="receipt-dialog">
    <div id="receipt-content"></div>
    <div class="receipt-actions">
      <button class="button button-quiet" id="receipt-close" type="button">Close</button>
      <button class="button button-primary" id="print-receipt" type="button">Print receipt</button>
    </div>
  </dialog>
</body>
</html>
