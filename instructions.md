# Master Project Specification: Full-Stack Bangladeshi E-Commerce Platform (Next.js/React + Laravel)

Act as a Senior Full-Stack Software Architect and UI/UX Engineer. Build a complete, production-ready **Bangladeshi E-Commerce Web Application** with a **React (Next.js App Router)** storefront and a **Laravel** backend + **Admin Panel**.

Follow every architectural, functional, visual, and localization requirement below strictly. Do not skip features or use placeholder logic for core flows.

---

## 1. Tech Stack & Architecture

- **Frontend (Storefront):** React with **Next.js (App Router, SSR/ISR)** for strong e-commerce & blog SEO, **Tailwind CSS**, **Zustand** (or Redux Toolkit) for cart/UI state, **TanStack Query** & **Axios** for API communication.
- **Backend (API & Core):** **Laravel 11/12**, **Laravel Sanctum** for authentication, **MySQL** database, **Redis** for caching & **Laravel Queues/Jobs** (for WhatsApp alerts, SMS, AI Voice Calls, and Courier webhooks).
- **Admin Panel:** Clean, ultra-smooth **Laravel FilamentPHP** (or dedicated React Admin) styled strictly to match the storefront's exact brand color palette and design language.
- **Performance & Mobile-First:** Optimize for Bangladeshi mobile users (85–90% mobile traffic): responsive mobile-first layouts, sticky mobile bottom navigation bar, WebP image optimization, lazy loading, and fast TTFB.

---

## 2. Strict Visual Design System & Color Palette (Storefront + Admin Panel)

Apply this exact design language consistently across **both the Frontend Storefront and the Admin Panel**:

- **Header, Footer & Admin Sidebar:** Deep Black (`#0B0B0B` / `#111111`) with crisp white text and clean icons.
- **Primary Brand Accent:** Vibrant Orange (`#F97316`, hover `#EA580C`) for primary CTAs (`Shop Now`, `Search`, `Send to Courier`, `Print Invoice`, `Save`), cart badges, active pagination squares, and active toggle switches.
- **Signature Accent Gradient:** Orange-to-Purple gradient (`linear-gradient(90deg, #F97316, #7C3AED)`) for two-tone section headings (e.g., `Featured` in black + `Categories` in gradient), special header CTA pill button, and AI feature highlights.
- **Canvas & Cards:** Pure White (`#FFFFFF`) storefront background; clean soft off-white (`#F8F9FA`) workspace canvas with pure white (`#FFFFFF`) rounded cards (`rounded-xl`, `1px solid #E5E7EB`) in the Admin Panel.
- **Badges & Pills:**
  - Discount / Save / In Stock / Delivered / Paid: Soft Mint Green (`#DCFCE7` bg, `#16A34A` text).
  - Active Category Filter Tabs: Solid Black (`#111111` bg, white text) with light gray inactive pills.
  - Pending / Partial COD: Soft Amber; Shipped: Soft Blue; Cancelled / Returned / Blocked: Soft Rose/Red.
- **Homepage SEO Info Cards:** Soft pastel-tinted rounded cards (warm cream `#FFF7ED`, soft blue `#EFF6FF`, soft pink `#FEF2F2`, soft green `#F0FDF4`).
- **Typography:** Clean modern sans-serif (`Plus Jakarta Sans` / `Inter` with Bangla font fallback like `Hind Siliguri`).

---

## 3. Frontend Storefront — Page-by-Page Requirements

### 3.1 Global Header & Footer
- **Top Black Navbar:** Brand logo (left), pill-shaped white search bar with circular orange search button and Bangla/Banglish fuzzy search support (center), quick nav links (`Blog`, `Pre-Order`, `Offers`, gradient CTA pill button), Compare/Wishlist, Cart with orange badge, and User Account icon (right).
- **Category Sub-Navbar:** Clean white horizontal category menu bar directly under the black header.
- **Rich Dark Black Footer:** Brand logo, helpline number, email, app badges, physical store locations, **About Us** link column (9 links), **Policy** link column (8 links), green WhatsApp button + social links, bottom SEO brand/category quick-link directory, and a **floating AI Shopping Chatbot widget** at bottom-right.

