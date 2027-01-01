"use client";

import { useEffect, useRef, useState } from "react";
import Link from "next/link";
import {
  Camera,
  CheckCircle2,
  Loader2,
  Lock,
  LogOut,
  MapPin,
  Package,
  Truck,
  User,
} from "lucide-react";
import { api } from "@/lib/api";
import { PhoneOtpVerifier } from "@/components/auth/PhoneOtpVerifier";
import { formatBDT } from "@/lib/format";

const STEPS = ["Pending", "Confirmed", "Processing", "Shipped", "Delivered"];

interface District {
  id: number;
  name: string;
  bn_name: string;
}

interface Thana {
  id: number;
  name: string;
  bn_name: string | null;
}

export default function AccountPage() {
  const fileInputRef = useRef<HTMLInputElement>(null);

  const [token, setToken] = useState<string | null>(null);
  const [user, setUser] = useState<any>(null);
  const [orders, setOrders] = useState<any[]>([]);
  const [authChecking, setAuthChecking] = useState(true);
  const [authSubmitting, setAuthSubmitting] = useState(false);
  const [activeTab, setActiveTab] = useState<"orders" | "profile" | "password">("orders");
  const [expandedOrder, setExpandedOrder] = useState<number | null>(null);

  // Auth form (logged out)
  const [mode, setMode] = useState<"login" | "register">("login");
  const [authForm, setAuthForm] = useState({
    name: "",
    email: "",
    phone: "",
    password: "",
    password_confirmation: "",
  });
  const [authError, setAuthError] = useState<string | null>(null);
  const [otpConfig, setOtpConfig] = useState<{ enabled: boolean; require_on_signup: boolean }>({
    enabled: false,
    require_on_signup: false,
  });
  const [otpToken, setOtpToken] = useState<string | null>(null);

  // Profile & Address edit state
  const [districts, setDistricts] = useState<District[]>([]);
  const [thanas, setThanas] = useState<Thana[]>([]);
  const [profileForm, setProfileForm] = useState({
    name: "",
    email: "",
    phone: "",
    district_id: "",
    thana_id: "",
    address: "",
  });
  const [avatarFile, setAvatarFile] = useState<File | null>(null);
  const [avatarPreview, setAvatarPreview] = useState<string | null>(null);
  const [profileSaving, setProfileSaving] = useState(false);
  const [profileMsg, setProfileMsg] = useState<string | null>(null);
  const [profileErr, setProfileErr] = useState<string | null>(null);

  // Change password state
  const [pwForm, setPwForm] = useState({
    current_password: "",
    password: "",
    password_confirmation: "",
  });
  const [pwSaving, setPwSaving] = useState(false);
  const [pwMsg, setPwMsg] = useState<string | null>(null);
  const [pwErr, setPwErr] = useState<string | null>(null);

  const hydrateUser = (u: any) => {
    setUser(u);
    if (typeof window !== "undefined") {
      try {
        localStorage.setItem("th_user", JSON.stringify(u));
      } catch {}
    }
    setProfileForm({
      name: u.name || "",
      email: u.email || "",
      phone: u.phone || "",
      district_id: u.district_id ? String(u.district_id) : "",
      thana_id: u.thana_id ? String(u.thana_id) : "",
      address: u.address || "",
    });
    setAvatarPreview(u.avatar_url || null);
  };

  const loadMe = (savedToken: string) => {
    api
      .get("/auth/me", { headers: { Authorization: `Bearer ${savedToken}` } })
      .then((r) => {
        hydrateUser(r.data.user);
        setOrders(r.data.orders ?? []);
      })
      .catch((err) => {
        // Only clear session when the server explicitly rejects the token (401)
        const status = err?.response?.status;
        if (status === 401) {
          localStorage.removeItem("th_token");
          localStorage.removeItem("th_user");
          setToken(null);
          setUser(null);
          setOrders([]);
        }
      })
      .finally(() => {
        setAuthChecking(false);
      });
  };

  useEffect(() => {
    api
      .get("/store-config")
      .then((r) => {
        if (r.data.otp) {
          setOtpConfig({
            enabled: Boolean(r.data.otp.enabled),
            require_on_signup: Boolean(r.data.otp.require_on_signup),
          });
        }
      })
      .catch(() => {});

    api
      .get("/districts")
      .then((r) => setDistricts(r.data.districts ?? []))
      .catch(() => {});

    const saved = localStorage.getItem("th_token");
    const savedUserRaw = localStorage.getItem("th_user");
    if (saved) {
      setToken(saved);
      if (savedUserRaw) {
        try {
          hydrateUser(JSON.parse(savedUserRaw));
          setAuthChecking(false);
        } catch {}
      }
      loadMe(saved);
    } else {
      setAuthChecking(false);
    }
  }, []);

  useEffect(() => {
    if (!profileForm.district_id) {
      setThanas([]);
      return;
    }
    api
      .get(`/districts/${profileForm.district_id}/thanas`)
      .then((r) => setThanas(r.data.thanas ?? []))
      .catch(() => {});
  }, [profileForm.district_id]);

  const handleAuthSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    if (authSubmitting) return;
    setAuthError(null);
    setAuthSubmitting(true);
    try {
      if (mode === "register" && otpConfig.enabled && otpConfig.require_on_signup && !otpToken) {
        setAuthError("Please verify your mobile number with the 4-digit OTP before signing up.");
        setAuthSubmitting(false);
        return;
      }
      const endpoint = mode === "login" ? "/auth/login" : "/auth/register";
      const res = await api.post(
        endpoint,
        mode === "register" ? { ...authForm, otp_token: otpToken } : authForm
      );
      localStorage.setItem("th_token", res.data.token);
      setToken(res.data.token);
      hydrateUser(res.data.user);
      loadMe(res.data.token);
    } catch (err: any) {
      setAuthError(
        err?.response?.data?.message ||
          (Object.values(err?.response?.data?.errors || {})[0] as string[])?.[0] ||
          "Authentication failed."
      );
    } finally {
      setAuthSubmitting(false);
    }
  };

  const handleAvatarChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    setAvatarFile(file);
    setAvatarPreview(URL.createObjectURL(file));
    setActiveTab("profile");
  };

  const saveProfile = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!token) return;
    setProfileMsg(null);
    setProfileErr(null);
    setProfileSaving(true);
    try {
      const fd = new FormData();
      fd.append("name", profileForm.name);
      fd.append("email", profileForm.email);
      fd.append("phone", profileForm.phone);
      if (profileForm.district_id) fd.append("district_id", profileForm.district_id);
      if (profileForm.thana_id) fd.append("thana_id", profileForm.thana_id);
      if (profileForm.address) fd.append("address", profileForm.address);
      if (avatarFile) fd.append("avatar", avatarFile);

      const res = await api.post("/auth/profile", fd, {
        headers: {
          Authorization: `Bearer ${token}`,
          "Content-Type": "multipart/form-data",
        },
      });
      hydrateUser(res.data.user);
      setAvatarFile(null);
      setProfileMsg(res.data.message);
    } catch (err: any) {
      setProfileErr(
        (Object.values(err?.response?.data?.errors || {})[0] as string[])?.[0] ||
          err?.response?.data?.message ||
          "Could not update profile."
      );
    } finally {
      setProfileSaving(false);
    }
  };

  const savePassword = async (e: React.FormEvent) => {
    e.preventDefault();
    if (!token) return;
    setPwMsg(null);
    setPwErr(null);
    setPwSaving(true);
    try {
      const res = await api.post("/auth/password", pwForm, {
        headers: { Authorization: `Bearer ${token}` },
      });
      setPwMsg(res.data.message);
      setPwForm({ current_password: "", password: "", password_confirmation: "" });
    } catch (err: any) {
      setPwErr(
        (Object.values(err?.response?.data?.errors || {})[0] as string[])?.[0] ||
          err?.response?.data?.message ||
          "Could not update password."
      );
    } finally {
      setPwSaving(false);
    }
  };

  const logout = () => {
    if (token) {
      api.post("/auth/logout", {}, { headers: { Authorization: `Bearer ${token}` } }).catch(() => {});
    }
    localStorage.removeItem("th_token");
    localStorage.removeItem("th_user");
    setToken(null);
    setUser(null);
    setOrders([]);
  };

  // Show loading state while checking persisted session (prevents Sign In flash)
  if (authChecking || (token && !user)) {
    return (
      <div className="max-w-5xl mx-auto px-4 py-16 flex items-center justify-center gap-2 text-sm font-semibold text-gray-500">
        <Loader2 className="w-5 h-5 animate-spin text-[#F97316]" />
        Loading your account...
      </div>
    );
  }

  // ================= Logged-In Customer Dashboard =================
  if (token && user) {
    return (
      <div className="max-w-5xl mx-auto px-4 py-10 space-y-6">
        {/* Profile Header Card */}
        <div className="bg-[#0B0B0B] text-white rounded-3xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
          <div className="flex items-center gap-4">
            <div className="relative group shrink-0">
              {avatarPreview ? (
                <img
                  src={avatarPreview}
                  alt={user.name}
                  className="w-18 h-18 rounded-full object-cover border-2 border-[#F97316]"
                />
              ) : (
                <div className="w-18 h-18 rounded-full bg-brand-gradient flex items-center justify-center border-2 border-white/20">
                  <User className="w-8 h-8 text-white" />
                </div>
              )}
              <button
                type="button"
                onClick={() => fileInputRef.current?.click()}
                aria-label="Upload profile picture"
                className="absolute -bottom-1 -right-1 w-7 h-7 rounded-full bg-[#F97316] hover:bg-[#EA580C] text-white flex items-center justify-center border-2 border-[#0B0B0B] transition"
              >
                <Camera className="w-3.5 h-3.5" />
              </button>
              <input
                ref={fileInputRef}
                type="file"
                accept="image/png,image/jpeg,image/webp"
                onChange={handleAvatarChange}
                className="hidden"
              />
            </div>
            <div>
              <h1 className="text-xl md:text-2xl font-extrabold">{user.name}</h1>
              <p className="text-xs text-gray-300 mt-0.5">
                {user.email} {user.phone ? `• ${user.phone}` : ""}
              </p>
              {(user.thana_name || user.district_name) && (
                <p className="text-xs text-orange-400 mt-0.5 flex items-center gap-1">
                  <MapPin className="w-3 h-3" />
                  {[user.address, user.thana_name, user.district_name].filter(Boolean).join(", ")}
                </p>
              )}
            </div>
          </div>
          <button
            onClick={logout}
            className="inline-flex items-center justify-center gap-1.5 text-xs font-bold bg-white/10 hover:bg-[#F97316] px-4 py-2.5 rounded-full transition w-fit"
          >
            <LogOut className="w-3.5 h-3.5" /> Logout
          </button>
        </div>

        {/* Navigation Tabs */}
        <div className="flex flex-wrap gap-2">
          {[
            { id: "orders", label: `My Orders (${orders.length})`, icon: Package },
            { id: "profile", label: "Profile & Address", icon: User },
            { id: "password", label: "Change Password", icon: Lock },
          ].map((tab) => {
            const Icon = tab.icon;
            return (
              <button
                key={tab.id}
                type="button"
                onClick={() => setActiveTab(tab.id as typeof activeTab)}
                className={`inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-bold transition ${
                  activeTab === tab.id
                    ? "bg-[#111111] text-white"
                    : "bg-[#F8F9FA] text-gray-700 border border-gray-200 hover:border-[#F97316]"
                }`}
              >
                <Icon className="w-4 h-4" />
                {tab.label}
              </button>
            );
          })}
        </div>

        {/* TAB 1: My Orders & Direct Live Tracking */}
        {activeTab === "orders" && (
          <div className="bg-white rounded-2xl border border-gray-200 p-6 space-y-4">
            <h2 className="text-lg font-extrabold flex items-center gap-2">
              <Package className="w-5 h-5 text-[#F97316]" /> Order History &amp; Live Tracking
            </h2>

            {orders.length === 0 ? (
              <div className="py-12 text-center space-y-3">
                <p className="text-sm text-gray-500">You haven&apos;t placed any orders yet.</p>
                <Link
                  href="/shop"
                  className="inline-block bg-[#F97316] text-white font-bold text-xs px-5 py-2.5 rounded-full"
                >
                  Start Shopping
                </Link>
              </div>
            ) : (
              <div className="space-y-4">
                {orders.map((o) => {
                  const isOpen = expandedOrder === o.id;
                  return (
                    <div key={o.id} className="rounded-2xl border border-gray-200 overflow-hidden">
                      <div className="p-4 flex flex-wrap items-center justify-between gap-3 bg-[#F8F9FA]">
                        <div>
                          <p className="font-extrabold text-sm text-[#111111]">#{o.order_number}</p>
                          <p className="text-xs text-gray-500">
                            {new Date(o.created_at).toLocaleDateString("en-GB", {
                              day: "2-digit",
                              month: "short",
                              year: "numeric",
                            })}{" "}
                            • {o.items?.length ?? 0} item(s)
                          </p>
                        </div>
                        <div className="flex items-center gap-3 flex-wrap">
                          <span className="font-extrabold text-sm text-[#F97316]">
                            {formatBDT(o.total_amount)}
                          </span>
                          <span className="text-[11px] uppercase font-bold bg-[#DCFCE7] text-[#16A34A] px-2.5 py-0.5 rounded-full">
                            {o.status_label || o.status}
                          </span>
                          <button
                            type="button"
                            onClick={() => setExpandedOrder(isOpen ? null : o.id)}
                            className="inline-flex items-center gap-1 bg-[#111111] hover:bg-[#F97316] text-white text-xs font-bold px-3.5 py-1.5 rounded-full transition"
                          >
                            <Truck className="w-3.5 h-3.5" />
                            {isOpen ? "Hide Tracking" : "Track Order"}
                          </button>
                        </div>
                      </div>

                      {isOpen && (
                        <div className="p-5 space-y-4 bg-white border-t border-gray-200">
                          {o.timeline_step > 0 ? (
                            <div className="grid grid-cols-5 gap-2">
                              {STEPS.map((label, idx) => {
                                const done = o.timeline_step >= idx + 1;
                                return (
                                  <div key={label} className="text-center">
                                    <div
                                      className={`h-2 rounded-full mb-1.5 ${
                                        done ? "bg-[#F97316]" : "bg-gray-200"
                                      }`}
                                    />
                                    <span
                                      className={`text-[10px] sm:text-[11px] font-bold ${
                                        done ? "text-[#111111]" : "text-gray-400"
                                      }`}
                                    >
                                      {label}
                                    </span>
                                  </div>
                                );
                              })}
                            </div>
                          ) : (
                            <p className="text-xs font-bold text-rose-600">
                              Order status: {o.status_label || o.status}
                            </p>
                          )}

                          {o.courier_tracking_code && (
                            <div className="bg-[#FFF7ED] border border-orange-200 rounded-xl px-4 py-2.5 text-xs flex items-center gap-2">
                              <Truck className="w-4 h-4 text-[#F97316]" />
                              <span>
                                Courier: <strong>{o.courier_provider?.toUpperCase()}</strong> • Tracking:{" "}
                                <strong className="text-[#EA580C]">{o.courier_tracking_code}</strong>
                              </span>
                            </div>
                          )}

                          <div className="space-y-2">
                            {(o.items ?? []).map((item: any, idx: number) => (
                              <div key={idx} className="flex items-center justify-between gap-3 text-xs">
                                <div className="flex items-center gap-2.5 min-w-0">
                                  {item.thumbnail && (
                                    <img
                                      src={item.thumbnail}
                                      alt={item.product_name}
                                      className="w-10 h-10 rounded-lg object-contain bg-[#F8F9FA] border"
                                    />
                                  )}
                                  <span className="truncate font-semibold text-gray-800">
                                    {item.quantity}× {item.product_name}
                                    {item.variant_title ? ` (${item.variant_title})` : ""}
                                  </span>
                                </div>
                                <span className="font-bold shrink-0">{formatBDT(item.line_total)}</span>
                              </div>
                            ))}
                          </div>

                          <div className="flex flex-wrap justify-between gap-2 pt-3 border-t border-gray-100 text-xs font-bold">
                            <span>Ship to: {[o.shipping_address, o.thana_name, o.district_name].filter(Boolean).join(", ")}</span>
                            <div className="flex gap-4">
                              <span className="text-[#16A34A]">Paid: {formatBDT(o.paid_amount)}</span>
                              <span className="text-[#F97316]">Due: {formatBDT(o.due_amount)}</span>
                            </div>
                          </div>
                        </div>
                      )}
                    </div>
                  );
                })}
              </div>
            )}
          </div>
        )}

        {/* TAB 2: Profile Picture, Name, Email, Phone & Address */}
        {activeTab === "profile" && (
          <form onSubmit={saveProfile} className="bg-white rounded-2xl border border-gray-200 p-6 space-y-5">
            <h2 className="text-lg font-extrabold">Profile Information &amp; Default Address</h2>

            <div className="flex items-center gap-4">
              {avatarPreview ? (
                <img
                  src={avatarPreview}
                  alt={user.name}
                  className="w-16 h-16 rounded-full object-cover border border-gray-300"
                />
              ) : (
                <div className="w-16 h-16 rounded-full bg-gray-100 flex items-center justify-center">
                  <User className="w-7 h-7 text-gray-400" />
                </div>
              )}
              <div>
                <button
                  type="button"
                  onClick={() => fileInputRef.current?.click()}
                  className="bg-[#111111] hover:bg-[#F97316] text-white text-xs font-bold px-4 py-2 rounded-lg transition"
                >
                  Choose Profile Picture
                </button>
                <p className="text-[11px] text-gray-500 mt-1">
                  JPG, PNG, or WebP (max 2MB). Click Save Changes below to upload.
                </p>
              </div>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">Full Name</label>
                <input
                  required
                  value={profileForm.name}
                  onChange={(e) => setProfileForm({ ...profileForm, name: e.target.value })}
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
                />
              </div>
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">Email Address</label>
                <input
                  required
                  type="email"
                  value={profileForm.email}
                  onChange={(e) => setProfileForm({ ...profileForm, email: e.target.value })}
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
                />
              </div>
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">Phone Number (BD)</label>
                <input
                  required
                  value={profileForm.phone}
                  onChange={(e) => setProfileForm({ ...profileForm, phone: e.target.value })}
                  placeholder="01XXXXXXXXX"
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
                />
              </div>
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">District</label>
                <select
                  value={profileForm.district_id}
                  onChange={(e) => setProfileForm({ ...profileForm, district_id: e.target.value, thana_id: "" })}
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm bg-white"
                >
                  <option value="">Select District</option>
                  {districts.map((d) => (
                    <option key={d.id} value={d.id}>
                      {d.name} ({d.bn_name})
                    </option>
                  ))}
                </select>
              </div>
              <div>
                <label className="text-xs font-bold text-gray-700 block mb-1">Thana / Upazila</label>
                <select
                  value={profileForm.thana_id}
                  onChange={(e) => setProfileForm({ ...profileForm, thana_id: e.target.value })}
                  disabled={!profileForm.district_id}
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm bg-white disabled:bg-gray-100"
                >
                  <option value="">Select Thana</option>
                  {thanas.map((t) => (
                    <option key={t.id} value={t.id}>
                      {t.name} {t.bn_name ? `(${t.bn_name})` : ""}
                    </option>
                  ))}
                </select>
              </div>
              <div className="sm:col-span-2">
                <label className="text-xs font-bold text-gray-700 block mb-1">Street Address</label>
                <textarea
                  rows={2}
                  value={profileForm.address}
                  onChange={(e) => setProfileForm({ ...profileForm, address: e.target.value })}
                  placeholder="House, Road, Block, Landmark..."
                  className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
                />
              </div>
            </div>

            {profileErr && <p className="text-xs font-bold text-rose-600">{profileErr}</p>}
            {profileMsg && (
              <p className="text-xs font-bold text-[#16A34A] flex items-center gap-1.5">
                <CheckCircle2 className="w-4 h-4" />
                {profileMsg}
              </p>
            )}

            <button
              type="submit"
              disabled={profileSaving}
              className="bg-[#F97316] hover:bg-[#EA580C] text-white font-bold px-6 py-3 rounded-xl text-sm inline-flex items-center gap-2 transition"
            >
              {profileSaving && <Loader2 className="w-4 h-4 animate-spin" />}
              Save Changes
            </button>
          </form>
        )}

        {/* TAB 3: Change Password */}
        {activeTab === "password" && (
          <form onSubmit={savePassword} className="bg-white rounded-2xl border border-gray-200 p-6 space-y-4 max-w-lg">
            <h2 className="text-lg font-extrabold">Change Password</h2>
            <div>
              <label className="text-xs font-bold text-gray-700 block mb-1">Current Password</label>
              <input
                required
                type="password"
                value={pwForm.current_password}
                onChange={(e) => setPwForm({ ...pwForm, current_password: e.target.value })}
                className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
              />
            </div>
            <div>
              <label className="text-xs font-bold text-gray-700 block mb-1">New Password (min 6 characters)</label>
              <input
                required
                type="password"
                minLength={6}
                value={pwForm.password}
                onChange={(e) => setPwForm({ ...pwForm, password: e.target.value })}
                className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
              />
            </div>
            <div>
              <label className="text-xs font-bold text-gray-700 block mb-1">Confirm New Password</label>
              <input
                required
                type="password"
                minLength={6}
                value={pwForm.password_confirmation}
                onChange={(e) => setPwForm({ ...pwForm, password_confirmation: e.target.value })}
                className="w-full border border-gray-300 rounded-xl px-3.5 py-2.5 text-sm"
              />
            </div>

            {pwErr && <p className="text-xs font-bold text-rose-600">{pwErr}</p>}
            {pwMsg && (
              <p className="text-xs font-bold text-[#16A34A] flex items-center gap-1.5">
                <CheckCircle2 className="w-4 h-4" />
                {pwMsg}
              </p>
            )}

            <button
              type="submit"
              disabled={pwSaving}
              className="bg-[#F97316] hover:bg-[#EA580C] text-white font-bold px-6 py-3 rounded-xl text-sm inline-flex items-center gap-2 transition"
            >
              {pwSaving && <Loader2 className="w-4 h-4 animate-spin" />}
              Update Password
            </button>
          </form>
        )}
      </div>
    );
  }

  // ================= Logged-Out Sign In / Register View =================
  return (
    <div className="max-w-md mx-auto px-4 py-12">
      <div className="bg-white rounded-3xl border border-gray-200 p-8 space-y-5">
        <div className="text-center">
          <h1 className="text-2xl font-extrabold">{mode === "login" ? "Sign In" : "Create Account"}</h1>
          <p className="text-xs text-gray-500 mt-1">
            Account is optional — guest checkout works without login!
          </p>
        </div>

        <form onSubmit={handleAuthSubmit} className="space-y-3">
          {mode === "register" && (
            <>
              <input
                required
                placeholder="Full Name"
                value={authForm.name}
                onChange={(e) => setAuthForm({ ...authForm, name: e.target.value })}
                className="w-full border rounded-xl px-4 py-2.5 text-sm"
              />
              <input
                required
                placeholder="BD Mobile (01XXXXXXXXX)"
                value={authForm.phone}
                onChange={(e) => setAuthForm({ ...authForm, phone: e.target.value })}
                className="w-full border rounded-xl px-4 py-2.5 text-sm"
              />
              {otpConfig.enabled && otpConfig.require_on_signup && (
                <PhoneOtpVerifier
                  phone={authForm.phone}
                  purpose="register"
                  verifiedToken={otpToken}
                  onVerified={setOtpToken}
                />
              )}
            </>
          )}
          <input
            required
            placeholder={mode === "login" ? "Email or Phone" : "Email Address"}
            value={authForm.email}
            onChange={(e) => setAuthForm({ ...authForm, email: e.target.value })}
            className="w-full border rounded-xl px-4 py-2.5 text-sm"
          />
          <input
            required
            type="password"
            placeholder="Password"
            value={authForm.password}
            onChange={(e) => setAuthForm({ ...authForm, password: e.target.value })}
            className="w-full border rounded-xl px-4 py-2.5 text-sm"
          />
          {mode === "register" && (
            <input
              required
              type="password"
              placeholder="Confirm Password"
              value={authForm.password_confirmation}
              onChange={(e) =>
                setAuthForm({ ...authForm, password_confirmation: e.target.value })
              }
              className="w-full border rounded-xl px-4 py-2.5 text-sm"
            />
          )}
          {authError && <p className="text-xs text-rose-600 font-semibold">{authError}</p>}
          <button
            type="submit"
            disabled={authSubmitting}
            className="w-full bg-[#F97316] hover:bg-[#EA580C] disabled:opacity-60 text-white font-bold py-3 rounded-xl text-sm inline-flex items-center justify-center gap-2"
          >
            {authSubmitting && <Loader2 className="w-4 h-4 animate-spin" />}
            {mode === "login" ? "Sign In" : "Register"}
          </button>
        </form>

        <button
          onClick={() => setMode(mode === "login" ? "register" : "login")}
          className="w-full text-center text-xs font-bold text-[#F97316] hover:underline"
        >
          {mode === "login"
            ? "Don't have an account? Register"
            : "Already have an account? Sign In"}
        </button>
      </div>
    </div>
  );
}
