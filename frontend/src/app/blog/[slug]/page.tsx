import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { ArrowLeft, ArrowRight, Check, X } from "lucide-react";
import { serverFetch } from "@/lib/api";
import { formatBDT } from "@/lib/format";
import { JsonLdScript } from "@/components/seo/JsonLdScript";

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const data = await serverFetch<any>(`/blog/${slug}`, 60);
  const post = data?.post;
  if (!post) return { title: "Article Not Found" };

  return {
    title: post.seo_meta?.meta_title || `${post.title} | TechHaat Blog`,
    description: post.seo_meta?.meta_description || post.excerpt,
  };
}

export default async function SingleBlogPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const data = await serverFetch<any>(`/blog/${slug}`, 60);
  if (!data?.post) notFound();

  const { post, prev_post, next_post, related_posts, sidebar, json_ld } = data;

  return (
    <div>
      {json_ld?.map((schema: unknown, idx: number) => (
        <JsonLdScript key={idx} data={schema} />
      ))}

      {/* Dedicated Black Blog Header */}
      <div className="bg-[#0B0B0B] text-white border-b border-white/10">
        <div className="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between gap-3">
          <Link href="/blog" className="text-xl font-extrabold">
            TechHaat <span className="text-[#F97316]">Blog</span>
          </Link>
          <Link
            href="/shop"
            className="border-2 border-[#F97316] text-[#F97316] hover:bg-[#F97316] hover:text-white text-xs font-bold px-4 py-1.5 rounded-full transition"
          >
            Shop
          </Link>
        </div>
      </div>

      <div className="max-w-7xl mx-auto px-4 py-10 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <article className="lg:col-span-8 space-y-6">
          {post.category && (
            <Link href={`/blog?category=${post.category.slug}`} className="text-xs font-bold uppercase text-[#F97316]">
              {post.category.name}
            </Link>
          )}
          <h1 className="text-2xl md:text-4xl font-extrabold text-[#111111] leading-tight">
            {post.title}
          </h1>
          <div className="text-xs text-gray-500 flex items-center gap-3">
            <span>By <strong className="text-gray-900">{post.author?.name || "TechHaat Editorial"}</strong></span>
            <span>•</span>
            <span>{post.published_at ? new Date(post.published_at).toLocaleDateString("en-GB") : ""}</span>
            <span>•</span>
            <span>{post.reading_time_min || 4} min read</span>
          </div>

          {post.featured_image && (
            <img
              src={post.featured_image}
              alt={post.featured_image_alt || post.title}
              className="w-full rounded-2xl aspect-video object-cover border border-gray-200"
            />
          )}

          <div
            className="prose-store text-[15px]"
            dangerouslySetInnerHTML={{ __html: post.content }}
          />

          {/* Orange-Header Pros & Cons Box */}
          {(post.pros?.length > 0 || post.cons?.length > 0) && (
            <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
              {post.pros?.length > 0 && (
                <div className="rounded-2xl border border-green-200 overflow-hidden bg-[#F0FDF4]">
                  <div className="bg-[#16A34A] text-white px-4 py-2.5 text-sm font-extrabold">
                    Pros
                  </div>
                  <ul className="p-4 space-y-2 text-sm">
                    {post.pros.map((p: string, i: number) => (
                      <li key={i} className="flex items-start gap-2">
                        <Check className="w-4 h-4 text-[#16A34A] shrink-0 mt-0.5" />
                        <span>{p}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              )}
              {post.cons?.length > 0 && (
                <div className="rounded-2xl border border-rose-200 overflow-hidden bg-[#FEF2F2]">
                  <div className="bg-rose-600 text-white px-4 py-2.5 text-sm font-extrabold">
                    Cons
                  </div>
                  <ul className="p-4 space-y-2 text-sm">
                    {post.cons.map((c: string, i: number) => (
                      <li key={i} className="flex items-start gap-2">
                        <X className="w-4 h-4 text-rose-600 shrink-0 mt-0.5" />
                        <span>{c}</span>
                      </li>
                    ))}
                  </ul>
                </div>
              )}
            </div>
          )}

          {/* Orange-Header Comparison Table */}
          {post.comparison_table?.headers && (
            <div className="overflow-x-auto rounded-2xl border border-gray-200">
              <table className="w-full text-sm">
                <thead>
                  <tr className="bg-[#F97316] text-white text-left">
                    {post.comparison_table.headers.map((h: string, i: number) => (
                      <th key={i} className="px-4 py-3 font-bold">{h}</th>
                    ))}
                  </tr>
                </thead>
                <tbody className="divide-y divide-gray-200 bg-white">
                  {post.comparison_table.rows?.map((row: string[], ri: number) => (
                    <tr key={ri}>
                      {row.map((cell, ci) => (
                        <td key={ci} className={`px-4 py-3 ${ci === 0 ? "font-bold bg-[#F8F9FA]" : ""}`}>
                          {cell}
                        </td>
                      ))}
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}

          {/* FAQ Section */}
          {post.faq_items?.length > 0 && (
            <div className="bg-[#F8F9FA] rounded-2xl border border-gray-200 p-6 space-y-3">
              <h2 className="text-lg font-extrabold">FAQs</h2>
              {post.faq_items.map((faq: any, i: number) => (
                <div key={i} className="bg-white rounded-xl p-4 border border-gray-200">
                  <p className="font-bold text-sm">{faq.question}</p>
                  <p className="text-sm text-gray-600 mt-1">{faq.answer}</p>
                </div>
              ))}
            </div>
          )}

          {/* Author Bio Box */}
          <div className="bg-[#FFF7ED] border border-orange-200 rounded-2xl p-5">
            <p className="text-xs font-bold uppercase text-[#F97316]">About the Author</p>
            <p className="font-extrabold text-base mt-0.5">{post.author?.name || "TechHaat Editorial"}</p>
            <p className="text-sm text-gray-600 mt-1">{post.author_bio || "Technology writer & product reviewer at TechHaat BD."}</p>
          </div>

          {/* Prev / Next */}
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-4 border-t border-gray-200">
            {prev_post ? (
              <Link href={`/blog/${prev_post.slug}`} className="p-4 rounded-xl border border-gray-200 hover:border-[#F97316] transition">
                <span className="text-xs text-gray-400 flex items-center gap-1"><ArrowLeft className="w-3 h-3" /> Previous</span>
                <p className="text-sm font-bold mt-1 line-clamp-1">{prev_post.title}</p>
              </Link>
            ) : <div />}
            {next_post && (
              <Link href={`/blog/${next_post.slug}`} className="p-4 rounded-xl border border-gray-200 hover:border-[#F97316] transition text-right">
                <span className="text-xs text-gray-400 inline-flex items-center gap-1">Next <ArrowRight className="w-3 h-3" /></span>
                <p className="text-sm font-bold mt-1 line-clamp-1">{next_post.title}</p>
              </Link>
            )}
          </div>

          {/* Related Posts */}
          {related_posts?.length > 0 && (
            <div className="pt-4">
              <h2 className="text-xl font-extrabold mb-4">Related Posts</h2>
              <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                {related_posts.map((rp: any) => (
                  <Link key={rp.id} href={`/blog/${rp.slug}`} className="p-4 rounded-2xl border border-gray-200 hover:border-[#F97316] bg-white transition">
                    <p className="font-bold text-sm line-clamp-2">{rp.title}</p>
                    <p className="text-xs text-gray-500 mt-1 line-clamp-2">{rp.excerpt}</p>
                  </Link>
                ))}
              </div>
            </div>
          )}
        </article>

        {/* Shared Sticky Right Sidebar */}
        <aside className="lg:col-span-4 space-y-6">
          <div className="sticky top-[112px] space-y-6">
            {sidebar?.banner && (
              <Link href={sidebar.banner.link_url || "/shop"} className="block rounded-2xl overflow-hidden bg-[#0B0B0B]">
                <img src={sidebar.banner.image} alt={sidebar.banner.title} className="w-full" />
              </Link>
            )}
            <div className="bg-white rounded-2xl border border-gray-200 p-5">
              <h3 className="text-sm font-extrabold uppercase tracking-wider mb-3">Trending Products</h3>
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
          </div>
        </aside>
      </div>
    </div>
  );
}
