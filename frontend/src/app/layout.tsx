import type { Metadata } from "next";
import { Plus_Jakarta_Sans, Hind_Siliguri } from "next/font/google";
import "./globals.css";
import { serverFetch } from "@/lib/api";
import type { StoreConfig } from "@/types";
import { Providers } from "@/components/Providers";
import { StoreHeader } from "@/components/layout/StoreHeader";
import { StoreFooter } from "@/components/layout/StoreFooter";
import { MobileBottomNav } from "@/components/layout/MobileBottomNav";
import { CartDrawer } from "@/components/layout/CartDrawer";
import { StickyCartButton } from "@/components/layout/StickyCartButton";
import { QuickCheckoutModal } from "@/components/checkout/QuickCheckoutModal";
import { FloatingAiChatbot } from "@/components/chatbot/FloatingAiChatbot";
import { MarketingPixels } from "@/components/seo/MarketingPixels";

const plusJakarta = Plus_Jakarta_Sans({
  subsets: ["latin"],
  variable: "--font-plus-jakarta",
  weight: ["400", "500", "600", "700", "800"],
});

const hindSiliguri = Hind_Siliguri({
  subsets: ["bengali", "latin"],
  variable: "--font-hind-siliguri",
  weight: ["400", "500", "600", "700"],
});

const fallbackConfig: StoreConfig = {
  store: {
    store_name: "TechHaat BD",
    currency: "BDT",
    currency_symbol: "৳",
    helpline: "09678-001122",
    whatsapp_number: "8801700000100",
    email: "support@techhaatbd.com",
    address: "House 12, Road 8, Dhanmondi, Dhaka-1209",
  },
  delivery_defaults: {
    default_inside_dhaka_charge: 70,
    default_sub_dhaka_charge: 100,
    default_outside_dhaka_charge: 130,
  },
  payment_methods: [
    { key: "cod", label: "Cash on Delivery (COD)", is_default: true, mode: "live", config: {} },
  ],
  chatbot: { enabled: true, config: { bot_name: "TechHaat AI" } },
  marketing: { meta_pixel_enabled: false, meta_pixel_id: null },
  nav_categories: [],
  footer_links: { about_us: [], policy: [] },
};

export async function generateMetadata(): Promise<Metadata> {
  const config =
    (await serverFetch<StoreConfig>("/store-config", 0)) ?? fallbackConfig;
  const siteName = config.theme?.site_name || config.store?.store_name || "TechHaat BD";
  const favicon = config.theme?.favicon;

  return {
    title: `${siteName} — Authentic Tech & Gadgets in Bangladesh`,
    description:
      config.store?.tagline ||
      "Shop genuine smartphones, laptops, earbuds, smartwatches, and accessories in Bangladesh with official warranty, COD, Partial COD, EMI, and fast nationwide delivery.",
    icons: favicon
      ? {
          icon: favicon,
          shortcut: favicon,
          apple: favicon,
        }
      : undefined,
  };
}

export default async function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  const config =
    (await serverFetch<StoreConfig>("/store-config", 0)) ?? fallbackConfig;
  const t = config.theme;

  const cssVars = {
    "--brand-black": t?.header_bg || "#0B0B0B",
    "--brand-charcoal": t?.header_bg || "#111111",
    "--brand-orange": t?.primary_color || "#F97316",
    "--brand-orange-hover": t?.primary_hover || "#EA580C",
    "--brand-purple": t?.accent_secondary || "#7C3AED",
    "--brand-canvas": t?.body_bg || "#FFFFFF",
    "--brand-soft-bg": t?.surface_bg || "#F8F9FA",
    "--badge-green-bg": t?.badge_success_bg || "#DCFCE7",
    "--badge-green-text": t?.badge_success_text || "#16A34A",
  } as React.CSSProperties;

  return (
    <html
      lang="en"
      style={cssVars}
      className={`${plusJakarta.variable} ${hindSiliguri.variable}`}
    >
      <body
        suppressHydrationWarning
        className="font-sans antialiased min-h-screen flex flex-col text-gray-900"
        style={{ backgroundColor: "var(--brand-canvas)" }}
      >
        <Providers>
          <StoreHeader config={config} />
          <main className="flex-1">{children}</main>
          <StoreFooter config={config} />
          <MobileBottomNav />
          <CartDrawer />
          <StickyCartButton />
          <QuickCheckoutModal />
          <FloatingAiChatbot config={config} />
          <MarketingPixels pixels={config.marketing?.pixels} />
        </Providers>
      </body>
    </html>
  );
}
