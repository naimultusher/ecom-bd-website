import type { Metadata } from "next";
import { notFound, redirect } from "next/navigation";
import { MapPin, Phone, Clock } from "lucide-react";
import { serverFetch } from "@/lib/api";
import { InquiryForm } from "@/components/cms/InquiryForm";
import { FaqAccordion } from "@/components/cms/FaqAccordion";
import { JsonLdScript } from "@/components/seo/JsonLdScript";

export async function generateMetadata({
  params,
}: {
  params: Promise<{ slug: string }>;
}): Promise<Metadata> {
  const { slug } = await params;
  const data = await serverFetch<any>(`/pages/${slug}`, 60);
  const page = data?.page;
  if (!page) return { title: "Page Not Found" };

  return {
    title: page.seo_meta?.meta_title || `${page.title} | TechHaat BD`,
    description: page.seo_meta?.meta_description || undefined,
  };
}

export default async function DynamicCmsPage({
  params,
}: {
  params: Promise<{ slug: string }>;
}) {
  const { slug } = await params;
  if (slug === "blog") redirect("/blog");
  if (slug === "order-tracking") redirect("/order-tracking");

  const data = await serverFetch<any>(`/pages/${slug}`, 60);
  if (!data?.page) notFound();

  const { page, json_ld } = data;

  return (
    <div className="max-w-4xl mx-auto px-4 py-10 space-y-8">
      <JsonLdScript data={json_ld} />

      <div className="border-b border-gray-200 pb-5">
        <h1 className="text-3xl font-extrabold text-[#111111]">{page.title}</h1>
      </div>

      {page.content && (
        <div
          className="prose-store text-sm md:text-[15px]"
          dangerouslySetInnerHTML={{ __html: page.content }}
        />
      )}

      {page.template === "faqs" && page.extra_data?.faqs?.length > 0 && (
        <FaqAccordion faqs={page.extra_data.faqs} />
      )}

      {page.template === "contact_us" && (
        <div className="space-y-8">
          {page.extra_data?.showrooms?.length > 0 && (
            <div className="grid grid-cols-1 md:grid-cols-3 gap-4">
              {page.extra_data.showrooms.map((s: any, idx: number) => (
                <div key={idx} className="bg-white rounded-2xl border border-gray-200 p-5 space-y-2">
                  <h3 className="font-extrabold text-sm text-[#111111]">{s.name}</h3>
                  <p className="text-xs text-gray-600 flex items-start gap-1.5">
                    <MapPin className="w-3.5 h-3.5 text-[#F97316] shrink-0 mt-0.5" />
                    {s.address}
                  </p>
                  <p className="text-xs text-gray-700 flex items-center gap-1.5 font-semibold">
                    <Phone className="w-3.5 h-3.5 text-[#F97316]" />
                    {s.phone}
                  </p>
                  <p className="text-[11px] text-gray-500 flex items-center gap-1.5">
                    <Clock className="w-3.5 h-3.5 text-gray-400" />
                    {s.hours}
                  </p>
                </div>
              ))}
            </div>
          )}
          <InquiryForm type="contact" />
        </div>
      )}

      {page.template === "complaint_advice" && <InquiryForm type="complaint" />}
      {page.template === "corporate" && <InquiryForm type="corporate" />}
    </div>
  );
}
