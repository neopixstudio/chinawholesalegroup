# Seller and Affiliate Panels Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give sellers a full self-service panel (products, order lines, earnings, withdrawals) and add an affiliate programme (referral links, commissions, payouts) with the admin screens to run both.

**Architecture:** Two new session guards, `seller` (exists) and `affiliate` (new), with Inertia/Vue panels under `/seller` and `/affiliate`. Money is kept as rows: one `seller_earnings` row per seller order line and one `affiliate_commissions` row per referred order. A `Commissions` service creates those rows, and `OrderObserver` / `OrderItemObserver` keep them in step with the order. Admin screens are mostly generic `App\Admin\Resource` classes.

**Tech Stack:** Laravel 13, Inertia v3 + Vue 3, Tailwind, Pest 5, SQLite in-memory for tests.

**Spec:** `docs/superpowers/specs/2026-12-21-seller-affiliate-panels-design.md`

## Global Constraints

- Defaults:
  - `marketplace_seller_commission` = 10 (%)
  - `marketplace_affiliate_commission` = 5 (%)
  - `marketplace_hold_days` = 7
  - `marketplace_min_payout` = 500 (৳)
  - `marketplace_cookie_days` = 30
- Money columns are `decimal(12,2)`, and every computed amount is `round(x, 2)`.
- Seller line rule: the product's `seller_id`. If that's empty and the product has exactly one seller in the pivot, that seller. Otherwise null.
- Affiliate base = `subtotal − offer_discount − coupon_discount − points_discount`, floored at 0.
- A seller never sees a customer's phone, email or address.
- Existing behaviour and the 414 existing tests must keep passing.
- Every new admin path needs an `AdminAreas::AREAS` entry and a sidebar entry (marketplace permission: `marketplace`; affiliates: `marketplace`).
- Commit after each task. Messages end with `Co-Authored-By: Claude Opus 5.5 <noreply@anthropic.com>`.

## Review Focus

1. **Order edited after placing**, e.g. a line's quantity or subtotal changes. The earning should follow the line while still pending. Test in Task 2: `earning follows a line update while pending`.
2. **Two withdrawal requests at once for the full balance.** Only one should succeed. Test in Task 3: `second request beyond balance is refused` (a sequential proxy; the lock is in the code).
3. **`?ref=` with an unknown, pending or suspended code.** It should be ignored: no cookie, no click. Test in Task 4.
4. **An admin-made product with several pivot sellers.** No seller should be credited. Test in Task 2.
5. **A seller opening another seller's product or order line by ID.** That should return 404. Tests in Tasks 6 and 7.

---

### Task 1: Schema, models and marketplace settings

**Files:**
- Create: `database/migrations/2026_12_21_100000_create_marketplace_panels_tables.php`
- Create: `app/Models/Affiliate.php`, `app/Models/AffiliateClick.php`, `app/Models/AffiliateCommission.php`, `app/Models/AffiliatePayout.php`, `app/Models/SellerEarning.php`
- Create: `app/Support/MarketplaceSettings.php`
- Modify: `app/Models/Seller.php`, `app/Models/Product.php`, `app/Models/OrderItem.php`, `app/Models/Order.php`, `app/Models/Account.php`, `config/auth.php`
- Test: `tests/Feature/Marketplace/SchemaTest.php`

**Interfaces — produces:**
- `MarketplaceSettings::DEFAULTS` (the five keys above), `MarketplaceSettings::get(string $key): string`, `::sellerRate(): float`, `::affiliateRate(): float`, `::holdDays(): int`, `::minPayout(): float`, `::cookieDays(): int`. Reads through `Setting::get` and falls back to `DEFAULTS`.
- `Account::AFFILIATE_COMMISSIONS = '5300'`. The migration inserts account 5300 "Affiliate Commissions" (expense, `is_system` true).
- Guard `affiliate` → provider `affiliates` → `App\Models\Affiliate`. Add `passwords.affiliates` only if the `sellers` provider has a broker; mirror whatever sellers have.
- Columns exactly as in the spec's Data section. Indexes: `seller_earnings (seller_id, status)`, `affiliate_commissions (affiliate_id, status)`, `affiliate_clicks (affiliate_id, created_at)`. `order_item_id` and `order_id` (commissions) are unique and `cascadeOnDelete`.
- Model relations:
  - `Seller::earnings()`, `Seller::withdrawals()`, `Seller::ownProducts()` (hasMany `Product` on `seller_id`), `Seller::rate(): float` (its own rate ?? the default), `Seller::isVerified(): bool`
  - `Affiliate::commissions()`, `Affiliate::payouts()`, `Affiliate::clicks()`, `Affiliate::orders()`, `Affiliate::rate(): float`, `Affiliate::isApproved(): bool`, `Affiliate::generateCode(string $name): string` (a slug of the name, uppercased, letters and digits only, up to 8 characters, plus 4 random digits, unique)
  - `Order::affiliate()`, `Order::affiliateCommission()` (hasOne), `Order::sellerEarnings()` (hasMany)
  - `OrderItem::seller()`, `OrderItem::earning()` (hasOne)
