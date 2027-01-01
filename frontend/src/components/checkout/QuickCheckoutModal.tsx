"use client";

import { useEffect, useState } from "react";
import Link from "next/link";
import {
  CheckCircle2,
  Loader2,
  Minus,
  PackageSearch,
  Plus,
  ShieldCheck,
  Tag,
  Truck,
  X,
} from "lucide-react";
import { api } from "@/lib/api";
import { PhoneOtpVerifier } from "@/components/auth/PhoneOtpVerifier";
import {
  formatBDT,
  getSessionId,
  isValidBdPhone,
  normalizeBdPhone,
} from "@/lib/format";
import { useStore } from "@/store/useStore";
import type { PaymentMethodConfig } from "@/types";

interface District {
  id: number;
  name: string;
  bn_name: string;
  zone: string;
  delivery_charge: number;
}

interface Thana {
  id: number;
  name: string;
  bn_name: string | null;
  effective_delivery_charge: number;
  effective_zone: string;
}

export function QuickCheckoutModal() {
  const { isQuickCheckoutOpen, quickCheckoutItem, closeQuickCheckout } = useStore();

  const [qty, setQty] = useState(1);
  const [districts, setDistricts] = useState<District[]>([]);
  const [thanas, setThanas] = useState<Thana[]>([]);
  const [paymentMethods, setPaymentMethods] = useState<PaymentMethodConfig[]>([]);
  const [otpConfig, setOtpConfig] = useState({ enabled: false, require_on_checkout: false });
  const [otpToken, setOtpToken] = useState<string | null>(null);

  const [form, setForm] = useState({
    customer_name: "",
    customer_phone: "",
    customer_email: "",
    district_id: "",
    thana_id: "",
    shipping_address: "",
    order_note: "",
    payment_method: "cod",
  });

  const [deliveryCharge, setDeliveryCharge] = useState(70);
  const [couponCode, setCouponCode] = useState("");
  const [appliedCoupon, setAppliedCoupon] = useState<{
    code: string;
    discount: number;
    free_delivery: boolean;
  } | null>(null);
  const [couponMsg, setCouponMsg] = useState<string | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [placedOrderNumber, setPlacedOrderNumber] = useState<string | null>(null);

  // Sync qty & reset state whenever a new Buy Now item opens the modal
  useEffect(() => {
    if (isQuickCheckoutOpen && quickCheckoutItem) {
      setQty(quickCheckoutItem.quantity || 1);
      setError(null);
      setPlacedOrderNumber(null);
      setCouponMsg(null);
      setAppliedCoupon(null);
      setCouponCode("");
      setOtpToken(null);
    }
  }, [isQuickCheckoutOpen, quickCheckoutItem]);

  // Fetch districts, payment methods & OTP config when opened
  useEffect(() => {
    if (!isQuickCheckoutOpen) return;
    if (districts.length === 0) {
      api.get("/districts").then((r) => setDistricts(r.data.districts ?? [])).catch(() => {});
    }
    api
      .get("/store-config")
      .then((r) => {
        const methods: PaymentMethodConfig[] = r.data.payment_methods ?? [];
        setPaymentMethods(methods);
        if (r.data.otp) {
          setOtpConfig({
            enabled: Boolean(r.data.otp.enabled),
            require_on_checkout: Boolean(r.data.otp.require_on_checkout),
          });
        }
        const def = methods.find((m) => m.is_default) ?? methods[0];
        if (def) setForm((prev) => ({ ...prev, payment_method: def.key }));
      })
      .catch(() => {});
  }, [isQuickCheckoutOpen, districts.length]);

  useEffect(() => {
    if (!form.district_id) {
      setThanas([]);
      return;
    }
    api
      .get(`/districts/${form.district_id}/thanas`)
      .then((r) => {
        setThanas(r.data.thanas ?? []);
        setDeliveryCharge(Number(r.data.district?.delivery_charge ?? 130));
        setForm((prev) => ({ ...prev, thana_id: "" }));
      })
      .catch(() => {});
  }, [form.district_id]);

  useEffect(() => {
    if (!form.thana_id) return;
    const t = thanas.find((x) => String(x.id) === form.thana_id);
    if (t) setDeliveryCharge(Number(t.effective_delivery_charge));
  }, [form.thana_id, thanas]);

  // Lock background scroll while modal open
  useEffect(() => {
    if (!isQuickCheckoutOpen) return;
    const prev = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    return () => {
      document.body.style.overflow = prev;
    };
  }, [isQuickCheckoutOpen]);

  const itemSubtotal = (quickCheckoutItem?.unit_price ?? 0) * qty;
  const effectiveDelivery = appliedCoupon?.free_delivery ? 0 : deliveryCharge;
  const discount = appliedCoupon && !appliedCoupon.free_delivery ? appliedCoupon.discount : 0;
  const grandTotal = Math.max(0, itemSubtotal - discount + effectiveDelivery);

  // Debounced abandoned checkout capture
  useEffect(() => {
    if (
      !isQuickCheckoutOpen ||
      !quickCheckoutItem ||
      placedOrderNumber ||
      !isValidBdPhone(form.customer_phone)
    ) {
      return;
    }
    const timer = setTimeout(() => {
      api
        .post("/incomplete-orders", {
          session_id: getSessionId(),
          customer_name: form.customer_name || null,
          customer_phone: normalizeBdPhone(form.customer_phone),
          district_id: form.district_id ? Number(form.district_id) : null,
          thana_id: form.thana_id ? Number(form.thana_id) : null,
          shipping_address: form.shipping_address || null,
          cart_items: [{ ...quickCheckoutItem, quantity: qty }],
          estimated_total: itemSubtotal + deliveryCharge,
          coupon_code: appliedCoupon?.code || null,
        })
        .catch(() => {});
    }, 1200);
    return () => clearTimeout(timer);
  }, [
    isQuickCheckoutOpen,
    quickCheckoutItem,
    placedOrderNumber,
    form.customer_phone,
    form.customer_name,
    form.district_id,
    form.thana_id,
    form.shipping_address,
    qty,
    itemSubtotal,
    deliveryCharge,
    appliedCoupon,
  ]);

  if (!isQuickCheckoutOpen || !quickCheckoutItem) return null;

  const applyCoupon = async () => {
    setCouponMsg(null);
    if (!couponCode.trim()) return;
    try {
      const res = await api.post("/coupons/validate", {
        code: couponCode.trim(),
        subtotal: itemSubtotal,
        delivery_charge: deliveryCharge,
        phone: form.customer_phone || undefined,
      });
      setAppliedCoupon({
        code: res.data.code,
        discount: Number(res.data.discount),
        free_delivery: Boolean(res.data.free_delivery),
      });
      setCouponMsg(res.data.message);
    } catch (err: any) {
      setAppliedCoupon(null);
      setCouponMsg(
        err?.response?.data?.errors?.coupon_code?.[0] || "Invalid coupon code."
      );
    }
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setError(null);
    if (!isValidBdPhone(form.customer_phone)) {
      setError("Please enter a valid Bangladeshi mobile number (01XXXXXXXXX).");
      return;
    }
    if (otpConfig.enabled && otpConfig.require_on_checkout && !otpToken) {
      setError("Please verify your mobile number with the 4-digit OTP first.");
      return;
    }
    if (!form.district_id || !form.thana_id) {
      setError("Please select both District and Thana.");
      return;
    }

    setSubmitting(true);
    try {
      const res = await api.post("/checkout", {
        customer_name: form.customer_name,
        customer_phone: normalizeBdPhone(form.customer_phone),
        customer_email: form.customer_email || null,
        district_id: Number(form.district_id),
        thana_id: Number(form.thana_id),
        shipping_address: form.shipping_address,
        order_note: form.order_note || null,
        payment_method: form.payment_method,
        coupon_code: appliedCoupon?.code || null,
        otp_token: otpToken,
        session_id: getSessionId(),
        items: [
          {
            product_id: quickCheckoutItem.product_id,
            variant_id: quickCheckoutItem.variant_id ?? null,
            quantity: qty,
          },
        ],
      });

      if (res.data.payment_redirect_url) {
        window.location.href = res.data.payment_redirect_url;
        return;
      }

      setPlacedOrderNumber(res.data.order_number);
    } catch (err: any) {
      const firstErr =
        err?.response?.data?.message ||
        (Object.values(err?.response?.data?.errors || {})[0] as string[])?.[0] ||
        "Could not place your order. Please verify your details.";
      setError(firstErr);
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4">
      <div
        className="absolute inset-0 bg-black/65 backdrop-blur-xs"
        onClick={closeQuickCheckout}
      />

      <div className="relative w-full max-w-2xl max-h-[92vh] bg-white rounded-3xl shadow-2xl overflow-hidden flex flex-col">
        {/* Top Modal Header */}
        <div className="bg-[#0B0B0B] text-white px-5 py-4 flex items-center justify-between shrink-0">
          <div>
            <h2 className="text-base md:text-lg font-extrabold leading-tight">
              Express Order Checkout
            </h2>
            <p className="text-[11px] text-gray-300">
              Complete your order right here without leaving the page
            </p>
          </div>
          <button
            type="button"
            onClick={closeQuickCheckout}
            aria-label="Close checkout popup"
            className="p-1.5 rounded-full hover:bg-white/10 transition"
          >
            <X className="w-5 h-5" />
          </button>
        </div>

        {/* Modal Body */}
        <div className="flex-1 overflow-y-auto p-5">
          {placedOrderNumber ? (
            <div className="py-8 text-center space-y-4">
              <div className="w-16 h-16 rounded-full bg-[#DCFCE7] text-[#16A34A] flex items-center justify-center mx-auto">
                <CheckCircle2 className="w-9 h-9" />
              </div>
              <h3 className="text-2xl font-extrabold text-[#111111]">
                Order Placed Successfully!
              </h3>
              <p className="text-sm text-gray-600">
                Your order reference number is:
              </p>
              <div className="bg-[#FFF7ED] border border-orange-200 rounded-2xl py-2.5 px-6 inline-block">
                <span className="text-xl font-extrabold text-[#F97316] tracking-wider">
                  #{placedOrderNumber}
                </span>
              </div>
              <div className="flex flex-col sm:flex-row gap-3 justify-center pt-3">
                <Link
                  href="/order-tracking"
                  onClick={closeQuickCheckout}
                  className="bg-[#111111] hover:bg-[#F97316] text-white font-bold px-5 py-2.5 rounded-xl text-sm inline-flex items-center justify-center gap-2 transition"
                >
                  <PackageSearch className="w-4 h-4" />
                  Track Order
                </Link>
                <button
                  type="button"
                  onClick={closeQuickCheckout}
                  className="border border-gray-300 hover:border-[#F97316] font-bold px-5 py-2.5 rounded-xl text-sm transition"
                >
                  Continue Shopping
                </button>
              </div>
            </div>
          ) : (
            <form onSubmit={handleSubmit} className="space-y-4">
              {/* Selected Product Preview + Quantity Stepper */}
              <div className="flex items-center gap-3 p-3 rounded-2xl bg-[#F8F9FA] border border-gray-200">
                <img
                  src={quickCheckoutItem.thumbnail || "https://placehold.co/80x80?text=Item"}
                  alt={quickCheckoutItem.name}
                  className="w-16 h-16 rounded-xl object-contain bg-white border border-gray-200 shrink-0"
                />
                <div className="flex-1 min-w-0">
                  <p className="text-sm font-bold text-gray-900 line-clamp-2">
                    {quickCheckoutItem.name}
                  </p>
                  {quickCheckoutItem.variant_title && (
                    <p className="text-xs text-gray-500">{quickCheckoutItem.variant_title}</p>
                  )}
                  <p className="text-sm font-extrabold text-[#F97316] mt-0.5">
                    {formatBDT(quickCheckoutItem.unit_price)}
                  </p>
                </div>
                <div className="flex items-center border border-gray-300 bg-white rounded-xl overflow-hidden shrink-0">
                  <button
                    type="button"
                    onClick={() => setQty((q) => Math.max(1, q - 1))}
                    className="w-8 h-8 flex items-center justify-center hover:bg-gray-100"
                  >
                    <Minus className="w-3.5 h-3.5" />
                  </button>
                  <span className="w-8 text-center text-xs font-bold">{qty}</span>
                  <button
                    type="button"
                    onClick={() => setQty((q) => q + 1)}
                    className="w-8 h-8 flex items-center justify-center hover:bg-gray-100"
                  >
                    <Plus className="w-3.5 h-3.5" />
                  </button>
                </div>
              </div>

              {/* Delivery Form */}
              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="text-xs font-bold text-gray-700 block mb-1">Full Name *</label>
                  <input
                    required
                    value={form.customer_name}
                    onChange={(e) => setForm({ ...form, customer_name: e.target.value })}
                    placeholder="e.g., Tanvir Ahmed"
                    className="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-[#F97316]"
                  />
                </div>
                <div>
                  <label className="text-xs font-bold text-gray-700 block mb-1">Mobile Number (BD) *</label>
                  <input
                    required
                    value={form.customer_phone}
                    onChange={(e) => setForm({ ...form, customer_phone: e.target.value })}
                    placeholder="01XXXXXXXXX"
                    className="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-[#F97316]"
                  />
                </div>
              </div>

              {otpConfig.enabled && otpConfig.require_on_checkout && (
                <PhoneOtpVerifier
                  phone={form.customer_phone}
                  purpose="checkout"
                  verifiedToken={otpToken}
                  onVerified={setOtpToken}
                />
              )}

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                  <label className="text-xs font-bold text-gray-700 block mb-1">District *</label>
                  <select
                    required
                    value={form.district_id}
                    onChange={(e) => setForm({ ...form, district_id: e.target.value })}
                    className="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:border-[#F97316]"
                  >
                    <option value="">Select District</option>
                    {districts.map((d) => (
                      <option key={d.id} value={d.id}>
                        {d.name} ({d.bn_name}) — ৳{d.delivery_charge}
                      </option>
                    ))}
                  </select>
                </div>
                <div>
                  <label className="text-xs font-bold text-gray-700 block mb-1">Thana / Upazila *</label>
                  <select
                    required
                    value={form.thana_id}
                    onChange={(e) => setForm({ ...form, thana_id: e.target.value })}
                    disabled={!form.district_id}
                    className="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white focus:outline-none focus:border-[#F97316] disabled:bg-gray-100"
                  >
                    <option value="">Select Thana</option>
                    {thanas.map((t) => (
                      <option key={t.id} value={t.id}>
                        {t.name} {t.bn_name ? `(${t.bn_name})` : ""} — ৳{t.effective_delivery_charge}
                      </option>
                    ))}
                  </select>
                </div>
              </div>

              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">Full Street Address *</label>
                <textarea
                  required
                  rows={2}
                  value={form.shipping_address}
                  onChange={(e) => setForm({ ...form, shipping_address: e.target.value })}
                  placeholder="House, Road, Block, Landmark..."
                  className="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-[#F97316]"
                />
              </div>

              <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <input
                  type="email"
                  value={form.customer_email}
                  onChange={(e) => setForm({ ...form, customer_email: e.target.value })}
                  placeholder="Email (optional)"
                  className="w-full border border-gray-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-[#F97316]"
                />
                <input
                  value={form.order_note}
                  onChange={(e) => setForm({ ...form, order_note: e.target.value })}
                  placeholder="Order Note (optional)"
                  className="w-full border border-gray-300 rounded-xl px-3 py-2 text-xs focus:outline-none focus:border-[#F97316]"
                />
              </div>

              {/* Payment Methods */}
              <div className="space-y-2">
                <p className="text-xs font-bold text-gray-700 uppercase tracking-wide">
                  Payment Method
                </p>
                <div className="grid grid-cols-1 sm:grid-cols-2 gap-2">
                  {paymentMethods.map((m) => (
                    <label
                      key={m.key}
                      className={`flex items-start gap-2.5 p-3 rounded-xl border-2 cursor-pointer transition ${
                        form.payment_method === m.key
                          ? "border-[#F97316] bg-[#FFF7ED]"
                          : "border-gray-200 hover:border-gray-300"
                      }`}
                    >
                      <input
                        type="radio"
                        name="quick_payment_method"
                        checked={form.payment_method === m.key}
                        onChange={() => setForm({ ...form, payment_method: m.key })}
                        className="mt-0.5 accent-[#F97316]"
                      />
                      <div>
                        <p className="text-xs font-bold text-[#111111]">
                          {m.config?.title || m.label}
                        </p>
                        {m.config?.description && (
                          <p className="text-[10px] text-gray-500 leading-tight mt-0.5">
                            {m.config.description}
                          </p>
                        )}
                      </div>
                    </label>
                  ))}
                </div>
              </div>

              {/* Coupon */}
              <div className="flex gap-2">
                <div className="relative flex-1">
                  <Tag className="w-3.5 h-3.5 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" />
                  <input
                    value={couponCode}
                    onChange={(e) => setCouponCode(e.target.value.toUpperCase())}
                    placeholder="Coupon (WELCOME500 / TECH10)"
                    className="w-full bg-[#F8F9FA] border border-gray-300 rounded-xl pl-8 pr-3 py-2 text-xs font-semibold"
                  />
                </div>
                <button
                  type="button"
                  onClick={applyCoupon}
                  className="bg-[#111111] hover:bg-[#F97316] text-white text-xs font-bold px-4 rounded-xl transition"
                >
                  Apply
                </button>
              </div>
              {couponMsg && (
                <p className={`text-xs font-semibold ${appliedCoupon ? "text-[#16A34A]" : "text-rose-600"}`}>
                  {couponMsg}
                </p>
              )}

              {/* Summary */}
              <div className="rounded-2xl bg-[#F8F9FA] border border-gray-200 p-4 space-y-1.5 text-xs">
                <div className="flex justify-between">
                  <span className="text-gray-600">Subtotal ({qty} item{qty > 1 ? "s" : ""})</span>
                  <span className="font-bold">{formatBDT(itemSubtotal)}</span>
                </div>
                <div className="flex justify-between">
                  <span className="text-gray-600 flex items-center gap-1">
                    <Truck className="w-3.5 h-3.5 text-[#F97316]" /> Delivery Charge
                  </span>
                  <span className="font-bold">
                    {effectiveDelivery === 0 ? (
                      <span className="text-[#16A34A]">FREE</span>
                    ) : (
                      formatBDT(effectiveDelivery)
                    )}
                  </span>
                </div>
                {discount > 0 && (
                  <div className="flex justify-between text-[#16A34A]">
                    <span>Discount ({appliedCoupon?.code})</span>
                    <span className="font-bold">-{formatBDT(discount)}</span>
                  </div>
                )}
                <div className="flex justify-between text-base font-extrabold border-t border-gray-300 pt-2 mt-2">
                  <span>Total Payable</span>
                  <span className="text-[#F97316]">{formatBDT(grandTotal)}</span>
                </div>
              </div>

              {error && (
                <div className="bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold rounded-xl px-4 py-2.5">
                  {error}
                </div>
              )}

              <button
                type="submit"
                disabled={submitting}
                className="w-full bg-[#F97316] hover:bg-[#EA580C] disabled:opacity-60 text-white font-extrabold py-3.5 rounded-xl text-sm flex items-center justify-center gap-2 transition"
              >
                {submitting ? (
                  <>
                    <Loader2 className="w-4 h-4 animate-spin" />
                    Confirming Order...
                  </>
                ) : (
                  <>
                    <CheckCircle2 className="w-4 h-4" />
                    Place Order — {formatBDT(grandTotal)}
                  </>
                )}
              </button>

              <p className="text-[11px] text-gray-500 flex items-center justify-center gap-1">
                <ShieldCheck className="w-3.5 h-3.5 text-[#16A34A]" />
                Server-verified pricing • Instant SMS &amp; WhatsApp order alert
              </p>
            </form>
          )}
        </div>
      </div>
    </div>
  );
}
