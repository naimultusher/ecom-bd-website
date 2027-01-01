import type { Metadata } from "next";
import { serverFetch } from "@/lib/api";
import { ShopArchiveClient } from "@/components/shop/ShopArchiveClient";
import { JsonLdScript } from "@/components/seo/JsonLdScript";

export async function generateMetadata({
  params,
}: {
  params: Promise<{ category: string }>;
}): Promise<Metadata> {
  const { category } = await params;
  const data = await serverFetch<any>(`/products?category=${category}`, 60);
  const cat = data?.category;

  return {
    title: cat?.seo_meta?.meta_title || `${cat?.name || category} Price in Bangladesh | TechHaat BD`,
    description: cat?.seo_meta?.meta_description || cat?.description || undefined,
  };
}

export default async function CategoryShopPage({
  params,
  searchParams,
}: {
  params: Promise<{ category: string }>;
  searchParams: Promise<Record<string, string | undefined>>;
}) {
  const { category } = await params;
  const sp = await searchParams;
  const qs = new URLSearchParams({ category });
  Object.entries(sp).forEach(([k, v]) => {
    if (v) qs.set(k, v);
  });

  const data = await serverFetch<any>(`/products?${qs.toString()}`, 30);

  if (!data) {
    return <div className="max-w-7xl mx-auto px-4 py-16 text-center">Category not found.</div>;
  }

  return (
    <>
      {data.category?.json_ld?.map((schema: unknown, idx: number) => (
        <JsonLdScript key={idx} data={schema} />
      ))}
      <ShopArchiveClient
        category={data.category}
        products={data.products}
        filters={data.filters}
        query={sp}
      />
    </>
  );
}