- Constants:
  - `SellerEarning::STATUSES` and `AffiliateCommission::STATUSES` = `['pending'=>'Pending','available'=>'Available','cancelled'=>'Cancelled']`
  - `AffiliatePayout::STATUSES` = the same as `WithdrawalResource::STATUSES`
  - `OrderItem::FULFILMENT` = `['new'=>'New','accepted'=>'Accepted','packed'=>'Packed','dispatched'=>'Dispatched']`
  - `Affiliate::STATUSES` = `['pending'=>'Pending','approved'=>'Approved','rejected'=>'Rejected','suspended'=>'Suspended']`
- A shared trait, `App\Models\Concerns\EarnsMoney`, on `SellerEarning` and `AffiliateCommission`:
  - `scopeAvailable($q)`: `status='available'` OR (`status='pending'` AND `available_at <= now()`)
  - `scopeUpcoming($q)`: `status='pending'` AND (`available_at` null OR `> now()`)
  - `amountColumn(): string` returns `net` for earnings and `amount` for commissions

- [ ] **Step 1: Write the failing tests.** Add `tests/Feature/Marketplace/SchemaTest.php`:
  - `marketplace defaults apply until changed`: `sellerRate()` is `10.0`, `affiliateRate()` is `5.0`, `holdDays()` is `7`, `minPayout()` is `500.0`. After `Setting::set('marketplace_seller_commission', 12)`, `sellerRate()` is `12.0`.
  - `affiliate codes are unique and uppercase`: two `generateCode('Rahim Store')` calls with a saved affiliate in between differ, and both match `/^[A-Z0-9]+$/`.
  - `available scope counts due pending rows`: a pending earning with `available_at` yesterday is in `available()`, and one with `available_at` tomorrow is in `upcoming()`.
  - `affiliate commissions account exists`: `Account::idFor('5300')` is an int.
- [ ] **Step 2: Run the tests and confirm they fail.** Run `php artisan test --compact tests/Feature/Marketplace/SchemaTest.php`. Expected: FAIL (missing classes).
- [ ] **Step 3: Implement the migration, models, trait, settings class and guard** as specified above. `down()` drops everything it added.
- [ ] **Step 4: Run the tests and confirm they pass.** Run the same command, then `php artisan test --compact`. Expected: all pass.
- [ ] **Step 5: Commit** with `feat: marketplace panels schema and models`.

### Task 2: Commission engine

**Files:**
- Create: `app/Marketplace/Commissions.php`
- Modify: `app/Observers/OrderObserver.php`, `app/Observers/OrderItemObserver.php`, `app/Models/OrderItem.php` (a `creating` hook)
- Test: `tests/Feature/Marketplace/CommissionsTest.php`

**Interfaces:**
- Consumes: Task 1 models and `MarketplaceSettings`.
- Produces:
  - `OrderItem::sellerFor(?Product $product): ?int`: the line rule. The `creating` hook fills `seller_id` when it's null.
  - `Commissions::recordItem(OrderItem $item): void`: creates or updates the earning for a line that has a `seller_id`, unless the earning is already `available` or `cancelled` (then nothing changes).
  - `Commissions::recordAffiliate(Order $order): void`: creates or updates the commission when `affiliate_id` is set, the affiliate is approved and the order isn't self-referred. Self-referral means the order's `customer_email` (case-insensitive) or digits-only `customer_phone` equals the affiliate's.
  - `Commissions::sync(Order $order): void`: applies the lifecycle from the spec to every row of the order.
  - `Commissions::sellerBalance(Seller $s): array` and `Commissions::affiliateBalance(Affiliate $a): array`. Both return `['available'=>float,'upcoming'=>float,'paid'=>float,'requested'=>float,'lifetime'=>float]`:
    - `requested` = withdrawals that are pending or processing
    - `paid` = completed withdrawals
    - `available` = the available scope's sum − requested − paid, floored at 0
