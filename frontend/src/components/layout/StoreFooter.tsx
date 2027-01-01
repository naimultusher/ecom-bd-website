import Link from "next/link";
import { Mail, MapPin, MessageCircle, Phone } from "lucide-react";
import type { StoreConfig } from "@/types";

export function StoreFooter({ config }: { config: StoreConfig }) {
  const { store, footer_links, nav_categories } = config;
  const waNumber = (store.whatsapp_number || "8801700000100").replace(/\D+/g, "");

  return (
    <footer className="bg-[#0B0B0B] text-gray-300 pt-14 pb-20 md:pb-8 mt-16 border-t border-white/10">
      <div className="max-w-7xl mx-auto px-4">
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 pb-12 border-b border-white/10">
          {/* Brand & Contact */}
          <div className="space-y-4">
            <Link href="/" className="text-2xl font-extrabold tracking-tight inline-block">
              {config.theme?.logo_light ? (
                <img
                  src={config.theme.logo_light}
                  alt={config.theme.site_name || store.store_name || "Store"}
                  className="h-9 w-auto max-w-[200px] object-contain"
                />
              ) : (
                <span className="text-white">
                  {config.theme?.site_name || store.store_name || "TechHaat BD"}
                </span>
              )}
            </Link>
            <p className="text-sm text-gray-400 leading-relaxed">
              {store.tagline || "Authentic smartphones, laptops, gadgets & accessories with official warranty across all 64 districts of Bangladesh."}
            </p>
            <div className="space-y-2 text-sm">
              <a href={`tel:${store.helpline}`} className="flex items-center gap-2 hover:text-[#F97316]">
                <Phone className="w-4 h-4 text-[#F97316]" />
                <span>Helpline: <strong className="text-white">{store.helpline}</strong></span>
              </a>
              <a href={`mailto:${store.email || "support@techhaatbd.com"}`} className="flex items-center gap-2 hover:text-[#F97316]">
                <Mail className="w-4 h-4 text-[#F97316]" />
                <span>{store.email || "support@techhaatbd.com"}</span>
              </a>
              <div className="flex items-start gap-2 text-gray-400">
                <MapPin className="w-4 h-4 text-[#F97316] shrink-0 mt-0.5" />
                <span>{store.address || "Dhanmondi, Dhaka-1209, Bangladesh"}</span>
              </div>
            </div>
            <div className="flex gap-2 pt-1">
              <span className="px-3 py-1.5 rounded-lg border border-white/15 bg-white/5 text-[11px] font-semibold text-white">
                Google Play
              </span>
              <span className="px-3 py-1.5 rounded-lg border border-white/15 bg-white/5 text-[11px] font-semibold text-white">
                App Store
              </span>
            </div>
          </div>

          {/* About Us Column (9 mandatory links) */}
          <div>
            <h3 className="text-white font-bold text-sm uppercase tracking-wider mb-4">
              About Us
            </h3>
            <ul className="space-y-2.5 text-sm">
              {footer_links.about_us.map((page) => (
                <li key={page.id}>
                  <Link
                    href={page.slug === "blog" ? "/blog" : page.slug === "order-tracking" ? "/order-tracking" : `/${page.slug}`}
                    className="hover:text-[#F97316] transition"
                  >
                    {page.title}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* Policy Column (8 mandatory links) */}
          <div>
            <h3 className="text-white font-bold text-sm uppercase tracking-wider mb-4">
              Policy
            </h3>
            <ul className="space-y-2.5 text-sm">
              {footer_links.policy.map((page) => (
                <li key={page.id}>
                  <Link href={`/${page.slug}`} className="hover:text-[#F97316] transition">
                    {page.title}
                  </Link>
                </li>
              ))}
            </ul>
          </div>

          {/* WhatsApp & Store Outlets */}
          <div className="space-y-4">
            <h3 className="text-white font-bold text-sm uppercase tracking-wider">
              Support & Outlets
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
            <div className="text-xs text-gray-400 space-y-1.5 leading-relaxed">
              <p><strong className="text-white">Jamuna Future Park:</strong> Level 4, Block A</p>
              <p><strong className="text-white">Bashundhara City:</strong> Level 6, Block C</p>
              <p><strong className="text-white">Multiplan Center:</strong> Level 3, Shop 314</p>
            </div>
            <div className="flex items-center gap-3 text-xs">
              <a href={store.facebook_url || "#"} className="px-2.5 py-1 rounded bg-white/10 hover:bg-[#F97316] hover:text-white transition">FB</a>
              <a href={store.youtube_url || "#"} className="px-2.5 py-1 rounded bg-white/10 hover:bg-[#F97316] hover:text-white transition">YT</a>
              <a href={store.instagram_url || "#"} className="px-2.5 py-1 rounded bg-white/10 hover:bg-[#F97316] hover:text-white transition">IG</a>
              <a href={store.tiktok_url || "#"} className="px-2.5 py-1 rounded bg-white/10 hover:bg-[#F97316] hover:text-white transition">TT</a>
            </div>
          </div>
        </div>

        {/* Bottom SEO Quick-Link Directory */}
        <div className="py-6 border-b border-white/10 flex flex-wrap gap-x-4 gap-y-2 text-xs text-gray-500">
          <span className="text-gray-400 font-semibold">Popular Categories:</span>
          {nav_categories.map((cat) => (
            <Link key={cat.id} href={`/shop/${cat.slug}`} className="hover:text-[#F97316]">
              {cat.name}
            </Link>
          ))}
        </div>

        <div className="pt-6 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-gray-500">
          <p>© {new Date().getFullYear()} {store.store_name || "TechHaat BD"}. All rights reserved.</p>
          <p>SSLCommerz • bKash • Nagad • Cash on Delivery • Nationwide Courier</p>
        </div>
      </div>
    </footer>
  );
}
