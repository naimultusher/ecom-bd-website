"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import {
  CheckCircle2,
  ChevronRight,
  CreditCard,
  GitCompareArrows,
  MessageCircle,
  Minus,
  Phone,
  Plus,
  ShieldCheck,
  ShoppingCart,
  Star,
  Truck,
  X,
} from "lucide-react";
import { api } from "@/lib/api";
import { formatBDT } from "@/lib/format";
import { useStore } from "@/store/useStore";
import { ProductCard } from "@/components/product/ProductCard";
import { EmiModal, calcEmi, type EmiBankItem } from "@/components/product/EmiModal";
import type { ProductCardData, ProductVariant } from "@/types";

export function ProductDetailClient({
  product,
  relatedProducts,
  breadcrumbs,
}: {
  product: any;
  relatedProducts: ProductCardData[];
  breadcrumbs: { name: string; url: string }[];
}) {
  const router = useRouter();
  const { addItem, setCartOpen, openQuickCheckout, toggleCompare, pushRecentlyViewed, recentlyViewed } = useStore();

  const images: { path: string; alt_text?: string }[] =
    product.images?.length > 0
      ? product.images
      : [{ path: product.thumbnail || "https://placehold.co/600x600?text=Product", alt_text: product.name }];

  const [activeImage, setActiveImage] = useState(images[0].path);
  const [lightbox, setLightbox] = useState(false);
  const [selectedVariant, setSelectedVariant] = useState<ProductVariant | null>(
    product.variants?.length > 0 ? product.variants[0] : null
  );
  const [qty, setQty] = useState(1);
  const [activeTab, setActiveTab] = useState<"specs" | "desc" | "warranty" | "qa" | "reviews">("specs");

  // Q&A Modal state
  const [qaOpen, setQaOpen] = useState(false);
  const [qaForm, setQaForm] = useState({ customer_name: "", customer_phone: "", question: "" });
  const [qaStatus, setQaStatus] = useState<string | null>(null);

  // Review state
  const [revForm, setRevForm] = useState({ customer_name: "", customer_phone: "", rating: 5, title: "", comment: "" });
  const [revPhotos, setRevPhotos] = useState<FileList | null>(null);
  const [revStatus, setRevStatus] = useState<string | null>(null);

  // EMI state
  const [emiOpen, setEmiOpen] = useState(false);
  const [emiBanks, setEmiBanks] = useState<EmiBankItem[]>([]);
  const [emiNotice, setEmiNotice] = useState("EMI-তে পণ্য নিতে সরাসরি আমাদের শপে এসে যোগাযোগ করুন।");
  const [emiHelpline, setEmiHelpline] = useState("09678-001122");

  useEffect(() => {
    if (!product.is_emi_available) return;
    api
      .get("/emi-banks")
      .then((r) => {
        setEmiBanks(r.data.banks ?? []);
        if (r.data.notice_bn) setEmiNotice(r.data.notice_bn);
        if (r.data.helpline) setEmiHelpline(r.data.helpline);
      })
      .catch(() => {});
  }, [product.is_emi_available]);

  useEffect(() => {
    pushRecentlyViewed({
      id: product.id,
      name: product.name,
      slug: product.slug,
      sku: product.sku,
      thumbnail: product.thumbnail,
      regular_price: product.regular_price,
      sale_price: product.sale_price,
      effective_price: product.effective_price,
      discount_amount: product.discount_amount,
      stock_quantity: product.stock_quantity,
      in_stock: product.in_stock,
      rating_avg: product.rating_avg,
      review_count: product.review_count,
      brand: product.brand,
      category: product.category,
    });
  }, [product.id]);

  const price = selectedVariant ? selectedVariant.effective_price : product.effective_price;
  const regPrice = selectedVariant ? selectedVariant.regular_price : product.regular_price;
  const save = Math.max(0, regPrice - price);
  const inStock = selectedVariant ? selectedVariant.stock_quantity > 0 : product.in_stock;

  const buildCartItem = () => ({
    product_id: product.id,
    variant_id: selectedVariant?.id ?? null,
    variant_title: selectedVariant?.title ?? null,
    name: product.name,
    slug: product.slug,
    sku: selectedVariant?.sku ?? product.sku,
    thumbnail: selectedVariant?.image ?? product.thumbnail,
    unit_price: price,
    regular_price: regPrice,
    quantity: qty,
  });

  const submitQuestion = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      const res = await api.post(`/products/${product.slug}/questions`, qaForm);
      setQaStatus(res.data.message);
      setQaForm({ customer_name: "", customer_phone: "", question: "" });
    } catch {
      setQaStatus("Could not submit question. Please check all fields.");
    }
  };

  const submitReview = async (e: React.FormEvent) => {
    e.preventDefault();
    try {
      const fd = new FormData();
      Object.entries(revForm).forEach(([k, v]) => fd.append(k, String(v)));
      if (revPhotos) {
        Array.from(revPhotos).forEach((f) => fd.append("photos[]", f));
      }
      const res = await api.post(`/products/${product.slug}/reviews`, fd, {
        headers: { "Content-Type": "multipart/form-data" },
      });
      setRevStatus(res.data.message);
      setRevForm({ customer_name: "", customer_phone: "", rating: 5, title: "", comment: "" });
      setRevPhotos(null);
    } catch {
      setRevStatus("Could not submit review. Please check all fields.");
    }
  };

  return (
    <div className="max-w-7xl mx-auto px-4 py-6">
      {/* Breadcrumb */}
      <nav className="flex items-center gap-1.5 text-xs text-gray-500 mb-5 overflow-x-auto whitespace-nowrap">
        {breadcrumbs.map((b, i) => (
          <span key={b.url} className="flex items-center gap-1.5">
            {i > 0 && <ChevronRight className="w-3.5 h-3.5" />}
            <Link
              href={b.url}
              className={i === breadcrumbs.length - 1 ? "text-[#111111] font-semibold" : "hover:text-[#F97316]"}
            >
              {b.name}
            </Link>
          </span>
        ))}
      </nav>

      {/* Top 2-Column Hero */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8">
        {/* Left: Gallery + Lightbox + Promo */}
        <div className="lg:col-span-6 space-y-3">
          <div
            onClick={() => setLightbox(true)}
            className="aspect-square rounded-3xl bg-[#F8F9FA] border border-gray-200 overflow-hidden cursor-zoom-in flex items-center justify-center p-4"
          >
            <img src={activeImage} alt={product.name} className="max-h-full max-w-full object-contain" />
          </div>
          <div className="flex gap-2.5 overflow-x-auto no-scrollbar">
            {images.map((img, i) => (
              <button
                key={i}
                type="button"
                onClick={() => setActiveImage(img.path)}
                className={`w-18 h-18 rounded-xl border-2 overflow-hidden shrink-0 bg-[#F8F9FA] ${
                  activeImage === img.path ? "border-[#F97316]" : "border-gray-200"
                }`}
              >
                <img src={img.path} alt={img.alt_text || product.name} className="w-full h-full object-cover" />
              </button>
            ))}
          </div>
          <div className="rounded-2xl bg-[#0B0B0B] text-white px-5 py-3 flex items-center justify-between text-xs">
            <span className="font-semibold">🔥 Need Help Choosing? Ask our AI Assistant!</span>
            {product.is_emi_available && (
              <button
                type="button"
                onClick={() => setEmiOpen(true)}
                className="text-[#F97316] font-bold hover:underline"
              >
                0% EMI Info
              </button>
            )}
          </div>
        </div>

        {/* Right: Buy Box */}
        <div className="lg:col-span-6 space-y-5">
          <div className="flex items-center justify-between">
            <span className="text-xs font-bold uppercase tracking-wider text-gray-500">
              {product.brand?.name || "TechHaat Verified"}
            </span>
            <button
              type="button"
              onClick={() => toggleCompare(product)}
              className="inline-flex items-center gap-1 text-xs font-bold text-[#F97316] hover:underline"
            >
              <GitCompareArrows className="w-3.5 h-3.5" />
              Add to Compare
            </button>
          </div>

          <h1 className="text-2xl md:text-3xl font-extrabold text-[#111111] leading-tight">
            {product.name}
          </h1>

          {/* Price Row */}
          <div className="flex items-center gap-3 flex-wrap">
            <span className="text-3xl font-extrabold text-[#111111]">
              {formatBDT(price)}
            </span>
            {save > 0 && (
              <>
                <span className="text-lg text-gray-400 line-through">
                  {formatBDT(regPrice)}
                </span>
                <span className="bg-[#DCFCE7] text-[#16A34A] text-xs font-bold px-3 py-1 rounded-full">
                  Save {formatBDT(save)}
                </span>
              </>
            )}
          </div>

          <div className="flex flex-wrap items-center gap-3 text-xs">
            <span
              className={`px-3 py-1 rounded-full font-bold ${
                inStock ? "bg-[#DCFCE7] text-[#16A34A]" : "bg-rose-100 text-rose-600"
              }`}
            >
              {inStock ? "● In Stock" : "● Out of Stock"}
            </span>
            <span className="text-gray-500">SKU: <strong className="text-gray-900">{selectedVariant?.sku || product.sku}</strong></span>
            {product.review_count > 0 && (
              <span className="flex items-center gap-1 text-amber-500 font-bold">
                <Star className="w-3.5 h-3.5 fill-current" />
                {product.rating_avg} ({product.review_count} reviews)
              </span>
            )}
          </div>

          {product.short_description && (
            <p className="text-sm text-gray-600 leading-relaxed">{product.short_description}</p>
          )}

          {/* Variants */}
          {product.variants?.length > 0 && (
            <div>
              <p className="text-xs font-bold text-gray-700 uppercase tracking-wide mb-2">
                Select Variant
              </p>
              <div className="flex flex-wrap gap-2">
                {product.variants.map((v: ProductVariant) => (
                  <button
                    key={v.id}
                    type="button"
                    onClick={() => {
                      setSelectedVariant(v);
                      if (v.image) setActiveImage(v.image);
                    }}
                    className={`inline-flex items-center gap-2 px-3.5 py-2 rounded-xl text-xs font-bold border transition ${
                      selectedVariant?.id === v.id
                        ? "bg-[#111111] text-white border-[#111111]"
                        : "bg-white text-gray-800 border-gray-300 hover:border-[#F97316]"
                    }`}
                  >
                    {v.image && (
                      <img
                        src={v.image}
                        alt={v.title}
                        className="w-6 h-6 rounded-md object-cover border border-gray-200 bg-white"
                      />
                    )}
                    <span>{v.title}</span>
                    <span className={selectedVariant?.id === v.id ? "text-orange-400" : "text-gray-500"}>
                      {formatBDT(v.effective_price)}
                    </span>
                  </button>
                ))}
              </div>
            </div>
          )}

          {/* Qty Stepper */}
          <div className="flex items-center gap-4">
            <span className="text-xs font-bold text-gray-700 uppercase">Quantity</span>
            <div className="flex items-center border border-gray-300 rounded-xl overflow-hidden">
              <button
                type="button"
                onClick={() => setQty((q) => Math.max(1, q - 1))}
                className="w-10 h-10 flex items-center justify-center hover:bg-gray-100"
              >
                <Minus className="w-4 h-4" />
              </button>
              <span className="w-12 text-center font-bold text-sm">{qty}</span>
              <button
                type="button"
                onClick={() => setQty((q) => q + 1)}
                className="w-10 h-10 flex items-center justify-center hover:bg-gray-100"
              >
                <Plus className="w-4 h-4" />
              </button>
            </div>
          </div>

          {/* Primary CTAs */}
          <div className="grid grid-cols-2 gap-3 pt-1">
            <button
              type="button"
              disabled={!inStock}
              onClick={() => {
                openQuickCheckout(buildCartItem());
              }}
              className="bg-[#F97316] hover:bg-[#EA580C] disabled:bg-gray-300 text-white font-bold py-3.5 rounded-xl text-sm transition"
            >
              Shop Now
            </button>
            <button
              type="button"
              disabled={!inStock}
              onClick={() => {
                addItem(buildCartItem());
                setCartOpen(true);
              }}
              className="border-2 border-[#111111] hover:bg-[#111111] hover:text-white text-[#111111] font-bold py-3.5 rounded-xl text-sm flex items-center justify-center gap-2 transition"
            >
              <ShoppingCart className="w-4 h-4" />
              Add To Cart
            </button>
          </div>

          {/* Helpline & WhatsApp quick buttons */}
          <div className="grid grid-cols-2 gap-3">
            <a
              href="tel:09678001122"
              className="flex items-center justify-center gap-2 bg-[#FFF7ED] text-[#EA580C] border border-orange-200 font-bold py-2.5 rounded-xl text-xs hover:bg-orange-100 transition"
            >
              <Phone className="w-4 h-4" />
              Call Helpline
            </a>
            <a
              href={`https://wa.me/8801700000100?text=${encodeURIComponent(`Hi, I want to know more about ${product.name}`)}`}
              target="_blank"
              rel="noreferrer"
              className="flex items-center justify-center gap-2 bg-[#F0FDF4] text-[#16A34A] border border-green-200 font-bold py-2.5 rounded-xl text-xs hover:bg-green-100 transition"
            >
              <MessageCircle className="w-4 h-4" />
              WhatsApp / Chat
            </a>
          </div>

          {/* Conditional "Buy on EMI" Card (directly before Delivery & Warranty info) */}
          {product.is_emi_available && (
            <button
              type="button"
              onClick={() => setEmiOpen(true)}
              className="w-full rounded-xl border border-orange-200 bg-[#FFF7ED] hover:border-[#F97316] px-4 py-3 flex items-center justify-between gap-3 text-left transition group"
            >
              <div className="flex items-center gap-3">
                <div className="w-9 h-9 rounded-lg bg-white border border-orange-200 text-[#F97316] flex items-center justify-center shrink-0">
                  <CreditCard className="w-5 h-5" />
                </div>
                <div>
                  <p className="text-sm font-extrabold text-[#111111] leading-tight">
                    Buy on EMI
                  </p>
                  <p className="text-[11px] text-gray-600 mt-0.5">
                    {(() => {
                      const monthlyCandidates = emiBanks.flatMap((b) =>
                        b.plans.map((p) => calcEmi(price, p.interest_rate, p.months).monthlyEmi)
                      );
                      const lowest = monthlyCandidates.length > 0 ? Math.min(...monthlyCandidates) : null;
                      return lowest
                        ? `Starts from ${formatBDT(lowest)}/month — View Plans`
                        : "View Bank EMI Plans & Installments";
                    })()}
                  </p>
                </div>
              </div>
              <ChevronRight className="w-4 h-4 text-[#F97316] group-hover:translate-x-0.5 transition shrink-0" />
            </button>
          )}

          <div className="rounded-2xl bg-[#F8F9FA] border border-gray-200 p-4 space-y-2 text-xs text-gray-600">
            <p className="flex items-center gap-2">
              <Truck className="w-4 h-4 text-[#F97316]" />
              {product.delivery_note || "Inside Dhaka: 24–48 hrs (৳70) • Outside Dhaka: 2–4 days (৳130)"}
            </p>
            <p className="flex items-center gap-2">
              <ShieldCheck className="w-4 h-4 text-[#16A34A]" />
              {product.warranty_info || "Official Brand Warranty with Printed Invoice"}
            </p>
          </div>
        </div>
      </div>

      {/* Details + Sidebar (70/30) */}
      <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 mt-12">
        <div className="lg:col-span-8 space-y-8">
          {/* Sticky Jump Tabs */}
          <div className="sticky top-[112px] z-20 bg-white/95 backdrop-blur py-2 flex gap-2 overflow-x-auto no-scrollbar border-b border-gray-200">
            {[
              { id: "specs", label: "Specification" },
              { id: "desc", label: "Description" },
              { id: "warranty", label: "Warranty" },
              { id: "qa", label: `Q&A (${product.questions?.length ?? 0})` },
              { id: "reviews", label: `Reviews (${product.reviews?.length ?? 0})` },
            ].map((tab) => (
              <button
                key={tab.id}
                type="button"
                onClick={() => {
                  setActiveTab(tab.id as typeof activeTab);
                  document.getElementById(`sec-${tab.id}`)?.scrollIntoView({ behavior: "smooth", block: "start" });
                }}
                className={`px-4 py-2 rounded-full text-xs font-bold shrink-0 transition ${
                  activeTab === tab.id
                    ? "bg-[#F97316] text-white"
                    : "bg-gray-100 text-gray-700 hover:bg-gray-200"
                }`}
              >
                {tab.label}
              </button>
            ))}
          </div>

          {/* Specifications */}
          <section id="sec-specs" className="bg-white rounded-2xl border border-gray-200 p-6">
            <h2 className="text-lg font-extrabold text-[#111111] mb-4">Specification</h2>
            <div className="divide-y divide-gray-200 border border-gray-200 rounded-xl overflow-hidden">
              {Object.entries(product.specifications || {}).map(([k, v]) => (
                <div key={k} className="grid grid-cols-3 text-sm">
                  <div className="col-span-1 bg-[#F8F9FA] px-4 py-3 font-semibold text-gray-700">{k}</div>
                  <div className="col-span-2 px-4 py-3 text-gray-900">{String(v)}</div>
                </div>
              ))}
            </div>
          </section>

          {/* Description */}
          <section id="sec-desc" className="bg-white rounded-2xl border border-gray-200 p-6">
            <h2 className="text-lg font-extrabold text-[#111111] mb-4">Description</h2>
            <div
              className="prose-store text-sm"
              dangerouslySetInnerHTML={{ __html: product.description || "" }}
            />
          </section>

          {/* Warranty */}
          <section id="sec-warranty" className="bg-white rounded-2xl border border-gray-200 p-6">
            <h2 className="text-lg font-extrabold text-[#111111] mb-2">Warranty Policy</h2>
            <p className="text-sm text-gray-600">{product.warranty_info}</p>
          </section>

          {/* Q&A */}
          <section id="sec-qa" className="bg-white rounded-2xl border border-gray-200 p-6">
            <div className="flex items-center justify-between mb-4">
              <h2 className="text-lg font-extrabold text-[#111111]">Questions (Q&A)</h2>
              <button
                type="button"
                onClick={() => setQaOpen(true)}
                className="bg-[#111111] hover:bg-[#F97316] text-white text-xs font-bold px-4 py-2 rounded-full transition"
              >
                Ask Question
              </button>
            </div>
            {product.questions?.length > 0 ? (
              <div className="space-y-4">
                {product.questions.map((q: any) => (
                  <div key={q.id} className="border-b border-gray-100 pb-3 last:border-0">
                    <p className="text-sm font-bold text-gray-900">Q: {q.question}</p>
                    <p className="text-xs text-gray-400 mt-0.5">Asked by {q.customer_name}</p>
                    {q.answer && (
                      <p className="text-sm text-gray-700 bg-[#F8F9FA] rounded-lg px-3 py-2 mt-2">
                        <strong className="text-[#F97316]">A:</strong> {q.answer}
                      </p>
                    )}
                  </div>
                ))}
              </div>
            ) : (
              <p className="text-sm text-gray-500">No questions yet. Be the first to ask!</p>
            )}
          </section>

          {/* Reviews */}
          <section id="sec-reviews" className="bg-white rounded-2xl border border-gray-200 p-6 space-y-6">
            <h2 className="text-lg font-extrabold text-[#111111]">Customer Reviews</h2>
            {product.reviews?.length > 0 && (
              <div className="space-y-4">
                {product.reviews.map((r: any) => (
                  <div key={r.id} className="border-b border-gray-100 pb-4 last:border-0">
                    <div className="flex items-center gap-2">
                      <span className="font-bold text-sm">{r.customer_name}</span>
                      {r.is_verified_buyer && (
                        <span className="inline-flex items-center gap-1 bg-[#DCFCE7] text-[#16A34A] text-[10px] font-bold px-2 py-0.5 rounded-full">
                          <CheckCircle2 className="w-3 h-3" />
                          Verified Buyer
                        </span>
                      )}
                    </div>
                    <div className="flex text-amber-400 my-1">
                      {Array.from({ length: r.rating }).map((_, i) => (
                        <Star key={i} className="w-3.5 h-3.5 fill-current" />
                      ))}
                    </div>
                    {r.title && <p className="text-sm font-bold text-gray-900">{r.title}</p>}
                    <p className="text-sm text-gray-600 mt-0.5">{r.comment}</p>
                    {r.photos?.length > 0 && (
                      <div className="flex gap-2 mt-2">
                        {r.photos.map((src: string, idx: number) => (
                          <img key={idx} src={src} alt="Review photo" className="w-16 h-16 rounded-lg object-cover border" />
                        ))}
                      </div>
                    )}
                  </div>
                ))}
              </div>
            )}

            <form onSubmit={submitReview} className="bg-[#F8F9FA] rounded-xl p-4 space-y-3 border border-gray-200">
              <h3 className="text-sm font-bold">Write a Review (Photo Upload Supported)</h3>
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <input
                  required
                  placeholder="Your Name"
                  value={revForm.customer_name}
                  onChange={(e) => setRevForm({ ...revForm, customer_name: e.target.value })}
                  className="bg-white border rounded-lg px-3 py-2 text-xs"
                />
                <input
                  placeholder="Phone (optional, for verified badge)"
                  value={revForm.customer_phone}
                  onChange={(e) => setRevForm({ ...revForm, customer_phone: e.target.value })}
                  className="bg-white border rounded-lg px-3 py-2 text-xs"
                />
              </div>
              <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <select
                  value={revForm.rating}
                  onChange={(e) => setRevForm({ ...revForm, rating: Number(e.target.value) })}
                  className="bg-white border rounded-lg px-3 py-2 text-xs"
                >
                  {[5, 4, 3, 2, 1].map((n) => (
                    <option key={n} value={n}>{n} Stars</option>
                  ))}
                </select>
                <input
                  placeholder="Review headline"
                  value={revForm.title}
                  onChange={(e) => setRevForm({ ...revForm, title: e.target.value })}
                  className="sm:col-span-2 bg-white border rounded-lg px-3 py-2 text-xs"
                />
              </div>
              <textarea
                required
                rows={3}
                placeholder="Share your experience..."
                value={revForm.comment}
                onChange={(e) => setRevForm({ ...revForm, comment: e.target.value })}
                className="w-full bg-white border rounded-lg px-3 py-2 text-xs"
              />
              <input
                type="file"
                multiple
                accept="image/*"
                onChange={(e) => setRevPhotos(e.target.files)}
                className="text-xs"
              />
              <button type="submit" className="bg-[#F97316] hover:bg-[#EA580C] text-white text-xs font-bold px-5 py-2.5 rounded-lg">
                Submit Review
              </button>
              {revStatus && <p className="text-xs text-[#16A34A] font-semibold">{revStatus}</p>}
            </form>
          </section>
        </div>

        {/* Right Sticky Sidebar: Recently Viewed */}
        <aside className="lg:col-span-4">
          <div className="sticky top-[112px] bg-white rounded-2xl border border-gray-200 p-5">
            <h3 className="text-sm font-extrabold text-[#111111] uppercase tracking-wider mb-4">
              Recently Viewed
            </h3>
            <div className="space-y-3">
              {recentlyViewed
                .filter((p) => p.id !== product.id)
                .slice(0, 5)
                .map((item) => (
                  <Link
                    key={item.id}
                    href={`/product/${item.slug}`}
                    className="flex items-center gap-3 p-2 rounded-xl hover:bg-[#F8F9FA] transition"
                  >
                    <img
                      src={item.thumbnail || "https://placehold.co/72x72?text=Item"}
                      alt={item.name}
                      className="w-14 h-14 rounded-lg object-contain bg-[#F8F9FA] border border-gray-100"
                    />
                    <div className="flex-1 min-w-0">
                      <p className="text-xs font-semibold text-gray-900 line-clamp-2">{item.name}</p>
                      <p className="text-xs font-bold text-[#F97316] mt-0.5">{formatBDT(item.effective_price)}</p>
                    </div>
                  </Link>
                ))}
              {recentlyViewed.filter((p) => p.id !== product.id).length === 0 && (
                <p className="text-xs text-gray-500">Products you view will appear here.</p>
              )}
            </div>
          </div>
        </aside>
      </div>

      {/* Related Products */}
      {relatedProducts.length > 0 && (
        <section className="mt-14">
          <h2 className="text-2xl font-extrabold text-[#111111] mb-5">
            Related <span className="text-brand-gradient">Products</span>
          </h2>
          <div className="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
            {relatedProducts.slice(0, 5).map((p) => (
              <ProductCard key={p.id} product={p} />
            ))}
          </div>
        </section>
      )}

      {/* Zoom Lightbox */}
      {lightbox && (
        <div
          className="fixed inset-0 z-50 bg-black/90 flex items-center justify-center p-4"
          onClick={() => setLightbox(false)}
        >
          <button className="absolute top-5 right-5 text-white p-2 bg-white/10 rounded-full">
            <X className="w-6 h-6" />
          </button>
          <img src={activeImage} alt={product.name} className="max-h-[90vh] max-w-[90vw] object-contain" />
        </div>
      )}

      {/* Interactive Bank EMI Popup Modal */}
      {product.is_emi_available && (
        <EmiModal
          open={emiOpen}
          onClose={() => setEmiOpen(false)}
          price={price}
          productName={selectedVariant ? `${product.name} (${selectedVariant.title})` : product.name}
          banks={emiBanks}
          noticeBn={emiNotice}
          helpline={emiHelpline}
        />
      )}

      {/* Q&A Modal */}
      {qaOpen && (
        <div className="fixed inset-0 z-50 bg-black/60 flex items-center justify-center p-4">
          <div className="bg-white rounded-2xl max-w-md w-full p-6 relative">
            <button onClick={() => setQaOpen(false)} className="absolute top-4 right-4 text-gray-400">
              <X className="w-5 h-5" />
            </button>
            <h3 className="text-lg font-extrabold mb-3">Ask a Question</h3>
            <form onSubmit={submitQuestion} className="space-y-3">
              <input
                required
                placeholder="Your Name"
                value={qaForm.customer_name}
                onChange={(e) => setQaForm({ ...qaForm, customer_name: e.target.value })}
                className="w-full border rounded-lg px-3 py-2 text-sm"
              />
              <input
                placeholder="Mobile Number (optional)"
                value={qaForm.customer_phone}
                onChange={(e) => setQaForm({ ...qaForm, customer_phone: e.target.value })}
                className="w-full border rounded-lg px-3 py-2 text-sm"
              />
              <textarea
                required
                rows={3}
                placeholder="What would you like to know?"
                value={qaForm.question}
                onChange={(e) => setQaForm({ ...qaForm, question: e.target.value })}
                className="w-full border rounded-lg px-3 py-2 text-sm"
              />
              <button type="submit" className="w-full bg-[#F97316] hover:bg-[#EA580C] text-white font-bold py-2.5 rounded-lg text-sm">
                Submit Question
              </button>
              {qaStatus && <p className="text-xs text-[#16A34A] font-semibold">{qaStatus}</p>}
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
