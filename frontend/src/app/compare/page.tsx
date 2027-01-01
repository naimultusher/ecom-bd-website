"use client";

import Link from "next/link";
import { X } from "lucide-react";
import { formatBDT } from "@/lib/format";
import { useStore } from "@/store/useStore";

export default function ComparePage() {
  const { compare, toggleCompare, addItem, setCartOpen } = useStore();

  return (
    <div className="max-w-7xl mx-auto px-4 py-10">
      <h1 className="text-3xl font-extrabold text-[#111111] mb-6">
        Product <span className="text-brand-gradient">Comparison</span>
      </h1>
      {compare.length === 0 ? (
        <div className="bg-[#F8F9FA] rounded-2xl border border-gray-200 p-12 text-center space-y-3">
          <p className="text-gray-600 text-sm">No products added to compare yet (up to 4 items).</p>
          <Link href="/shop" className="inline-block bg-[#F97316] text-white font-bold px-6 py-2.5 rounded-full text-sm">
            Browse Products
          </Link>
        </div>
      ) : (
        <div className="overflow-x-auto rounded-2xl border border-gray-200">
          <table className="w-full text-sm bg-white">
            <thead>
              <tr className="border-b border-gray-200">
                <th className="p-4 text-left bg-[#F8F9FA] w-44">Product</th>
                {compare.map((p) => (
                  <th key={p.id} className="p-4 text-left min-w-[210px] align-top relative">
                    <button
                      onClick={() => toggleCompare(p)}
                      className="absolute top-3 right-3 p-1 rounded-full bg-gray-100 hover:bg-rose-100 text-gray-500 hover:text-rose-600"
                    >
                      <X className="w-3.5 h-3.5" />
                    </button>
                    <img src={p.thumbnail || ""} alt={p.name} className="w-28 h-28 object-contain mx-auto mb-2" />
                    <Link href={`/product/${p.slug}`} className="font-bold hover:text-[#F97316] line-clamp-2">
                      {p.name}
                    </Link>
                  </th>
                ))}
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-200">
              <tr>
                <td className="p-4 font-bold bg-[#F8F9FA]">Price</td>
                {compare.map((p) => (
                  <td key={p.id} className="p-4 font-extrabold text-[#F97316]">{formatBDT(p.effective_price)}</td>
                ))}
              </tr>
              <tr>
                <td className="p-4 font-bold bg-[#F8F9FA]">Brand</td>
                {compare.map((p) => (
                  <td key={p.id} className="p-4">{p.brand?.name || "—"}</td>
                ))}
              </tr>
              <tr>
                <td className="p-4 font-bold bg-[#F8F9FA]">Availability</td>
                {compare.map((p) => (
                  <td key={p.id} className="p-4">
                    <span className={`px-2.5 py-0.5 rounded-full text-xs font-bold ${p.in_stock ? "bg-[#DCFCE7] text-[#16A34A]" : "bg-rose-100 text-rose-600"}`}>
                      {p.in_stock ? "In Stock" : "Out of Stock"}
                    </span>
                  </td>
                ))}
              </tr>
              <tr>
                <td className="p-4 font-bold bg-[#F8F9FA]">Action</td>
                {compare.map((p) => (
                  <td key={p.id} className="p-4">
                    <button
                      onClick={() => {
                        addItem({
                          product_id: p.id,
                          name: p.name,
                          slug: p.slug,
                          sku: p.sku,
                          thumbnail: p.thumbnail,
                          unit_price: p.effective_price,
                          regular_price: p.regular_price,
                          quantity: 1,
                        });
                        setCartOpen(true);
                      }}
                      className="bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold px-4 py-2 rounded-lg"
                    >
                      Add to Cart
                    </button>
                  </td>
                ))}
              </tr>
            </tbody>
          </table>
        </div>
      )}
    </div>
  );
}
