<?php

use App\Admin\ResourceRegistry;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ChatController as AdminChatController;
use App\Http\Controllers\Admin\ChatbotConversationController;
use App\Http\Controllers\Admin\ChatbotSettingController;
use App\Http\Controllers\Admin\CompanySettingController;
use App\Http\Controllers\Admin\ContactController as AdminContactController;
use App\Http\Controllers\Admin\CurrencyConverterController;
use App\Http\Controllers\Admin\CartReminderController;
use App\Http\Controllers\Admin\CustomerCartController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ExpenseReceiptController;
use App\Http\Controllers\Admin\FooterSettingController;
use App\Http\Controllers\Admin\ImageSettingController;
use App\Http\Controllers\Admin\InventoryController;
use App\Http\Controllers\Admin\InvoiceController;
use App\Http\Controllers\Admin\LocationTransferController;
use App\Http\Controllers\Admin\LoginSettingController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\NotificationController as AdminNotificationController;
use App\Http\Controllers\Admin\ManualOrderController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\PartnerController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImportController;
use App\Http\Controllers\Admin\ProductPriceController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ResourceController;
use App\Http\Controllers\Admin\SellerController as AdminSellerController;
use App\Http\Controllers\Admin\SeoManagerController;
use App\Http\Controllers\Admin\SeoSettingController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ShippingSettingController;
use App\Http\Controllers\Admin\SliderController;
use App\Http\Controllers\Admin\StaffController;
use App\Http\Controllers\Admin\RetailSettingController;
use App\Http\Controllers\Admin\StoreSettingController;
use App\Http\Controllers\Admin\SystemSettingController;
use App\Http\Controllers\Admin\TrackingSettingController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Admin\VideoCarouselController;
use App\Http\Controllers\Admin\WholesaleSettingController;
use App\Http\Controllers\AdminAuth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\Auth\SocialLoginController;
use App\Http\Controllers\Frontend\AccountController;
use App\Http\Controllers\Frontend\CartController;
use App\Http\Controllers\Frontend\CartReminderOptOutController;
use App\Http\Controllers\Frontend\ChatbotController;
use App\Http\Controllers\Frontend\CheckoutController;
use App\Http\Controllers\Frontend\ContactController;
use App\Http\Controllers\Frontend\CurrencyController;
use App\Http\Controllers\Frontend\HistoryController;
use App\Http\Controllers\Frontend\HomeController;
use App\Http\Controllers\Frontend\NotificationController;
use App\Http\Controllers\Frontend\PageController;
use App\Http\Controllers\Frontend\ProductController as FrontendProductController;
use App\Http\Controllers\Frontend\PushSubscriptionController;
use App\Http\Controllers\Frontend\ReviewController;
use App\Http\Controllers\Frontend\SeoController;
use App\Http\Controllers\Frontend\ShippingCalculatorController;
use App\Http\Controllers\Frontend\StoreController;
use App\Http\Controllers\Frontend\WholesaleController;
use App\Http\Controllers\Frontend\WishlistController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/sitemaps/{type}-{page}.xml', [SeoController::class, 'sitemapPart'])->whereIn('type', ['pages', 'categories', 'stores', 'products'])->whereNumber('page')->name('sitemap.part');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/feeds/google-merchant.xml', [SeoController::class, 'merchantFeed'])->name('feeds.merchant');
Route::get('/{indexNowKey}.txt', [SeoController::class, 'indexNowKey'])->where('indexNowKey', '[a-z0-9]{32}')->name('indexnow.key');
Route::get('/about', [PageController::class, 'builtIn'])->defaults('slug', 'about')->defaults('aliases', ['about-us'])->defaults('fallback', 'frontend.pages.about')->name('about');
Route::get('/about-us', [PageController::class, 'alias'])->defaults('to', '/about');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');
Route::get('/privacy-policy', [PageController::class, 'builtIn'])->defaults('slug', 'privacy-policy')->defaults('aliases', ['privacy'])->defaults('fallback', 'frontend.pages.privacy-policy')->name('privacy');
Route::get('/privacy', [PageController::class, 'alias'])->defaults('to', '/privacy-policy');
Route::get('/terms-conditions', [PageController::class, 'builtIn'])->defaults('slug', 'terms-conditions')->defaults('aliases', ['terms'])->defaults('fallback', 'frontend.pages.terms-conditions')->name('terms');
Route::get('/terms', [PageController::class, 'alias'])->defaults('to', '/terms-conditions');
Route::get('/shipping-policy', [PageController::class, 'builtIn'])->defaults('slug', 'shipping-policy')->defaults('aliases', ['shipping-return-policy'])->defaults('fallback', 'frontend.pages.shipping-policy')->name('shipping.policy');
Route::get('/refund-policy', [PageController::class, 'builtIn'])->defaults('slug', 'refund-policy')->defaults('aliases', ['shipping-return-policy'])->defaults('fallback', 'frontend.pages.refund-policy')->name('refund.policy');
Route::get('/return-policy', [PageController::class, 'alias'])->defaults('to', '/refund-policy');
Route::get('/shipping-return-policy', [PageController::class, 'builtIn'])->defaults('slug', 'shipping-return-policy')->defaults('aliases', ['shipping-policy', 'refund-policy'])->defaults('fallback', 'frontend.pages.shipping-policy')->name('shipping');
Route::get('/page/{page:slug}', [PageController::class, 'show'])->name('page.show');

