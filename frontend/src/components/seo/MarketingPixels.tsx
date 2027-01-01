"use client";

import Script from "next/script";

interface PixelsMap {
  meta_pixel?: { pixel_id?: string };
  google_tag_manager?: { container_id?: string };
  google_analytics_4?: { measurement_id?: string };
  google_ads?: { conversion_id?: string; conversion_label?: string };
  tiktok_pixel?: { pixel_id?: string };
  snapchat_pixel?: { pixel_id?: string };
  pinterest_tag?: { tag_id?: string };
  microsoft_clarity?: { project_id?: string };
  custom_tracking_scripts?: { head_script?: string };
}

function safeId(value?: string): string {
  return (value ?? "").trim().replace(/[^a-zA-Z0-9_-]/g, "");
}

export function MarketingPixels({ pixels }: { pixels?: PixelsMap }) {
  if (!pixels) return null;

  const metaId = safeId(pixels.meta_pixel?.pixel_id);
  const gtmId = safeId(pixels.google_tag_manager?.container_id);
  const ga4Id = safeId(pixels.google_analytics_4?.measurement_id);
  const gadsId = safeId(pixels.google_ads?.conversion_id);
  const tiktokId = safeId(pixels.tiktok_pixel?.pixel_id);
  const snapId = safeId(pixels.snapchat_pixel?.pixel_id);
  const pinId = safeId(pixels.pinterest_tag?.tag_id);
  const clarityId = safeId(pixels.microsoft_clarity?.project_id);

  return (
    <>
      {/* Google Tag Manager */}
      {gtmId && (
        <Script id="gtm-script" strategy="afterInteractive">
          {`(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','${gtmId}');`}
        </Script>
      )}

      {/* Meta Pixel (Facebook / Instagram) */}
      {metaId && (
        <Script id="meta-pixel" strategy="afterInteractive">
          {`!function(f,b,e,v,n,t,s)
{if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};
if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];
s.parentNode.insertBefore(t,s)}(window, document,'script',
'https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '${metaId}');
fbq('track', 'PageView');`}
        </Script>
      )}

      {/* Google Analytics 4 / Google Ads */}
      {(ga4Id || gadsId) && (
        <>
          <Script
            src={`https://www.googletagmanager.com/gtag/js?id=${ga4Id || gadsId}`}
            strategy="afterInteractive"
          />
          <Script id="gtag-init" strategy="afterInteractive">
            {`window.dataLayer = window.dataLayer || [];
function gtag(){dataLayer.push(arguments);}
gtag('js', new Date());
${ga4Id ? `gtag('config', '${ga4Id}');` : ""}
${gadsId ? `gtag('config', '${gadsId}');` : ""}`}
          </Script>
        </>
      )}

      {/* TikTok Pixel */}
      {tiktokId && (
        <Script id="tiktok-pixel" strategy="afterInteractive">
          {`!function (w, d, t) {
w.TiktokAnalyticsObject=t;var ttq=w[t]=w[t]||[];ttq.methods=["page","track","identify","instances","debug","on","off","once","ready","alias","group","enableCookie","disableCookie"],ttq.setAndDefer=function(t,e){t[e]=function(){t.push([e].concat(Array.prototype.slice.call(arguments,0)))}};for(var i=0;i<ttq.methods.length;i++)ttq.setAndDefer(ttq,ttq.methods[i]);ttq.instance=function(t){for(var e=ttq._i[t]||[],n=0;n<ttq.methods.length;n++)ttq.setAndDefer(e,ttq.methods[n]);return e},ttq.load=function(e,n){var i="https://analytics.tiktok.com/i18n/pixel/events.js";ttq._i=ttq._i||{},ttq._i[e]=[],ttq._i[e]._u=i,ttq._t=ttq._t||{},ttq._t[e]=+new Date,ttq._o=ttq._o||{},ttq._o[e]=n||{};var o=document.createElement("script");o.type="text/javascript",o.async=!0,o.src=i+"?sdkid="+e+"&lib="+t;var a=document.getElementsByTagName("script")[0];a.parentNode.insertBefore(o,a)};
ttq.load('${tiktokId}');
ttq.page();
}(window, document, 'ttq');`}
        </Script>
      )}

      {/* Snapchat Pixel */}
      {snapId && (
        <Script id="snap-pixel" strategy="afterInteractive">
          {`(function(e,t,n){if(e.snaptr)return;var a=e.snaptr=function()
{a.handleRequest?a.handleRequest.apply(a,arguments):a.queue.push(arguments)};
a.queue=[];var s='script';r=t.createElement(s);r.async=!0;
r.src=n;var u=t.getElementsByTagName(s)[0];
u.parentNode.insertBefore(r,u);})(window,document,
'https://sc-static.net/scevent.min.js');
snaptr('init', '${snapId}');
snaptr('track', 'PAGE_VIEW');`}
        </Script>
      )}

      {/* Pinterest Tag */}
      {pinId && (
        <Script id="pinterest-tag" strategy="afterInteractive">
          {`!function(e){if(!window.pintrk){window.pintrk = function () {
window.pintrk.queue.push(Array.prototype.slice.call(arguments))};var
n=window.pintrk;n.queue=[],n.version="3.0";var
t=document.createElement("script");t.async=!0,t.src=e;var
r=document.getElementsByTagName("script")[0];
r.parentNode.insertBefore(t,r)}}("https://s.pinimg.com/ct/core.js");
pintrk('load', '${pinId}');
pintrk('page');`}
        </Script>
      )}

      {/* Microsoft Clarity */}
      {clarityId && (
        <Script id="ms-clarity" strategy="afterInteractive">
          {`(function(c,l,a,r,i,t,y){
c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
})(window, document, "clarity", "script", "${clarityId}");`}
        </Script>
      )}
    </>
  );
}
