import Link from "next/link";
import { Mail, MapPin, MessageCircle, Phone } from "lucide-react";
import type { StoreConfig } from "@/types";

export function StoreFooter({ config }: { config: StoreConfig }) {
  const { store, footer_links, nav_categories } = config;
  const hf = config.header_footer;
  const variant = hf?.footer_variant || "rich_4col";
  const footerBg = hf?.footer_bg || config.theme?.header_bg || "#0B0B0B";
  const footerText = hf?.footer_text || "#D1D5DB";
  const footerHeading = hf?.footer_heading || "#FFFFFF";
  const footerAccent = hf?.footer_accent || config.theme?.primary_color || "#F97316";
  const siteName = config.theme?.site_name || store.store_name || "TechHaat BD";

  const copyright = (hf?.copyright_text || "© {year} {store_name}. All rights reserved.")
    .replaceAll("{year}", String(new Date().getFullYear()))
    .replaceAll("{store_name}", siteName);

  const subtext =
    hf?.footer_subtext || "SSLCommerz • bKash • Nagad • Cash on Delivery • Nationwide Courier";

  const columns =
    hf?.footer_columns && hf.footer_columns.length > 0
      ? hf.footer_columns
      : [
          {
            title: "About Us",
            links: footer_links.about_us.map((p) => ({
              label: p.title,
              url:
                p.slug === "blog"
                  ? "/blog"
                  : p.slug === "order-tracking"
                  ? "/order-tracking"
                  : `/${p.slug}`,
            })),
          },
          {
            title: "Policy",
            links: footer_links.policy.map((p) => ({ label: p.title, url: `/${p.slug}` })),
          },
        ];

  const bottomLinks = hf?.footer_bottom_links ?? [];
  const waNumber = (store.whatsapp_number || "8801700000100").replace(/\D+/g, "");

  const BrandBlock = (
    <div className="space-y-4">
      <Link href="/" className="text-2xl font-extrabold tracking-tight inline-block">
        {config.theme?.logo_light ? (
          <img
            src={config.theme.logo_light}
            alt={siteName}
            className="h-9 w-auto max-w-[200px] object-contain"
          />
        ) : (
          <span style={{ color: footerHeading }}>{siteName}</span>
        )}
      </Link>
      <p className="text-sm opacity-80 leading-relaxed">
        {store.tagline ||
          "Authentic smartphones, laptops, gadgets & accessories with official warranty across all 64 districts of Bangladesh."}
      </p>
      <div className="space-y-2 text-sm">
        <a href={`tel:${store.helpline}`} className="flex items-center gap-2 hover:opacity-80">
          <Phone className="w-4 h-4 shrink-0" style={{ color: footerAccent }} />
          <span>
            Helpline: <strong style={{ color: footerHeading }}>{store.helpline}</strong>
          </span>
        </a>
        <a
          href={`mailto:${store.email || "support@techhaatbd.com"}`}
          className="flex items-center gap-2 hover:opacity-80"
        >
          <Mail className="w-4 h-4 shrink-0" style={{ color: footerAccent }} />
          <span>{store.email || "support@techhaatbd.com"}</span>
        </a>
        <div className="flex items-start gap-2 opacity-80">
          <MapPin className="w-4 h-4 shrink-0 mt-0.5" style={{ color: footerAccent }} />
          <span>{store.address || "Dhanmondi, Dhaka-1209, Bangladesh"}</span>
        </div>
      </div>
    </div>
  );

  const SupportBlock = (
    <div className="space-y-4">
      <h3
        className="font-bold text-sm uppercase tracking-wider"
        style={{ color: footerHeading }}
      >
        Support &amp; Outlets
      </h3>
      <a
        href={`https://wa.me/${waNumber}`}
        target="_blank"
        rel="noreferrer"
        className="inline-flex items-center gap-2 bg-[#16A34A] hover:bg-green-700 text-white font-semibold px-4 py-2.5 rounded-xl text-sm transition"
      >
        <MessageCircle className="w-4 h-4" />
        Chat on WhatsApp
      </a>
      <div className="text-xs opacity-80 space-y-1.5 leading-relaxed">
        <p><strong style={{ color: footerHeading }}>Jamuna Future Park:</strong> Level 4, Block A</p>
        <p><strong style={{ color: footerHeading }}>Bashundhara City:</strong> Level 6, Block C</p>
        <p><strong style={{ color: footerHeading }}>Multiplan Center:</strong> Level 3, Shop 314</p>
      </div>
      <div className="flex items-center gap-2 text-xs">
        {[
          { label: "FB", href: store.facebook_url },
          { label: "YT", href: store.youtube_url },
          { label: "IG", href: store.instagram_url },
          { label: "TT", href: store.tiktok_url },
        ].map((soc) => (
          <a
            key={soc.label}
            href={soc.href || "#"}
            className="px-2.5 py-1 rounded bg-white/10 hover:opacity-80 transition font-bold"
            style={{ color: footerHeading }}
          >
            {soc.label}
          </a>
        ))}
      </div>
    </div>
  );

  const BottomBar = (
    <div className="pt-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs opacity-75">
      <div className="flex flex-wrap items-center justify-center sm:justify-start gap-x-4 gap-y-1">
        <p>{copyright}</p>
        {bottomLinks.map((bl, idx) => (
          <Link key={idx} href={bl.url} className="hover:opacity-100 underline-offset-2 hover:underline">
            {bl.label}
          </Link>
        ))}
      </div>
      <p className="text-center sm:text-right">{subtext}</p>
    </div>
  );

  return (
    <footer
      className="pt-14 pb-20 md:pb-8 mt-16 border-t border-white/10"
      style={{ backgroundColor: footerBg, color: footerText }}
    >
      <div className="max-w-7xl mx-auto px-4">
        {/* Variation #2: Minimal Centered */}
        {variant === "minimal_centered" ? (
          <div className="text-center space-y-6 pb-8 border-b border-white/10">
            <Link href="/" className="text-2xl font-extrabold tracking-tight inline-block">
              {config.theme?.logo_light ? (
                <img src={config.theme.logo_light} alt={siteName} className="h-9 mx-auto object-contain" />
              ) : (
                <span style={{ color: footerHeading }}>{siteName}</span>
              )}
            </Link>
            <div className="flex flex-wrap justify-center gap-x-6 gap-y-2 text-sm">
              {columns.flatMap((c) => c.links).slice(0, 12).map((lnk, idx) => (
                <Link key={idx} href={lnk.url} className="hover:opacity-80 transition">
                  {lnk.label}
                </Link>
              ))}
            </div>
            <div className="flex justify-center gap-3">
              <a
                href={`https://wa.me/${waNumber}`}
                target="_blank"
                rel="noreferrer"
                className="inline-flex items-center gap-2 bg-[#16A34A] text-white font-semibold px-4 py-2 rounded-full text-xs"
              >
                <MessageCircle className="w-3.5 h-3.5" /> WhatsApp Support
              </a>
              <a
                href={`tel:${store.helpline}`}
                style={{ borderColor: footerAccent, color: footerHeading }}
                className="inline-flex items-center gap-2 border px-4 py-2 rounded-full text-xs font-semibold"
              >
                <Phone className="w-3.5 h-3.5" style={{ color: footerAccent }} /> {store.helpline}
              </a>
            </div>
          </div>
        ) : variant === "newsletter_split" ? (
          /* Variation #3: Split Brand Card + Multi-Column Grid */
          <div className="grid grid-cols-1 lg:grid-cols-12 gap-8 pb-10 border-b border-white/10">
            <div className="lg:col-span-4 rounded-2xl bg-white/5 border border-white/10 p-6">
              {BrandBlock}
              <div className="mt-5">
                <a
                  href={`https://wa.me/${waNumber}`}
                  target="_blank"
                  rel="noreferrer"
                  className="inline-flex items-center gap-2 bg-[#16A34A] text-white font-semibold px-4 py-2.5 rounded-xl text-xs"
                >
                  <MessageCircle className="w-4 h-4" /> Chat on WhatsApp
                </a>
              </div>
            </div>
            <div className="lg:col-span-8 grid grid-cols-2 sm:grid-cols-3 gap-8">
              {columns.map((col, idx) => (
                <div key={idx}>
                  <h3 className="font-bold text-sm uppercase tracking-wider mb-4" style={{ color: footerHeading }}>
                    {col.title}
                  </h3>
                  <ul className="space-y-2.5 text-sm">
                    {col.links.map((lnk, li) => (
                      <li key={li}>
                        <Link href={lnk.url} className="hover:opacity-75 transition">
                          {lnk.label}
                        </Link>
                      </li>
                    ))}
                  </ul>
                </div>
              ))}
            </div>
          </div>
        ) : variant === "dark_compact" ? (
          /* Variation #4: Compact 3-Column Grid */
          <div className="grid grid-cols-1 md:grid-cols-3 gap-8 pb-8 border-b border-white/10">
            {BrandBlock}
            <div className="grid grid-cols-2 gap-6">
              {columns.slice(0, 2).map((col, idx) => (
                <div key={idx}>
                  <h3 className="font-bold text-xs uppercase tracking-wider mb-3" style={{ color: footerHeading }}>
                    {col.title}
                  </h3>
                  <ul className="space-y-1.5 text-xs">
                    {col.links.map((lnk, li) => (
                      <li key={li}>
                        <Link href={lnk.url} className="hover:opacity-75 transition">
                          {lnk.label}
                        </Link>
                      </li>
                    ))}
                  </ul>
                </div>
              ))}
            </div>
            {SupportBlock}
          </div>
        ) : variant === "boxed_cards" ? (
          /* Variation #5: Elevated Card Columns */
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5 pb-10 border-b border-white/10">
            <div className="rounded-2xl bg-white/5 border border-white/10 p-5">{BrandBlock}</div>
            {columns.slice(0, 2).map((col, idx) => (
              <div key={idx} className="rounded-2xl bg-white/5 border border-white/10 p-5">
                <h3 className="font-bold text-sm uppercase tracking-wider mb-4" style={{ color: footerHeading }}>
                  {col.title}
                </h3>
                <ul className="space-y-2 text-sm">
                  {col.links.map((lnk, li) => (
                    <li key={li}>
                      <Link href={lnk.url} className="hover:opacity-75 transition">
                        {lnk.label}
                      </Link>
                    </li>
                  ))}
                </ul>
              </div>
            ))}
            <div className="rounded-2xl bg-white/5 border border-white/10 p-5">{SupportBlock}</div>
          </div>
        ) : (
          /* Variation #1: Rich 4-Column Store (Default) */
          <>
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 pb-12 border-b border-white/10">
              {BrandBlock}
              {columns.map((col, idx) => (
                <div key={idx}>
                  <h3 className="font-bold text-sm uppercase tracking-wider mb-4" style={{ color: footerHeading }}>
                    {col.title}
                  </h3>
                  <ul className="space-y-2.5 text-sm">
                    {col.links.map((lnk, li) => (
                      <li key={li}>
                        <Link href={lnk.url} className="hover:opacity-75 transition">
                          {lnk.label}
                        </Link>
                      </li>
                    ))}
                  </ul>
                </div>
              ))}
              {SupportBlock}
            </div>

            {/* Bottom SEO Quick-Link Directory */}
            <div className="py-6 border-b border-white/10 flex flex-wrap gap-x-4 gap-y-2 text-xs opacity-70">
              <span className="font-semibold" style={{ color: footerHeading }}>Popular Categories:</span>
              {nav_categories.map((cat) => (
                <Link key={cat.id} href={`/shop/${cat.slug}`} className="hover:opacity-100">
                  {cat.name}
                </Link>
              ))}
            </div>
          </>
        )}

        {BottomBar}
      </div>
    </footer>
  );
}