- Wiring:
  - `OrderItemObserver::created` and `updated` call `recordItem`.
  - `OrderObserver::created` calls `recordAffiliate`.
  - `OrderObserver::updated` calls `recordAffiliate` and `sync` when `status`, `return_status`, `affiliate_id` or `subtotal` changed.
  - All of it stays inside the existing transaction.

The lifecycle, the algorithm `sync` must follow:

```
cancel   = order.isVoid() || return_status in ['approved','refunded']
if cancel:            rows.status = 'cancelled'
elif status == 'delivered':
    rows where status != 'available' and available_at null → status 'pending', available_at = now()+holdDays
    rows where status == 'cancelled' → status 'pending', available_at = now()+holdDays
else:                 rows where status != 'available' → status 'pending', available_at = null
```

- [ ] **Step 1: Write the failing tests.** Build products and orders with `Order::create` the way `tests/Feature/Admin/OrderManagementTest.php` does. Add a small `makeOrder(array $items, array $attrs = [])` helper in the test file.
  - `owner seller is credited at default rate`: a 1000 line gives `gross 1000`, `rate 10`, `commission 100`, `net 900`, status `pending`, `available_at` null.
  - `seller custom rate is frozen`: seller rate 15 gives `net 850`. Changing the seller to 20 afterwards leaves the row at 850.
  - `single pivot seller is credited, several are not` (Review Focus 4).
  - `delivery starts the hold`: status → delivered sets `available_at` ≈ now + 7 days. With `travel(8)->days()` the row is in `SellerEarning::available()`.
  - `cancel, rto and approved return cancel the row`, then `reinstating an order re-pends it`.
  - `earning follows a line update while pending` (Review Focus 1): changing subtotal to 500 makes net 450.
  - `affiliate earns on referred order`: subtotal 2000, coupon_discount 200, offer_discount 0, points 0, so base 1800 and amount 90.
  - `pending or self-referred affiliate earns nothing`: one case with the affiliate status `pending`, one with the same phone.
  - `seller balance subtracts requested and paid withdrawals`: available 900 with a pending withdrawal of 300 gives `available 600`, `requested 300`.
- [ ] **Step 2: Run the tests and confirm they fail.** Run `php artisan test --compact tests/Feature/Marketplace/CommissionsTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement `Commissions`, the `creating` hook and the observer wiring.**
- [ ] **Step 4: Run the tests and confirm they pass.** Run that file, then the full suite. Expected: all pass. Existing order tests must still pass, because they have no sellers or affiliates.
- [ ] **Step 5: Commit** with `feat: seller earnings and affiliate commissions follow orders`.

### Task 3: Payout requests and admin payout handling

**Files:**
- Create: `app/Marketplace/Payouts.php`, `app/Observers/AffiliatePayoutObserver.php`
- Modify: `app/Accounting/Postings.php` (add `affiliatePayout`), `app/Providers/AppServiceProvider.php` (register the observer), `app/Admin/Resources/WithdrawalResource.php`
- Create: `app/Admin/Resources/AffiliatePayoutResource.php`
- Modify: `app/Admin/ResourceRegistry.php`
- Test: `tests/Feature/Marketplace/PayoutsTest.php`

**Interfaces:**
- `Payouts::requestSeller(Seller $s, float $amount): SellerWithdrawal`
- `Payouts::requestAffiliate(Affiliate $a, float $amount): AffiliatePayout`
- Both run in `DB::transaction`, lock the payee row with `lockForUpdate`, and recompute the balance with `Commissions::*Balance`.
- Both throw `ValidationException` with key `amount` when the amount is below `minPayout()` ("The minimum withdrawal is ৳{min}.") or above the available balance ("You can withdraw up to ৳{available}.").
- The new row gets `payment_channel` = the payee's `payout_method`, `bank_info` = `payout_details`, and `status` = `pending`.
- `Postings::affiliatePayout(AffiliatePayout $p, float $amount)`: Dr 5300, Cr `accountForChannel`. Same shape as `vendorPayout`, with entry type `affiliate_payout`.
- `AffiliatePayoutObserver` mirrors `SellerWithdrawalObserver`.
- Both resources:
  - `actions()` = `['processing'=>['Mark processing', …], 'reject'=>['Reject', 'Reject this request? The amount goes back to the balance.']]`
  - `actionsFor` offers only the ones valid from the current status: from pending, both; from processing, reject only.
  - `rules()` makes `transaction_id` `required_if:status,completed`. Completing still goes through the edit form.
- `AffiliatePayoutResource`: `$uri = 'affiliates/payouts'`.

- [ ] **Step 1: Write the failing tests.**
  - `seller can request up to available balance`
  - `request below minimum is refused`
  - `second request beyond balance is refused` (Review Focus 2): with an available balance of 900, a request for 900 succeeds, then a request for 500 throws.
  - `rejected request frees the balance`
  - `completing an affiliate payout posts to 5300`: assert a journal line with account 5300 and debit equal to the amount.
  - `admin can mark a withdrawal processing`, through the resource action route `POST /admin/marketplace/withdrawals/{id}/actions/processing` as a full admin.
- [ ] **Step 2: Run the tests and confirm they fail.** Run `php artisan test --compact tests/Feature/Marketplace/PayoutsTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement `Payouts`, the posting, the observer and the resources.**
- [ ] **Step 4: Run the tests and confirm they pass.** Run that file, then the full suite. Expected: all pass.
- [ ] **Step 5: Commit** with `feat: withdrawal and payout requests with admin handling`.

