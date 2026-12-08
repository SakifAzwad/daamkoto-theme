# Day 10: customer accounts and order tracking (8 Dec 2026)

Sakif asked for everything a modern shop should have, starting with sign-up and log-in. Agreed: email +
password now (phone OTP later, with order SMS). Mockup approved, built.

## What a customer gets

- **Header:** a person icon next to the bag (desktop and phone): Log in / sign up, or My account.
  Phone menu: "Track your order" and "Log in / Sign up" (or "My account"). Footer → Help: "Track your order".
- **Log in / sign up** (`/my-account/` logged out): log in on the left (email, password with show/hide,
  "Keep me logged in" on by default, Forgot password?), "New here?" on the right: full name, phone (BD check,
  Bengali digits and +88 accepted), email, password (8+ characters; WooCommerce's meter only blocks very weak
  ones). **Guest orders with the same email join the new account** (`wc_update_new_customer_past_orders`).
- **Guest checkout stays.** The checkout has a "Create an account" tick with a password field.
- **My account:** menu Overview · Orders · Address · Details · Log out (no Downloads; Log out without the
  "Are you sure?" page).
  - Overview: "Hi, Nusrat", the latest order card (status, the order number on the paper tag, **the stitched
    road** Order placed → On the way → Delivered, the pieces with sizes), delivery address, account.
  - Orders: one row per order (number, date, pieces, status chip, total).
  - One order: road, pieces with sizes, totals, address, her notes to the customer, **Order again** once
    delivered (keeps body and pant sizes).
  - Address: the checkout's fields only (Full name, Phone, District, Address), phone checked and saved
    01XXXXXXXXX. Details: one Full name, email, password change.
- **Track your order** (`/track-order/`, new page): order number + the phone it was ordered with, no login;
  shows the order card, never the address. Ten tries per 10 minutes per visitor. `?order=71` fills the
  number in: linked from the thank-you page ("Track this order any time") and the "On the way" email.

## What the client gets

- New order status **On the way** between Processing and Completed. Her flow: Processing (order in) →
  **On the way** (handed to the courier) → **Completed** (delivered).
  - Orders list: an "On the way" button on each new order, "Complete" on each order on the way, and
    "Change status to On the way" in the bulk actions. Its own colour.
  - The customer gets an **"Order on the way"** email (WooCommerce → Settings → Emails, can be switched
    off or reworded there), with a Track your order link.
  - WooCommerce's "Completed order" email now says it was **delivered** (its default said "on its way").
  - The date it left is kept (`_dk_shipped_at`) for the road.

## Files

- `page-my-account.php` (head per section) and `page-track-order.php`.
- `woocommerce/myaccount/`: `form-login.php`, `my-account.php`, `navigation.php`, `dashboard.php`,
  `orders.php`, `view-order.php`, `my-address.php` (versions match WooCommerce 11.3.1, so no "outdated
  template" notice). WooCommerce's own lost-password, edit-address and edit-account forms are styled, not
  overridden.
- `woocommerce/emails/customer-on-the-way.php` (+ `plain/`).
- `assets/account.css` (`.dk-ac-*`), loaded on My account and Track your order only.
- `functions.php` → ACCOUNTS + ORDER TRACKING: menu, sign-up fields, status, email class, `dk_order_road()`,
  `dk_order_card()`, `dk_track_url()`. Header icon `dk_account_icon()`.
- `style.css`: the old MY ACCOUNT rules deleted (45 lines; they made the page a two-column grid).
- `checkout.css`: the Create an account block. `site.css`: gap between account and bag icons.
- `scripts/day10-accounts.php`: account settings, no Downloads, the Track your order page.

## Checked

On the test WordPress (WooCommerce 11.3.1): sign-up with a bad phone (error) and a good one (account made,
name and phone saved, the earlier guest order joined it); dashboard, orders, one order, address and details
(saved; phone with dashes saved as 01XXXXXXXXX); status to On the way (email sent, road at step 2), to
Completed (delivered email, road done); Order again (cart line "Full set · Body 40 · Pant L"); log out, log in;
Track your order with a wrong phone (error) and the right one with +880 and dashes; checkout as a guest with
Create an account (account and order made); logged-in checkout filled in; the orders list buttons and bulk
action. Desktop 1280 px and phone 390 px. No JS errors, no PHP notices from the theme.

The test site uses the legacy order screens; the real site has HPOS on: both list screens get the bulk
action (`bulk_actions-edit-shop_order`, `bulk_actions-woocommerce_page_wc-orders`).
