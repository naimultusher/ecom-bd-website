<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Banner;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\FlashSale;
use App\Models\FlashSaleItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductQuestion;
use App\Models\ProductReview;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoCatalogAndBlogSeeder extends Seeder
{
    public function run(): void
    {
        // 1. 16 Featured Categories (2 rows x 8 columns on homepage)
        $categoriesData = [
            ['name' => 'Smartphones', 'icon' => 'Smartphone', 'show_in_nav' => true],
            ['name' => 'Laptops', 'icon' => 'Laptop', 'show_in_nav' => true],
            ['name' => 'Tablets', 'icon' => 'Tablet', 'show_in_nav' => true],
            ['name' => 'Smartwatches', 'icon' => 'Watch', 'show_in_nav' => true],
            ['name' => 'Earbuds', 'icon' => 'Headphones', 'show_in_nav' => true],
            ['name' => 'Speakers', 'icon' => 'Speaker', 'show_in_nav' => false],
            ['name' => 'Monitors', 'icon' => 'Monitor', 'show_in_nav' => true],
            ['name' => 'Keyboards', 'icon' => 'Keyboard', 'show_in_nav' => false],
            ['name' => 'Gaming Gear', 'icon' => 'Gamepad2', 'show_in_nav' => true],
            ['name' => 'Power Banks', 'icon' => 'BatteryCharging', 'show_in_nav' => false],
            ['name' => 'Chargers', 'icon' => 'Plug', 'show_in_nav' => false],
            ['name' => 'Routers', 'icon' => 'Wifi', 'show_in_nav' => false],
            ['name' => 'Cameras', 'icon' => 'Camera', 'show_in_nav' => false],
            ['name' => 'Appliances', 'icon' => 'AirVent', 'show_in_nav' => true],
            ['name' => 'Components', 'icon' => 'Cpu', 'show_in_nav' => false],
            ['name' => 'Accessories', 'icon' => 'Cable', 'show_in_nav' => true],
        ];

        $categories = [];
        foreach ($categoriesData as $i => $cat) {
            $slug = Str::slug($cat['name']);
            $record = Category::updateOrCreate(
                ['slug' => $slug],
                [
                    'name' => $cat['name'],
                    'icon' => $cat['icon'],
                    'image' => "https://placehold.co/320x320/111111/F97316?text=" . urlencode($cat['name']),
                    'banner_image' => "https://placehold.co/1400x360/0B0B0B/FFFFFF?text=" . urlencode($cat['name'] . ' — Official Warranty'),
                    'description' => "Buy authentic {$cat['name']} in Bangladesh at the best price with official warranty and fast nationwide delivery.",
                    'seo_content' => "<h2>Best {$cat['name']} Price in Bangladesh</h2><p>Explore genuine {$cat['name']} from top global brands at TechHaat BD. Enjoy flexible EMI, Cash on Delivery, and express shipping across all 64 districts.</p>",
                    'faq_items' => [
                        ['question' => "Where can I buy genuine {$cat['name']} in Bangladesh?", 'answer' => "TechHaat BD offers 100% authentic {$cat['name']} with official warranty and doorstep delivery across Bangladesh."],
                        ['question' => "Is Cash on Delivery available for {$cat['name']}?", 'answer' => 'Yes, COD and Partial COD are available nationwide depending on district and order value.'],
                    ],
                    'is_featured' => true,
                    'show_in_nav' => $cat['show_in_nav'],
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );
            $record->seoMeta()->updateOrCreate(
                ['seoable_type' => Category::class, 'seoable_id' => $record->id],
                [
                    'meta_title' => "{$cat['name']} Price in Bangladesh | TechHaat BD",
                    'meta_description' => "Shop latest {$cat['name']} in Bangladesh at best BDT price with official warranty and fast delivery.",
                    'schema_type' => 'CollectionPage',
                    'is_indexable' => true,
                ]
            );
            $categories[$slug] = $record;
        }

        // 2. Brands
        $brandNames = ['Apple', 'Samsung', 'Xiaomi', 'OnePlus', 'Anker', 'Sony', 'ASUS', 'HP', 'Dell', 'Baseus', 'JBL', 'Logitech'];
        $brands = [];
        foreach ($brandNames as $i => $name) {
            $slug = Str::slug($name);
            $brands[$slug] = Brand::updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'is_featured' => $i < 8, 'is_active' => true, 'sort_order' => $i + 1]
            );
        }

        // 3. Attributes & Values
        $colorAttr = Attribute::updateOrCreate(['slug' => 'color'], ['name' => 'Color', 'display_type' => 'color', 'sort_order' => 1]);
        $storageAttr = Attribute::updateOrCreate(['slug' => 'storage'], ['name' => 'Storage', 'display_type' => 'pill', 'sort_order' => 2]);
        $ramAttr = Attribute::updateOrCreate(['slug' => 'ram'], ['name' => 'RAM', 'display_type' => 'pill', 'sort_order' => 3]);

        $colors = [
            ['value' => 'Titanium Black', 'hex' => '#1A1A1A'],
            ['value' => 'Desert Orange', 'hex' => '#F97316'],
            ['value' => 'Arctic Silver', 'hex' => '#D1D5DB'],
            ['value' => 'Deep Blue', 'hex' => '#1E3A8A'],
        ];
        $colorVals = [];
        foreach ($colors as $i => $c) {
            $colorVals[$c['value']] = AttributeValue::updateOrCreate(
                ['attribute_id' => $colorAttr->id, 'slug' => Str::slug($c['value'])],
                ['value' => $c['value'], 'color_hex' => $c['hex'], 'sort_order' => $i + 1]
            );
        }

        $storageVals = [];
        foreach (['128GB', '256GB', '512GB', '1TB'] as $i => $s) {
            $storageVals[$s] = AttributeValue::updateOrCreate(
                ['attribute_id' => $storageAttr->id, 'slug' => Str::slug($s)],
                ['value' => $s, 'sort_order' => $i + 1]
            );
        }

        $ramVals = [];
        foreach (['8GB', '12GB', '16GB', '32GB'] as $i => $r) {
            $ramVals[$r] = AttributeValue::updateOrCreate(
                ['attribute_id' => $ramAttr->id, 'slug' => Str::slug($r)],
                ['value' => $r, 'sort_order' => $i + 1]
            );
        }

        // 4. Products (12 diverse flagship BD products with Bangla/Banglish keywords)
        $productsData = [
            [
                'name' => 'iPhone 16 Pro Max (Official)',
                'sku' => 'TH-IP16PM-256',
                'cat' => 'smartphones',
                'brand' => 'apple',
                'regular' => 195000,
                'sale' => 182990,
                'stock' => 14,
                'keywords' => 'iphone 16 pro max apple phone mobile আইফোন ১৬ প্রো ম্যাক্স ফ্ল্যাগশিপ মোবাইল',
                'exclusive' => true, 'featured' => true, 'trending' => true,
                'specs' => ['Display' => '6.9" Super Retina XDR OLED 120Hz', 'Chipset' => 'Apple A18 Pro', 'Camera' => '48MP Triple Pro Camera', 'Battery' => '4685 mAh, Fast Charging', 'SIM' => 'eSIM + Nano SIM'],
                'variants' => [
                    ['title' => '256GB / Titanium Black', 'sku' => 'TH-IP16PM-256-BLK', 'regular' => 195000, 'sale' => 182990, 'stock' => 8, 'attrs' => ['storage' => '256GB', 'color' => 'Titanium Black']],
                    ['title' => '512GB / Desert Orange', 'sku' => 'TH-IP16PM-512-ORG', 'regular' => 228000, 'sale' => 214990, 'stock' => 6, 'attrs' => ['storage' => '512GB', 'color' => 'Desert Orange']],
                ],
                'attr_refs' => [$storageVals['256GB'], $storageVals['512GB'], $colorVals['Titanium Black'], $colorVals['Desert Orange']],
            ],
            [
                'name' => 'Samsung Galaxy S24 Ultra 5G',
                'sku' => 'TH-S24U-256',
                'cat' => 'smartphones',
                'brand' => 'samsung',
                'regular' => 152000,
                'sale' => 136500,
                'stock' => 22,
                'keywords' => 'samsung galaxy s24 ultra 5g phone স্যামসাং এস২৪ আল্ট্রা মোবাইল ফোন',
                'exclusive' => true, 'featured' => true, 'trending' => true,
                'specs' => ['Display' => '6.8" Dynamic AMOLED 2X 120Hz', 'Chipset' => 'Snapdragon 8 Gen 3', 'RAM / Storage' => '12GB / 256GB', 'Camera' => '200MP Quad Camera', 'Battery' => '5000 mAh, 45W Fast Charge'],
                'variants' => [
                    ['title' => '12GB / 256GB / Titanium Black', 'sku' => 'TH-S24U-256-BLK', 'regular' => 152000, 'sale' => 136500, 'stock' => 12, 'attrs' => ['ram' => '12GB', 'storage' => '256GB', 'color' => 'Titanium Black']],
                    ['title' => '12GB / 512GB / Arctic Silver', 'sku' => 'TH-S24U-512-SLV', 'regular' => 169000, 'sale' => 154500, 'stock' => 10, 'attrs' => ['ram' => '12GB', 'storage' => '512GB', 'color' => 'Arctic Silver']],
                ],
                'attr_refs' => [$ramVals['12GB'], $storageVals['256GB'], $colorVals['Titanium Black'], $colorVals['Arctic Silver']],
            ],
            [
                'name' => 'Xiaomi Redmi Note 13 Pro+ 5G',
                'sku' => 'TH-RN13PP-256',
                'cat' => 'smartphones',
                'brand' => 'xiaomi',
                'regular' => 42990,
                'sale' => 37990,
                'stock' => 35,
                'keywords' => 'xiaomi redmi note 13 pro plus mid range phone শাওমি রেডমি নোট ১৩ প্রো',
                'exclusive' => false, 'featured' => true, 'trending' => true,
                'specs' => ['Display' => '6.67" Curved AMOLED 120Hz', 'Chipset' => 'Dimensity 7200 Ultra', 'Camera' => '200MP OIS', 'Charging' => '120W HyperCharge', 'Rating' => 'IP68 Water Resistant'],
                'attr_refs' => [$ramVals['8GB'], $storageVals['256GB'], $colorVals['Deep Blue']],
            ],
            [
                'name' => 'MacBook Air M3 13.6" (16GB / 256GB)',
                'sku' => 'TH-MBA-M3-16',
                'cat' => 'laptops',
                'brand' => 'apple',
                'regular' => 148000,
                'sale' => 136900,
                'stock' => 9,
                'keywords' => 'macbook air m3 apple laptop ulrabook ম্যাকবুক এয়ার ল্যাপটপ',
                'exclusive' => true, 'featured' => true, 'trending' => true,
                'specs' => ['Processor' => 'Apple M3 8-Core CPU', 'RAM' => '16GB Unified Memory', 'Storage' => '256GB SSD', 'Display' => '13.6" Liquid Retina', 'Battery' => 'Up to 18 Hours'],
                'attr_refs' => [$ramVals['16GB'], $storageVals['256GB'], $colorVals['Arctic Silver']],
            ],
            [
                'name' => 'ASUS Vivobook 15 Core i5 13th Gen',
                'sku' => 'TH-ASUS-VB15-I5',
                'cat' => 'laptops',
                'brand' => 'asus',
                'regular' => 76500,
                'sale' => 69900,
                'stock' => 18,
                'keywords' => 'asus vivobook 15 core i5 student office laptop আসুস ল্যাপটপ',
                'exclusive' => false, 'featured' => true, 'trending' => false,
                'specs' => ['Processor' => 'Intel Core i5-1335U', 'RAM' => '8GB DDR4', 'Storage' => '512GB NVMe SSD', 'Display' => '15.6" FHD IPS', 'Warranty' => '2 Years Official'],
                'attr_refs' => [$ramVals['8GB'], $storageVals['512GB'], $colorVals['Arctic Silver']],
            ],
            [
                'name' => 'Dell XPS 13 Intel Core Ultra 7',
                'sku' => 'TH-DELL-XPS13-U7',
                'cat' => 'laptops',
                'brand' => 'dell',
                'regular' => 189000,
                'sale' => 176500,
                'stock' => 5,
                'keywords' => 'dell xps 13 ultrabook laptop core ultra 7 ডেল ল্যাপটপ',
                'exclusive' => true, 'featured' => true, 'trending' => false,
                'specs' => ['Processor' => 'Intel Core Ultra 7 155H', 'RAM' => '16GB LPDDR5X', 'Storage' => '512GB Gen4 SSD', 'Display' => '13.4" InfinityEdge FHD+'],
                'attr_refs' => [$ramVals['16GB'], $storageVals['512GB'], $colorVals['Titanium Black']],
            ],
            [
                'name' => 'Anker Soundcore Liberty 4 NC Earbuds',
                'sku' => 'TH-ANK-L4NC',
                'cat' => 'earbuds',
                'brand' => 'anker',
                'regular' => 10500,
                'sale' => 8490,
                'stock' => 40,
                'keywords' => 'anker soundcore liberty 4 nc tws anc earbuds অ্যাঙ্কার ইয়ারবাডস ব্লুটুথ হেডফোন',
                'exclusive' => false, 'featured' => true, 'trending' => true,
                'specs' => ['ANC' => 'Adaptive 98.5% Noise Cancelling', 'Battery' => '10H Single / 50H Case', 'Driver' => '11mm Custom Drivers', 'Water Resistance' => 'IPX4'],
                'attr_refs' => [$colorVals['Titanium Black'], $colorVals['Deep Blue']],
            ],
            [
                'name' => 'Sony WH-1000XM5 Wireless ANC Headphone',
                'sku' => 'TH-SONY-XM5',
                'cat' => 'earbuds',
                'brand' => 'sony',
                'regular' => 44000,
                'sale' => 37500,
                'stock' => 11,
                'keywords' => 'sony wh 1000xm5 wireless noise cancelling headphone সনি হেডফোন',
                'exclusive' => true, 'featured' => true, 'trending' => false,
                'specs' => ['ANC' => 'Auto NC Optimizer, 8 Mics', 'Battery' => 'Up to 30 Hours', 'Charging' => 'USB-C PD Quick Charge', 'Codec' => 'LDAC, AAC, SBC'],
                'attr_refs' => [$colorVals['Titanium Black'], $colorVals['Arctic Silver']],
            ],
            [
                'name' => 'Apple Watch Series 10 GPS 46mm',
                'sku' => 'TH-AW-S10-46',
                'cat' => 'smartwatches',
                'brand' => 'apple',
                'regular' => 62000,
                'sale' => 56500,
                'stock' => 16,
                'keywords' => 'apple watch series 10 smartwatch অ্যাপল ওয়াচ স্মার্টওয়াচ',
                'exclusive' => true, 'featured' => true, 'trending' => true,
                'specs' => ['Case Size' => '46mm Aluminum', 'Display' => 'Wide-Angle OLED Always-On', 'Health' => 'ECG, Blood Oxygen, Sleep', 'Resistance' => '50m Swimproof'],
                'attr_refs' => [$colorVals['Titanium Black'], $colorVals['Desert Orange']],
            ],
            [
                'name' => 'JBL Flip 6 Portable Bluetooth Speaker',
                'sku' => 'TH-JBL-FLIP6',
                'cat' => 'speakers',
                'brand' => 'jbl',
                'regular' => 15500,
                'sale' => 12990,
                'stock' => 28,
                'keywords' => 'jbl flip 6 bluetooth waterproof speaker জেবিএল স্পিকার',
                'exclusive' => false, 'featured' => true, 'trending' => false,
                'specs' => ['Output' => '30W RMS', 'Battery' => '12 Hours Playtime', 'Rating' => 'IP67 Waterproof & Dustproof', 'Feature' => 'PartyBoost'],
                'attr_refs' => [$colorVals['Deep Blue'], $colorVals['Titanium Black']],
            ],
            [
                'name' => 'Logitech MX Master 3S Wireless Mouse',
                'sku' => 'TH-LOGI-MX3S',
                'cat' => 'accessories',
                'brand' => 'logitech',
                'regular' => 13500,
                'sale' => 11490,
                'stock' => 24,
                'keywords' => 'logitech mx master 3s wireless mouse লজিটেক মাউস',
                'exclusive' => false, 'featured' => true, 'trending' => false,
                'specs' => ['Sensor' => '8000 DPI Darkfield', 'Clicks' => '90% Quieter Clicks', 'Scroll' => 'MagSpeed Electromagnetic', 'Battery' => '70 Days Rechargeable'],
                'attr_refs' => [$colorVals['Titanium Black']],
            ],
            [
                'name' => 'Baseus Blade 100W 20000mAh Power Bank',
                'sku' => 'TH-BAS-BLADE100W',
                'cat' => 'power-banks',
                'brand' => 'baseus',
                'regular' => 8990,
                'sale' => 7290,
                'stock' => 30,
                'keywords' => 'baseus blade 100w laptop power bank 20000mah পাওয়ার ব্যাংক',
                'exclusive' => false, 'featured' => true, 'trending' => true,
                'specs' => ['Capacity' => '20000mAh', 'Max Output' => '100W USB-C PD (Laptop Ready)', 'Ports' => '2× USB-C + 2× USB-A', 'Display' => 'Digital Power & Time Readout'],
                'attr_refs' => [$colorVals['Titanium Black']],
            ],
        ];

        $seededProducts = [];
        foreach ($productsData as $idx => $p) {
            $slug = Str::slug($p['name']);
            $thumb = 'https://placehold.co/600x600/F8F9FA/111111?text=' . urlencode(Str::limit($p['name'], 22, ''));

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'category_id' => $categories[$p['cat']]->id,
                    'brand_id' => $brands[$p['brand']]->id,
                    'name' => $p['name'],
                    'sku' => $p['sku'],
                    'short_description' => "Buy {$p['name']} in Bangladesh with official warranty, fast doorstep delivery, and easy EMI facility.",
                    'description' => "<h2>{$p['name']} — Overview</h2><p>Experience unmatched performance and design with the genuine <strong>{$p['name']}</strong>. Backed by TechHaat BD's authentic product guarantee, nationwide COD & Partial COD delivery, and dedicated after-sales service across Bangladesh.</p><ul><li>100% Authentic & Sealed Pack</li><li>Express Dhaka Delivery (24–48 hrs)</li><li>Official Warranty & Invoice Included</li></ul>",
                    'specifications' => $p['specs'],
                    'warranty_info' => '1 Year Official Brand Warranty (with TechHaat BD invoice).',
                    'delivery_note' => 'Inside Dhaka: 24–48 hours (৳70) • Outside Dhaka: 2–4 working days (৳130).',
                    'regular_price' => $p['regular'],
                    'sale_price' => $p['sale'],
                    'cost_price' => round($p['sale'] * 0.85, 2),
                    'stock_quantity' => $p['stock'],
                    'low_stock_threshold' => 6,
                    'weight_kg' => $p['cat'] === 'laptops' ? 2.1 : 0.45,
                    'thumbnail' => $thumb,
                    'search_keywords' => $p['keywords'],
                    'has_variants' => isset($p['variants']),
                    'is_featured' => $p['featured'],
                    'is_exclusive' => $p['exclusive'],
                    'is_trending' => $p['trending'],
                    'is_active' => true,
                    'sold_count' => rand(12, 180),
                ]
            );

            $product->categories()->sync([$categories[$p['cat']]->id]);

            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'sort_order' => 1],
                ['path' => $thumb, 'alt_text' => $p['name'], 'is_primary' => true]
            );
            ProductImage::updateOrCreate(
                ['product_id' => $product->id, 'sort_order' => 2],
                ['path' => 'https://placehold.co/600x600/111111/F97316?text=' . urlencode('Side View'), 'alt_text' => $p['name'] . ' side view', 'is_primary' => false]
            );

            if (! empty($p['variants'])) {
                foreach ($p['variants'] as $v) {
                    ProductVariant::updateOrCreate(
                        ['sku' => $v['sku']],
                        [
                            'product_id' => $product->id,
                            'title' => $v['title'],
                            'attributes' => $v['attrs'],
                            'regular_price' => $v['regular'],
                            'sale_price' => $v['sale'],
                            'stock_quantity' => $v['stock'],
                            'is_active' => true,
                        ]
                    );
                }
            }

            if (! empty($p['attr_refs'])) {
                $product->attributeValues()->sync(collect($p['attr_refs'])->pluck('id')->all());
            }

            $product->seoMeta()->updateOrCreate(
                ['seoable_type' => Product::class, 'seoable_id' => $product->id],
                [
                    'meta_title' => "{$p['name']} Price in Bangladesh | TechHaat BD",
                    'meta_description' => "Buy {$p['name']} at ৳" . number_format($p['sale']) . " in Bangladesh. Genuine product with warranty, COD, and EMI.",
                    'focus_keywords' => Str::limit($p['keywords'], 180, ''),
                    'image_alt' => $p['name'],
                    'schema_type' => 'Product',
                    'is_indexable' => true,
                ]
            );

            // Sample approved Q&A + verified review on first few products
            if ($idx < 4) {
                ProductQuestion::updateOrCreate(
                    ['product_id' => $product->id, 'question' => 'Is official warranty and invoice provided with this product?'],
                    [
                        'customer_name' => 'Tanvir Ahmed',
                        'question' => 'Is official warranty and invoice provided with this product?',
                        'answer' => 'Yes, every unit comes with our official printed invoice and full brand warranty support.',
                        'answered_at' => now()->subDays(2),
                        'is_approved' => true,
                    ]
                );

                ProductReview::updateOrCreate(
                    ['product_id' => $product->id, 'customer_name' => 'Sadia Rahman'],
                    [
                        'rating' => 5,
                        'title' => '100% genuine & super fast Dhaka delivery!',
                        'comment' => 'Received my order within 18 hours inside Dhaka. Sealed box, official invoice, and great packaging.',
                        'is_verified_buyer' => true,
                        'is_approved' => true,
                    ]
                );
            }

            $seededProducts[] = $product;
        }

        // 5. Active Happy Hour Flash Sale
        $flashSale = FlashSale::updateOrCreate(
            ['title' => 'Happy Hour Flash Deals'],
            [
                'subtitle' => 'Limited-time discounts up to 25% OFF — ends tonight!',
                'badge_text' => 'Happy Hour',
                'starts_at' => now()->subHours(1),
                'ends_at' => now()->addHours(18),
                'is_active' => true,
            ]
        );

        foreach (array_slice($seededProducts, 0, 6) as $i => $prod) {
            $flashPrice = round(((float) $prod->effective_price) * 0.92, -1);
            FlashSaleItem::updateOrCreate(
                ['flash_sale_id' => $flashSale->id, 'product_id' => $prod->id],
                ['flash_price' => $flashPrice, 'stock_limit' => 20, 'sold_count' => rand(3, 14), 'sort_order' => $i + 1]
            );
        }

        // 6. Banners
        $banners = [
            ['title' => 'iPhone 16 Pro Max — Official Launch Offer', 'subtitle' => 'Save up to ৳12,000 + 36 Months EMI', 'image' => 'https://placehold.co/1080x500/0B0B0B/FFFFFF?text=iPhone+16+Pro+Max+%7C+Save+Tk+12,000', 'link_url' => '/product/iphone-16-pro-max-official', 'cta_text' => 'Shop Now', 'placement' => 'hero_slider', 'sort_order' => 1],
            ['title' => 'MacBook Air M3 — Creator & Dev Deal', 'subtitle' => '16GB Unified Memory • Same-Day Dhaka Delivery', 'image' => 'https://placehold.co/1080x500/111827/F97316?text=MacBook+Air+M3+16GB+%E2%80%A2+Official+Deal', 'link_url' => '/product/macbook-air-m3-136-16gb-256gb', 'cta_text' => 'Explore Deals', 'placement' => 'hero_slider', 'sort_order' => 2],
            ['title' => 'Flash Audio Fest', 'subtitle' => 'Up to 25% off Anker & Sony', 'image' => 'https://placehold.co/480x240/F97316/FFFFFF?text=Audio+Fest+%E2%80%A2+Up+to+25%25+OFF', 'link_url' => '/shop/earbuds', 'cta_text' => 'Shop Audio', 'placement' => 'hero_side_top', 'sort_order' => 1],
            ['title' => 'Exchange Your Old Phone', 'subtitle' => 'Instant credit at Dhaka outlets', 'image' => 'https://placehold.co/480x240/1F143A/FFFFFF?text=Exchange+Old+Phone+%E2%80%A2+Instant+Credit', 'link_url' => '/exchange-policy', 'cta_text' => 'Learn More', 'placement' => 'hero_side_bottom', 'sort_order' => 1],
            ['title' => 'Mid-Season Tech Exchange Carnival', 'subtitle' => 'Upgrade to flagship phones & laptops with 0% EMI + extra exchange bonus', 'image' => 'https://placehold.co/1400x260/0B0B0B/F97316?text=Tech+Exchange+Carnival+%E2%80%A2+0%25+EMI+Available', 'link_url' => '/shop', 'cta_text' => 'View Offers', 'placement' => 'mid_page', 'sort_order' => 1],
            ['title' => 'Save on Genuine Accessories', 'subtitle' => 'Fast chargers, power banks & mice', 'image' => 'https://placehold.co/1200x220/111111/FFFFFF?text=Genuine+Accessories+%E2%80%A2+Extra+10%25+OFF', 'link_url' => '/shop/accessories', 'cta_text' => 'Shop Now', 'placement' => 'product_promo', 'sort_order' => 1],
            ['title' => 'TechHaat Flagship Deals', 'subtitle' => 'Shop official warranty tech', 'image' => 'https://placehold.co/400x360/0B0B0B/F97316?text=Hot+Deals+%E2%80%A2+Shop+Now', 'link_url' => '/shop', 'cta_text' => 'Visit Store', 'placement' => 'blog_sidebar', 'sort_order' => 1],
        ];
        foreach ($banners as $b) {
            Banner::updateOrCreate(['title' => $b['title'], 'placement' => $b['placement']], array_merge($b, ['is_active' => true]));
        }

        // 7. Coupons
        Coupon::updateOrCreate(['code' => 'WELCOME500'], [
            'description' => '৳500 off on orders above ৳5,000',
            'type' => CouponType::Fixed,
            'value' => 500,
            'min_order_amount' => 5000,
            'per_phone_limit' => 2,
            'expires_at' => now()->addMonths(6),
            'is_active' => true,
        ]);
        Coupon::updateOrCreate(['code' => 'TECH10'], [
            'description' => '10% off up to ৳1,500',
            'type' => CouponType::Percentage,
            'value' => 10,
            'max_discount' => 1500,
            'min_order_amount' => 3000,
            'per_phone_limit' => 3,
            'expires_at' => now()->addMonths(6),
            'is_active' => true,
        ]);
        Coupon::updateOrCreate(['code' => 'FREEDEL'], [
            'description' => 'Free nationwide delivery on orders above ৳2,000',
            'type' => CouponType::FreeDelivery,
            'value' => 0,
            'min_order_amount' => 2000,
            'per_phone_limit' => 5,
            'expires_at' => now()->addMonths(6),
            'is_active' => true,
        ]);

        // 8. Blog Categories & SEO Posts
        $author = User::where('is_admin', true)->first();
        $blogCats = ['Buying Guides', 'Product Review', 'Comparisons', 'Tips & Tricks'];
        $bcModels = [];
        foreach ($blogCats as $i => $name) {
            $slug = Str::slug($name);
            $bcModels[$slug] = BlogCategory::updateOrCreate(['slug' => $slug], ['name' => $name, 'sort_order' => $i + 1, 'is_active' => true]);
        }

        $posts = [
            [
                'cat' => 'comparisons',
                'title' => 'iPhone 16 Pro Max vs Samsung Galaxy S24 Ultra: Which Should You Buy in Bangladesh?',
                'excerpt' => 'A detailed side-by-side comparison covering camera, battery life, BDT pricing, resale value, and official warranty support in Bangladesh.',
                'content' => '<h2>Introduction</h2><p>Choosing between the iPhone 16 Pro Max and Samsung Galaxy S24 Ultra is the toughest flagship decision for Bangladeshi buyers in 2027. We tested both phones for real-world photography, gaming, and battery backup under Dhaka conditions.</p><h3>Performance & Daily Speed</h3><p>Both the Apple A18 Pro and Snapdragon 8 Gen 3 fly through heavy multitasking, 4K video editing, and PUBG/Genshin Impact with minimal throttling.</p><h3>Verdict</h3><p>Pick the <strong>iPhone 16 Pro Max</strong> for video recording, ecosystem smoothness, and resale value. Pick the <strong>Galaxy S24 Ultra</strong> for the S Pen, zoom flexibility, and lower BDT street price.</p>',
                'pros' => ['Industry-leading 4K video & OLED brightness', 'Official warranty & fast spare parts availability in Dhaka', 'All-day battery backup with fast charging'],
                'cons' => ['High BDT flagship investment', 'Charger sold separately in retail box'],
                'comparison_table' => [
                    'headers' => ['Feature', 'iPhone 16 Pro Max', 'Galaxy S24 Ultra'],
                    'rows' => [
                        ['Display', '6.9" Super Retina XDR 120Hz', '6.8" Dynamic AMOLED 2X 120Hz'],
                        ['Processor', 'Apple A18 Pro', 'Snapdragon 8 Gen 3'],
                        ['Main Camera', '48MP Triple Pro', '200MP Quad + 5x Periscope'],
                        ['Price in BD', '৳182,990', '৳136,500'],
                    ],
                ],
                'faq_items' => [
                    ['question' => 'Which phone holds better resale value in Bangladesh?', 'answer' => 'Historically, iPhone Pro Max models retain higher resale value in the Bangladeshi market compared to Android flagships.'],
                ],
            ],
            [
                'cat' => 'buying-guides',
                'title' => 'Best Laptops Under ৳80,000 in Bangladesh for Students & Freelancers',
                'excerpt' => 'Top reliable laptops for programming, design, and office productivity with SSD speed, full HD IPS display, and official warranty.',
                'content' => '<h2>What to Look For Under ৳80,000</h2><p>In Bangladesh, the sweet spot for students and remote freelancers sits around ৳65,000–৳80,000. Always prioritize at least 8GB upgradeable RAM, a 512GB NVMe SSD, and a Full HD IPS anti-glare panel.</p><p>The ASUS Vivobook 15 Core i5 13th Gen offers exceptional value, fast boot times, and a full 2-year official warranty.</p>',
                'pros' => ['NVMe SSD ensures fast Windows boot', 'Upgradeable RAM slot for future-proofing', '2-year official brand warranty'],
                'cons' => ['Not built for AAA heavy 3D gaming'],
                'comparison_table' => null,
                'faq_items' => [
                    ['question' => 'Is 8GB RAM enough for coding in 2027?', 'answer' => '8GB works for basic web development, though upgrading to 16GB is recommended for Docker, Android Studio, or heavy browser multitasking.'],
                ],
            ],
            [
                'cat' => 'product-review',
                'title' => 'Anker Soundcore Liberty 4 NC Review: Best ANC Earbuds Under ৳10,000?',
                'excerpt' => 'Real-world commute testing in Dhaka traffic — ANC strength, mic clarity on calls, and 50-hour battery life tested.',
                'content' => '<h2>Real-World Dhaka Traffic Test</h2><p>If you commute via CNG, metro rail, or bus in Dhaka, Active Noise Cancellation makes a night-and-day difference. The Liberty 4 NC blocks up to 98.5% of low-frequency engine rumble and offers crystal-clear voice pickup.</p>',
                'pros' => ['Impressive adaptive ANC under ৳10,000', '10-hour single-charge battery life', 'Wireless charging case & IPX4'],
                'cons' => ['Slightly glossy case scratches easily'],
                'comparison_table' => null,
                'faq_items' => [],
            ],
        ];

        foreach ($posts as $p) {
            $slug = Str::slug($p['title']);
            $post = BlogPost::updateOrCreate(
                ['slug' => $slug],
                [
                    'blog_category_id' => $bcModels[$p['cat']]->id,
                    'author_id' => $author?->id,
                    'title' => $p['title'],
                    'excerpt' => $p['excerpt'],
                    'content' => $p['content'],
                    'featured_image' => 'https://placehold.co/960x540/0B0B0B/F97316?text=' . urlencode(Str::limit($p['title'], 28, '')),
                    'featured_image_alt' => $p['title'],
                    'pros' => $p['pros'],
                    'cons' => $p['cons'],
                    'comparison_table' => $p['comparison_table'],
                    'faq_items' => $p['faq_items'],
                    'author_bio' => 'Senior Tech Reviewer at TechHaat BD covering smartphones, laptops, and audio gear tailored for Bangladeshi buyers.',
                    'reading_time_min' => 5,
                    'is_featured' => true,
                    'status' => 'published',
                    'published_at' => now()->subDays(rand(1, 10)),
                ]
            );
            $post->seoMeta()->updateOrCreate(
                ['seoable_type' => BlogPost::class, 'seoable_id' => $post->id],
                [
                    'meta_title' => Str::limit($p['title'], 60, '') . ' | TechHaat Blog',
                    'meta_description' => Str::limit($p['excerpt'], 160, ''),
                    'schema_type' => 'Article',
                    'is_indexable' => true,
                ]
            );
        }
    }
}