Route::get('/shipping-calculator', [ShippingCalculatorController::class, 'index'])->name('shipping-calculator');
Route::post('/shipping-calculator/quote', [ShippingCalculatorController::class, 'quote'])->middleware('throttle:30,1')->name('shipping-calculator.quote');
Route::redirect('/cost-calculator', '/shipping-calculator', 301);

Route::get('/products', [FrontendProductController::class, 'index'])->name('products');
Route::get('/products/suggestions', [FrontendProductController::class, 'searchSuggestions'])->middleware('throttle:120,1')->name('products.suggestions');
Route::post('/products/image-search', [FrontendProductController::class, 'imageSearch'])->middleware('throttle:10,1')->name('products.image-search');
Route::post('/push/subscribe', [PushSubscriptionController::class, 'store'])->middleware('throttle:20,1')->name('push.subscribe');
Route::get('/firebase-messaging-sw.js', [PushSubscriptionController::class, 'worker'])->name('push.worker');
// Chat assistant (Admin → Settings → Chat assistant); 404 while it is switched off
Route::post('/chatbot/message', [ChatbotController::class, 'message'])->middleware([\App\Http\Middleware\EnsureChatbotEnabled::class, 'throttle:chatbot'])->name('chatbot.message');
Route::post('/currency', [CurrencyController::class, 'update'])->name('currency.update');
Route::get('/category/{category:slug}', [FrontendProductController::class, 'indexByCategory'])->name('category');

Route::get('/product/{product:slug}', [FrontendProductController::class, 'show'])->name('product.show');
Route::post('/product/{product:slug}/contact-seller', [FrontendProductController::class, 'contactSeller'])->middleware('throttle:5,1')->name('product.contact-seller');

Route::middleware('guest')->group(function () {
    Route::post('/login/send-otp', [OtpLoginController::class, 'send'])->name('login.send-otp');
    Route::post('/login/verify-otp', [OtpLoginController::class, 'verify'])->name('login.verify-otp');
    Route::get('/auth/{provider}', [SocialLoginController::class, 'redirect'])->whereIn('provider', ['google', 'facebook'])->name('auth.social');
    Route::get('/auth/{provider}/callback', [SocialLoginController::class, 'callback'])->whereIn('provider', ['google', 'facebook'])->name('auth.social.callback');
});
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::post('/cart', [CartController::class, 'add'])->name('cart.add');
Route::patch('/cart/{rowId}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/{rowId}', [CartController::class, 'remove'])->name('cart.remove');
// The mail app's own unsubscribe button posts here without a session; the signature is the proof.
Route::middleware(['signed:relative', 'throttle:30,1'])->group(function () {
    Route::get('/cart-reminders/unsubscribe/{user}', [CartReminderOptOutController::class, 'show'])->name('cart-reminders.unsubscribe');
    Route::post('/cart-reminders/unsubscribe/{user}', [CartReminderOptOutController::class, 'update']);
});
Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
Route::post('/wishlist/toggle', [WishlistController::class, 'toggle'])->name('wishlist.toggle');
Route::delete('/wishlist/{product:slug}', [WishlistController::class, 'remove'])->name('wishlist.remove');
Route::get('/history', [HistoryController::class, 'index'])->name('history');
Route::delete('/history', [HistoryController::class, 'clear'])->name('history.clear');
Route::get('/store/{seller:slug}', [StoreController::class, 'show'])->name('store.show');
Route::post('/store/{seller:slug}/message', [StoreController::class, 'message'])->middleware('throttle:5,1')->name('store.message');
Route::get('/wholesale/apply', [WholesaleController::class, 'create'])->name('wholesale.apply');
Route::post('/wholesale/apply', [WholesaleController::class, 'store'])->middleware('throttle:5,10')->name('wholesale.apply.store');

