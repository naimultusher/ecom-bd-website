import Link from "next/link";
import {
  BadgePercent,
  CreditCard,
  RefreshCw,
  ShieldCheck,
  Truck,
} from "lucide-react";
import { serverFetch } from "@/lib/api";
import { CategoryIcon } from "@/components/ui/CategoryIcon";
import { HeroBento } from "@/components/home/HeroBento";
import { FlashSaleSection } from "@/components/home/FlashSaleSection";
import { TabbedProductCarousel } from "@/components/home/TabbedProductCarousel";
import type { Banner, Category, ProductCardData } from "@/types";

interface HomePayload {
  hero_sliders: Banner[];
  hero_side_top: Banner | null;
  hero_side_bottom: Banner | null;
  mid_page_banner: Banner | null;
  featured_categories: Category[];
  flash_sale: {
    id: number;
    title: string;
    subtitle?: string | null;
    badge_text?: string | null;
    ends_at: string;
    items: ProductCardData[];
  } | null;
  sections: {
    exclusive: ProductCardData[];
    smartphones: ProductCardData[];
    laptops: ProductCardData[];
    audio: ProductCardData[];
    featured: ProductCardData[];
  };
}

export default async function HomePage() {
  const data = await serverFetch<HomePayload>("/home", 60);

  const uspItems = [
    { icon: CreditCard, title: "EMI Facility", desc: "Up to 36 months" },
    { icon: Truck, title: "Fastest Delivery", desc: "24–48h in Dhaka" },
    { icon: RefreshCw, title: "Exchange Facility", desc: "Instant credit" },
    { icon: BadgePercent, title: "Best Price", desc: "Genuine BD deals" },
    { icon: ShieldCheck, title: "Official Warranty", desc: "100% authentic" },
  ];

  return (
    <div>
      {/* 1. Hero Bento Grid (70/30) */}
      <HeroBento
        sliders={data?.hero_sliders ?? []}
        sideTop={data?.hero_side_top}
        sideBottom={data?.hero_side_bottom}
      />

      {/* 2. Trust / USP Strip */}
      <section className="max-w-7xl mx-auto px-4 mt-6">
        <div className="bg-[#F8F9FA] border border-gray-200 rounded-2xl px-4 py-4 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
          {uspItems.map((u) => {
            const Icon = u.icon;
            return (
              <div key={u.title} className="flex items-center gap-3">
                <div className="w-10 h-10 rounded-xl bg-orange-100 text-[#F97316] flex items-center justify-center shrink-0">
                  <Icon className="w-5 h-5" />
                </div>
                <div>
                  <p className="text-xs md:text-sm font-bold text-[#111111] leading-tight">
                    {u.title}
                  </p>
                  <p className="text-[11px] text-gray-500">{u.desc}</p>
                </div>
              </div>
            );
          })}
        </div>
      </section>

      {/* 3. Featured Categories (2 rows x 8 columns = 16 tiles) */}
      <section className="max-w-7xl mx-auto px-4 mt-12">
        <div className="flex items-center justify-between mb-5">
          <h2 className="text-2xl font-extrabold tracking-tight text-[#111111]">
            Featured <span className="text-brand-gradient">Categories</span>
          </h2>
          <Link href="/shop" className="text-xs font-bold text-[#F97316] hover:underline">
            All Categories →
          </Link>
        </div>
        <div className="grid grid-cols-4 sm:grid-cols-4 md:grid-cols-8 gap-3">
          {(data?.featured_categories ?? []).slice(0, 16).map((cat) => {
            const hasRealThumbnail =
              Boolean(cat.image) && !String(cat.image).includes("placehold.co");
            return (
              <Link
                key={cat.id}
                href={`/shop/${cat.slug}`}
                className="group bg-white border border-gray-200 hover:border-[#F97316] rounded-2xl p-3 flex flex-col items-center text-center gap-2 transition"
              >
                <div className="w-11 h-11 rounded-xl bg-[#F8F9FA] group-hover:bg-orange-50 text-[#111111] group-hover:text-[#F97316] flex items-center justify-center transition overflow-hidden">
                  {hasRealThumbnail ? (
                    <img
                      src={cat.image!}
                      alt={cat.name}
                      className="w-full h-full object-cover"
                    />
                  ) : (
                    <CategoryIcon name={cat.icon} className="w-5 h-5" />
                  )}
                </div>
                <span className="text-[11px] font-semibold text-gray-800 line-clamp-1">
                  {cat.name}
                </span>
              </Link>
            );
          })}
        </div>
      </section>

      {/* 4. Happy Hour / Flash Sale Section */}
      {data?.flash_sale && <FlashSaleSection flashSale={data.flash_sale} />}

      {/* 5. Tabbed Category Product Carousels */}
      {data?.sections && (
        <>
          <TabbedProductCarousel
            blackTitle="Exclusive"
            gradientTitle="Collections"
            viewAllHref="/shop"
            tabs={[
              { key: "exclusive", label: "Exclusive", products: data.sections.exclusive },
              { key: "smartphones", label: "Smartphones", products: data.sections.smartphones },
              { key: "laptops", label: "Laptops", products: data.sections.laptops },
            ]}
          />

          <TabbedProductCarousel
            blackTitle="Audio &"
            gradientTitle="Featured Deals"
            viewAllHref="/shop/earbuds"
            tabs={[
              { key: "featured", label: "Best Sellers", products: data.sections.featured },
              { key: "audio", label: "Earbuds & Speakers", products: data.sections.audio },
            ]}
          />
        </>
      )}

      {/* 6. Mid-Page Full-Width Promo Banner */}
      {data?.mid_page_banner && (
        <section className="max-w-7xl mx-auto px-4 mt-12">
          <Link
            href={data.mid_page_banner.link_url || "/shop"}
            className="block relative rounded-3xl overflow-hidden bg-[#0B0B0B]"
          >
            <img
              src={data.mid_page_banner.image}
              alt={data.mid_page_banner.title}
              className="w-full h-44 md:h-56 object-cover opacity-85"
            />
            <div className="absolute inset-0 bg-gradient-to-r from-black/80 via-black/40 to-transparent flex flex-col justify-center px-6 md:px-12">
              <span className="text-xs font-bold uppercase tracking-widest text-[#F97316]">
                Exchange & Save
              </span>
              <h3 className="text-2xl md:text-4xl font-extrabold text-white mt-1 max-w-xl">
                {data.mid_page_banner.title}
              </h3>
              <p className="text-xs md:text-sm text-gray-200 mt-1.5 max-w-lg">
                {data.mid_page_banner.subtitle}
              </p>
              <span className="mt-4 w-fit bg-[#F97316] hover:bg-[#EA580C] text-white text-xs md:text-sm font-bold px-6 py-2.5 rounded-full">
                {data.mid_page_banner.cta_text || "Shop Now"}
              </span>
            </div>
          </Link>
        </section>
      )}

      {/* 7. Homepage SEO Bento Grid (2x3: 5 pastel cards + 1 dark center highlight) */}
      <section className="max-w-7xl mx-auto px-4 mt-12">
        <h2 className="text-2xl font-extrabold tracking-tight text-[#111111] mb-5">
          Why Shop at <span className="text-brand-gradient">TechHaat BD</span>
        </h2>
        <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div className="rounded-3xl bg-[#FFF7ED] border border-orange-100 p-6">
            <h3 className="text-lg font-extrabold text-[#111111]">Official Warranty Tech</h3>
            <p className="text-sm text-gray-600 mt-2 leading-relaxed">
              Every smartphone, laptop, and accessory comes with genuine invoice documentation and authorized service center warranty across Bangladesh.
            </p>
          </div>
          <div className="rounded-3xl bg-[#0B0B0B] text-white p-6 flex flex-col justify-between">
            <div>
              <span className="text-[11px] font-bold uppercase tracking-wider text-[#F97316]">
                AI-Powered Shopping
              </span>
              <h3 className="text-xl font-extrabold mt-1">
                Ask in Bangla, Banglish or English
              </h3>
              <p className="text-sm text-gray-300 mt-2">
                Our AI Shopping Assistant searches live in-stock inventory to match your exact budget and needs instantly.
              </p>
            </div>
            <Link href="/shop" className="mt-4 text-xs font-bold text-[#F97316] hover:underline">
              Explore Catalog →
            </Link>
          </div>
          <div className="rounded-3xl bg-[#EFF6FF] border border-blue-100 p-6">
            <h3 className="text-lg font-extrabold text-[#111111]">64-District Delivery</h3>
            <p className="text-sm text-gray-600 mt-2 leading-relaxed">
              Fast dispatch via Steadfast, Pathao, RedX, Paperfly, eCourier, and Carrybee with live phone-number order tracking.
            </p>
          </div>
          <div className="rounded-3xl bg-[#FEF2F2] border border-rose-100 p-6">
            <h3 className="text-lg font-extrabold text-[#111111]">Flexible Payments</h3>
            <p className="text-sm text-gray-600 mt-2 leading-relaxed">
              Pay via Cash on Delivery, Partial COD (advance delivery fee), SSLCommerz cards, bKash, or Nagad with up to 36 months EMI.
            </p>
          </div>
          <div className="rounded-3xl bg-[#F0FDF4] border border-green-100 p-6">
            <h3 className="text-lg font-extrabold text-[#111111]">Hassle-Free Returns</h3>
            <p className="text-sm text-gray-600 mt-2 leading-relaxed">
              7-day replacement guarantee for defective or wrong items plus dedicated complaint resolution direct to management.
            </p>
          </div>
          <div className="rounded-3xl bg-[#FFF7ED] border border-orange-100 p-6">
            <h3 className="text-lg font-extrabold text-[#111111]">Corporate & B2B Desk</h3>
            <p className="text-sm text-gray-600 mt-2 leading-relaxed">
              Need bulk office laptops or corporate gift gadgets? Request VAT invoicing and volume pricing via our Corporate desk.
            </p>
          </div>
        </div>
      </section>
    </div>
  );
}