### Task 4: Referral tracking and checkout attribution

**Files:**
- Create: `app/Http/Middleware/TrackAffiliateReferral.php`
- Modify: `bootstrap/app.php` (append it to the `web` group, and add `aff_ref` to the `encryptCookies` except list only if it's read from JS; it isn't, so leave it encrypted), `app/Http/Controllers/Frontend/CheckoutController.php`, `app/Services/ManualOrder.php` (no attribution: manual orders never carry an affiliate, so make no change there beyond confirming it)
- Test: `tests/Feature/Marketplace/ReferralTest.php`

**Interfaces:**
- The middleware, on a GET request whose `ref` query parameter (trimmed, uppercased) matches an approved affiliate's `code`:
  - queues the cookie `aff_ref` = the affiliate id, lifetime `cookieDays() * 1440` minutes
  - creates an `AffiliateClick` with `landing_url` (path + query, max 500), `referer` (max 500) and `ip_hash = hash('sha256', ip.'|'.config('app.key'))`, unless a click with the same affiliate and ip_hash exists in the last hour
- `Affiliate::fromCookie(Request $r): ?Affiliate`: an approved affiliate from the `aff_ref` cookie, or null.
- `CheckoutController::placeOrders` adds `'affiliate_id' => Affiliate::fromCookie(request())?->id` to `Order::create`.

- [ ] **Step 1: Write the failing tests.**
  - `ref link sets cookie and logs one click per hour`: two GETs to `/?ref=CODE` give 1 click and `assertCookie('aff_ref')`.
  - `unknown or unapproved code is ignored` (Review Focus 3): unknown, pending and suspended codes each give no cookie and 0 clicks.
  - `checkout attributes the order to the referring affiliate`: reuse the approach of `tests/Feature/GuestCheckoutTest.php` to place an order with `withCookie('aff_ref', $affiliate->id)`, then assert `affiliate_id` and an `affiliate_commissions` row.