### 3.2 Homepage
1. **Hero Bento Grid:** 2-column layout — Left wide auto-playing hero slider (~70% width) + Right 2 stacked promotional banners (~30% width).
2. **Trust / USP Strip:** Rounded light bar with 5 icon highlights (e.g., EMI Facility, Fastest Delivery, Exchange Facility, Best Price, Official Warranty).
3. **Featured Categories:** 2 rows × 8 columns (16 compact icon + label category tiles).
4. **Happy Hour / Flash Sale Section:** Full-width soft warm-tinted banner with live countdown timer on the left and horizontal scrollable flash-deal product cards with orange action buttons on the right.
5. **Tabbed Category Product Carousels:** Multiple sections (e.g., Exclusive, Computers, Appliances, Featured Products) each featuring a two-tone orange-purple gradient title, black/gray filter pill tabs, and a 5-column horizontal product card slider with prev/next arrows.
6. **Mid-Page Full-Width Promo Banner:** High-contrast wide campaign/exchange banner.
7. **Homepage SEO Bento Grid (2×3):** 5 pastel-tinted SEO content cards + 1 dark visual highlight card in the top-center.

### 3.3 Shop / Product Archive Page
- Full-width rounded category/brand banner, breadcrumb, bold `H1` title, and 2-line SEO intro.
- **2-Column Layout:**
  - **Left Filter Sidebar:** Price Range filter (Min/Max inputs + orange apply button + orange slider) + collapsible attribute checkbox groups (Storage, Color, Size, RAM, Stock Status, Brand, etc.) with internal search inputs for long lists (slide-in drawer on mobile).
  - **Right Product Grid:** Top bar with total product count + `Sort By` dropdown; 3-column product card grid (image, title, bold `৳` BDT price, strikethrough regular price, mint green save badge, `Buy Now` / `Add to Cart` + compare/wishlist buttons); pagination bar with orange active square.
- **Bottom Archive SEO & FAQ Block:** Long-form SEO buying guide content + FAQ accordion connected to `FAQPage` JSON-LD Schema.

### 3.4 Single Product Page
- **Top 2-Column Hero:**
  - **Left:** Large product image with zoom/lightbox, thumbnail gallery strip below, and a compact promo banner underneath.
  - **Right (Buy Box):** Brand name + orange `Add to Compare` link, bold `H1` title, bold `৳` Cash Price, strikethrough regular price, mint green save pill, `In Stock` badge, SKU code, variant selector pills (Size/Color/Type/Storage), Quantity stepper (`- 1 +`), side-by-side vibrant orange **`Shop Now`** (direct checkout) and bordered **`Add To Cart`** buttons, side-by-side soft-tinted **Helpline Call** and **Messenger / WhatsApp** quick-chat buttons, and delivery timescale note.
- **Details + Sidebar (70% / 30%):**
  - **Left:** Sticky jump tabs with orange active pill (`Specification`, `Description`, `Warranty`, `Q&A`, `Reviews`), 2-column bordered Specification table, rich SEO Description, Warranty section, **`Questions (Q&A)`** card with `Ask Question` modal, and **`Reviews`** card supporting verified buyer badges + customer photo uploads.
  - **Right Sticky Sidebar:** `Recently Viewed` product cards.
- **Bottom:** Full-width promo banner + 5-column `Related Products` carousel.

