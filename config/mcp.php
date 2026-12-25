<?php

use App\Models;

/*
| What Claude can reach through its connector (/mcp/{key}). The connector is switched on in
| Admin → Settings → Claude, where every full admin also makes their own link. Nothing is set in .env.
*/

$readOnly = 'read';
$writable = [];

return [

    /*
    | Models Claude can work with. Anything not listed is invisible to it.
    |
    | 'read' = look only. An array = can also be changed, limited by:
    |   columns  only these columns can be set (default: all but the locked ones)
    |   locked   columns that can never be set
    |   create   false: no new records        delete   false: no deleting
    |   rules    validation rules; models with an admin module (App\Admin\Resources) also use its rules
    |   images   columns holding an image path from the media library
    |   html     columns printed as HTML, cleaned before saving
    |   note     shown to Claude by list_models
    |
    | Stock, the accounts and money documents are read-only: they are kept in step by the admin
    | modules, and a direct change would put the books out of balance. Stock has its own tool (set_stock).
    | Left out on purpose: admins (staff accounts and permissions), push tokens and the connector's own tables.
    */
    'models' => [
        // Catalog
        Models\Product::class => [
            'locked' => ['stock', 'sold', 'rating', 'source', 'external_id', 'synced_at', 'review_status', 'seller_id'],
            'rules' => [
                'category_id' => ['required', 'exists:categories,id'],
                'sub_category_id' => ['nullable', 'exists:sub_categories,id'],
                'brand_id' => ['nullable', 'exists:brands,id'],
                'title' => ['required', 'string', 'max:255'],
                'slug' => ['filled', 'alpha_dash', 'max:255'],
                'short_description' => ['nullable', 'string', 'max:1000'],
                'base_price' => ['required', 'numeric', 'min:0'],
                'original_price' => ['nullable', 'numeric', 'min:0'],
                'cost_price' => ['nullable', 'numeric', 'min:0'],
                'weight' => ['nullable', 'numeric', 'min:0', 'max:10000'],
                'wholesale_min_qty' => ['integer', 'min:1', 'max:1000000'],
                'retail_url' => ['nullable', 'url:http,https', 'max:2048'],
                'wholesale_url' => ['nullable', 'url:http,https', 'max:2048'],
                'attributes' => ['nullable', 'array'],
                'attributes.*.name' => ['required', 'string', 'max:100'],
                'attributes.*.values' => ['required', 'array'],
            ],
            'note' => 'New products are live at once unless is_draft is true. Set stock with set_stock. Photos are product_image records; sizes/colours are product_variant records. Deleting moves to the trash.',
        ],
        Models\ProductVariant::class => [
            'locked' => ['stock'],
            'rules' => [
                'product_id' => ['required', 'exists:products,id'],
                'name' => ['required', 'string', 'max:255'],
                'sku' => ['nullable', 'string', 'max:100'],
                'price' => ['required', 'numeric', 'min:0'],
                'original_price' => ['nullable', 'numeric', 'min:0'],
                'cost_price' => ['nullable', 'numeric', 'min:0'],
            ],
            'images' => ['image_path'],
            'note' => 'Starts with 0 stock; set it with set_stock.',
        ],
        Models\ProductImage::class => [
            'columns' => ['product_id', 'image_path', 'alt_text', 'is_primary'],
            'rules' => ['product_id' => ['required', 'exists:products,id'], 'alt_text' => ['nullable', 'string', 'max:255']],
            'images' => ['image_path'],
            'note' => 'image_path comes from upload_image or the media model. A product has one primary photo.',
        ],
        Models\Category::class => ['rules' => ['name' => ['required', 'string', 'max:255'], 'slug' => ['filled', 'alpha_dash', 'max:255']]],
        Models\SubCategory::class => ['rules' => ['category_id' => ['required', 'exists:categories,id'], 'name' => ['required', 'string', 'max:255'], 'slug' => ['filled', 'alpha_dash', 'max:255']]],
        Models\Brand::class => $writable,
        Models\ProductTag::class => $writable,
        Models\ProductAttribute::class => $writable,
        Models\ProductOption::class => $writable,
        Models\ProductCollection::class => $writable,
        Models\ProductLabel::class => $writable,
        Models\SpecGroup::class => $writable,
        Models\SpecAttribute::class => $writable,
        Models\SpecTable::class => $writable,
        Models\Media::class => $readOnly,

        // Marketing and wholesale
        Models\Discount::class => ['locked' => ['used_count']],
        Models\FlashSale::class => ['note' => 'Choose its products and sale prices with link_records, relation "products".'],
        Models\Review::class => [
            'columns' => ['status'],
            'create' => false,
            'rules' => ['status' => ['required', 'in:pending,approved,rejected']],
        ],
        Models\CustomerGroup::class => $writable,
        Models\WholesalePrice::class => $writable,
        Models\WholesalePricingRule::class => $writable,
        Models\WholesaleApplication::class => $readOnly,

        // Site content and SEO
        Models\Page::class => $writable,
        Models\Slider::class => ['rules' => ['title' => ['required', 'string', 'max:255'], 'link_url' => ['nullable', 'string', 'max:255']], 'images' => ['image']],
        Models\VideoCarousel::class => ['rules' => ['youtube_url' => ['required', 'url:http,https', 'max:500']], 'images' => ['thumbnail']],
        Models\Partner::class => ['rules' => ['name' => ['required', 'string', 'max:255'], 'link_url' => ['nullable', 'string', 'max:500']], 'images' => ['logo']],
        Models\SeoMeta::class => [
            'rules' => [
                'seoable_type' => ['required', 'in:'.implode(',', [Models\Product::class, Models\Category::class, Models\Page::class, Models\Seller::class])],
                'seoable_id' => ['required', 'integer'],
                'meta_title' => ['nullable', 'string', 'max:255'],
                'meta_description' => ['nullable', 'string', 'max:500'],
                'meta_keywords' => ['nullable', 'string', 'max:500'],
                'focus_keyword' => ['nullable', 'string', 'max:255'],
                'canonical_url' => ['nullable', 'url:http,https', 'max:500'],
                'seo_content' => ['nullable', 'string', 'max:50000'],
            ],
            'images' => ['og_image'],
            'html' => ['seo_content'],
            'note' => 'SEO texts of one product, category, page or store; seoable_type is e.g. App\\Models\\Product.',
        ],
        Models\SeoRedirect::class => ['locked' => ['hits', 'last_hit_at']],
        Models\SeoNotFoundLog::class => $readOnly,
        Models\Setting::class => [
            'delete' => false,
            'note' => 'Shop settings as key/value text (yes/no is 1/0). A setting without a record still uses its default: create the record to change it. Only the keys in "keys" can be set. API keys, mail, login, company and bank settings are changed in the admin only.',
        ],

        // Orders and customers
        Models\Order::class => [
            'columns' => ['status', 'payment_status', 'shipping_method', 'tracking_number', 'courier_name', 'tracking_status', 'estimated_delivery', 'tracking_notes'],
            'create' => false,
            'delete' => false,
            'rules' => [
                'status' => ['required', 'in:'.implode(',', array_keys(Models\Order::STATUSES))],
                'payment_status' => ['required', 'in:unpaid,partially_paid,paid'],
                'shipping_method' => ['required', 'in:'.implode(',', array_keys(Models\Order::SHIPPING))],
                'tracking_status' => ['nullable', 'in:order_placed,processing,in_transit,customs,out_for_delivery,delivered'],
                'tracking_number' => ['nullable', 'string', 'max:255'],
                'courier_name' => ['nullable', 'string', 'max:255'],
                'estimated_delivery' => ['nullable', 'string', 'max:255'],
            ],
            'note' => 'Changing status or payment_status also moves stock and posts to the accounts (cancelled and rto put the goods back). tracking_status does not change status: set both when an order ships or is delivered.',
        ],
        Models\OrderItem::class => $readOnly,
        Models\User::class => [
            'columns' => ['name', 'phone', 'emergency_phone', 'district', 'city', 'address', 'customer_group_id', 'blocked_at', 'cart_reminders_off_at'],
            'create' => false,
            'rules' => ['name' => ['required', 'string', 'max:255'], 'customer_group_id' => ['nullable', 'exists:customer_groups,id']],
            'note' => 'The customers. blocked_at blocks a customer (empty = not blocked).',
        ],
        Models\ContactMessage::class => [
            'columns' => ['is_read', 'status', 'reply'],
            'create' => false,
            'rules' => ['status' => ['required', 'in:open,resolved'], 'reply' => ['nullable', 'string', 'max:5000']],
            'note' => 'The customer sees reply in their account.',
        ],
        Models\Notification::class => [
            'columns' => ['user_id', 'title', 'message', 'icon', 'color', 'bg'],
            'rules' => ['user_id' => ['nullable', 'exists:users,id'], 'title' => ['required', 'string', 'max:255'], 'message' => ['required', 'string', 'max:1000']],
            'note' => 'Creating one sends it to that customer at once, or to ALL customers when user_id is empty.',
        ],
        Models\ChatMessage::class => $readOnly,
        Models\CartItem::class => $readOnly,
        Models\CartReminder::class => $readOnly,
        Models\Wishlist::class => $readOnly,

        // Marketplace
        Models\Seller::class => [
            'columns' => ['name', 'phone', 'store_name', 'description', 'commission_rate', 'store_status', 'is_active', 'verified_at'],
            'create' => false,
            'delete' => false,
            'rules' => [
                'name' => ['required', 'string', 'max:255'],
                'store_name' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:1000'],
                'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
                'store_status' => ['required', 'in:published,blocked'],
            ],
        ],
        Models\SellerInquiry::class => $readOnly,
        Models\SellerEarning::class => $readOnly,
        Models\SellerWithdrawal::class => $readOnly,
        Models\StoreMessage::class => $readOnly,
        Models\Affiliate::class => $readOnly,
        Models\AffiliateCommission::class => $readOnly,
        Models\AffiliatePayout::class => $readOnly,

        // Shipping, places and rates
        Models\ShippingRate::class => $writable,
        Models\ShippingCarrier::class => $writable,
        Models\ShippingCategory::class => $writable,
        Models\ShippingContentType::class => $writable,
        Models\ShippingQuote::class => $readOnly,
        Models\Country::class => $writable,
        Models\State::class => $writable,
        Models\City::class => $writable,
        Models\Currency::class => ['locked' => ['is_base']],
        Models\ExchangeRate::class => $writable,
        Models\HsCode::class => $writable,
        Models\Tax::class => $writable,

        // Inventory
        Models\Warehouse::class => $writable,
        Models\Supplier::class => $writable,
        Models\WarehouseStock::class => $readOnly,
        Models\StockMovement::class => $readOnly,
        Models\StockAdjustment::class => $readOnly,
        Models\StockTransfer::class => $readOnly,
        Models\PurchaseOrder::class => $readOnly,

        // Payments and accounts
        Models\Payment::class => $readOnly,
        Models\PaymentLog::class => $readOnly,
        Models\PaymentMethod::class => $readOnly,
        Models\Account::class => $readOnly,
        Models\JournalEntry::class => $readOnly,
        Models\JournalLine::class => $readOnly,
        Models\Expense::class => $readOnly,
        Models\SupplierPayment::class => $readOnly,
        Models\CustomsDeclaration::class => $readOnly,
        Models\TaxPayment::class => $readOnly,
        Models\TaxRebate::class => $readOnly,
        Models\Shareholder::class => $readOnly,
        Models\ShareTransaction::class => $readOnly,
        Models\Investment::class => $readOnly,
        Models\Dividend::class => $readOnly,
    ],
];
