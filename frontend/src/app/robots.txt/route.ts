import { NextResponse } from "next/server";
import { API_URL } from "@/lib/api";

export const dynamic = "force-dynamic";

export async function GET() {
  try {
    const res = await fetch(`${API_URL}/seo/robots.txt`, {
      cache: "no-store",
      headers: { Accept: "text/plain" },
    });

    if (res.ok) {
      const txt = await res.text();
      return new NextResponse(txt, {
        status: 200,
        headers: {
          "Content-Type": "text/plain; charset=utf-8",
          "Cache-Control": "public, max-age=300",
        },
      });
    }
  } catch {
    // Fallback below if API is unreachable during build/boot
  }

  const siteUrl = (process.env.NEXT_PUBLIC_SITE_URL || "http://localhost:3000").replace(/\/+$/, "");
  const fallback = `User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /checkout\nDisallow: /account\n\nSitemap: ${siteUrl}/sitemap.xml\n`;

  return new NextResponse(fallback, {
    status: 200,
    headers: { "Content-Type": "text/plain; charset=utf-8" },
  });
}
