"use client";

import { create } from "zustand";
import { persist } from "zustand/middleware";
import { api } from "@/lib/api";
import { getSessionId } from "@/lib/format";
import type { CartItem, ProductCardData } from "@/types";

interface CartState {
  items: CartItem[];
  wishlist: ProductCardData[];
  compare: ProductCardData[];
  recentlyViewed: ProductCardData[];
  isCartOpen: boolean;
  quickCheckoutItem: Omit<CartItem, "key"> | null;
  isQuickCheckoutOpen: boolean;
  setCartOpen: (open: boolean) => void;
  openQuickCheckout: (item: Omit<CartItem, "key">) => void;
  closeQuickCheckout: () => void;
  addItem: (item: Omit<CartItem, "key">) => void;
  removeItem: (key: string) => void;
  updateQty: (key: string, qty: number) => void;
  clearCart: () => void;
  toggleWishlist: (product: ProductCardData) => void;
  toggleCompare: (product: ProductCardData) => void;
  pushRecentlyViewed: (product: ProductCardData) => void;
  subtotal: () => number;
  count: () => number;
}

export const useStore = create<CartState>()(
  persist(
    (set, get) => ({
      items: [],
      wishlist: [],
      compare: [],
      recentlyViewed: [],
      isCartOpen: false,
      quickCheckoutItem: null,
      isQuickCheckoutOpen: false,
      setCartOpen: (open) => set({ isCartOpen: open }),
      openQuickCheckout: (item) =>
        set({ quickCheckoutItem: item, isQuickCheckoutOpen: true, isCartOpen: false }),
      closeQuickCheckout: () => set({ isQuickCheckoutOpen: false }),
      addItem: (newItem) => {
        const key = `${newItem.product_id}_${newItem.variant_id ?? "base"}`;
        set((state) => {
          const existing = state.items.find((i) => i.key === key);
          if (existing) {
            return {
              items: state.items.map((i) =>
                i.key === key ? { ...i, quantity: i.quantity + newItem.quantity } : i
              ),
            };
          }
          return { items: [...state.items, { ...newItem, key }] };
        });
      },
      removeItem: (key) =>
        set((state) => ({ items: state.items.filter((i) => i.key !== key) })),
      updateQty: (key, qty) =>
        set((state) => ({
          items:
            qty <= 0
              ? state.items.filter((i) => i.key !== key)
              : state.items.map((i) => (i.key === key ? { ...i, quantity: qty } : i)),
        })),
      clearCart: () => set({ items: [] }),
      toggleWishlist: (product) =>
        set((state) => {
          const exists = state.wishlist.some((p) => p.id === product.id);
          if (typeof window !== "undefined") {
            const token = localStorage.getItem("th_token");
            api
              .post(
                "/wishlist/toggle",
                {
                  session_id: getSessionId(),
                  product_id: product.id,
                  action: exists ? "remove" : "add",
                },
                token ? { headers: { Authorization: `Bearer ${token}` } } : undefined
              )
              .catch(() => {});
          }
          return {
            wishlist: exists
              ? state.wishlist.filter((p) => p.id !== product.id)
              : [product, ...state.wishlist].slice(0, 40),
          };
        }),
      toggleCompare: (product) =>
        set((state) => {
          const exists = state.compare.some((p) => p.id === product.id);
          if (exists) {
            return { compare: state.compare.filter((p) => p.id !== product.id) };
          }
          return { compare: [...state.compare, product].slice(-4) };
        }),
      pushRecentlyViewed: (product) =>
        set((state) => ({
          recentlyViewed: [
            product,
            ...state.recentlyViewed.filter((p) => p.id !== product.id),
          ].slice(0, 8),
        })),
      subtotal: () =>
        get().items.reduce((sum, i) => sum + i.unit_price * i.quantity, 0),
      count: () => get().items.reduce((sum, i) => sum + i.quantity, 0),
    }),
    {
      name: "techhaat-store",
      partialize: (state) => ({
        items: state.items,
        wishlist: state.wishlist,
        compare: state.compare,
        recentlyViewed: state.recentlyViewed,
      }),
    }
  )
);
