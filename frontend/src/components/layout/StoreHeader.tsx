"use client";

import { useEffect, useRef, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  GitCompareArrows,
  Heart,
  Search,
  ShoppingCart,
  User,
  Sparkles,
  Phone,
  Menu,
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

  return (
    <header className="sticky top-0 z-40">
      {/* Top Black Navbar */}
      <div className="bg-[#0B0B0B] text-white border-b border-white/10">
        <div className="max-w-7xl mx-auto px-4 py-3 flex items-center gap-3 md:gap-6">
          {/* Mobile menu toggle */}
          <button
            type="button"
            onClick={() => setMobileMenu(!mobileMenu)}
            className="md:hidden p-1.5 rounded-lg hover:bg-white/10"
            aria-label="Toggle Menu"
          >
            {mobileMenu ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
          </button>

          {/* Brand Logo */}
          <Link href="/" className="shrink-0 flex items-center gap-2">
            {config.theme?.logo_light ? (
              <img
                src={config.theme.logo_light}
                alt={config.theme.site_name || config.store.store_name || "Store"}
                className="h-8 md:h-10 w-auto max-w-[180px] object-contain"
              />
            ) : (
              <span className="text-xl md:text-2xl font-extrabold tracking-tight">
                <span className="text-white">
                  {config.theme?.site_name || config.store.store_name || "TechHaat BD"}
                </span>
              </span>
            )}
          </Link>

          {/* Center Pill Search Bar */}
          <div ref={searchRef} className="relative flex-1 max-w-2xl hidden sm:block">
            <form onSubmit={handleSubmit} className="relative flex items-center">
              <input
                type="text"
                value={query}
                onChange={(e) => setQuery(e.target.value)}
                onFocus={() => suggestions.length > 0 && setShowSuggest(true)}
                placeholder="Search phones, laptops, earbuds (Bangla/Banglish)..."
                className="w-full h-10 md:h-11 rounded-full bg-white text-gray-900 placeholder:text-gray-400 pl-5 pr-14 text-sm focus:outline-none focus:ring-2 focus:ring-[#F97316]"
              />
              <button
                type="submit"
                aria-label="Search"
                className="absolute right-1 w-8 h-8 md:w-9 md:h-9 rounded-full bg-[#F97316] hover:bg-[#EA580C] flex items-center justify-center text-white transition"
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
                    <span className="text-sm font-bold text-[#F97316]">
                      {formatBDT(item.effective_price)}
                    </span>
                  </Link>
                ))}
              </div>
            )}
          </div>

          {/* Right Quick Links & Icons */}
          <div className="hidden lg:flex items-center gap-5 text-sm font-medium shrink-0">
            <Link href="/blog" className="hover:text-[#F97316] transition">
              Blog
            </Link>
            <Link href="/shop?pre_order=1" className="hover:text-[#F97316] transition">
              Pre-Order
            </Link>
            <Link href="/shop" className="hover:text-[#F97316] transition">
              Offers
            </Link>
            <Link
              href="/order-tracking"
              className="bg-brand-gradient px-3.5 py-1.5 rounded-full text-xs font-bold text-white flex items-center gap-1 hover:opacity-90 transition"
            >
              <Sparkles className="w-3.5 h-3.5" />
              Track Order
            </Link>
          </div>

          <div className="flex items-center gap-2 md:gap-3 ml-auto sm:ml-0 shrink-0">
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
                <span className="absolute -top-0.5 -right-0.5 bg-[#F97316] text-white text-[10px] font-bold w-4 h-4 rounded-full flex items-center justify-center">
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
                <span className="absolute -top-0.5 -right-0.5 bg-[#F97316] text-white text-[10px] font-bold min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center">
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
        </div>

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
              className="absolute right-1 w-8 h-8 rounded-full bg-[#F97316] flex items-center justify-center text-white"
            >
              <Search className="w-4 h-4" />
            </button>
          </form>
        </div>
      </div>

      {/* White Horizontal Category Sub-Navbar */}
      <nav className="bg-white border-b border-gray-200 hidden md:block">
        <div className="max-w-7xl mx-auto px-4 flex items-center justify-between">
          <div className="flex items-center gap-6 overflow-x-auto no-scrollbar py-2.5 text-sm font-medium text-gray-800">
            <Link href="/shop" className="hover:text-[#F97316] shrink-0 font-semibold">
              All Products
            </Link>
            {config.nav_categories.map((cat) => (
              <Link
                key={cat.id}
                href={`/shop/${cat.slug}`}
                className="hover:text-[#F97316] transition shrink-0"
              >
                {cat.name}
              </Link>
            ))}
          </div>
          <a
            href={`tel:${config.store.helpline}`}
            className="hidden xl:flex items-center gap-1.5 text-xs font-semibold text-gray-700 hover:text-[#F97316] shrink-0"
          >
            <Phone className="w-3.5 h-3.5 text-[#F97316]" />
            {config.store.helpline}
          </a>
        </div>
      </nav>

      {/* Mobile Drawer */}
      {mobileMenu && (
        <div className="md:hidden bg-[#111111] text-white px-4 py-4 space-y-2 border-b border-white/10">
          <Link href="/shop" onClick={() => setMobileMenu(false)} className="block py-2 border-b border-white/10 font-semibold text-[#F97316]">
            All Products
          </Link>
          {config.nav_categories.map((cat) => (
            <Link
              key={cat.id}
              href={`/shop/${cat.slug}`}
              onClick={() => setMobileMenu(false)}
              className="block py-1.5 text-sm text-gray-200"
            >
              {cat.name}
            </Link>
          ))}
          <div className="pt-2 flex gap-3 text-sm">
            <Link href="/blog" onClick={() => setMobileMenu(false)} className="text-orange-400">Blog</Link>
            <Link href="/order-tracking" onClick={() => setMobileMenu(false)} className="text-purple-400">Track Order</Link>
            <Link href="/contact-us" onClick={() => setMobileMenu(false)} className="text-gray-300">Contact</Link>
          </div>
        </div>
      )}
    </header>
  );
}