- [ ] **Step 2: Run the tests and confirm they fail.** Run `php artisan test --compact tests/Feature/Marketplace/ReferralTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement the middleware, `fromCookie` and the checkout line.**
- [ ] **Step 4: Run the tests and confirm they pass.** Run that file, then the full suite. Expected: all pass.
- [ ] **Step 5: Commit** with `feat: affiliate referral links and checkout attribution`.

### Task 5: Panel shells and auth (seller and affiliate)

**Files:**
- Create: `app/Http/Middleware/EnsurePanelAccount.php` (alias `panel.active`, parameter `seller|affiliate`)
- Create: `app/Http/Controllers/Seller/AuthController.php` (rewrite), `app/Http/Controllers/Seller/RegisterController.php`, `app/Http/Controllers/Affiliate/AuthController.php`, `app/Http/Controllers/Affiliate/RegisterController.php`
- Create: `resources/js/layouts/PanelLayout.vue` (sidebar + top bar driven by a `menu` prop and a `brand` label), `resources/js/layouts/SellerLayout.vue`, `resources/js/layouts/AffiliateLayout.vue` (each wraps `PanelLayout` with its menu)
- Create: `resources/js/pages/seller/auth/Login.vue`, `resources/js/pages/seller/auth/Register.vue`, `resources/js/pages/affiliate/auth/Login.vue`, `resources/js/pages/affiliate/auth/Register.vue`
- Modify: `resources/js/app.ts` (`seller/auth/` and `affiliate/auth/` use `AuthLayout`; `seller/` uses `SellerLayout`; `affiliate/` uses `AffiliateLayout`), `app/Http/Middleware/HandleInertiaRequests.php` (share `auth.seller` = id, name, store_name, verified, and `auth.affiliate` = id, name, code, status, both lazy), `routes/web.php` (move the seller block into `routes/panels.php` and `require` it), `bootstrap/app.php` (the alias, plus `redirectGuestsTo` so the `seller.*` and `affiliate.*` routes send guests to their own login)
- Delete: `resources/views/frontend/seller/login.blade.php`, `resources/views/frontend/seller/notifications.blade.php`
- Create: `routes/panels.php`
- Test: `tests/Feature/Marketplace/PanelAuthTest.php`

**Interfaces:**
- Routes, named `seller.*` and `affiliate.*`:
  - Guest: `GET|POST login`, `GET|POST register`.
  - Authenticated (`auth:seller|affiliate`, `auth.session`, `panel.active:…`): `POST logout`, `GET dashboard`.
  - `GET /seller` redirects to the dashboard, and `GET /seller/notifications` redirects to `/seller/inquiries`.
- The login throttle is `throttle:10,1`, as today.
- Seller registration:
  - fields: name, email (unique in sellers), phone, store_name, password (confirmed, `Password::defaults()`)
  - creates an unverified seller, signs them in, and redirects to the dashboard
- Affiliate registration:
  - fields: name, email (unique in affiliates), phone, website (nullable url), promo_method (nullable, max 500), password (confirmed)
  - status `pending`, code from `generateCode`, signs them in
- `EnsurePanelAccount` logs out and redirects to login with an error when:
  - a seller has `is_active` false: "Your seller account is suspended."
  - an affiliate is `rejected` or `suspended`: "Your affiliate account is not active."
  - A `pending` affiliate may sign in and sees a banner.
- `PanelLayout` shows a yellow banner when the account isn't verified or approved: "Your account is awaiting approval. You can set things up now; nothing goes live until an admin approves it."
- Seller menu:
  - Dashboard `/seller/dashboard`
  - Products `/seller/products`
  - Orders `/seller/orders`
  - Earnings `/seller/earnings`
  - Withdrawals `/seller/withdrawals`
  - Inquiries `/seller/inquiries`
  - Store profile `/seller/profile`
- Affiliate menu:
  - Dashboard `/affiliate/dashboard`
  - Links `/affiliate/links`
  - Commissions `/affiliate/commissions`
  - Payouts `/affiliate/payouts`
  - Profile `/affiliate/profile`
- Each dashboard page is a placeholder that renders the name for now. Tasks 6–8 fill them in.

- [ ] **Step 1: Write the failing tests.**
  - `seller can register and lands on dashboard unverified`
  - `seller login works and the old notifications url redirects`
  - `suspended seller is signed out`
  - `affiliate can register as pending and gets a code`
  - `rejected affiliate cannot sign in`
  - `guest is sent to the right login`: `/seller/dashboard` goes to `/seller/login`, and `/affiliate/dashboard` to `/affiliate/login`.
  - Use `assertInertia(fn ($p) => $p->component('seller/Dashboard'))`. Check that `Inertia\Testing` is available; existing tests may use it.
- [ ] **Step 2: Run the tests and confirm they fail.** Run `php artisan test --compact tests/Feature/Marketplace/PanelAuthTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement the routes, controllers, middleware, layouts and auth pages.** The existing seller inquiry tests in `tests/Feature` (grep `seller.notifications`) are updated to the new routes in Task 8.
- [ ] **Step 4: Run the tests and confirm they pass.** Run that file and the full suite. Then run `npm run build`. Expected: the tests pass and the build succeeds.
- [ ] **Step 5: Commit** with `feat: seller and affiliate panel shells and sign-up`.

### Task 6: Seller products and admin review queue