Route::middleware(['auth', 'throttle:10,1'])->post('/product/{product:slug}/reviews', [ReviewController::class, 'store'])->name('product.reviews.store');

Route::middleware('auth.session')->group(function () {
    Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout');
    Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout')->block(15, 15)->name('checkout.store');
    Route::post('/checkout/points', [CheckoutController::class, 'usePoints'])->name('checkout.points');
    Route::post('/checkout/phone-code', [CheckoutController::class, 'sendPhoneCode'])->middleware('throttle:20,1,phone-code')->name('checkout.phone-code');
    Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:10,1')->name('checkout.coupon');
    Route::delete('/checkout/coupon', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
});
// Orders placed without an account: whoever has the signed link can see and pay for them.
Route::middleware(['signed:relative', 'throttle:30,1'])->group(function () {
    Route::get('/guest-order/{number}', [AccountController::class, 'showGuestOrder'])->name('orders.guest');
    Route::post('/guest-order/{number}/pay', [AccountController::class, 'payGuestOrder'])->name('orders.guest.pay');
});

Route::middleware(['auth', 'auth.session', 'verified'])->group(function () {
    Route::get('/dashboard', [AccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/orders', [AccountController::class, 'orders'])->name('orders');
    Route::get('/orders/{number}', [AccountController::class, 'showOrder'])->name('orders.show');
    Route::post('/orders/{number}/pay', [AccountController::class, 'pay'])->middleware('throttle:10,1')->name('orders.pay');
    Route::post('/orders/{number}/return', [AccountController::class, 'requestReturn'])->name('orders.return');
    Route::get('/payments', [AccountController::class, 'payments'])->name('payments');
    Route::get('/qc', [AccountController::class, 'qc'])->name('qc');
    Route::get('/complain', [AccountController::class, 'complaints'])->name('complain');
    Route::get('/support', [AccountController::class, 'support'])->name('support');
    Route::post('/tickets', [AccountController::class, 'storeTicket'])->middleware('throttle:10,1')->name('tickets.store');
    Route::get('/points', [AccountController::class, 'points'])->name('points');
    Route::get('/delivery', [AccountController::class, 'delivery'])->name('delivery');
    Route::get('/refunds', [AccountController::class, 'refunds'])->name('refunds');
    Route::get('/settings', [AccountController::class, 'settings'])->name('settings');
    Route::post('/settings', [AccountController::class, 'updateSettings'])->name('settings.update');
    Route::get('/chat', [AccountController::class, 'chat'])->name('chat');
    Route::post('/chat', [AccountController::class, 'sendChat'])->middleware('throttle:30,1')->name('chat.send');
    // For signing in on the way to checkout, which itself also takes orders without an account.
    Route::get('/checkout/sign-in', fn (Request $request) => redirect()->route('checkout', $request->only('items')))->name('checkout.sign-in');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications');
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::post('/notifications/{notification:uuid}/read', [NotificationController::class, 'read'])->name('notifications.read');
});

require __DIR__.'/settings.php';

Route::prefix('admin')->name('admin.')->group(function () {
    Route::redirect('/', '/admin/dashboard')->name('home'); // guests are then sent on to the login page

    Route::middleware('guest:admin')->group(function () {
        Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
        Route::post('login', [AuthenticatedSessionController::class, 'store']);
        Route::get('two-factor-challenge', [AuthenticatedSessionController::class, 'twoFactorCreate'])->name('two-factor.login');
        Route::post('two-factor-challenge', [AuthenticatedSessionController::class, 'twoFactorStore'])->middleware('throttle:10,1');
    });

    Route::middleware(['auth:admin', 'auth.session', 'admin.area'])->group(function () {
        Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('profile', [ProfileController::class, 'edit'])->name('profile');
        Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
        Route::put('profile/password', [ProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');
        Route::post('profile/two-factor', [TwoFactorController::class, 'enable'])->middleware('throttle:6,1')->name('profile.two-factor.enable');
        Route::post('profile/two-factor/confirm', [TwoFactorController::class, 'confirm'])->middleware('throttle:10,1')->name('profile.two-factor.confirm');
        Route::post('profile/two-factor/recovery-codes', [TwoFactorController::class, 'regenerateRecoveryCodes'])->middleware('throttle:6,1')->name('profile.two-factor.recovery-codes');
        Route::delete('profile/two-factor', [TwoFactorController::class, 'disable'])->middleware('throttle:6,1')->name('profile.two-factor.disable');

        // Media library: shared by every image field, so any signed-in admin can use it.
        Route::get('media', [MediaController::class, 'page'])->name('media.page');
        Route::get('media/items', [MediaController::class, 'index'])->name('media.index');
        Route::post('media', [MediaController::class, 'store'])->middleware('throttle:60,1')->name('media.store');
        Route::delete('media/{medium}', [MediaController::class, 'destroy'])->middleware('admin.can:content')->name('media.destroy');

        // Categories & SubCategories
        Route::get('categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('categories', [CategoryController::class, 'storeCategory'])->name('categories.store');
        Route::delete('categories/{category}', [CategoryController::class, 'destroyCategory'])->name('categories.destroy');
        Route::post('sub-categories', [CategoryController::class, 'storeSubCategory'])->name('subcategories.store');
        Route::post('sub-categories/reorder', [CategoryController::class, 'reorderSubCategories'])->name('subcategories.reorder');
        Route::delete('sub-categories/{subCategory}', [CategoryController::class, 'destroySubCategory'])->name('subcategories.destroy');

        // Products
        Route::post('products/bulk-assign-sellers', [ProductController::class, 'bulkAssignSellers'])->name('products.bulk-assign-sellers');
        Route::get('products/1688/options', [\App\Http\Controllers\Admin\Alibaba1688Controller::class, 'options'])->name('products.1688.options');
        Route::post('products/1688/sync', [\App\Http\Controllers\Admin\Alibaba1688Controller::class, 'sync'])->middleware('throttle:20,1')->name('products.1688.sync');
        Route::get('products/import/template', [ProductImportController::class, 'template'])->name('products.import.template');
        Route::get('products/import/reference', [ProductImportController::class, 'reference'])->name('products.import.reference');
        Route::post('products/import', [ProductImportController::class, 'import'])->name('products.import');
        Route::post('products/{product}/retry-images', [ProductImportController::class, 'retryImages'])->name('products.retry-images');
        Route::post('products/{product}/duplicate', [ProductController::class, 'duplicate'])->name('products.duplicate');
        Route::post('products/{id}/restore', [ProductController::class, 'restore'])->whereNumber('id')->name('products.restore');
        Route::post('products/clear-trash', [ProductController::class, 'clearTrash'])->name('products.clear-trash');
        Route::post('products/bulk', [ProductController::class, 'bulk'])->name('products.bulk');
        Route::resource('products', ProductController::class);

        // Inventory
        Route::get('inventory', [InventoryController::class, 'index'])->name('inventory.index');
        Route::post('inventory/adjust', [InventoryController::class, 'adjust'])->name('inventory.adjust');
        Route::get('warehouses/stock', [InventoryController::class, 'warehouse'])->name('warehouses.stock');
        Route::post('warehouses/{warehouse}/stock/bulk', [InventoryController::class, 'bulkWarehouseStock'])->whereNumber('warehouse')->name('warehouses.stock.bulk');
        Route::post('warehouses/{warehouse}/stock', [InventoryController::class, 'updateWarehouseStock'])->whereNumber('warehouse')->name('warehouses.stock.update');

        // Sliders
        Route::post('sliders/bulk', [SliderController::class, 'bulk'])->name('sliders.bulk');
        Route::resource('sliders', SliderController::class)->except(['create', 'edit', 'show']);

        // Video Carousel
        Route::post('videos/bulk', [VideoCarouselController::class, 'bulk'])->name('videos.bulk');
        Route::resource('videos', VideoCarouselController::class)->except(['create', 'edit', 'show']);

        // Partners
        Route::post('partners/bulk', [PartnerController::class, 'bulk'])->name('partners.bulk');
        Route::resource('partners', PartnerController::class)->except(['create', 'edit', 'show']);

        // Customers
        Route::put('customers/{customer}/cart-reminders', [CustomerController::class, 'cartReminders'])->name('customers.cart-reminders');
        Route::put('customers/{customer}/blocked', [CustomerController::class, 'block'])->name('customers.block');
        Route::post('customers/bulk', [CustomerController::class, 'bulk'])->name('customers.bulk');
        Route::resource('customers', CustomerController::class)->only(['index', 'destroy']);

        // Sellers
        Route::post('sellers/bulk', [AdminSellerController::class, 'bulk'])->name('sellers.bulk');
        Route::resource('sellers', AdminSellerController::class)->except(['create', 'edit', 'show']);
        Route::get('marketplace/settings', [\App\Http\Controllers\Admin\MarketplaceSettingController::class, 'index'])->name('marketplace.settings');
        Route::post('marketplace/settings', [\App\Http\Controllers\Admin\MarketplaceSettingController::class, 'update'])->name('marketplace.settings.update');

        // Orders
        Route::get('orders/tracking', [OrderController::class, 'tracking'])->name('orders.tracking');
        Route::put('orders/{order}/tracking', [OrderController::class, 'updateTracking'])->name('orders.update-tracking');
        Route::get('orders/returns', [OrderController::class, 'returns'])->name('orders.returns');
        Route::put('orders/{order}/returns', [OrderController::class, 'updateReturn'])->name('orders.update-return');
        Route::get('orders/incomplete', [OrderController::class, 'incomplete'])->name('orders.incomplete');
        Route::get('orders/create/customers', [ManualOrderController::class, 'customers'])->name('orders.create.customers');
        Route::get('orders/create/products', [ManualOrderController::class, 'products'])->name('orders.create.products');
        Route::post('orders/create/quote', [ManualOrderController::class, 'quote'])->name('orders.create.quote');
        Route::get('orders/create', [ManualOrderController::class, 'create'])->name('orders.create');
        Route::post('orders', [ManualOrderController::class, 'store'])->name('orders.store');
        Route::post('orders/bulk', [OrderController::class, 'bulk'])->name('orders.bulk');
        Route::resource('orders', OrderController::class)->only(['index', 'update', 'destroy']);

        // Contact Messages
        Route::post('contacts/bulk', [AdminContactController::class, 'bulk'])->name('contacts.bulk');
        Route::resource('contacts', AdminContactController::class)->only(['index', 'update', 'destroy']);
        Route::post('contacts/{contact}/reply', [AdminContactController::class, 'reply'])->name('contacts.reply');
        Route::get('chats', [AdminChatController::class, 'index'])->name('chats.index');
        Route::get('chats/{user}', [AdminChatController::class, 'show'])->name('chats.show');
        Route::post('chats/{user}', [AdminChatController::class, 'reply'])->name('chats.reply');

        // Chat assistant: what visitors asked and what it answered
        Route::get('chatbot', [ChatbotConversationController::class, 'index'])->name('chatbot.index');
        Route::get('chatbot/export', [ChatbotConversationController::class, 'export'])->name('chatbot.export');
        Route::delete('chatbot', [ChatbotConversationController::class, 'destroy'])->name('chatbot.destroy');
        Route::get('chatbot/{conversation}', [ChatbotConversationController::class, 'show'])->whereUuid('conversation')->name('chatbot.show');

        // Notifications
        Route::post('notifications/bulk', [AdminNotificationController::class, 'bulk'])->name('notifications.bulk');
        Route::resource('notifications', AdminNotificationController::class)->only(['index', 'store', 'destroy']);

        // Company profile & currency tools
        Route::get('company', [CompanySettingController::class, 'index'])->name('company');
        Route::post('company', [CompanySettingController::class, 'update'])->name('company.update');
        Route::get('company/document/export', [CompanySettingController::class, 'exportDocument'])->name('company.document.export');
        Route::get('company/file/download/{key}', [CompanySettingController::class, 'downloadFile'])->name('company.file.download');
        Route::get('tools/converter', [CurrencyConverterController::class, 'index'])->name('converter');

        // Store rules
        Route::get('store-settings', [StoreSettingController::class, 'index'])->name('store-settings');
        Route::post('store-settings', [StoreSettingController::class, 'update'])->name('store-settings.update');

        // Retail shop app branding
        Route::get('retail-settings', [RetailSettingController::class, 'index'])->name('retail-settings');
        Route::post('retail-settings', [RetailSettingController::class, 'update'])->name('retail-settings.update');

        // Claude connector (MCP): full admins only, checked in the controller (and closed to staff in AdminAreas)
        Route::controller(\App\Http\Controllers\Admin\ClaudeConnectorController::class)->prefix('claude')->name('claude.')->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('enabled', 'enabled')->name('enabled');
            Route::post('regenerate', 'regenerate')->middleware('throttle:10,1')->name('regenerate');
        });

        // System: email, Redis, push, maintenance
        Route::middleware('admin.can:settings')->group(function () {
            Route::get('system-settings', [SystemSettingController::class, 'index'])->name('system-settings');
            Route::post('system-settings', [SystemSettingController::class, 'update'])->name('system-settings.update');
            Route::post('system-settings/actions/{action}', [SystemSettingController::class, 'action'])->name('system-settings.action');
            Route::get('login-settings', [LoginSettingController::class, 'index'])->name('login-settings');
            Route::post('login-settings', [LoginSettingController::class, 'update'])->name('login-settings.update');
            Route::post('login-settings/actions/{action}', [LoginSettingController::class, 'action'])->name('login-settings.action');
            Route::get('image-settings', [ImageSettingController::class, 'index'])->name('image-settings');
            Route::post('image-settings', [ImageSettingController::class, 'update'])->name('image-settings.update');
            Route::post('image-settings/actions/{action}', [ImageSettingController::class, 'action'])->name('image-settings.action');
            Route::get('chatbot-settings', [ChatbotSettingController::class, 'index'])->name('chatbot-settings');
            Route::post('chatbot-settings', [ChatbotSettingController::class, 'update'])->name('chatbot-settings.update');
            Route::post('chatbot-settings/actions/{action}', [ChatbotSettingController::class, 'action'])->name('chatbot-settings.action');
        });

        // SEO
        Route::middleware('admin.can:seo')->prefix('seo')->name('seo.')->group(function () {
            Route::get('settings', [SeoSettingController::class, 'index'])->name('settings');
            Route::post('settings', [SeoSettingController::class, 'update'])->name('settings.update');
            Route::post('settings/actions/{action}', [SeoSettingController::class, 'action'])->name('settings.action');
            Route::get('tracking', [TrackingSettingController::class, 'index'])->name('tracking');
            Route::post('tracking', [TrackingSettingController::class, 'update'])->name('tracking.update');
            Route::get('manager', [SeoManagerController::class, 'index'])->name('manager');
            Route::post('manager/{type}/bulk', [SeoManagerController::class, 'bulk'])->whereIn('type', ['products', 'categories', 'pages', 'stores'])->name('manager.bulk');
            Route::post('manager/{type}/{id}', [SeoManagerController::class, 'update'])->whereIn('type', ['products', 'categories', 'pages', 'stores'])->whereNumber('id')->name('manager.update');
        });

        // Shipping calculator settings (rates, carriers… are generic resources below)
        Route::middleware('admin.can:shipping')->group(function () {
            Route::get('shipping/settings', [ShippingSettingController::class, 'index'])->name('shipping.settings');
            Route::post('shipping/settings', [ShippingSettingController::class, 'update'])->name('shipping.settings.update');
        });

        // Footer
        Route::get('footer', [FooterSettingController::class, 'index'])->name('footer');
        Route::post('footer', [FooterSettingController::class, 'update'])->name('footer.update');

        // Settings
        Route::get('settings', [SettingController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingController::class, 'update'])->name('settings.update');

        // Staff & Role Management
        Route::post('staff/bulk', [StaffController::class, 'bulk'])->name('staff.bulk')->middleware('admin.can:staff');
        Route::resource('staff', StaffController::class)->except(['create', 'show', 'edit'])->middleware('admin.can:staff');

        // Reports & invoices
        Route::redirect('reports', '/admin/reports/sales')->name('reports');
        Route::redirect('marketplace/reports', '/admin/reports/vendors');
        Route::get('reports/{slug}', [ReportController::class, 'show'])->name('reports.show');
        Route::post('reports/abandoned-carts/reminders', [CartReminderController::class, 'store'])->middleware('throttle:30,1')->name('reports.reminders.store');
        Route::post('reports/abandoned-carts/reminders/{user}/opened', [CartReminderController::class, 'opened'])->name('reports.reminders.opened');
        Route::get('reports/{slug}/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{order}', [InvoiceController::class, 'show'])->name('invoices.show');

        // Product prices
        Route::post('product-prices/bulk', [ProductPriceController::class, 'bulk'])->name('product-prices.bulk');
        Route::get('product-prices', [ProductPriceController::class, 'index'])->name('product-prices.index');
        Route::patch('product-prices/product/{product:id}', [ProductPriceController::class, 'updateProduct'])->name('product-prices.product');
        Route::patch('product-prices/variant/{variant}', [ProductPriceController::class, 'updateVariant'])->name('product-prices.variant');

        // Customer carts
        Route::post('customer-carts/bulk', [CustomerCartController::class, 'bulk'])->name('customer-carts.bulk');
        Route::get('customer-carts', [CustomerCartController::class, 'index'])->name('customer-carts.index');
        Route::delete('customer-carts/{user}', [CustomerCartController::class, 'destroy'])->name('customer-carts.destroy');
        Route::delete('customer-carts/items/{item}', [CustomerCartController::class, 'destroyItem'])->name('customer-carts.items.destroy');

        // Wholesale settings
        Route::get('wholesale/settings', [WholesaleSettingController::class, 'index'])->name('wholesale.settings');
        Route::post('wholesale/settings', [WholesaleSettingController::class, 'update'])->name('wholesale.settings.update');

        // Location import / export
        Route::get('locations/import', [LocationTransferController::class, 'importPage'])->name('locations.import');
        Route::post('locations/import', [LocationTransferController::class, 'import'])->name('locations.import.store');
        Route::get('locations/import/template', [LocationTransferController::class, 'template'])->name('locations.import.template');
        Route::get('locations/export', [LocationTransferController::class, 'exportPage'])->name('locations.export');
        Route::get('locations/export/download', [LocationTransferController::class, 'export'])->name('locations.export.download');

        Route::get('accounting/expenses/{expense}/receipt', ExpenseReceiptController::class)->whereNumber('expense')->name('accounting.expenses.receipt');

        // Generic list + form modules (see app/Admin/Resources)
        foreach (ResourceRegistry::RESOURCES as $resourceClass) {
            $uri = $resourceClass::$uri;
            $name = $resourceClass::$routeName ?? str_replace('/', '.', $uri);

            Route::controller(ResourceController::class)->group(function () use ($uri, $name) {
                Route::get($uri, 'index')->defaults('resource', $uri)->name("{$name}.index");
                Route::post($uri, 'store')->defaults('resource', $uri)->name("{$name}.store");
                Route::post("{$uri}/bulk", 'bulk')->defaults('resource', $uri)->name("{$name}.bulk");
                Route::post("{$uri}/{id}", 'update')->defaults('resource', $uri)->whereNumber('id')->name("{$name}.update");
                Route::delete("{$uri}/{id}", 'destroy')->defaults('resource', $uri)->whereNumber('id')->name("{$name}.destroy");
                Route::post("{$uri}/{id}/actions/{action}", 'action')->defaults('resource', $uri)->whereNumber('id')->name("{$name}.action");
            });
        }
    });
});

require __DIR__.'/panels.php';