### 3.5 Blog Archive & Single Blog Pages (SEO-Optimized)
- **Dedicated Black Blog Header:** Blog logo, blog category menu (`Buying Guides`, `Product Review`, `Comparisons`, `Tips & Tricks`, etc.), and orange-bordered **`Shop`** button returning to the store.
- **2-Column Layout (70% Main + 30% Sticky Right Sidebar):**
  - **Sidebar (Shared):** Promo banner, Blog Search input with orange button, **`Trending Products`** widget (linking directly to store product pages), and **`Recent Posts`** widget.
  - **Blog Archive:** 2-column post card grid (16:9 thumbnail, orange category tag, bold title, date, excerpt, `READ MORE →`) + orange pagination.
  - **Single Blog Post:** Featured image, `H1` title, author & date, structured rich content, **orange-header Pros/Cons & Comparison tables**, FAQ section, Author Bio box, Previous/Next links, and 2-column `Related Posts`.

### 3.6 Bangladeshi Checkout & Phone-Number Order Tracking
- **Guest Single-Page Checkout:** No account required. Collects Name, Bangladeshi Phone (`01XXXXXXXXX` validated & normalized), **District → Thana dropdowns** (auto-calculating Inside Dhaka, Sub-Dhaka, and Outside Dhaka delivery charges with per-thana override support), Address, and Order Note.
- **Dynamic Payment Methods:** Renders only payment methods enabled in the Admin Panel (`COD`, `Partial COD` where customer pays delivery charge or configurable advance online and remaining as COD, `SSLCommerz`, `bKash`, `Nagad`).
- **Coupon Support:** Supports `fixed`, `percentage` (with max cap), and `free_delivery` coupons with expiry, min order, and per-phone usage limits.
- **Incomplete / Abandoned Checkout Tracking:** Debounced API saves partial checkout data (`session_id`, name, phone, district/thana, cart items) as soon as the user enters their phone number; automatically marks it `converted` when the order is placed.
- **Phone-Number-Only Order Tracking (`/order-tracking`):** Customers can track their orders using **only their phone number** (order number optional). Displays recent orders with a visual status timeline (`Pending → Confirmed → Processing → Shipped → Delivered`), courier name & tracking code, items, paid/due amounts, while masking full street address for privacy.

---

## 4. Mandatory Dynamic CMS Pages & Inquiries

Build a **Dynamic Page Manager (CMS)** in the Admin Panel to edit content, toggle Publish/Draft, assign footer column (`about_us`, `policy`, `none`), reorder, manage SEO Meta + Schema, and **create unlimited new custom pages**. Pre-seed these exact **17 mandatory pages**:

- **Footer Group 1 — About Us:**
  1. About Us
  2. Corporate
  3. Order Tracking *(interactive phone-based tracker)*
  4. Blog *(links to blog archive)*
  5. Press Coverage
  6. Careers
  7. Complaint / Advice *(interactive form)*
  8. Contact Us *(interactive form + showroom locations)*
  9. FAQs *(interactive accordion + `FAQPage` JSON-LD schema)*
- **Footer Group 2 — Policy:**
  1. Privacy Policy
  2. EMI and Payment Policy
  3. Warranty Policy
  4. Exchange Policy
  5. Delivery Policy
  6. Pre-Order Policy
  7. Refund Policy
  8. Return Policy

- **Contact & Complaint Form Inbox:** All submissions from `Contact Us`, `Complaint / Advice`, and `Corporate` forms must be saved in an `inquiries` table and viewable inside the Admin Panel with unread badges, type filters, status workflow (`New → In Progress → Resolved`), internal admin notes, and one-click Call/WhatsApp buttons.

---

## 5. AI, Automation, Courier, Payment & Marketing Integrations (100% Admin-Controlled)

Store all integration configs in a unified `integration_settings` table using **Laravel `encrypted:array` casting** for `credentials` (API keys, secrets, passwords) and a separate `public_config` JSON column for safe frontend data. Expose only safe, active configs via a cached `GET /api/store-config` endpoint (never leak credentials). Every integration below must be **configurable and toggleable (On/Off) directly from the Admin Panel without editing `.env` or code**:

1. **AI Shopping Assistant Chatbot (Frontend + Admin Control):**
   - Customers chat on the frontend (Bangla, Banglish, or English); the backend queries real **in-stock products** based on budget, category, and needs, returning structured recommendations with product cards, price, and direct links.
   - Admin controls: Global **On/Off toggle**, AI Provider & Model selector (Gemini / OpenAI), encrypted API Key, System Prompt / store policy instructions, welcome message, theme accent/position, and per-session rate limit.