**Files:**
- Create: `app/Http/Controllers/Seller/ProductController.php`, `resources/js/pages/seller/products/Index.vue`, `resources/js/pages/seller/products/Form.vue`
- Create: `app/Admin/Resources/SellerProductReviewResource.php` (`$uri = 'marketplace/product-reviews'`)
- Modify: `routes/panels.php`, `app/Admin/ResourceRegistry.php`
- Test: `tests/Feature/Marketplace/SellerProductsTest.php`

**Interfaces:**
- Routes:
  - `seller.products.index|create|store|edit|update|destroy`
  - `PATCH seller/products/{product}/stock` (`seller.products.stock`)
  - Every `{product}` is resolved through `$seller->ownProducts()->findOrFail($id)`, so a product that isn't theirs gives 404.
- Validation:
  - `title` required, max 255
  - `category_id` required, exists
  - `sub_category_id` nullable, exists
  - `base_price` required, numeric, > 0
  - `original_price` nullable, ≥ `base_price`
  - `stock` required, integer, ≥ 0
  - `weight` nullable, numeric
  - `short_description` max 1000
  - `description` nullable
  - `images` array, max 10, each `new MediaImage(10240)`
  - `removed_image_ids` array
  - at least one image on create
- Images are saved with `Media::storeUpload($file, 'products')->path`. The first image is the primary one if none is set.
- Create sets:
  - `seller_id`, plus a pivot row through `$product->sellers()->syncWithoutDetaching`
  - `review_status=pending`, `is_active=false`, `is_draft=false`, `is_retail=true`, `is_wholesale=true`
- `update` sets `review_status=pending` and `is_active=false`. `stock` changes only the stock. `destroy` soft-deletes.
- The index lists the seller's own products: title, image, price, stock, `review_status` badge, review note. Filter by status.
- `SellerProductReviewResource`:
  - query: `whereNotNull('review_status')`, with `seller:id,store_name`
  - columns: title, seller.store_name, base_price, review_status badge, updated_at
  - filter on `review_status`
  - no create or edit, `$canDelete=false`
  - actions: `approve` (refused with a 422 abort when the seller is unverified: "Verify the seller first.") and `reject`
  - Reject note: the generic action can't take input, so reject sets `review_note` = "Rejected by admin — contact the marketplace team." Admins can still add a detailed note from the full product editor.
  - The product editor shows a `review_note` textarea when `review_status` isn't null. Add it to `admin/products` Form validation and the payload.
  - Approve sets `review_status=approved`, `review_note=null`, `is_active=true`.

- [ ] **Step 1: Write the failing tests.**
  - `seller creates a product that waits for review and is hidden`: `is_active` false, status pending, and the storefront `/product/{slug}` gives 404 (check how the storefront treats inactive products and assert that).
  - `seller cannot touch another seller's product` (Review Focus 5): edit, update and stock all give 404.
  - `editing re-submits; stock update keeps it live`
  - `admin approves only for verified sellers`
  - `admin approval publishes the product`
