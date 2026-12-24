<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;
use App\Models\SubCategory;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Slider;
use App\Models\Admin;
use App\Models\User;
use App\Models\Seller;
use App\Models\Notification;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class DummyDataSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 0. Create Admin User
        Admin::firstOrCreate(
            ['email' => 'admin@gmail.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('12345678')
            ]
        );

        // 1. Create Categories and SubCategories
        $categoriesData = [
            'Electronics' => [
                'icon' => 'Smartphone',
                'sub' => ['Smartphones', 'Laptops', 'Audio']
            ],
            'Clothing' => [
                'icon' => 'Shirt',
                'sub' => ['Men', 'Women', 'Kids']
            ],
            'Home & Living' => [
                'icon' => 'Home',
                'sub' => ['Furniture', 'Decor', 'Lighting']
            ],
        ];

        $categories = [];
        $subCategories = [];

        foreach ($categoriesData as $catName => $data) {
            $cat = Category::create([
                'name' => $catName,
                'icon' => $data['icon'],
            ]);
            $categories[$catName] = $cat;

            foreach ($data['sub'] as $subName) {
                $sub = SubCategory::create([
                    'category_id' => $cat->id,
                    'name' => $subName,
                ]);
                $subCategories[$subName] = $sub;
            }
        }

        // Create Default Seller
        $defaultSeller = Seller::create([
            'name' => 'Neopix Global Store',
            'email' => 'seller@gmail.com',
            'password' => Hash::make('12345678'),
            'store_name' => 'NEOPIX STUDIO STORE',
            'store_logo' => 'https://placehold.co/120x120/115e59/ffffff?text=NEOPIX',
            'rating_product' => 4.8,
            'rating_level' => 4.7,
            'rating_service' => 4.6,
            'rating_delivery' => 4.5,
            'description' => 'Top rated global supplier of high quality imported consumer goods.'
        ]);

        // 2. Create Products
        $productsData = [
            [
                'title' => 'iPhone 15 Pro Max',
                'category' => 'Electronics',
                'sub_category' => 'Smartphones',
                'description' => 'The latest iPhone with A17 Pro chip and titanium design.',
                'base_price' => 120000,
                'original_price' => 135000,
                'stock' => 50,
                'attributes' => [
                    ['name' => 'Color', 'values' => ['Natural Titanium', 'Blue Titanium', 'Black Titanium']],
                    ['name' => 'Storage', 'values' => ['256GB', '512GB', '1TB']]
                ],
            ],
            [
                'title' => 'MacBook Pro 14"',
                'category' => 'Electronics',
                'sub_category' => 'Laptops',
                'description' => 'Supercharged by M3, M3 Pro, and M3 Max.',
                'base_price' => 200000,
                'original_price' => 220000,
                'stock' => 20,
                'attributes' => [
                    ['name' => 'Chip', 'values' => ['M3', 'M3 Pro']],
                    ['name' => 'Memory', 'values' => ['8GB', '16GB', '36GB']]
                ],
            ],
            [
                'title' => 'Sony WH-1000XM5 Headphones',
                'category' => 'Electronics',
                'sub_category' => 'Audio',
                'description' => 'Industry leading noise canceling headphones.',
                'base_price' => 35000,
                'original_price' => 40000,
                'stock' => 100,
                'attributes' => [
                    ['name' => 'Color', 'values' => ['Black', 'Silver', 'Midnight Blue']]
                ],
            ],
            [
                'title' => 'Classic Cotton T-Shirt',
                'category' => 'Clothing',
                'sub_category' => 'Men',
                'description' => 'Comfortable 100% cotton t-shirt for daily wear.',
                'base_price' => 500,
                'original_price' => 800,
                'stock' => 200,
                'attributes' => [
                    ['name' => 'Size', 'values' => ['S', 'M', 'L', 'XL']],
                    ['name' => 'Color', 'values' => ['White', 'Black', 'Navy']]
                ],
            ],
            [
                'title' => 'Modern Leather Sofa',
                'category' => 'Home & Living',
                'sub_category' => 'Furniture',
                'description' => 'A stylish and comfortable leather sofa for your living room.',
                'base_price' => 45000,
                'original_price' => 55000,
                'stock' => 10,
                'attributes' => [
                    ['name' => 'Material', 'values' => ['Genuine Leather', 'Vegan Leather']],
                    ['name' => 'Seating', 'values' => ['2 Seater', '3 Seater', 'L-Shape']]
                ],
            ],
        ];

        foreach ($productsData as $pData) {
            $cat = $categories[$pData['category']];
            $subCat = $subCategories[$pData['sub_category']];

            $product = Product::create([
                'category_id' => $cat->id,
                'sub_category_id' => $subCat->id,
                'seller_id' => $defaultSeller->id,
                'title' => $pData['title'],
                'description' => $pData['description'],
                'base_price' => $pData['base_price'],
                'original_price' => $pData['original_price'],
                'stock' => $pData['stock'],
                'is_active' => true,
                'attributes' => $pData['attributes'],
            ]);

            // 3. Generate Variants from Attributes
            if (!empty($pData['attributes'])) {
                $combinations = $this->generateCombinations($pData['attributes']);
                
                foreach ($combinations as $index => $combo) {
                    $variantName = implode(' - ', $combo);
                    $sku = strtoupper(Str::limit(Str::slug($pData['title'], ''), 4, '')) . '-' . strtoupper(Str::random(4)) . '-' . ($index + 1);
                    
                    // Slightly randomize price for realism
                    $variantPrice = $pData['base_price'] + ($index * 1000);
                    $variantStock = rand(5, 50);

                    ProductVariant::create([
                        'product_id' => $product->id,
                        'name' => $variantName,
                        'sku' => $sku,
                        'price' => $variantPrice,
                        'original_price' => $pData['original_price'] + ($index * 1000),
                        'stock' => $variantStock,
                    ]);
                }
            }
        }

        // 4. Create Sliders
        $slidersData = [
            [
                'title' => 'Shipping & Sourcing <br> <span class="text-teal-600">Best Solution</span>',
                'subtitle' => 'Shop easily from anywhere, directly to your doorstep. Reliable, fast, and secure.',
                'image' => null, // Will use fallback
                'link_text' => 'Shop Now',
                'link_url' => '/products',
                'order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Flash Sale! <br> <span class="text-red-500">Up to 50% Off</span>',
                'subtitle' => 'Grab the best deals on electronics and fashion. Limited time offer!',
                'image' => null,
                'link_text' => 'View Deals',
                'link_url' => '/products',
                'order' => 2,
                'is_active' => true,
            ],
            [
                'title' => 'New Arrivals <br> <span class="text-teal-600">Spring Collection</span>',
                'subtitle' => 'Discover the latest trends in clothing and accessories.',
                'image' => null,
                'link_text' => 'Discover',
                'link_url' => '/products',
                'order' => 3,
                'is_active' => true,
            ],
        ];

        foreach ($slidersData as $sData) {
            Slider::create($sData);
        }

        // 5. Create Video Carousels
        $videosData = [
            [
                'title' => 'Why Choose China Wholesale Group?',
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'How to order from China',
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'order' => 2,
                'is_active' => true,
            ],
            [
                'title' => 'Import Business Guide',
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'order' => 3,
                'is_active' => true,
            ],
            [
                'title' => 'Fast Shipping Process',
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'order' => 4,
                'is_active' => true,
            ],
            [
                'title' => 'Customer Reviews',
                'youtube_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'order' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($videosData as $vData) {
            \App\Models\VideoCarousel::create($vData);
        }

        // 6. Create Partners
        $partnersData = [
            [
                'name' => 'China Wholesale Group',
                'logo' => 'https://placehold.co/120x40/0d9488/ffffff?text=ChinaWholesaleGroup',
                'link_url' => '/',
                'order' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'Home',
                'logo' => 'https://placehold.co/120x40/0f766e/ffffff?text=Home',
                'link_url' => '/',
                'order' => 2,
                'is_active' => true,
            ],
            [
                'name' => 'SupShip',
                'logo' => 'https://placehold.co/120x40/115e59/ffffff?text=SupShip',
                'link_url' => '/',
                'order' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'X',
                'logo' => 'https://placehold.co/120x40/134e4a/ffffff?text=X',
                'link_url' => 'https://x.com',
                'order' => 4,
                'is_active' => true,
            ],
        ];

        foreach ($partnersData as $pData) {
            \App\Models\Partner::create($pData);
        }

        // 7. Create Customer & Orders
        $user = User::firstOrCreate(
            ['email' => 'customer@gmail.com'],
            [
                'name' => 'Demo Customer',
                'password' => Hash::make('12345678')
            ]
        );

        $seededProducts = Product::with('variants')->take(2)->get();
        if ($seededProducts->count() >= 2) {
            $p1 = $seededProducts[0];
            $p2 = $seededProducts[1];
            $v1 = $p1->variants->first();
            $v2 = $p2->variants->first();

            $price1 = $v1 ? $v1->price : $p1->base_price;
            $price2 = $v2 ? $v2->price : $p2->base_price;

            $total = ($price1 * 2) + $price2;
            $payNow = round($total * 0.70, 2);
            $payDelivery = round($total * 0.30, 2);

            $order = \App\Models\Order::create([
                'user_id' => $user->id,
                'order_number' => 'CS-' . date('Ymd') . '-10001',
                'customer_name' => $user->name,
                'customer_email' => $user->email,
                'customer_phone' => '01712345678',
                'shipping_address' => 'Dhaka, Bangladesh',
                'shipping_method' => 'air',
                'payment_method' => 'COD',
                'total_price' => $total,
                'pay_now_amount' => $payNow,
                'pay_on_delivery_amount' => $payDelivery,
                'status' => 'pending',
                'payment_status' => 'unpaid',
            ]);

            \App\Models\OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $p1->id,
                'product_variant_id' => $v1 ? $v1->id : null,
                'quantity' => 2,
                'unit_price' => $price1,
                'subtotal' => $price1 * 2,
            ]);

            \App\Models\OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $p2->id,
                'product_variant_id' => $v2 ? $v2->id : null,
                'quantity' => 1,
                'unit_price' => $price2,
                'subtotal' => $price2,
            ]);
        }

        // 8. Create Contact Messages
        $messages = [
            [
                'name' => 'Tasnim Rahman',
                'email' => 'tasnim@example.com',
                'subject' => 'Question about bulk importing laptops',
                'message' => 'Hello, I want to import 50 units of M3 MacBook Pros. What is the air shipping cost per kg and are there custom clearing duties included? Please let me know.',
                'is_read' => false,
            ],
            [
                'name' => 'Ahsan Habib',
                'email' => 'ahsan@example.com',
                'subject' => 'Incorrect product variants delivered',
                'message' => 'Hello, I ordered 3 classic cotton t-shirts in blue and S size, but I received black ones in M size. Please check my order #CS-20260827-10001 and resolve this.',
                'is_read' => false,
            ]
        ];

        foreach ($messages as $msg) {
            \App\Models\ContactMessage::create($msg);
        }

        // 9. Create Notifications
        Notification::create([
            'title' => 'Order Delivered Successfully!',
            'message' => 'Your package (Order #832910) has been delivered. Please confirm receipt and leave a review.',
            'icon' => 'Package',
            'color' => 'text-green-600',
            'bg' => 'bg-green-50',
            'is_read' => false,
            'user_id' => $user->id
        ]);

        Notification::create([
            'title' => 'Welcome to China Wholesale Group!',
            'message' => 'Thank you for joining us. Check out your exclusive new user coupons in your wallet.',
            'icon' => 'Info',
            'color' => 'text-blue-600',
            'bg' => 'bg-blue-50',
            'is_read' => true,
            'user_id' => $user->id
        ]);

        Notification::create([
            'title' => 'Flash Sale: 50% OFF Electronics',
            'message' => 'Don\'t miss out! The biggest electronics flash sale of the year is live now for 24 hours only.',
            'icon' => 'Tag',
            'color' => 'text-pink-600',
            'bg' => 'bg-pink-50',
            'is_read' => false,
            'user_id' => null // Broadcast message
        ]);
    }

    private function generateCombinations($attributes)
    {
        $combinations = [];
        foreach ($attributes as $attr) {
            if (empty($combinations)) {
                foreach ($attr['values'] as $val) {
                    $combinations[] = [$val];
                }
            } else {
                $newCombinations = [];
                foreach ($combinations as $existing) {
                    foreach ($attr['values'] as $val) {
                        $newCombinations[] = array_merge($existing, [$val]);
                      }
                }
                $combinations = $newCombinations;
            }
        }
        return $combinations;
    }
}