2. **Dynamic Payment Gateway Control (Full SSLCommerz + COD + Partial COD + MFS):**
   - Individual **On/Off toggles** for `COD`, `Partial COD` (with configurable advance amount rule), `SSLCommerz`, `bKash`, and `Nagad`. Disabling a method immediately hides it from checkout.
   - Full **SSLCommerz** Admin Panel config: Enable/Disable toggle, **Sandbox / Live mode** switch, `Store ID`, `Store Password`, currency (`BDT`), and auto-generated `Success`, `Fail`, `Cancel`, and `IPN` URLs. Include server-to-server `val_id` verification and idempotent callback handling.
3. **All Bangladeshi Courier Companies — Multi-Courier Hub (One-Click API Transfer):**
   - Adapter-based architecture supporting **Steadfast, Pathao, RedX, Paperfly, eCourier, and Carrybee**.
   - Admin controls: Individual **On/Off toggles**, Sandbox/Live switch, encrypted API Key/Secret/Client ID/Store ID per courier, and default courier selection.
   - **One-Click Transfer:** From the Admin Order Dashboard (single or bulk), select orders, pick a courier, and transfer parcel details (customer name, phone, address, COD due amount, weight) via API in **one click**, auto-saving `courier_consignment_id` and `courier_tracking_code`, plus webhook sync for live delivery statuses.
4. **Automated AI Voice Call Order Confirmation:**
   - Upon new order placement, dispatch a Laravel Queue job to trigger an automated **Bangla AI voice call** to the customer reading order details and asking for confirmation (via voice response or DTMF keypress: `1` to confirm, `2` to cancel).
   - Handle the voice provider's webhook to automatically update the order status (`confirmed` / `cancelled`) and save call logs/recordings in the Admin Panel. Include Admin On/Off toggle and API settings.
5. **Instant Admin WhatsApp New Order Notification:**
   - Connect via Meta WhatsApp Cloud API (or configurable WhatsApp API gateway) managed from the Admin Panel (On/Off toggle, API token, phone ID, recipient admin WhatsApp number).
   - Immediately on every new order (via Queue), send a formatted WhatsApp message to the Admin containing: Order Number, Customer Name, Phone, Full Address, Product Name(s), **Direct Product URL(s)**, Variant, Quantity, Subtotal, Delivery Charge, Paid Amount, and COD Due Amount.
6. **Bangladeshi SMS Gateway Hub (Order Confirmation SMS & Bulk SMS Marketing):**
   - Adapter support for popular Bangladeshi SMS gateways (**SSL Wireless, BulkSMSBD, MimSMS, Alpha SMS, GreenWeb**) with Admin Panel On/Off toggle, API Key, and Sender ID.
   - Automated transactional SMS on Order Placed, Confirmed, Shipped, and Delivered using customizable templates (`{customer_name}`, `{order_number}`, `{tracking_code}`).
   - **SMS Marketing Module:** Filter customers (All, by District, Repeat Buyers), compose/save templates, send bulk promotional SMS via Queue, and view SMS balance & delivery logs.
7. **Professional Printable Invoice Generator:**
   - Generate clean, branded invoices with store logo, order number, barcode/QR code, customer & shipping info, itemized breakdown, discount, delivery charge, paid amount, and COD due amount.
   - Support **A4 Print**, **80mm Thermal POS Receipt**, **PDF Download**, and **Bulk Invoice + Shipping Label Print**.