- [ ] **Step 2: Run the tests and confirm they fail.** Run `php artisan test --compact tests/Feature/Marketplace/SellerProductsTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement the controller, pages, resource and product-editor note.**
- [ ] **Step 4: Run the tests and confirm they pass.** Run that file, the full suite, and `npm run build`. Expected: all pass.
- [ ] **Step 5: Commit** with `feat: seller product listings with admin review`.

### Task 7: Seller orders, earnings, withdrawals, inquiries, profile, dashboard

**Files:**
- Create: `app/Http/Controllers/Seller/OrderController.php`, `EarningController.php`, `WithdrawalController.php`, `InquiryController.php` (replaces `NotificationController.php`; move its claim logic as is), `ProfileController.php`, `DashboardController.php`
- Create: `resources/js/pages/seller/Dashboard.vue`, `orders/Index.vue`, `earnings/Index.vue`, `withdrawals/Index.vue`, `inquiries/Index.vue`, `Profile.vue`
- Delete: `app/Http/Controllers/Seller/NotificationController.php`
- Modify: `routes/panels.php`; existing tests that hit `seller.notifications` or `seller.inquiry.claim`, updated to `seller.inquiries.index` / `seller.inquiries.claim`
- Test: `tests/Feature/Marketplace/SellerPanelTest.php`

**Interfaces:**
- **Orders:** `GET seller/orders` (filters: fulfilment status, search by order number) and `PATCH seller/orders/items/{item}`.
  - Both resolve through `OrderItem::where('seller_id', $seller->id)`.
  - The payload per line: order_number, order date, order status_label, customer_name, city, product title and image, options, quantity, unit_price, subtotal, fulfilment fields, and the earning's net and status. Nothing else from the order.
  - The update validates `fulfilment_status` in `OrderItem::FULFILMENT` keys, `fulfilment_tracking` max 120, and `fulfilment_note` max 500.
  - It refuses to move backwards (422, "Fulfilment can only move forward.") and refuses lines on void orders (422).
  - Setting `dispatched` stamps `dispatched_at`.
- **Earnings:** `GET seller/earnings` gives the balance from `Commissions::sellerBalance`, plus paginated earnings (order number, product, gross, rate, commission, net, status, available_at).
- **Withdrawals:**
  - `GET seller/withdrawals` lists them and shows the balance and minimum.
  - `POST seller/withdrawals` calls `Payouts::requestSeller`. It refuses with 422 when the seller is unverified or `payout_details` is empty ("Add your payout details in Store profile first.").
- **Inquiries:** `GET seller/inquiries` and `POST seller/inquiries/{inquiry}/claim`, with the same behaviour as today.
- **Profile:** `GET|PUT seller/profile` (name, phone, store_name, description, store_logo upload via `MediaImage`, `payout_method` in `Options::paymentChannels()` keys, `payout_details` max 1000) and `PUT seller/profile/password` (current_password, then password confirmed).
- **Dashboard:**
  - tiles: available, upcoming, lifetime net, open lines (status ≠ dispatched on non-void orders), products live / pending review
  - a 30-day net earnings chart
  - the latest 5 lines

- [ ] **Step 1: Write the failing tests.**
  - `seller sees only their own order lines and no customer contact`: assert that the JSON of the Inertia props lacks the phone and email strings.
  - `seller cannot update another seller's line` (Review Focus 5): 404.
  - `fulfilment moves forward only`
  - `withdrawal needs verified seller and payout details`
  - `withdrawal request appears for admin`
  - `inquiry claim still works at its new url`
  - `profile update saves payout details`
- [ ] **Step 2: Run the tests and confirm they fail.** Run `php artisan test --compact tests/Feature/Marketplace/SellerPanelTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement the controllers and pages.** Then update the old inquiry tests to the new routes.
- [ ] **Step 4: Run the tests and confirm they pass.** Run the full suite and `npm run build`. Expected: all pass.
- [ ] **Step 5: Commit** with `feat: seller orders, earnings, withdrawals and profile`.

### Task 8: Affiliate panel pages

**Files:**
- Create: `app/Http/Controllers/Affiliate/DashboardController.php`, `LinkController.php`, `CommissionController.php`, `PayoutController.php`, `ProfileController.php`
- Create: `resources/js/pages/affiliate/Dashboard.vue`, `Links.vue`, `Commissions.vue`, `Payouts.vue`, `Profile.vue`
- Modify: `routes/panels.php`
- Test: `tests/Feature/Marketplace/AffiliatePanelTest.php`

**Interfaces:**
- **Dashboard:**
  - tiles: clicks (30 days), referred orders (30 days), conversion = orders / clicks (0 when there are no clicks), available, upcoming, lifetime
  - a 30-day chart of clicks and orders
- **Links:**
  - `GET affiliate/links` shows the code and the home link `url('/').'?ref='.code`
  - `GET affiliate/links/products?search=` (JSON) returns up to 20 active products: title, image, price, and link `route('product.show', slug).'?ref='.code`
  - Copy-to-clipboard buttons in Vue
- **Commissions:** a paginated list: order number, date, base, rate, amount, status, available_at. The order number is masked to its last 4 characters, and there's no customer data.
- **Payouts:** the same as seller withdrawals, using `Payouts::requestAffiliate`. Requires `approved` status and `payout_details` (422 otherwise).
- **Profile:** `GET|PUT affiliate/profile` (name, phone, website, promo_method, payout_method, payout_details) and `PUT affiliate/profile/password`.

- [ ] **Step 1: Write the failing tests.**
  - `dashboard shows conversion`: 4 clicks and 1 order give 25.
  - `product link search returns ref links`: assert that the JSON contains `?ref=CODE`.
  - `commissions list hides customer data`
  - `pending affiliate cannot request payout`
  - `approved affiliate can request payout`
- [ ] **Step 2: Run the tests and confirm they fail.** Run `php artisan test --compact tests/Feature/Marketplace/AffiliatePanelTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement the controllers and pages.**
- [ ] **Step 4: Run the tests and confirm they pass.** Run the full suite and `npm run build`. Expected: all pass.
- [ ] **Step 5: Commit** with `feat: affiliate panel`.

