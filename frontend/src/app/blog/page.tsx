import Link from "next/link";
import { ArrowRight, Search } from "lucide-react";
import { serverFetch } from "@/lib/api";
import { formatBDT } from "@/lib/format";

export const metadata = {
  title: "Blog — Buying Guides, Reviews & Comparisons | TechHaat BD",
  description: "Read smartphone reviews, laptop buying guides, side-by-side comparisons, and tech tips for Bangladesh.",
};

export default async function BlogArchivePage({
  searchParams,
}: {
  searchParams: Promise<{ category?: string; q?: string; page?: string }>;
}) {
  const sp = await searchParams;
  const qs = new URLSearchParams();
  if (sp.category) qs.set("category", sp.category);
  if (sp.q) qs.set("q", sp.q);
  if (sp.page) qs.set("page", sp.page);

  const data = await serverFetch<any>(`/blog?${qs.toString()}`, 60);
  const posts = data?.posts?.data ?? [];
  const sidebar = data?.sidebar;

  return (
    <div>
      {/* Dedicated Black Blog Header */}
      <div className="bg-[#0B0B0B] text-white border-b border-white/10">
        <div className="max-w-7xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-6 overflow-x-auto no-scrollbar">
            <Link href="/blog" className="text-xl font-extrabold shrink-0">
              TechHaat <span className="text-[#F97316]">Blog</span>
            </Link>
            <div className="flex items-center gap-4 text-xs md:text-sm font-medium">
              <Link href="/blog" className={!sp.category ? "text-[#F97316] font-bold" : "hover:text-[#F97316]"}>
                All
              </Link>
              {(sidebar?.categories ?? []).map((c: any) => (
                <Link
                  key={c.id}
                  href={`/blog?category=${c.slug}`}
                  className={`shrink-0 ${sp.category === c.slug ? "text-[#F97316] font-bold" : "hover:text-[#F97316]"}`}
                >
                  {c.name}
                </Link>
              ))}
            </div>
          </div>
          <Link
            href="/shop"
            className="border-2 border-[#F97316] text-[#F97316] hover:bg-[#F97316] hover:text-white text-xs font-bold px-4 py-1.5 rounded-full transition"
          >
            Shop
          </Link>
        </div>
      </div>

      {/* 70/30 Main Layout */}
      <div className="max-w-7xl mx-auto px-4 py-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <div className="lg:col-span-8">
          <h1 className="text-2xl md:text-3xl font-extrabold text-[#111111] mb-6">
            Latest <span className="text-brand-gradient">Guides & Reviews</span>
          </h1>
          <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
            {posts.map((post: any) => (
              <article
                key={post.id}
                className="bg-white rounded-2xl border border-gray-200 overflow-hidden hover:border-[#F97316] transition flex flex-col"
              >
                <Link href={`/blog/${post.slug}`} className="aspect-video block overflow-hidden bg-[#111111]">
                  <img
                    src={post.featured_image || "https://placehold.co/640x360?text=Blog"}
                    alt={post.featured_image_alt || post.title}
                    className="w-full h-full object-cover hover:scale-105 transition duration-300"
                  />
                </Link>
                <div className="p-5 flex-1 flex flex-col">
                  {post.category && (
                    <span className="text-[11px] font-bold uppercase text-[#F97316]">
                      {post.category.name}
                    </span>
                  )}
                  <Link
                    href={`/blog/${post.slug}`}
                    className="text-base font-extrabold text-[#111111] hover:text-[#F97316] mt-1 line-clamp-2"
                  >
                    {post.title}
                  </Link>
                  <p className="text-xs text-gray-400 mt-1">
                    {post.published_at ? new Date(post.published_at).toLocaleDateString("en-GB") : ""}
                  </p>
                  <p className="text-sm text-gray-600 mt-2 line-clamp-3 flex-1">{post.excerpt}</p>
                  <Link
                    href={`/blog/${post.slug}`}
                    className="mt-4 inline-flex items-center gap-1 text-xs font-extrabold text-[#F97316] hover:underline"
                  >
                    READ MORE <ArrowRight className="w-3.5 h-3.5" />
                  </Link>
                </div>
              </article>
            ))}
          </div>
        </div>

        {/* Sticky Right Sidebar (30%) */}
        <aside className="lg:col-span-4 space-y-6">
          <div className="sticky top-[112px] space-y-6">
            {sidebar?.banner && (
              <Link href={sidebar.banner.link_url || "/shop"} className="block rounded-2xl overflow-hidden bg-[#0B0B0B]">
                <img src={sidebar.banner.image} alt={sidebar.banner.title} className="w-full object-cover" />
              </Link>
            )}

            <form action="/blog" className="bg-white rounded-2xl border border-gray-200 p-4">
              <h3 className="text-sm font-extrabold mb-2">Search Articles</h3>
              <div className="flex gap-2">
                <input
                  name="q"
                  defaultValue={sp.q || ""}
                  placeholder="Search reviews..."
                  className="flex-1 border rounded-xl px-3 py-2 text-xs"
                />
                <button type="submit" className="bg-[#F97316] hover:bg-[#EA580C] text-white px-3 rounded-xl">
                  <Search className="w-4 h-4" />
                </button>
              </div>
            </form>

            {/* Trending Products */}
            <div className="bg-white rounded-2xl border border-gray-200 p-5">
              <h3 className="text-sm font-extrabold uppercase tracking-wider mb-3">
                Trending Products
              </h3>
              <div className="space-y-3">
                {(sidebar?.trending_products ?? []).map((p: any) => (
                  <Link key={p.id} href={`/product/${p.slug}`} className="flex items-center gap-3 hover:bg-[#F8F9FA] p-1.5 rounded-xl">
                    <img src={p.thumbnail || "https://placehold.co/64x64?text=P"} alt={p.name} className="w-12 h-12 rounded-lg object-contain bg-[#F8F9FA]" />
                    <div className="min-w-0 flex-1">
                      <p className="text-xs font-bold truncate">{p.name}</p>
                      <p className="text-xs font-bold text-[#F97316]">{formatBDT(p.effective_price)}</p>
                    </div>
                  </Link>
                ))}
              </div>
            </div>

            {/* Recent Posts */}
            <div className="bg-white rounded-2xl border border-gray-200 p-5">
              <h3 className="text-sm font-extrabold uppercase tracking-wider mb-3">
                Recent Posts
              </h3>
              <div className="space-y-2.5">
                {(sidebar?.recent_posts ?? []).map((rp: any) => (
                  <Link key={rp.id} href={`/blog/${rp.slug}`} className="block text-xs font-semibold text-gray-800 hover:text-[#F97316] border-b border-gray-100 pb-2 last:border-0">
                    {rp.title}
                  </Link>
                ))}
              </div>
            </div>
          </div>
        </aside>
      </div>
    </div>
  );
}