8. **Comprehensive SEO Engine (Products, Blogs, Categories & CMS Pages):**
   - Use a polymorphic `seo_metas` table (`seoable_type`, `seoable_id`) attached to **Products, Categories, Blog Posts, and CMS Pages**.
   - Admin SEO panel fields: Meta Title (60-char counter + live Google SERP preview), Meta Description (160-char counter), Focus Keywords, Custom URL Slug, Canonical URL, `is_indexable` (`index/noindex`) toggle, Image Alt Text, Open Graph (OG) tags, and **JSON-LD Schema Markup** (auto-generating `Product` with BDT `Offer` + `AggregateRating` from reviews, `Article`, `FAQPage`, `BreadcrumbList`, plus a custom JSON-LD editor).
   - Auto-updating `/sitemap.xml` and `robots.txt`.

---

## 6. Complete Admin Panel Modules (Smooth & Clean UX)

1. **Dashboard:** Today's & monthly KPIs (Orders, Revenue, Pending, Delivered, Returned, Paid vs COD Due), Low-Stock alerts, Sales charts, Top Products.
2. **Orders & Fulfillment:** Status tabs, **instant search by Customer Phone Number** (full number, `+880`, or last 4–6 digits showing all orders & return history), Courier Fraud/Success-Rate badge, One-Click Multi-Courier Send, Professional Invoice & Thermal Label Print, Manual Order entry (for WhatsApp/FB orders), and **Incomplete Orders** follow-up tab with 1-click convert.
3. **Products & Inventory:** Product + Variant CRUD, Bangla/Banglish `search_keywords`, Category/Brand manager, Bulk Price/Stock editor, Q&A & Photo Review moderation, Product SEO tab.
4. **Customers & Fraud Control:** Customer order/return analytics, one-click Phone & IP blocklist (`is_blocked`).
5. **Blog & Dynamic Pages (CMS):** Blog post & category manager, Dynamic Page manager (17 mandatory + custom pages), Homepage banners/flash-sale/coupon manager.
6. **Customer Inquiries:** Contact Us, Complaint/Advice, and Corporate form submissions with unread counter, status updates, and quick WhatsApp/Call actions.
7. **Marketing & Communications:** SMS Marketing campaigns, Automated SMS templates, WhatsApp Alert logs, AI Voice Call logs, Meta Pixel & Conversion API (CAPI) settings.
8. **Payments & Reports:** Transaction logs (`payments` table), COD reconciliation, Excel/CSV exports.
9. **Integrations, Delivery Zones & RBAC:** Unified Integration Settings (Payments, Couriers, AI Chatbot, AI Voice, WhatsApp, SMS), District-Thana delivery charge manager, and Role-Based Access Control (`Super Admin`, `Order Manager`, `Warehouse Staff`, `Content/SEO Writer`).

---

## 7. Security, Data Integrity & Execution Plan

- Normalize all Bangladeshi phone numbers to `01XXXXXXXXX` on save/search.
- Use `DB::transaction()` with `lockForUpdate()` on products/variants during checkout to prevent overselling; always compute prices, coupons, and delivery charges server-side.
- Rate-limit public endpoints (`/api/checkout`, `/api/inquiries`, `/api/orders/track`, `/api/chatbot`).
- **Build in clean, verifiable phases:**
  1. Project scaffolding (Laravel API + FilamentPHP Admin + Next.js App Router) & complete Database Migrations + Seeders (64 Districts/Thanas, 17 Mandatory Pages, Default Integration Settings).
  2. Core Backend APIs (Catalog, Search, Checkout/Partial COD, Guest Phone Tracking, Incomplete Orders, Inquiries, SEO/CMS, Dynamic Store Config).
  3. Integration Services & Queued Jobs (SSLCommerz, Multi-Courier Hub, AI Shopping Chatbot, WhatsApp Admin Alert, BD SMS Gateways, AI Voice Call Webhook, Printable Invoices).
  4. Admin Panel UI styled strictly in the Black / White / `#F97316` Orange theme.
  5. Next.js Storefront implementing every page layout (Homepage, Shop/Archive, Single Product, Blog Archive/Single, Checkout, Phone Order Tracking, CMS Pages, Floating AI Chatbot) with full SSR SEO & JSON-LD Schema Markup.

Begin by presenting the complete folder structure and confirming Phase 1 before generating code step by step.