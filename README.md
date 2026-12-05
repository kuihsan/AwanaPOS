# Awana Seafood Ordering System

A lightweight browser-based ordering desk built from the supplied Awana menu CSV. It supports menu search and categories, item variants and custom market prices, dine-in/takeaway/delivery orders, discounts, fees, payment tracking, saved order history, and printable receipts.

## Run locally

Keep `index.html`, `styles.css`, `app.js`, and `Awana_Seafood_Menu_Ordering_System.csv` in the same folder. From that folder, start a local web server:

```powershell
python -m http.server 8000
```

Then open <http://localhost:8000>. The app uses browser local storage for the active draft, order sequence, and completed order history on that device.

## Notes

- Fixed-price dishes use the price in the menu CSV.
- Seafood and set items require an agreed custom price before they can be added.
- Preparation details such as seafood cooking style, noodle type, and hot/iced preference can be entered in item notes.
- Order history is stored only in the current browser; it is not synchronized between devices.
