"use client";

import { useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { ChevronDown, ChevronRight, SlidersHorizontal, X } from "lucide-react";
import { ProductCard } from "@/components/product/ProductCard";
import { formatBDT } from "@/lib/format";
import type { Brand, Category, ProductCardData } from "@/types";

interface AttributeGroup {
  id: number;
  name: string;
  slug: string;
  display_type: string;
  values: { id: number; value: string; slug: string; color_hex?: string | null }[];
}

interface Props {
  category?: Category | null;
  products: {
    data: ProductCardData[];
    current_page: number;
    last_page: number;
    total: number;
  };
  filters: {
    categories: Category[];
    brands: Brand[];
    attributes: AttributeGroup[];
    price_range: { min: number; max: number };
  };
  query: Record<string, string | undefined>;
}

export function ShopArchiveClient({ category, products, filters, query }: Props) {
  const router = useRouter();
  const [drawerOpen, setDrawerOpen] = useState(false);
  const [minPrice, setMinPrice] = useState(query.min_price || "");
  const [maxPrice, setMaxPrice] = useState(query.max_price || "");
  const [brandSearch, setBrandSearch] = useState("");
  const [openFaq, setOpenFaq] = useState<number | null>(0);

  const activeBrands = (query.brand || "").split(",").filter(Boolean);
  const activeAttrs = (query.attrs || "").split(",").filter(Boolean);

  const updateParams = (updates: Record<string, string | null>) => {
    const base = category ? `/shop/${category.slug}` : "/shop";
    const sp = new URLSearchParams();
    Object.entries({ ...query, ...updates }).forEach(([k, v]) => {
      if (v) sp.set(k, v);
    });
    const qs = sp.toString();
    router.push(qs ? `${base}?${qs}` : base);
  };

  const toggleMulti = (param: "brand" | "attrs", slug: string, list: string[]) => {
    const next = list.includes(slug) ? list.filter((x) => x !== slug) : [...list, slug];
    updateParams({ [param]: next.length ? next.join(",") : null, page: null });
  };

  const FilterPanel = (
    <div className="space-y-5">
      {/* Price Range */}
      <div className="bg-white rounded-2xl border border-gray-200 p-4">
        <h3 className="font-bold text-sm text-[#111111] mb-3">Price Range (৳)</h3>
        <input
          type="range"
          min={0}
          max={Math.max(250000, filters.price_range.max)}
          value={maxPrice || Math.max(250000, filters.price_range.max)}
          onChange={(e) => setMaxPrice(e.target.value)}
          className="w-full accent-[#F97316] mb-3"
        />
        <div className="grid grid-cols-2 gap-2 mb-2.5">
          <input
            type="number"
            value={minPrice}
            onChange={(e) => setMinPrice(e.target.value)}
            placeholder="Min"
            className="border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#F97316]"
          />
          <input
            type="number"
            value={maxPrice}
            onChange={(e) => setMaxPrice(e.target.value)}
            placeholder="Max"
            className="border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs focus:outline-none focus:border-[#F97316]"
          />
        </div>
        <button
          type="button"
          onClick={() => {
            updateParams({
              min_price: minPrice || null,
              max_price: maxPrice || null,
              page: null,
            });
            setDrawerOpen(false);
          }}
          className="w-full bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold py-2 rounded-lg transition"
        >
          Apply Price Filter
        </button>
      </div>

      {/* Stock Status */}
      <div className="bg-white rounded-2xl border border-gray-200 p-4">
        <label className="flex items-center gap-2 text-sm font-semibold text-gray-800 cursor-pointer">
          <input
            type="checkbox"
            checked={query.in_stock === "1"}
            onChange={(e) =>
              updateParams({ in_stock: e.target.checked ? "1" : null, page: null })
            }
            className="accent-[#F97316] w-4 h-4"
          />
          In Stock Only
        </label>
      </div>

      {/* Brands */}
      <div className="bg-white rounded-2xl border border-gray-200 p-4">
        <h3 className="font-bold text-sm text-[#111111] mb-2.5">Brand</h3>
        <input
          type="text"
          value={brandSearch}
          onChange={(e) => setBrandSearch(e.target.value)}
          placeholder="Search brands..."
          className="w-full border border-gray-200 rounded-lg px-2.5 py-1.5 text-xs mb-2.5 focus:outline-none focus:border-[#F97316]"
        />
        <div className="space-y-1.5 max-h-48 overflow-y-auto">
          {filters.brands
            .filter((b) => b.name.toLowerCase().includes(brandSearch.toLowerCase()))
            .map((brand) => (
              <label
                key={brand.slug}
                className="flex items-center gap-2 text-xs text-gray-700 cursor-pointer hover:text-[#F97316]"
              >
                <input
                  type="checkbox"
                  checked={activeBrands.includes(brand.slug)}
                  onChange={() => toggleMulti("brand", brand.slug, activeBrands)}
                  className="accent-[#F97316]"
                />
                {brand.name}
              </label>
            ))}
        </div>
      </div>

      {/* Attribute Filters (Color / Storage / RAM) */}
      {filters.attributes.map((attr) => (
        <details key={attr.id} open className="bg-white rounded-2xl border border-gray-200 p-4">
          <summary className="font-bold text-sm text-[#111111] cursor-pointer list-none flex items-center justify-between">
            <span>{attr.name}</span>
            <ChevronDown className="w-4 h-4 text-gray-400" />
          </summary>
          <div className="mt-2.5 space-y-1.5">
            {attr.values.map((val) => (
              <label
                key={val.slug}
                className="flex items-center gap-2 text-xs text-gray-700 cursor-pointer hover:text-[#F97316]"
              >
                <input
                  type="checkbox"
                  checked={activeAttrs.includes(val.slug)}
                  onChange={() => toggleMulti("attrs", val.slug, activeAttrs)}
                  className="accent-[#F97316]"
                />
                {val.color_hex && (
                  <span
                    className="w-3 h-3 rounded-full border border-gray-300"
                    style={{ backgroundColor: val.color_hex }}
                  />
                )}
                <span>{val.value}</span>
              </label>
            ))}
          </div>
        </details>
      ))}
    </div>
  );

  return (
    <div className="max-w-7xl mx-auto px-4 py-6">
      {/* Category/Shop Banner */}
      <div className="rounded-2xl overflow-hidden bg-[#0B0B0B] text-white mb-5 relative">
        {category?.banner_image && (
          <img
            src={category.banner_image}
            alt={category.name}
            className="w-full h-36 md:h-48 object-cover opacity-50"
          />
        )}
        <div className={`${category?.banner_image ? "absolute inset-0 flex flex-col justify-center" : "py-8"} px-6 md:px-10`}>
          <nav className="flex items-center gap-1.5 text-xs text-gray-300 mb-2">
            <Link href="/" className="hover:text-[#F97316]">Home</Link>
            <ChevronRight className="w-3.5 h-3.5" />
            <Link href="/shop" className="hover:text-[#F97316]">Shop</Link>
            {category && (
              <>
                <ChevronRight className="w-3.5 h-3.5" />
                <span className="text-[#F97316] font-semibold">{category.name}</span>
              </>
            )}
          </nav>
          <h1 className="text-2xl md:text-3xl font-extrabold">
            {query.q
              ? `Search Results for "${query.q}"`
              : category
              ? category.name
              : "All Products"}
          </h1>
          <p className="text-xs md:text-sm text-gray-300 mt-1 max-w-2xl line-clamp-2">
            {category?.description ||
              "Explore genuine smartphones, laptops, audio gear, and accessories in Bangladesh with official warranty and fast nationwide delivery."}
          </p>
        </div>
      </div>

      {/* Main 2-Column Layout */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <aside className="hidden lg:block lg:col-span-3">{FilterPanel}</aside>

        <div className="lg:col-span-9">
          {/* Sub-Category Quick Pills */}
          {category?.children && category.children.length > 0 && (
            <div className="flex flex-wrap gap-2 mb-4">
              {category.children.map((sub) => (
                <Link
                  key={sub.id}
                  href={`/shop/${sub.slug}`}
                  className="bg-white border border-gray-200 hover:border-[#F97316] hover:text-[#F97316] text-xs font-bold px-3.5 py-1.5 rounded-full transition"
                >
                  {sub.name}
                </Link>
              ))}
            </div>
          )}

          {/* Top Bar */}
          <div className="bg-[#F8F9FA] border border-gray-200 rounded-xl px-4 py-3 mb-5 flex flex-wrap items-center justify-between gap-3">
            <div className="flex items-center gap-3">
              <button
                type="button"
                onClick={() => setDrawerOpen(true)}
                className="lg:hidden inline-flex items-center gap-1.5 bg-[#111111] text-white text-xs font-bold px-3.5 py-2 rounded-lg"
              >
                <SlidersHorizontal className="w-3.5 h-3.5" />
                Filters
              </button>
              <p className="text-xs md:text-sm text-gray-600">
                Showing <strong className="text-[#111111]">{products.total}</strong> products
              </p>
            </div>
            <div className="flex items-center gap-2 text-xs">
              <span className="text-gray-500 font-semibold">Sort By:</span>
              <select
                value={query.sort || "featured"}
                onChange={(e) => updateParams({ sort: e.target.value, page: null })}
                className="bg-white border border-gray-200 rounded-lg px-3 py-1.5 font-semibold focus:outline-none focus:border-[#F97316]"
              >
                <option value="featured">Featured</option>
                <option value="popular">Best Selling</option>
                <option value="newest">Newest</option>
                <option value="price_asc">Price: Low to High</option>
                <option value="price_desc">Price: High to Low</option>
              </select>
            </div>
          </div>

          {/* 3-Column Product Grid */}
          {products.data.length === 0 ? (
            <div className="bg-white rounded-2xl border border-gray-200 p-12 text-center">
              <p className="text-gray-600 font-semibold">No products matched your filters.</p>
              <Link
                href="/shop"
                className="inline-block mt-4 bg-[#F97316] text-white text-xs font-bold px-5 py-2.5 rounded-full"
              >
                Clear All Filters
              </Link>
            </div>
          ) : (
            <div className="grid grid-cols-2 md:grid-cols-3 gap-4">
              {products.data.map((product) => (
                <ProductCard key={product.id} product={product} />
              ))}
            </div>
          )}

          {/* Pagination with orange active square */}
          {products.last_page > 1 && (
            <div className="mt-8 flex items-center justify-center gap-2">
              {Array.from({ length: products.last_page }, (_, i) => i + 1).map((pg) => (
                <button
                  key={pg}
                  type="button"
                  onClick={() => updateParams({ page: String(pg) })}
                  className={`w-9 h-9 rounded-lg text-sm font-bold transition ${
                    products.current_page === pg
                      ? "bg-[#F97316] text-white"
                      : "bg-white border border-gray-200 text-gray-700 hover:border-[#F97316]"
                  }`}
                >
                  {pg}
                </button>
              ))}
            </div>
          )}

          {/* Bottom Archive SEO & FAQ Accordion */}
          {(category?.seo_content || (category?.faq_items && category.faq_items.length > 0)) && (
            <section className="mt-12 bg-[#F8F9FA] rounded-2xl border border-gray-200 p-6 space-y-6">
              {category?.seo_content && (
                <div
                  className="prose-store text-sm"
                  dangerouslySetInnerHTML={{ __html: category.seo_content }}
                />
              )}
              {category?.faq_items && category.faq_items.length > 0 && (
                <div>
                  <h3 className="text-lg font-extrabold text-[#111111] mb-3">
                    Frequently Asked Questions
                  </h3>
                  <div className="space-y-2">
                    {category.faq_items.map((faq, i) => (
                      <div key={i} className="bg-white rounded-xl border border-gray-200 overflow-hidden">
                        <button
                          type="button"
                          onClick={() => setOpenFaq(openFaq === i ? null : i)}
                          className="w-full text-left px-4 py-3 text-sm font-bold flex items-center justify-between"
                        >
                          <span>{faq.question}</span>
                          <ChevronDown className={`w-4 h-4 transition ${openFaq === i ? "rotate-180 text-[#F97316]" : ""}`} />
                        </button>
                        {openFaq === i && (
                          <div className="px-4 pb-3 text-xs md:text-sm text-gray-600">
                            {faq.answer}
                          </div>
                        )}
                      </div>
                    ))}
                  </div>
                </div>
              )}
            </section>
          )}
        </div>
      </div>

      {/* Mobile Slide-In Filter Drawer */}
      {drawerOpen && (
        <div className="fixed inset-0 z-50 lg:hidden flex">
          <div className="absolute inset-0 bg-black/60" onClick={() => setDrawerOpen(false)} />
          <div className="relative w-80 max-w-[85vw] bg-[#F8F9FA] h-full overflow-y-auto p-4">
            <div className="flex items-center justify-between mb-4">
              <h2 className="font-extrabold text-base">Filter Products</h2>
              <button onClick={() => setDrawerOpen(false)} className="p-1.5 rounded-full bg-white border">
                <X className="w-4 h-4" />
              </button>
            </div>
            {FilterPanel}
          </div>
        </div>
      )}
    </div>
  );
}
