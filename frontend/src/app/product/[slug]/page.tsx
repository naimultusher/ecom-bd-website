import type { Metadata } from "next";
import { notFound } from "next/navigation";
import { serverFetch } from "@/lib/api";
import { ProductDetailClient } from "@/components/product/ProductDetailClient";
import { JsonLdScript } from "@/components/seo/JsonLdScript";

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const data = await serverFetch<any>(`/products/${slug}`, 60);
  if (!data?.product) return { title: "Product Not Found" };

  return {
    title: data.product.seo_meta?.meta_title || `${data.product.name} | TechHaat BD`,
    description: data.product.seo_meta?.meta_description || data.product.short_description,
    openGraph: {
      title: data.product.name,
      images: data.product.thumbnail ? [data.product.thumbnail] : [],
    },
  };
}

export default async function ProductPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  const data = await serverFetch<any>(`/products/${slug}`, 30);

  if (!data?.product) {
    notFound();
  }

  return (
    <>
      {data.json_ld?.map((schema: unknown, idx: number) => (
        <JsonLdScript key={idx} data={schema} />
      ))}
      <ProductDetailClient
        product={data.product}
        relatedProducts={data.related_products ?? []}
        breadcrumbs={data.breadcrumbs ?? []}
      />
    </>
  );
}
