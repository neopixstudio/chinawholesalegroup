# Seller panel and affiliate panel — design

Approved 2026-12-21 ("run with it").

## Intent

Let outside parties grow the business without admins doing every step:

- **Sellers** list their own products, see and fulfil the order lines for them, and get paid their earnings minus a platform commission.
- **Affiliates** bring buyers through referral links and earn a commission on the orders those buyers place.

Admins keep the final say: they approve sellers' products, affiliates' applications, and every payout.

## What exists today

- `Seller` is its own login (`seller` guard). `/seller` has only a Blade login page and an inquiry inbox where a seller can claim an inquiry.
- Products link to sellers in two ways: `products.seller_id` (one owner) and the `product_seller` pivot (several assigned sellers, used for inquiry routing and the vendor report).
- `SellerWithdrawal` exists, but only admins can create one (Marketplace → Withdrawals). When one is completed, `SellerWithdrawalObserver` posts `vendor_payout` (Dr 5200 Vendor payouts, Cr cash).
- The vendor report credits each assigned seller with 100% of the line subtotal. There's no commission, and a product with several sellers is counted once per seller.
- There's nothing for affiliates.
- Admin is Inertia/Vue (`resources/js/pages/admin`, `AdminLayout`) with generic list/form resources (`app/Admin/Resources`, `ResourceRegistry`). The storefront is Blade.

## Goals

1. Seller panel at `/seller`, built in Inertia/Vue:
   - dashboard
   - products: create and edit, sent to admin for review
   - orders: their own lines; mark them accepted, packed or dispatched, and add tracking
   - earnings
   - withdrawals: request one, see its status
   - inquiries: the existing claim feature, moved in
   - store profile and payout details
   - change password
2. Seller self-registration at `/seller/register`. The account starts unverified, and admin approves it with the existing Unverified vendors screen. An unverified seller can sign in and set up products, but nothing goes live until both the seller and the product are approved.
3. Affiliate panel at `/affiliate`, built in Inertia/Vue:
   - dashboard: clicks, referred orders, conversion rate, earnings
   - links: the affiliate's code, a link to any product, the home page link
   - commissions list
   - payouts: request one, see its status
   - profile and payout details
   - change password
4. Affiliate sign-up at `/affiliate/register`. The account starts `pending`, and admin approves or rejects it. Only approved affiliates earn.
5. Referral tracking: `?ref=CODE` on any storefront URL sets a 30-day cookie. The last referral clicked gets the credit. Each visit through a link is logged as a click.
6. Commissions for sellers and affiliates follow the order:
   - **Pending** when the order is placed.
   - **Available** once the order has been delivered and the hold period has passed.
   - **Cancelled** if the order is cancelled, returned to origin, or its return is approved or refunded.
   - **Back to pending** if the order is reinstated.
7. Admin screens:
   - Seller product review queue: approve or reject, with a note.
   - Seller withdrawals: the existing screen gets approve, reject and complete actions.
   - Affiliates: list, approve, reject, set a custom rate.
   - Affiliate commissions list.
   - Affiliate payouts, with the same actions as seller withdrawals.
   - Marketplace settings: default seller commission %, default affiliate commission %, hold days, minimum payout, cookie days.
   - The sidebar and `AdminAreas` get the new entries.
8. Accounting: completed affiliate payouts post to a new expense account, 5300 Affiliate commissions, the same way vendor payouts post to 5200.
9. The vendor report reads seller earnings from the new earnings ledger instead of the pivot, so it matches what sellers see.

## Non-goals

- Automatic payouts to bKash or banks. Admin still pays by hand and records the transaction ID.
- Seller-defined variants, wholesale tiers, specification tables, or 1688 sync. Sellers get a simple product form, and admins can enrich a product afterwards in the full admin form.
- Multi-level (tiered) affiliate schemes, or coupon-code attribution.
- Email or SMS notifications for these flows beyond flash messages. They can be added later.
- Sellers changing order status. That stays with admin, because orders mix several sellers' items and ship from China.

## Anti-goals

- A seller or affiliate seeing another party's customers, orders or money.
- A seller able to request more than they have available.
- Two simultaneous requests overdrawing a balance.
- Commission paid on orders that were cancelled or returned.
- An affiliate earning on their own purchases.
- Any change in behaviour for existing orders, reports or tests that don't involve sellers or affiliates.

## Approaches considered

1. **Inertia/Vue panels on their own guards, plus earnings tables written by observers (chosen).** This matches the admin's stack and reuses its UI components and generic resources. Storing each earning as a row (frozen rate and amount) keeps the money auditable, and stops a rate change from rewriting history.
2. **Extend the Blade storefront with seller and affiliate pages.** Lighter, but forms, tables and dashboards would have to be rebuilt by hand in Blade. The current seller inbox is the only precedent, and it's small.
3. **Compute balances on the fly from order items, as the vendor report does now.** No new tables, but rates can't be frozen per sale, statuses can't be tracked per line, and the double-count problem stays.

## Design

### Data

- **`sellers`:** add
  - `commission_rate` (decimal nullable; null means use the default)
  - `phone`
  - `payout_method`
  - `payout_details` (text)
  - `is_active` (bool, default true; admin can suspend)
- **`products`:** add
  - `review_status` (nullable string: null for admin-made products, otherwise `pending`, `approved` or `rejected`)
  - `review_note`
- **`order_items`:** add
  - `seller_id` (nullable FK, frozen at order time)
  - `fulfilment_status` (default `new`: `new`, `accepted`, `packed`, `dispatched`)
  - `fulfilment_tracking`
  - `fulfilment_note`
  - `dispatched_at`