### Task 9: Admin affiliates, settings, navigation and vendor report

**Files:**
- Create: `app/Admin/Resources/AffiliateResource.php` (`$uri = 'affiliates'`), `app/Admin/Resources/AffiliateCommissionResource.php` (`$uri = 'affiliates/commissions'`)
- Create: `app/Http/Controllers/Admin/MarketplaceSettingController.php`, `resources/js/pages/admin/marketplace/Settings.vue` (copy the shape of `admin/wholesale/Settings.vue`)
- Modify: `app/Admin/ResourceRegistry.php`, `app/Admin/AdminAreas.php`, `resources/js/components/admin/AdminSidebar.vue`, `routes/web.php` (`GET|POST admin/marketplace/settings`), `app/Http/Controllers/Admin/SellerController.php` + `resources/js/pages/admin/sellers/Index.vue` (`commission_rate` nullable 0–100, and an `is_active` toggle), `app/Reports/Types/VendorsReport.php`
- Test: `tests/Feature/Marketplace/AdminMarketplaceTest.php`

**Interfaces:**
- **`AffiliateResource`:**
  - columns: name, email, code (code), status (badge), commission_rate, the count of referred orders, created_at
  - fields: name, email, phone, status (select `Affiliate::STATUSES`), commission_rate (number, nullable), payout_method, payout_details
  - no create: affiliates sign up themselves
  - actions `approve` (sets `approved_at`), `reject` and `suspend`, offered by current status
  - filter on status
- **`AffiliateCommissionResource`:** read-only. Columns: affiliate.name, order.order_number, base, rate, amount, status, available_at. Filter on status.
- **Marketplace settings:** `MarketplaceSettings::DEFAULTS`.
  - Validation: both rates numeric 0–100, hold_days integer 0–90, min_payout numeric ≥ 0, cookie_days integer 1–365.
  - The response is JSON `{message: 'Marketplace settings saved.'}`, like the wholesale one.
- **`AdminAreas`:** `'marketplace' => ['marketplace']` already covers `marketplace/*`. Add `'affiliates' => ['marketplace']`.
- **Sidebar:**
  - Marketplace gets "Product reviews" `/admin/marketplace/product-reviews` and "Marketplace settings" `/admin/marketplace/settings`.
  - A new group "Affiliates" (icon `BadgePercent`, permission `marketplace`) with Affiliates `/admin/affiliates`, Commissions `/admin/affiliates/commissions` and Payouts `/admin/affiliates/payouts`.
- **`VendorsReport::sales()`:**
  - Read from `seller_earnings` joined to orders: units = SUM of the line quantity, revenue = SUM(gross), orders = COUNT(DISTINCT order_id), with `status != 'cancelled'` replacing the VOID filter.
  - Add a `commission` column and a "Platform commission" tile.
  - balance = lifetime net − paid − pending.
  - Seller earnings have rows only for orders placed after this change. Note that in the report's `$description`: "Counts orders placed since seller earnings were introduced."

- [ ] **Step 1: Write the failing tests.**
  - `admin approves an affiliate`
  - `staff without marketplace permission cannot open affiliates`: 403, following `StaffManagementTest`'s staff setup.
  - `marketplace settings save and apply`: after saving a seller rate of 12, a new earning uses 12.
  - `vendor report uses earnings net of commission`: a 1000 line gives balance 900 and commission 100.
  - Update any existing vendor-report assertion that relied on the pivot.
- [ ] **Step 2: Run the tests and confirm they fail.** Run `php artisan test --compact tests/Feature/Marketplace/AdminMarketplaceTest.php`. Expected: FAIL.
- [ ] **Step 3: Implement the resources, settings page, navigation and report change.**
- [ ] **Step 4: Run the full verification.** Run the full suite, `npm run build`, and `vendor/bin/pint --dirty`. Expected: all green, and pint makes no unexpected changes outside the touched files.
- [ ] **Step 5: Commit** with `feat: admin screens for affiliates, product reviews and marketplace settings`.
