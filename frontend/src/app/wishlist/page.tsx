"use client";

import Link from "next/link";
import { ProductCard } from "@/components/product/ProductCard";
import { useStore } from "@/store/useStore";

export default function WishlistPage() {
  const wishlist = useStore((s) => s.wishlist);

  return (
    <div className="max-w-7xl mx-auto px-4 py-10">
      <h1 className="text-3xl font-extrabold text-[#111111] mb-6">
        My <span className="text-brand-gradient">Wishlist</span>
      </h1>
      {wishlist.length === 0 ? (
        <div className="bg-[#F8F9FA] rounded-2xl border border-gray-200 p-12 text-center space-y-3">
          <p className="text-gray-600 text-sm">Your wishlist is empty.</p>
          <Link href="/shop" className="inline-block bg-[#F97316] text-white font-bold px-6 py-2.5 rounded-full text-sm">
            Discover Products
          </Link>
        </div>
      ) : (
        <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
          {wishlist.map((p) => (
            <ProductCard key={p.id} product={p} />
          ))}
        </div>
      )}
    </div>
  );
}