- **`orders`:** add `affiliate_id` (nullable FK).
- **`seller_earnings`:**
  - `seller_id`, `order_id`, `order_item_id` (unique)
  - `gross`, `rate`, `commission`, `net`
  - `status` (`pending`, `available`, `cancelled`)
  - `available_at`
  - timestamps
- **`affiliates`:** an authenticatable model with its own guard:
  - `name`, `email`, `password`, `phone`
  - `code` (unique, uppercase), `website`, `promo_method`
  - `status` (`pending`, `approved`, `rejected`, `suspended`)
  - `commission_rate` (nullable)
  - `payout_method`, `payout_details`
  - `approved_at`, `remember_token`
  - timestamps
- **`affiliate_clicks`:** `affiliate_id`, `landing_url`, `referer`, `ip_hash`, `created_at`.
- **`affiliate_commissions`:**
  - `affiliate_id`, `order_id` (unique)
  - `base`, `rate`, `amount`
  - `status`, `available_at`
  - timestamps
- **`affiliate_payouts`:** the same shape as `seller_withdrawals`: `affiliate_id`, `amount`, `fee`, `payment_channel`, `bank_info`, `transaction_id`, `status`, `notes`.

### Rules

- **Which seller is credited for an order line:** the product's `seller_id`. If that's empty and the product has exactly one assigned seller in the pivot, that seller. Otherwise no seller is credited, because it's the store's own product. Frozen on `order_items.seller_id` when the line is created.
- **Seller earning:**
  - gross = the line subtotal
  - rate = the seller's own rate, or else the default (`marketplace_seller_commission`, default 10)
  - commission = round(gross × rate / 100, 2)
  - net = gross − commission
- **Affiliate commission:**
  - base = the order subtotal minus the offer, coupon and points discounts. Delivery and VAT are excluded.
  - rate = the affiliate's own rate, or else the default (`marketplace_affiliate_commission`, default 5)
  - amount = round(base × rate / 100, 2)
  - Created only if the affiliate is approved, and the order's customer email or phone doesn't match the affiliate's.
- **Lifecycle** (in `OrderObserver` / a `Commissions` service):
  - On status → `delivered`, `available_at` = now + `marketplace_hold_days` (default 7).
  - Status → void, or `return_status` → `approved` or `refunded`: `cancelled`.
  - Leaving void, or return → `rejected` or `none`: back to `pending` with `available_at` null, recomputed on delivery.
  - Rows are deleted together with their order.
- **When money becomes available:** a row counts as available while its `status` is `pending`, `available_at` is set and has passed. Earnings move to available as they become due, without a scheduled job. Helper scopes do this.
- **Balance:**
  - available = sum(net) of available rows − sum(amount) of withdrawals that are `pending`, `processing` or `completed`
  - pending = sum(net) of pending rows not yet due
- **Withdrawal or payout request:**
  - amount ≥ `marketplace_min_payout` (default 500) and ≤ available
  - checked inside a transaction that locks the seller or affiliate row
  - created with status `pending`, copying the payout details
- **Admin actions** on withdrawals and payouts:
  - mark processing
  - complete (needs a transaction ID; posts the ledger entry through the observer)
  - reject (frees the amount)
- **Seller products:**
  - Created with `seller_id` = the seller plus a pivot row, `review_status=pending`, `is_active=false`, `is_draft=false`, `is_retail=true`, `is_wholesale=true` (so they show where the storefront lists products).
  - Any edit except stock re-submits the product: pending again and hidden.
  - A stock-only update keeps it live.
  - Admin approval sets `approved` and `is_active=true`. It's refused while the seller is unverified. Rejection sets the status and the note.
- **Seller order lines:** the seller sees order items where `order_items.seller_id` = them. They see only the customer's name, city, the order number, the date and the order status: no phone, address or email. Fulfilment moves only forward: new → accepted → packed → dispatched.
- **Referral cookie:** middleware on web GET requests. With `?ref=CODE` naming an approved affiliate, it sets an `aff_ref` cookie (30 days by default) and logs a click, throttled to one click per IP hash per affiliate per hour. Checkout reads the cookie and sets `orders.affiliate_id` on every order of that checkout.

### Pages (Inertia, under `resources/js/pages/seller` and `resources/js/pages/affiliate`)

- New layouts, `SellerLayout` and `AffiliateLayout`: the admin's sidebar and top-bar look with their own menus. The panel is chosen in `app.ts` by page prefix.
- **Auth pages** (login, register) are Inertia pages on `AuthLayout`. The old Blade seller login and notifications views are removed, and `/seller/notifications` redirects to `/seller/inquiries`.
- **Seller:**
  - Dashboard
  - Products/Index, Products/Form
  - Orders/Index
  - Earnings/Index
  - Withdrawals/Index
  - Inquiries/Index
  - Profile
- **Affiliate:**
  - Dashboard
  - Links
  - Commissions
  - Payouts
  - Profile
- **Admin:**
  - generic resources: Seller products review (`marketplace/product-reviews`), Affiliates (`affiliates`), Affiliate commissions (`affiliates/commissions`), Affiliate payouts (`affiliates/payouts`)
  - a Marketplace settings page (`marketplace/settings`)

## Calls left to the builder

- Exact UI layout and copy. Follow the admin's Tailwind style: teal accent, gray-900 sidebar.
- Pagination sizes, and the dashboard chart (last 30 days of earnings as a bar chart, reusing `components/admin/BarChart.vue` if it fits).
- Wayfinder route helpers are regenerated by the build. Pages may use plain URLs as the admin pages do.
