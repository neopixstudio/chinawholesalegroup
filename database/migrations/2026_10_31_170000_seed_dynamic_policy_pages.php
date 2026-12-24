<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $pages = [
            [
                'slug' => 'shipping-policy',
                'title' => 'Shipping Policy',
                'subtitle' => 'Delivery timeframes, international logistics, and customs handling.',
                'meta_title' => 'Shipping Policy',
                'meta_description' => 'Delivery timeframes, customs handling, and shipping methods for orders shipped from China to Bangladesh.',
                'content' => <<<'HTML'
<h2>1. Delivery Timeframes & Methods</h2>
<p>Because products are shipped directly from verified manufacturers and suppliers in China to Bangladesh, please allow for standard cross-border delivery times:</p>
<ul>
<li><strong>Air Express Shipping:</strong> Typically 7 to 14 business days (subject to airline schedules and customs clearance).</li>
<li><strong>Standard Sea Freight:</strong> Typically 25 to 45 business days (ideal for heavy goods and bulk wholesale orders).</li>
</ul>
<p><em>*Note: Delivery times commence from the date the order leaves our sorting warehouse in China, not the checkout date.</em></p>

<h2>2. Customs Clearance & Duties</h2>
<p>We handle the complete customs clearance process for all shipments entering Bangladesh. The final price calculated at checkout includes all standard cross-border customs handling, import fees, and regulatory paperwork. There are no surprise fees or courier extortion at your doorstep.</p>

<h2>3. Real-Time Tracking</h2>
<p>Every order is assigned a unique international tracking identifier. Once dispatched, you can monitor your shipment status live in your account dashboard under <strong>Order Tracking</strong> and via automatic SMS notifications.</p>

<h2>4. Local Courier Delivery</h2>
<p>Upon arrival in Bangladesh and successful quality check at our central hub in Dhaka, local delivery is executed via top-tier couriers (Steadfast, RedX, Pathao, or Paperfly) directly to your given address.</p>
HTML,
            ],
            [
                'slug' => 'refund-policy',
                'title' => 'Refund & Return Policy',
                'subtitle' => 'Clear rules and hassle-free resolutions for returns, transit damages, and refunds.',
                'meta_title' => 'Refund & Return Policy',
                'meta_description' => 'Learn about our return conditions, refund processing timelines, and customer protection guarantees.',
                'content' => <<<'HTML'
<h2>1. Eligibility for Returns & Refunds</h2>
<p>Due to the international nature of cross-border commerce, items can be returned or refunded under the following qualified conditions:</p>
<ul>
<li>The item received is significantly different from the product description or pictures.</li>
<li>The item arrived physically damaged, broken, or defective during transit.</li>
<li>Incorrect size, color, or variant delivered compared to your invoice.</li>
<li>Missing parts or incomplete package contents.</li>
</ul>
<p><strong>Reporting Window:</strong> You must lodge a complaint or claim within <strong>3 days</strong> of delivery with clear photo and unboxing video evidence.</p>

<h2>2. Refund Process & Timelines</h2>
<p>Once your return/refund claim is verified by our Quality Assurance team:</p>
<ul>
<li><strong>Original Payment Method:</strong> Refunds to bKash, Nagad, bank cards, or online banking are processed within <strong>7 to 10 business days</strong>.</li>
<li><strong>Store Wallet / Credit:</strong> Can be credited instantly to your account wallet for immediate use on future purchases.</li>
<li><strong>Cash on Delivery (Advance Portion):</strong> Refunds for any advance payments on incomplete or cancelled orders are refunded via MFS (bKash/Nagad) within 48 hours.</li>
</ul>

<h2>3. Out-of-Stock or Supplier Cancellation</h2>
<p>If an item ordered becomes discontinued or unavailable at the supplier prior to departure from China, a full 100% refund of any advance amount is automatically initiated to your payment method.</p>

<h2>4. How to Submit a Claim</h2>
<p>To start a return or refund claim, simply visit your <strong>Account Dashboard → Returns & Refunds</strong> or reach out through our <strong>Customer Support Chat</strong> or WhatsApp hotline.</p>
HTML,
            ],
        ];

        foreach ($pages as $page) {
            if (DB::table('pages')->where('slug', $page['slug'])->doesntExist()) {
                DB::table('pages')->insert($page + [
                    'is_published' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('pages')->whereIn('slug', ['shipping-policy', 'refund-policy'])->delete();
    }
};

