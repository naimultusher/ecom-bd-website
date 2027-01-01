"use client";

import Link from "next/link";
import { useRouter } from "next/navigation";
import { GitCompareArrows, Heart, ShoppingCart } from "lucide-react";
import { formatBDT } from "@/lib/format";
import { useStore } from "@/store/useStore";
import type { ProductCardData } from "@/types";

export function ProductCard({
  product,
  flashPrice,
}: {
  product: ProductCardData;
  flashPrice?: number;
}) {
  const router = useRouter();
  const { addItem, setCartOpen, toggleWishlist, toggleCompare, wishlist, compare } =
    useStore();

  const price = flashPrice ?? product.flash_price ?? product.effective_price;
  const save = Math.max(0, product.regular_price - price);
  const isWished = wishlist.some((p) => p.id === product.id);
  const isCompared = compare.some((p) => p.id === product.id);

  const handleAdd = () => {
    addItem({
      product_id: product.id,
      name: product.name,
      slug: product.slug,
      sku: product.sku,
      thumbnail: product.thumbnail,
      unit_price: price,
      regular_price: product.regular_price,
      quantity: 1,
    });
    setCartOpen(true);
  };

  const handleBuyNow = () => {
    addItem({
      product_id: product.id,
      name: product.name,
      slug: product.slug,
      sku: product.sku,
      thumbnail: product.thumbnail,
      unit_price: price,
      regular_price: product.regular_price,
      quantity: 1,
    });
    router.push("/checkout");
  };

  return (
    <div className="group bg-white rounded-2xl border border-gray-200 hover:border-[#F97316] transition p-3 flex flex-col relative">
      {/* Top badges & quick actions */}
      <div className="flex items-start justify-between absolute top-3 left-3 right-3 z-10 pointer-events-none">
        {save > 0 ? (
          <span className="bg-[#DCFCE7] text-[#16A34A] text-[10px] font-bold px-2 py-0.5 rounded-full">
            Save {formatBDT(save)}
          </span>
        ) : (
          <span />
        )}
        <div className="flex flex-col gap-1 pointer-events-auto">
          <button
            type="button"
            onClick={() => toggleWishlist(product)}
            aria-label="Wishlist"
            className={`w-7 h-7 rounded-full border flex items-center justify-center bg-white transition ${
              isWished ? "text-rose-500 border-rose-300" : "text-gray-400 border-gray-200 hover:text-rose-500"
            }`}
          >
            <Heart className={`w-3.5 h-3.5 ${isWished ? "fill-current" : ""}`} />
          </button>
          <button
            type="button"
            onClick={() => toggleCompare(product)}
            aria-label="Compare"
            className={`w-7 h-7 rounded-full border flex items-center justify-center bg-white transition ${
              isCompared ? "text-[#7C3AED] border-purple-300" : "text-gray-400 border-gray-200 hover:text-[#7C3AED]"
            }`}
          >
            <GitCompareArrows className="w-3.5 h-3.5" />
          </button>
        </div>
      </div>

      {/* Image */}
      <Link href={`/product/${product.slug}`} className="block aspect-square rounded-xl bg-[#F8F9FA] overflow-hidden mb-3">
        <img
          src={product.thumbnail || "https://placehold.co/400x400?text=Product"}
          alt={product.name}
          loading="lazy"
          className="w-full h-full object-contain group-hover:scale-105 transition duration-300"
        />
      </Link>

      {/* Info */}
      <div className="flex-1 flex flex-col">
        {product.brand?.name && (
          <span className="text-[10px] font-semibold uppercase tracking-wide text-gray-400">
            {product.brand.name}
          </span>
        )}
        <Link
          href={`/product/${product.slug}`}
          className="text-sm font-semibold text-gray-900 line-clamp-2 hover:text-[#F97316] transition mt-0.5 min-h-[2.5rem]"
        >
          {product.name}
        </Link>

        <div className="mt-2 flex items-baseline gap-2 flex-wrap">
          <span className="text-base font-extrabold text-[#111111]">
            {formatBDT(price)}
          </span>
          {save > 0 && (
            <span className="text-xs text-gray-400 line-through">
              {formatBDT(product.regular_price)}
            </span>
          )}
        </div>

        <div className="mt-3 grid grid-cols-5 gap-1.5">
          <button
            type="button"
            onClick={handleBuyNow}
            className="col-span-4 bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold py-2 rounded-lg transition"
          >
            Buy Now
          </button>
          <button
            type="button"
            onClick={handleAdd}
            aria-label="Add to Cart"
            className="col-span-1 border border-gray-200 hover:border-[#F97316] hover:text-[#F97316] rounded-lg flex items-center justify-center transition"
          >
            <ShoppingCart className="w-3.5 h-3.5" />
          </button>
        </div>
      </div>
    </div>
  );
}
