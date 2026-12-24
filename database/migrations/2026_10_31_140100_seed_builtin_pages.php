<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The About and policy pages become editable Pages, seeded with the text of
 * their old templates. The routes keep their URLs and fall back to the
 * templates if a page is deleted.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        foreach ([
            ['slug' => 'privacy-policy', 'title' => 'Privacy Policy', 'subtitle' => 'Your privacy and data security are our top priorities.', 'meta_description' => 'Learn how ChinaShoppingBD collects, uses and protects your personal information when you shop with us.', 'content' => <<<'HTML'
<h2>1. Information We Collect</h2>
<p>At ChinaShoppingBD, we collect information to provide better services to our users. The types of personal information we collect include:</p>
<ul>
<li><strong>Personal details:</strong> Name, email address, phone number, and shipping address when you create an account or place an order.</li>
<li><strong>Payment information:</strong> Payment method details processed securely through our trusted payment gateways. We do not store raw credit card numbers.</li>
<li><strong>Device information:</strong> IP address, browser type, and operating system used to access our platform.</li>
</ul>
<h2>2. How We Use Your Information</h2>
<p>We use the information we collect for the following primary purposes:</p>
<ul>
<li>To process and deliver your orders accurately.</li>
<li>To communicate with you regarding order updates, tracking details, and support inquiries.</li>
<li>To send you promotional offers and platform updates (you can opt out at any time).</li>
<li>To detect and prevent fraud, ensuring a safe shopping environment for all users.</li>
</ul>
<h2>3. Data Security & Protection</h2>
<p>
We implement a variety of industry-standard security measures to maintain the safety of your personal information.
All sensitive/credit information you supply is transmitted via Secure Socket Layer (SSL) technology and then encrypted into our Payment gateway providers database only to be accessible by those authorized with special access rights to such systems, and are required to keep the information confidential.
</p>
<h2>4. Third-Party Disclosure</h2>
<p>
We do not sell, trade, or otherwise transfer your personally identifiable information to outside parties. This does not include trusted third parties who assist us in operating our website, conducting our business, or servicing you (such as logistics partners in China and Bangladesh), so long as those parties agree to keep this information confidential.
</p>
<h2>5. Your Rights</h2>
<p>
You have the right to request access to the personal data we hold about you. You may also request that we correct or delete any inaccurate information. If you have any questions or wish to exercise these rights, please contact our privacy compliance team via our <a href="/contact">Contact page</a>.
</p>
HTML],
            ['slug' => 'terms-conditions', 'title' => 'Terms & Conditions', 'subtitle' => 'Please read these terms carefully before using our platform.', 'meta_description' => 'The terms and conditions for using ChinaShoppingBD, covering pricing, returns, refunds and liability for cross-border orders.', 'content' => <<<'HTML'
<h2>1. Agreement to Terms</h2>
<p>
By accessing and using the ChinaShoppingBD website, you agree to be bound by these Terms and Conditions. If you disagree with any part of these terms, you may not access or use our services. These terms apply to all visitors, users, and others who access or use the platform.
</p>
<h2>2. Products & Pricing</h2>
<p>We strive to ensure all details, descriptions, and prices appearing on this website are accurate, but errors may occur. If we discover an error in the price of any goods you ordered, we will inform you as soon as possible.</p>
<ul>
<li>Prices are subject to change without notice due to currency fluctuations and supplier updates.</li>
<li>Shipping costs and customs duties (if applicable) will be calculated and clearly displayed at checkout.</li>
</ul>
<h2>3. Returns & Refunds</h2>
<p>
Due to the cross-border nature of our business, returns are only accepted in specific circumstances (e.g., damaged goods upon arrival, incorrect items received).
</p>
<p>
Claims for missing items or damaged goods must be made within 3 days of delivery. Refunds for valid claims will be processed to the original payment method within 7-10 business days.
</p>
<h2>4. Limitation of Liability</h2>
<p>
ChinaShoppingBD acts as an intermediary platform connecting buyers in Bangladesh with suppliers in China. While we vet our suppliers rigorously, we shall not be liable for any indirect, incidental, or consequential damages resulting from the use of products purchased through our platform.
</p>
<h2>5. Governing Law</h2>
<p>
These Terms shall be governed and construed in accordance with the laws of Bangladesh. Any dispute arising out of or related to these Terms and Conditions shall be subject to the exclusive jurisdiction of the courts of Dhaka, Bangladesh.
</p>
HTML],
            ['slug' => 'shipping-return-policy', 'title' => 'Shipping & Return Policy', 'subtitle' => 'Everything you need to know about deliveries and refunds.', 'meta_description' => 'Delivery timeframes, customs handling and the return & refund policy for orders shipped from China to Bangladesh.', 'content' => <<<'HTML'
<h2>1. Delivery Timeframes</h2>
<p>Since products are shipped directly from manufacturers in China to Bangladesh, please allow for standard cross-border delivery times:</p>
<ul>
<li><strong>Standard Shipping:</strong> 12 to 20 business days.</li>
<li><strong>Express Shipping (Air Freight):</strong> 7 to 12 business days (subject to customs clearance).</li>
</ul>
<p>*Delivery times are estimates and commence from the date of shipping, not the date of order.</p>
<h2>2. Customs & Duties</h2>
<p>
At ChinaShoppingBD, we handle all customs clearance processes for you. The final price you see at checkout is the final price you pay. There are no hidden fees or surprise customs duties requested upon delivery.
</p>
<h2>1. Eligibility for Returns</h2>
<p>Due to the complexity of international return shipping, we only accept returns or provide refunds under the following strict conditions:</p>
<ul>
<li>The item received is significantly different from its description.</li>
<li>The item is defective, damaged during transit, or missing parts.</li>
<li>The wrong item was shipped to you.</li>
</ul>
<p>You must report the issue within 3 days of delivery with clear photo/video evidence.</p>
<h2>2. Refund Process</h2>
<p>
Once your claim is approved, we will initiate a refund to your original payment method. Depending on your bank or payment provider, refunds typically take 7-10 business days to reflect in your account. In some cases, we may offer store credit for faster resolution.
</p>
HTML],
            ['slug' => 'about', 'title' => 'About Us', 'subtitle' => "Your gateway to China's marketplace", 'meta_description' => "ChinaShoppingBD is Bangladesh's cross-border e-commerce platform: millions of products from Chinese manufacturers with logistics and customs handled for you.", 'content' => <<<'HTML'
<p><strong>Bringing the World's Factory to Bangladesh</strong></p>
<p>ChinaShoppingBD is your premier cross-border e-commerce platform. We eliminate the complexities of international shipping, customs, and sourcing, allowing you to access millions of high-quality products directly from manufacturers in China.</p>
<ul>
<li><strong>5M+</strong> Products</li>
<li><strong>200K+</strong> Happy Customers</li>
<li><strong>100%</strong> Secure Payments</li>
<li><strong>7-14 Days</strong> Average Delivery</li>
</ul>
<h2>Our Mission</h2>
<p>Founded in 2022, ChinaShoppingBD was born out of a simple observation: importing goods from China to Bangladesh was unnecessarily complicated, expensive, and unreliable for the average consumer and small business.</p>
<p>We set out to build a platform that bridges this gap. By establishing our own logistics network, partnering directly with major Chinese suppliers, and handling all customs clearance in-house, we are able to offer a truly seamless door-to-door shopping experience.</p>
<p>Whether you are looking for the latest consumer electronics, trendy fashion apparel, or specialized machinery parts, we ensure that your orders arrive safely, on time, and at the best possible prices.</p>
<h2>Have more questions?</h2>
<p>Our customer support team is ready to help. <a href="/contact">Contact us</a>.</p>
HTML],
        ] as $page) {
            if (DB::table('pages')->where('slug', $page['slug'])->doesntExist()) {
                DB::table('pages')->insert($page + ['is_published' => true, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        DB::table('pages')->whereIn('slug', ['about', 'privacy-policy', 'terms-conditions', 'shipping-return-policy'])->delete();
    }
};
