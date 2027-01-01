"use client";

import Link from "next/link";
import { Minus, Plus, ShoppingBag, Trash2, X } from "lucide-react";
import { formatBDT } from "@/lib/format";
import { useStore } from "@/store/useStore";

export function CartDrawer() {
  const { items, isCartOpen, setCartOpen, updateQty, removeItem, subtotal } =
    useStore();

  return (
    <div
      className={`fixed inset-0 z-50 flex justify-end transition-opacity duration-300 ${
        isCartOpen ? "opacity-100 pointer-events-auto" : "opacity-0 pointer-events-none"
      }`}
      aria-hidden={!isCartOpen}
    >
      {/* Backdrop Fade */}
      <div
        className={`absolute inset-0 bg-black/60 backdrop-blur-xs transition-opacity duration-300 ${
          isCartOpen ? "opacity-100" : "opacity-0"
        }`}
        onClick={() => setCartOpen(false)}
      />

      {/* Smooth Left-Slide Drawer Panel */}
      <aside
        className={`relative w-full max-w-md bg-white h-full flex flex-col shadow-2xl transform transition-transform duration-300 ease-out ${
          isCartOpen ? "translate-x-0" : "translate-x-full"
        }`}
      >
        <div className="bg-[#0B0B0B] text-white px-5 py-4 flex items-center justify-between">
          <div className="flex items-center gap-2 font-bold">
            <ShoppingBag className="w-5 h-5 text-[#F97316]" />
            <span>Your Cart ({items.reduce((a, b) => a + b.quantity, 0)})</span>
          </div>
          <button
            type="button"
            onClick={() => setCartOpen(false)}
            className="p-1.5 rounded-full hover:bg-white/10"
            aria-label="Close Cart"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        <div className="flex-1 overflow-y-auto p-5 space-y-4">
          {items.length === 0 ? (
            <div className="text-center py-20 space-y-3">
              <ShoppingBag className="w-12 h-12 mx-auto text-gray-300" />
              <p className="text-gray-500 text-sm">Your cart is empty.</p>
              <Link
                href="/shop"
                onClick={() => setCartOpen(false)}
                className="inline-block bg-[#F97316] hover:bg-[#EA580C] text-white text-sm font-semibold px-5 py-2.5 rounded-full"
              >
                Browse Products
              </Link>
            </div>
          ) : (
            items.map((item) => (
              <div
                key={item.key}
                className="flex gap-3 pb-4 border-b border-gray-100"
              >
                <img
                  src={item.thumbnail || "https://placehold.co/96x96?text=Item"}
                  alt={item.name}
                  className="w-16 h-16 rounded-xl object-cover bg-gray-50 border border-gray-200 shrink-0"
                />
                <div className="flex-1 min-w-0">
                  <Link
                    href={`/product/${item.slug}`}
                    onClick={() => setCartOpen(false)}
                    className="text-sm font-semibold text-gray-900 line-clamp-2 hover:text-[#F97316]"
                  >
                    {item.name}
                  </Link>
                  {item.variant_title && (
                    <p className="text-xs text-gray-500 mt-0.5">{item.variant_title}</p>
                  )}
                  <div className="flex items-center justify-between mt-2">
                    <span className="text-sm font-bold text-[#F97316]">
                      {formatBDT(item.unit_price * item.quantity)}
                    </span>
                    <div className="flex items-center gap-1">
                      <button
                        type="button"
                        onClick={() => updateQty(item.key, item.quantity - 1)}
                        className="w-6 h-6 rounded border border-gray-200 flex items-center justify-center hover:bg-gray-100"
                      >
                        <Minus className="w-3 h-3" />
                      </button>
                      <span className="w-6 text-center text-xs font-bold">{item.quantity}</span>
                      <button
                        type="button"
                        onClick={() => updateQty(item.key, item.quantity + 1)}
                        className="w-6 h-6 rounded border border-gray-200 flex items-center justify-center hover:bg-gray-100"
                      >
                        <Plus className="w-3 h-3" />
                      </button>
                      <button
                        type="button"
                        onClick={() => removeItem(item.key)}
                        className="ml-2 text-gray-400 hover:text-rose-500"
                      >
                        <Trash2 className="w-4 h-4" />
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            ))
          )}
        </div>

        {items.length > 0 && (
          <div className="p-5 border-t border-gray-200 bg-[#F8F9FA] space-y-3">
            <div className="flex items-center justify-between text-base font-bold">
              <span>Subtotal</span>
              <span className="text-[#111111]">{formatBDT(subtotal())}</span>
            </div>
            <p className="text-xs text-gray-500">
              Delivery charge calculated at checkout by District &amp; Thana.
            </p>
            <Link
              href="/checkout"
              onClick={() => setCartOpen(false)}
              className="block w-full text-center bg-[#F97316] hover:bg-[#EA580C] text-white font-bold py-3 rounded-xl transition"
            >
              Proceed to Guest Checkout
            </Link>
          </div>
        )}
      </aside>
    </div>
  );
}
