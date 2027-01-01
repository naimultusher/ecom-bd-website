<?php

namespace Database\Seeders;

use App\Enums\PageFooterGroup;
use App\Models\Page;
use Illuminate\Database\Seeder;

class MandatoryPagesSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            // Footer Group 1 — About Us (9 mandatory pages)
            [
                'title' => 'About Us',
                'slug' => 'about-us',
                'template' => 'default',
                'footer_group' => PageFooterGroup::AboutUs,
                'sort_order' => 1,
                'content' => '<h2>About TechHaat BD</h2><p>TechHaat BD is Bangladesh\'s trusted destination for authentic smartphones, laptops, gadgets, gaming gear, and home appliances. Since day one, our mission has been simple: genuine products, transparent pricing in BDT, fast nationwide delivery, and dependable after-sales warranty support.</p><h3>Why Millions Trust Us</h3><ul><li>100% genuine & official warranty backed products</li><li>Same-day & express delivery inside Dhaka, 48–72 hours nationwide</li><li>Cash on Delivery, Partial COD, bKash, Nagad, and SSLCommerz EMI payments</li><li>Dedicated helpline & physical experience centers</li></ul>',
                'meta_description' => 'Learn about TechHaat BD — Bangladesh\'s trusted online tech and electronics store with official warranty and nationwide delivery.',
            ],
            [
                'title' => 'Corporate',
                'slug' => 'corporate',
                'template' => 'corporate',
                'footer_group' => PageFooterGroup::AboutUs,
                'sort_order' => 2,
                'content' => '<h2>Corporate & Bulk Procurement</h2><p>Need laptops, monitors, networking gear, office appliances, or corporate gift gadgets in bulk? Our dedicated B2B desk offers VAT invoicing, volume pricing, official warranty documentation, and priority delivery anywhere in Bangladesh.</p>',
                'meta_description' => 'Corporate IT procurement, bulk laptop and gadget orders in Bangladesh with VAT invoice and official warranty.',
            ],
            [
                'title' => 'Order Tracking',
                'slug' => 'order-tracking',
                'template' => 'order_tracking',
                'footer_group' => PageFooterGroup::AboutUs,
                'sort_order' => 3,
                'content' => '<p>Track your TechHaat BD order live using just your Bangladeshi mobile number (`01XXXXXXXXX`).</p>',
                'meta_description' => 'Track your TechHaat BD order status and courier tracking code using only your phone number.',
            ],
            [
                'title' => 'Blog',
                'slug' => 'blog',
                'template' => 'blog_redirect',
                'footer_group' => PageFooterGroup::AboutUs,
                'sort_order' => 4,
                'content' => '<p>Explore buying guides, in-depth product reviews, side-by-side comparisons, and tech tips tailored for Bangladesh.</p>',
                'meta_description' => 'TechHaat BD Blog — Smartphone reviews, buying guides, comparisons, and tech tips in Bangladesh.',
            ],
            [
                'title' => 'Press Coverage',
                'slug' => 'press-coverage',
                'template' => 'default',
                'footer_group' => PageFooterGroup::AboutUs,
                'sort_order' => 5,
                'content' => '<h2>Press Coverage & Media</h2><p>TechHaat BD has been featured across leading Bangladeshi technology portals, business dailies, and national media for pioneering transparent online tech retail and AI-assisted customer service.</p><p>For media inquiries, email <strong>press@techhaatbd.com</strong>.</p>',
                'meta_description' => 'TechHaat BD news, press releases, and media coverage across Bangladesh.',
            ],
            [
                'title' => 'Careers',
                'slug' => 'careers',
                'template' => 'default',
                'footer_group' => PageFooterGroup::AboutUs,
                'sort_order' => 6,
                'content' => '<h2>Build the Future of Commerce in Bangladesh</h2><p>We are always looking for passionate engineers, product specialists, customer success heroes, logistics coordinators, and digital marketers. Send your CV to <strong>careers@techhaatbd.com</strong> with the role title in the subject line.</p>',
                'meta_description' => 'Join TechHaat BD. Explore open careers in engineering, retail, logistics, and marketing in Dhaka.',
            ],
            [
                'title' => 'Complaint / Advice',
                'slug' => 'complaint-advice',
                'template' => 'complaint_advice',
                'footer_group' => PageFooterGroup::AboutUs,
                'sort_order' => 7,
                'content' => '<p>Facing an issue with your order, delivery, or product? Or have an idea to make TechHaat BD better? Submit your complaint or advice below — our management team reviews every submission directly.</p>',
                'meta_description' => 'Submit a complaint, feedback, or suggestion directly to the TechHaat BD customer care management team.',
            ],
            [
                'title' => 'Contact Us',
                'slug' => 'contact-us',
                'template' => 'contact_us',
                'footer_group' => PageFooterGroup::AboutUs,
                'sort_order' => 8,
                'content' => '<p>Have a question about a product, warranty, or order? Reach out to our helpline, visit any showroom, or send us a message below.</p>',
                'extra_data' => [
                    'showrooms' => [
                        ['name' => 'Jamuna Future Park Outlet', 'address' => 'Level 4, Block A, Shop 18, Kuril, Dhaka-1229', 'phone' => '01700-000101', 'hours' => '11:00 AM – 8:30 PM (Closed Wednesday)'],
                        ['name' => 'Bashundhara City Flagship', 'address' => 'Level 6, Block C, Shop 42, Panthapath, Dhaka-1215', 'phone' => '01700-000102', 'hours' => '10:30 AM – 8:30 PM (Closed Tuesday)'],
                        ['name' => 'Multiplan Center Branch', 'address' => 'Level 3, Shop 314, New Elephant Road, Dhaka-1205', 'phone' => '01700-000103', 'hours' => '10:00 AM – 8:00 PM (Closed Tuesday)'],
                    ],
                ],
                'meta_description' => 'Contact TechHaat BD helpline, WhatsApp support, or visit our Dhaka showrooms.',
            ],
            [
                'title' => 'FAQs',
                'slug' => 'faqs',
                'template' => 'faqs',
                'footer_group' => PageFooterGroup::AboutUs,
                'sort_order' => 9,
                'content' => '<p>Find quick answers to the most common questions about ordering, delivery charges, Cash on Delivery, EMI, and warranty claims in Bangladesh.</p>',
                'extra_data' => [
                    'faqs' => [
                        ['question' => 'How long does delivery take inside and outside Dhaka?', 'answer' => 'Inside Dhaka delivery takes 24–48 hours (same-day express available in selected areas). Sub-Dhaka (Savar, Gazipur, Narayanganj) takes 1–2 days, and outside Dhaka nationwide takes 2–4 working days.'],
                        ['question' => 'Do I need to create an account to place an order?', 'answer' => 'No! We support single-page guest checkout. Simply enter your name, Bangladeshi mobile number, district, thana, and delivery address.'],
                        ['question' => 'How does Partial Cash on Delivery (Partial COD) work?', 'answer' => 'For outside Dhaka orders or high-value gadgets, you can pay only the delivery charge (or configurable advance) online via bKash, Nagad, or SSLCommerz, and pay the remaining amount in cash upon receiving the parcel.'],
                        ['question' => 'How can I track my order?', 'answer' => 'Visit our Order Tracking page and enter the mobile number you used during checkout. You will see the live order status timeline and courier tracking code.'],
                        ['question' => 'Are all products authentic with official warranty?', 'answer' => 'Yes. Every product clearly specifies its warranty coverage (Official Brand Warranty or Replacement Guarantee) on the product page and invoice.'],
                        ['question' => 'What is the delivery charge?', 'answer' => 'Standard delivery is ৳70 inside Dhaka, ৳100 in Sub-Dhaka, and ৳130 outside Dhaka. Free delivery coupons and promotional campaigns are also available periodically.'],
                    ],
                ],
                'meta_description' => 'Frequently asked questions about TechHaat BD delivery, payment methods, COD, EMI, and warranty.',
            ],

            // Footer Group 2 — Policy (8 mandatory pages)
            [
                'title' => 'Privacy Policy',
                'slug' => 'privacy-policy',
                'template' => 'default',
                'footer_group' => PageFooterGroup::Policy,
                'sort_order' => 1,
                'content' => '<h2>Privacy Policy</h2><p>We respect your privacy and protect your personal data (name, phone number, email, and shipping address). Information collected during checkout or inquiry submission is used solely to fulfill orders, provide courier updates, process payments securely, and prevent fraudulent orders.</p>',
                'meta_description' => 'Read TechHaat BD\'s privacy policy on how customer data is collected, secured, and used.',
            ],
            [
                'title' => 'EMI and Payment Policy',
                'slug' => 'emi-and-payment-policy',
                'template' => 'default',
                'footer_group' => PageFooterGroup::Policy,
                'sort_order' => 2,
                'content' => '<h2>EMI & Payment Policy</h2><p>We accept Cash on Delivery (COD), Partial COD, bKash, Nagad, Visa/MasterCard/Amex cards, and bank transfers via SSLCommerz. Up to 36 months EMI facility is available on eligible products with participating Bangladeshi banks.</p>',
                'meta_description' => 'EMI plans, bKash, Nagad, SSLCommerz, COD, and Partial COD payment policies at TechHaat BD.',
            ],
            [
                'title' => 'Warranty Policy',
                'slug' => 'warranty-policy',
                'template' => 'default',
                'footer_group' => PageFooterGroup::Policy,
                'sort_order' => 3,
                'content' => '<h2>Warranty Policy</h2><p>All official products carry manufacturer warranty serviceable at authorized brand service centers across Bangladesh. Keep your original TechHaat BD printed invoice and intact product box to claim warranty service smoothly. Physical damage, liquid damage, and burn cases are excluded.</p>',
                'meta_description' => 'Official warranty coverage, claim process, and exclusions for products purchased from TechHaat BD.',
            ],
            [
                'title' => 'Exchange Policy',
                'slug' => 'exchange-policy',
                'template' => 'default',
                'footer_group' => PageFooterGroup::Policy,
                'sort_order' => 4,
                'content' => '<h2>Exchange Policy</h2><p>Upgrade your eligible smartphone, laptop, or gadget through our Exchange Facility. Bring your old device with original box/charger and NID copy to any Dhaka outlet for instant valuation and credit toward your new purchase.</p>',
                'meta_description' => 'Exchange your old smartphone or laptop for instant discount credit at TechHaat BD.',
            ],
            [
                'title' => 'Delivery Policy',
                'slug' => 'delivery-policy',
                'template' => 'default',
                'footer_group' => PageFooterGroup::Policy,
                'sort_order' => 5,
                'content' => '<h2>Delivery Policy</h2><p>We deliver to all 64 districts of Bangladesh via trusted courier partners including Steadfast, Pathao, RedX, Paperfly, eCourier, and Carrybee. Standard rates: Inside Dhaka ৳70, Sub-Dhaka ৳100, Outside Dhaka ৳130 (specific remote thanas may carry an override rate).</p>',
                'meta_description' => 'Nationwide delivery timelines, courier partners, and shipping charges across 64 districts of Bangladesh.',
            ],
            [
                'title' => 'Pre-Order Policy',
                'slug' => 'pre-order-policy',
                'template' => 'default',
                'footer_group' => PageFooterGroup::Policy,
                'sort_order' => 6,
                'content' => '<h2>Pre-Order Policy</h2><p>Pre-order upcoming flagship smartphones and exclusive tech items with a small refundable booking advance. Estimated arrival dates are communicated on each product page and confirmed by SMS/WhatsApp once stock arrives in Dhaka.</p>',
                'meta_description' => 'Terms, advance booking rules, and delivery estimates for pre-orders at TechHaat BD.',
            ],
            [
                'title' => 'Refund Policy',
                'slug' => 'refund-policy',
                'template' => 'default',
                'footer_group' => PageFooterGroup::Policy,
                'sort_order' => 7,
                'content' => '<h2>Refund Policy</h2><p>Approved refunds for cancelled or returned prepaid orders are processed within 5–7 working days via the original payment method (bKash, Nagad, or SSLCommerz bank reversal). COD refunds are transferred via bKash/Nagad or bank transfer after product inspection.</p>',
                'meta_description' => 'Refund timelines and payout methods for cancelled or returned orders at TechHaat BD.',
            ],
            [
                'title' => 'Return Policy',
                'slug' => 'return-policy',
                'template' => 'default',
                'footer_group' => PageFooterGroup::Policy,
                'sort_order' => 8,
                'content' => '<h2>Return Policy</h2><p>If you receive a defective, damaged, or wrong item, please notify us within 48 hours of delivery with an unboxing video/photo. Products must be unused, in original packaging, with all accessories and invoice intact for hassle-free replacement or return.</p>',
                'meta_description' => '7-day replacement and return policy for damaged, defective, or incorrect items at TechHaat BD.',
            ],
        ];

        foreach ($pages as $data) {
            $metaDesc = $data['meta_description'];
            unset($data['meta_description']);

            $page = Page::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, [
                    'is_system' => true,
                    'status' => 'published',
                ])
            );

            $page->seoMeta()->updateOrCreate(
                ['seoable_type' => Page::class, 'seoable_id' => $page->id],
                [
                    'meta_title' => $page->title . ' | TechHaat BD',
                    'meta_description' => $metaDesc,
                    'schema_type' => $page->template === 'faqs' ? 'FAQPage' : 'WebPage',
                    'is_indexable' => true,
                ]
            );
        }
    }
}
