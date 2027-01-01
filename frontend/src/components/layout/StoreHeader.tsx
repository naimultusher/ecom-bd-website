"use client";

import { useEffect, useRef, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  GitCompareArrows,
  Heart,
  LayoutGrid,
  Menu,
  Phone,
  Search,
  ShoppingCart,
  Sparkles,
  User,
  X,
} from "lucide-react";
import { api } from "@/lib/api";
import { formatBDT } from "@/lib/format";
import { useStore } from "@/store/useStore";
import type { StoreConfig } from "@/types";

interface Suggestion {
  id: number;
  name: string;
  slug: string;
  thumbnail: string | null;
  effective_price: number;
  regular_price: number;
  category?: string | null;
}

export function StoreHeader({ config }: { config: StoreConfig }) {
  const router = useRouter();
  const [query, setQuery] = useState("");
  const [suggestions, setSuggestions] = useState<Suggestion[]>([]);
  const [showSuggest, setShowSuggest] = useState(false);
  const [mobileMenu, setMobileMenu] = useState(false);
  const [mounted, setMounted] = useState(false);
  const searchRef = useRef<HTMLDivElement>(null);

  const cartCount = useStore((s) => s.count());
  const wishlistCount = useStore((s) => s.wishlist.length);
  const compareCount = useStore((s) => s.compare.length);
  const setCartOpen = useStore((s) => s.setCartOpen);

  const hf = config.header_footer;
  const variant = hf?.header_variant || "classic_dark";
  const headerBg = hf?.header_bg || config.theme?.header_bg || "#0B0B0B";
  const headerText = hf?.header_text || "#FFFFFF";
  const headerAccent = hf?.header_accent || config.theme?.primary_color || "#F97316";
  const subnavBg = hf?.subnav_bg || "#FFFFFF";
  const subnavText = hf?.subnav_text || "#1F2937";
  const showCategoryBar =
    hf?.show_category_bar !== false && variant !== "minimal_clean";

  const navLinks =
    hf?.nav_links && hf.nav_links.length > 0
      ? hf.nav_links
      : [
          { label: "Blog", url: "/blog", is_highlight: false, open_in_new_tab: false },
          { label: "Pre-Order", url: "/shop?pre_order=1", is_highlight: false, open_in_new_tab: false },
          { label: "Offers", url: "/shop", is_highlight: false, open_in_new_tab: false },
          { label: "Track Order", url: "/order-tracking", is_highlight: true, open_in_new_tab: false },
        ];

  useEffect(() => {
    setMounted(true);
  }, []);

  useEffect(() => {
    const handler = (e: MouseEvent) => {
      if (searchRef.current && !searchRef.current.contains(e.target as Node)) {
        setShowSuggest(false);
      }
    };
    document.addEventListener("mousedown", handler);
    return () => document.removeEventListener("mousedown", handler);
  }, []);

  useEffect(() => {
    if (query.trim().length < 2) {
      setSuggestions([]);
      return;
    }
    const timer = setTimeout(async () => {
      try {
        const res = await api.get("/search/suggest", { params: { q: query.trim() } });
        setSuggestions(res.data.items ?? []);
        setShowSuggest(true);
      } catch {
        setSuggestions([]);
      }
    }, 250);
    return () => clearTimeout(timer);
  }, [query]);

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!query.trim()) return;
    setShowSuggest(false);
    router.push(`/shop?q=${encodeURIComponent(query.trim())}`);
  };

  const Logo = (
    <Link href="/" className="shrink-0 flex items-center gap-2">
      {config.theme?.logo_light ? (
        <img
          src={config.theme.logo_light}
          alt={config.theme.site_name || config.store.store_name || "Store"}
          className="h-8 md:h-10 w-auto max-w-[180px] object-contain"
        />
      ) : (
        <span
          className="text-xl md:text-2xl font-extrabold tracking-tight"
          style={{ color: headerText }}
        >
          {config.theme?.site_name || config.store.store_name || "TechHaat BD"}
        </span>
      )}
    </Link>
  );

  const SearchBar = (wide = false) => (
    <div
      ref={searchRef}
      className={`relative flex-1 ${wide ? "max-w-3xl" : "max-w-2xl"} hidden sm:block`}
    >
      <form onSubmit={handleSubmit} className="relative flex items-center">
        <input
          type="text"
          value={query}
          onChange={(e) => setQuery(e.target.value)}
          onFocus={() => suggestions.length > 0 && setShowSuggest(true)}
          placeholder="Search phones, laptops, earbuds (Bangla/Banglish)..."
          className="w-full h-10 md:h-11 rounded-full bg-white text-gray-900 placeholder:text-gray-400 pl-5 pr-14 text-sm border border-gray-200 focus:outline-none"
        />
        <button
          type="submit"
          aria-label="Search"
          style={{ backgroundColor: headerAccent }}
          className="absolute right-1 w-8 h-8 md:w-9 md:h-9 rounded-full flex items-center justify-center text-white transition hover:opacity-90"
        >
          <Search className="w-4 h-4" />
        </button>
      </form>

      {showSuggest && suggestions.length > 0 && (
        <div className="absolute left-0 right-0 mt-2 bg-white text-gray-900 rounded-2xl shadow-2xl border border-gray-200 overflow-hidden z-50">
          {suggestions.map((item) => (
            <Link
              key={item.id}
              href={`/product/${item.slug}`}
              onClick={() => setShowSuggest(false)}
              className="flex items-center gap-3 px-4 py-2.5 hover:bg-orange-50 transition border-b border-gray-100 last:border-0"
            >
              <img
                src={item.thumbnail || "https://placehold.co/80x80?text=Item"}
                alt={item.name}
                className="w-10 h-10 rounded-lg object-cover bg-gray-100"
              />
              <div className="flex-1 min-w-0">
                <p className="text-sm font-semibold truncate">{item.name}</p>
                <p className="text-xs text-gray-500">{item.category}</p>
              </div>
              <span className="text-sm font-bold" style={{ color: headerAccent }}>
                {formatBDT(item.effective_price)}
              </span>
            </Link>
          ))}
        </div>
      )}
    </div>
  );

  const NavLinksGroup = (
    <div className="hidden lg:flex items-center gap-4 text-sm font-medium shrink-0">
      {navLinks.map((lnk, idx) =>
        lnk.is_highlight ? (
          <Link
            key={`${lnk.label}-${idx}`}
            href={lnk.url}
            target={lnk.open_in_new_tab ? "_blank" : undefined}
            className="bg-brand-gradient px-3.5 py-1.5 rounded-full text-xs font-bold text-white flex items-center gap-1 hover:opacity-90 transition shrink-0"
          >
            <Sparkles className="w-3.5 h-3.5" />
            {lnk.label}
          </Link>
        ) : (
          <Link
            key={`${lnk.label}-${idx}`}
            href={lnk.url}
            target={lnk.open_in_new_tab ? "_blank" : undefined}
            style={{ color: headerText }}
            className="hover:opacity-75 transition shrink-0"
          >
            {lnk.label}
          </Link>
        )
      )}
    </div>
  );

  const ActionIcons = (
    <div className="flex items-center gap-1.5 md:gap-2.5 shrink-0" style={{ color: headerText }}>
      <Link
        href="/compare"
        className="relative p-2 rounded-full hover:bg-white/10 transition hidden sm:flex"
        aria-label="Compare"
      >
        <GitCompareArrows className="w-5 h-5" />
        {mounted && compareCount > 0 && (
          <span className="absolute -top-0.5 -right-0.5 bg-[#7C3AED] text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center">
            {compareCount}
          </span>
        )}
      </Link>
      <Link
        href="/wishlist"
        className="relative p-2 rounded-full hover:bg-white/10 transition hidden sm:flex"
        aria-label="Wishlist"
      >
        <Heart className="w-5 h-5" />
        {mounted && wishlistCount > 0 && (
          <span
            style={{ backgroundColor: headerAccent }}
            className="absolute -top-0.5 -right-0.5 text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center"
          >
            {wishlistCount}
          </span>
        )}
      </Link>
      <button
        type="button"
        onClick={() => setCartOpen(true)}
        className="relative p-2 rounded-full hover:bg-white/10 transition"
        aria-label="Open Cart"
      >
        <ShoppingCart className="w-5 h-5" />
        {mounted && cartCount > 0 && (
          <span
            style={{ backgroundColor: headerAccent }}
            className="absolute -top-0.5 -right-0.5 text-white text-[10px] font-bold min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center"
          >
            {cartCount}
          </span>
        )}
      </button>
      <Link
        href="/account"
        className="p-2 rounded-full hover:bg-white/10 transition"
        aria-label="Account"
      >
        <User className="w-5 h-5" />
      </Link>
    </div>
  );

  return (
    <header className="sticky top-0 z-40">
      {/* Variation #4: Top Announcement Strip */}
      {variant === "announcement_split" && hf?.announcement_text && (
        <div className="bg-brand-gradient text-white text-center text-[11px] md:text-xs font-bold py-1.5 px-4">
          {hf.announcement_text}
        </div>
      )}

      {/* Main Header Bar */}
      <div
        className="border-b border-white/10"
        style={{ backgroundColor: headerBg, color: headerText }}
      >
        {/* Variation #2: Centered Logo Boutique */}
        {variant === "centered_logo" ? (
          <div className="max-w-7xl mx-auto px-4 py-3 space-y-3">
            <div className="flex items-center justify-between gap-4">
              <div className="flex items-center gap-3 flex-1">
                <button
                  type="button"
                  onClick={() => setMobileMenu(!mobileMenu)}
                  className="lg:hidden p-1.5 rounded-lg hover:bg-white/10"
                  aria-label="Toggle Menu"
                >
                  {mobileMenu ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
                </button>
                {NavLinksGroup}
              </div>
              <div className="shrink-0">{Logo}</div>
              <div className="flex-1 flex justify-end">{ActionIcons}</div>
            </div>
            <div className="flex justify-center">{SearchBar(true)}</div>
          </div>
        ) : variant === "mega_search" ? (
          /* Variation #5: Marketplace Search-First */
          <div className="max-w-7xl mx-auto px-4 py-3 flex items-center gap-3 md:gap-4">
            <button
              type="button"
              onClick={() => setMobileMenu(!mobileMenu)}
              className="md:hidden p-1.5 rounded-lg hover:bg-white/10"
              aria-label="Toggle Menu"
            >
              {mobileMenu ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
            </button>
            {Logo}
            <Link
              href="/shop"
              style={{ backgroundColor: headerAccent }}
              className="hidden md:inline-flex items-center gap-1.5 px-4 py-2 rounded-full text-xs font-bold text-white shrink-0 hover:opacity-90"
            >
              <LayoutGrid className="w-3.5 h-3.5" />
              Categories
            </Link>
            {SearchBar(true)}
            <a
              href={`tel:${config.store.helpline}`}
              className="hidden xl:flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full bg-white/10 shrink-0"
              style={{ color: headerText }}
            >
              <Phone className="w-3.5 h-3.5" style={{ color: headerAccent }} />
              {config.store.helpline}
            </a>
            {ActionIcons}
          </div>
        ) : variant === "minimal_clean" ? (
          /* Variation #3: Minimal Single-Row */
          <div className="max-w-7xl mx-auto px-4 py-2.5 flex items-center justify-between gap-4">
            <div className="flex items-center gap-5 min-w-0">
              <button
                type="button"
                onClick={() => setMobileMenu(!mobileMenu)}
                className="lg:hidden p-1.5 rounded-lg hover:bg-white/10"
                aria-label="Toggle Menu"
              >
                {mobileMenu ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
              </button>
              {Logo}
              {NavLinksGroup}
            </div>
            <div className="flex items-center gap-3">
              <div className="hidden md:block w-60 lg:w-72">{SearchBar(false)}</div>
              {ActionIcons}
            </div>
          </div>
        ) : (
          /* Variation #1 (Classic Split) & #4 (Announcement + Split Bar) */
          <div className="max-w-7xl mx-auto px-4 py-3 flex items-center gap-3 md:gap-6">
            <button
              type="button"
              onClick={() => setMobileMenu(!mobileMenu)}
              className="md:hidden p-1.5 rounded-lg hover:bg-white/10"
              aria-label="Toggle Menu"
            >
              {mobileMenu ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
            </button>
            {Logo}
            {SearchBar(false)}
            {NavLinksGroup}
            <div className="ml-auto sm:ml-0">{ActionIcons}</div>
          </div>
        )}

        {/* Mobile Search Bar */}
        <div className="px-4 pb-3 sm:hidden">
          <form onSubmit={handleSubmit} className="relative flex items-center">
            <input
              type="text"
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder="Search products (Bangla/Banglish)..."
              className="w-full h-10 rounded-full bg-white text-gray-900 placeholder:text-gray-400 pl-4 pr-12 text-sm focus:outline-none"
            />
            <button
              type="submit"
              style={{ backgroundColor: headerAccent }}
              className="absolute right-1 w-8 h-8 rounded-full flex items-center justify-center text-white"
            >
              <Search className="w-4 h-4" />
            </button>
          </form>
        </div>
      </div>

      {/* Category Sub-Navbar with Hover Sub-Category Dropdowns */}
      {showCategoryBar && (
        <nav
          className="border-b border-gray-200 hidden md:block relative z-30"
          style={{ backgroundColor: subnavBg, color: subnavText }}
        >
          <div className="max-w-7xl mx-auto px-4 flex items-center justify-between">
            <div className="flex items-center gap-6 py-2.5 text-sm font-medium flex-wrap">
              <Link href="/shop" className="hover:opacity-70 shrink-0 font-semibold">
                All Products
              </Link>
              {config.nav_categories.map((cat) => (
                <div key={cat.id} className="relative group shrink-0">
                  <Link
                    href={`/shop/${cat.slug}`}
                    className="inline-flex items-center gap-1 hover:opacity-70 transition py-0.5"
                  >
                    <span>{cat.name}</span>
                    {cat.children && cat.children.length > 0 && (
                      <span className="text-[10px] opacity-60">▾</span>
                    )}
                  </Link>
                  {cat.children && cat.children.length > 0 && (
                    <div className="absolute left-0 top-full pt-2 hidden group-hover:block min-w-[200px] z-50">
                      <div className="bg-white text-gray-900 rounded-xl shadow-xl border border-gray-200 py-1.5 overflow-hidden">
                        {cat.children.map((sub) => (
                          <Link
                            key={sub.id}
                            href={`/shop/${sub.slug}`}
                            className="block px-4 py-2 text-xs font-semibold hover:bg-orange-50 hover:text-[#F97316] transition"
                          >
                            {sub.name}
                          </Link>
                        ))}
                      </div>
                    </div>
                  )}
                </div>
              ))}
            </div>
            <a
              href={`tel:${config.store.helpline}`}
              className="hidden xl:flex items-center gap-1.5 text-xs font-semibold shrink-0 hover:opacity-75"
              style={{ color: subnavText }}
            >
              <Phone className="w-3.5 h-3.5" style={{ color: headerAccent }} />
              {config.store.helpline}
            </a>
          </div>
        </nav>
      )}

      {/* Mobile Drawer */}
      {mobileMenu && (
        <div
          className="md:hidden px-4 py-4 space-y-2 border-b border-white/10"
          style={{ backgroundColor: headerBg, color: headerText }}
        >
          <Link
            href="/shop"
            onClick={() => setMobileMenu(false)}
            className="block py-2 border-b border-white/10 font-semibold"
            style={{ color: headerAccent }}
          >
            All Products
          </Link>
          {config.nav_categories.map((cat) => (
            <div key={cat.id}>
              <Link
                href={`/shop/${cat.slug}`}
                onClick={() => setMobileMenu(false)}
                className="block py-1.5 text-sm font-semibold opacity-95"
              >
                {cat.name}
              </Link>
              {cat.children && cat.children.length > 0 && (
                <div className="pl-4 space-y-1 pb-1">
                  {cat.children.map((sub) => (
                    <Link
                      key={sub.id}
                      href={`/shop/${sub.slug}`}
                      onClick={() => setMobileMenu(false)}
                      className="block py-1 text-xs opacity-75"
                    >
                      ↳ {sub.name}
                    </Link>
                  ))}
                </div>
              )}
            </div>
          ))}
          <div className="pt-2 flex flex-wrap gap-3 text-sm border-t border-white/10">
            {navLinks.map((lnk, idx) => (
              <Link
                key={idx}
                href={lnk.url}
                onClick={() => setMobileMenu(false)}
                style={{ color: lnk.is_highlight ? headerAccent : headerText }}
              >
                {lnk.label}
              </Link>
            ))}
          </div>
        </div>
      )}
    </header>
  );
}
