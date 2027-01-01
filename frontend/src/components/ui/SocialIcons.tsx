import React from "react";

export interface SocialLinksMap {
  facebook?: string | null;
  instagram?: string | null;
  youtube?: string | null;
  tiktok?: string | null;
  whatsapp?: string | null;
  messenger?: string | null;
  x?: string | null;
  linkedin?: string | null;
  telegram?: string | null;
  pinterest?: string | null;
}

const PLATFORMS: {
  key: keyof SocialLinksMap;
  label: string;
  renderIcon: () => React.ReactNode;
}[] = [
  {
    key: "facebook",
    label: "Facebook",
    renderIcon: () => (
      <svg viewBox="0 0 24 24" className="w-5 h-5" aria-hidden="true">
        <circle cx="12" cy="12" r="12" fill="#1877F2" />
        <path
          fill="#FFFFFF"
          d="M13.5 19v-6.3h2.1l.32-2.45H13.5V8.68c0-.71.2-1.2 1.22-1.2h1.3V5.3a17 17 0 0 0-1.9-.1c-1.88 0-3.17 1.15-3.17 3.26v1.8H8.82v2.45h2.13V19h2.55Z"
        />
      </svg>
    ),
  },
  {
    key: "instagram",
    label: "Instagram",
    renderIcon: () => (
      <svg viewBox="0 0 24 24" className="w-5 h-5" aria-hidden="true">
        <defs>
          <linearGradient id="ig-grad" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stopColor="#F58529" />
            <stop offset="35%" stopColor="#DD2A7B" />
            <stop offset="70%" stopColor="#8134AF" />
            <stop offset="100%" stopColor="#515BD4" />
          </linearGradient>
        </defs>
        <rect width="24" height="24" rx="6" fill="url(#ig-grad)" />
        <rect x="5" y="5" width="14" height="14" rx="4" fill="none" stroke="#FFFFFF" strokeWidth="1.7" />
        <circle cx="12" cy="12" r="3.4" fill="none" stroke="#FFFFFF" strokeWidth="1.7" />
        <circle cx="16.2" cy="7.8" r="1" fill="#FFFFFF" />
      </svg>
    ),
  },
  {
    key: "youtube",
    label: "YouTube",
    renderIcon: () => (
      <svg viewBox="0 0 24 24" className="w-5 h-5" aria-hidden="true">
        <rect width="24" height="24" rx="6" fill="#FF0000" />
        <path fill="#FFFFFF" d="M18.6 8.3a2 2 0 0 0-1.4-1.4C15.95 6.5 12 6.5 12 6.5s-3.95 0-5.2.4a2 2 0 0 0-1.4 1.4A21 21 0 0 0 5 12a21 21 0 0 0 .4 3.7 2 2 0 0 0 1.4 1.4c1.25.4 5.2.4 5.2.4s3.95 0 5.2-.4a2 2 0 0 0 1.4-1.4A21 21 0 0 0 19 12a21 21 0 0 0-.4-3.7ZM10.4 14.3V9.7l4 2.3-4 2.3Z" />
      </svg>
    ),
  },
  {
    key: "tiktok",
    label: "TikTok",
    renderIcon: () => (
      <svg viewBox="0 0 24 24" className="w-5 h-5" aria-hidden="true">
        <rect width="24" height="24" rx="6" fill="#000000" />
        <path
          fill="#25F4EE"
          d="M15.4 5.2a4.3 4.3 0 0 0 3 2.5v2.3a6.5 6.5 0 0 1-3-.9v4.7a4.6 4.6 0 1 1-4.6-4.6c.25 0 .5.02.73.06v2.36a2.3 2.3 0 1 0 1.6 2.18V5.2h2.27Z"
          transform="translate(-0.5,-0.3)"
        />
        <path
          fill="#FE2C55"
          d="M15.4 5.2a4.3 4.3 0 0 0 3 2.5v2.3a6.5 6.5 0 0 1-3-.9v4.7a4.6 4.6 0 1 1-4.6-4.6c.25 0 .5.02.73.06v2.36a2.3 2.3 0 1 0 1.6 2.18V5.2h2.27Z"
          transform="translate(0.5,0.3)"
        />
        <path
          fill="#FFFFFF"
          d="M15.4 5.2a4.3 4.3 0 0 0 3 2.5v2.3a6.5 6.5 0 0 1-3-.9v4.7a4.6 4.6 0 1 1-4.6-4.6c.25 0 .5.02.73.06v2.36a2.3 2.3 0 1 0 1.6 2.18V5.2h2.27Z"
        />
      </svg>
    ),
  },
  {
    key: "whatsapp",
    label: "WhatsApp",
    renderIcon: () => (
      <svg viewBox="0 0 24 24" className="w-5 h-5" aria-hidden="true">
        <circle cx="12" cy="12" r="12" fill="#25D366" />
        <path
          fill="#FFFFFF"
          d="M17.2 14.3c-.28-.14-1.66-.82-1.92-.91-.26-.1-.45-.14-.64.14s-.73.91-.9 1.1c-.16.19-.33.21-.61.07a7.7 7.7 0 0 1-2.27-1.4 8.5 8.5 0 0 1-1.57-1.95c-.16-.28-.02-.43.12-.57.13-.12.28-.33.42-.49.14-.17.19-.28.28-.47.1-.19.05-.35-.02-.49-.07-.14-.64-1.53-.87-2.1-.23-.55-.47-.48-.64-.49h-.54c-.19 0-.49.07-.75.35s-.98.96-.98 2.34 1 2.72 1.14 2.91c.14.19 1.98 3.02 4.8 4.24.67.29 1.19.46 1.6.59.67.21 1.28.18 1.76.11.54-.08 1.66-.68 1.89-1.33.24-.66.24-1.22.17-1.33-.07-.12-.26-.19-.54-.33Z"
        />
      </svg>
    ),
  },
  {
    key: "messenger",
    label: "Messenger",
    renderIcon: () => (
      <svg viewBox="0 0 24 24" className="w-5 h-5" aria-hidden="true">
        <defs>
          <linearGradient id="msg-grad" x1="0%" y1="100%" x2="100%" y2="0%">
            <stop offset="0%" stopColor="#0099FF" />
            <stop offset="100%" stopColor="#A033FF" />
          </linearGradient>
        </defs>
        <circle cx="12" cy="12" r="12" fill="url(#msg-grad)" />
        <path
          fill="#FFFFFF"
          d="M12 5.4c-3.9 0-7 2.86-7 6.4 0 2.02 1.02 3.82 2.62 5v2.45l2.37-1.3c.63.17 1.31.26 2.01.26 3.9 0 7-2.86 7-6.4s-3.1-6.4-7-6.4Zm.7 8.6-1.78-1.9-3.47 1.9 3.82-4.05 1.82 1.9 3.43-1.9L12.7 14Z"
        />
      </svg>
    ),
  },
  {
    key: "x",
    label: "X (Twitter)",
    renderIcon: () => (
      <svg viewBox="0 0 24 24" className="w-5 h-5" aria-hidden="true">
        <circle cx="12" cy="12" r="12" fill="#000000" />
        <path
          fill="#FFFFFF"
          d="M14.7 6h1.9l-4.15 4.74L17.3 18h-3.8l-2.98-3.9L7.1 18H5.2l4.44-5.07L4.95 6h3.9l2.7 3.57L14.7 6Zm-.67 10.8h1.05L8.27 7.13H7.14l6.89 9.67Z"
        />
      </svg>
    ),
  },
  {
    key: "linkedin",
    label: "LinkedIn",
    renderIcon: () => (
      <svg viewBox="0 0 24 24" className="w-5 h-5" aria-hidden="true">
        <rect width="24" height="24" rx="6" fill="#0A66C2" />
        <path
          fill="#FFFFFF"
          d="M7.6 9.5h2.2V17H7.6V9.5Zm1.1-3.4a1.28 1.28 0 1 1 0 2.56 1.28 1.28 0 0 1 0-2.56Zm2.9 3.4h2.1v1.03h.03c.3-.56 1.01-1.15 2.08-1.15 2.22 0 2.63 1.46 2.63 3.36V17h-2.2v-3.7c0-.88-.02-2.02-1.23-2.02-1.23 0-1.42.96-1.42 1.96V17h-2.2V9.5Z"
        />
      </svg>
    ),
  },
  {
    key: "telegram",
    label: "Telegram",
    renderIcon: () => (
      <svg viewBox="0 0 24 24" className="w-5 h-5" aria-hidden="true">
        <circle cx="12" cy="12" r="12" fill="#26A5E4" />
        <path
          fill="#FFFFFF"
          d="m17.5 7.2-1.9 9.2c-.14.63-.52.78-1.05.48l-2.9-2.14-1.4 1.35c-.16.16-.29.29-.59.29l.21-2.95 5.38-4.86c.23-.21-.05-.32-.36-.12L8.24 12.63 5.38 11.73c-.62-.19-.63-.62.13-.92l11.16-4.3c.52-.19.97.12.83.69Z"
        />
      </svg>
    ),
  },
  {
    key: "pinterest",
    label: "Pinterest",
    renderIcon: () => (
      <svg viewBox="0 0 24 24" className="w-5 h-5" aria-hidden="true">
        <circle cx="12" cy="12" r="12" fill="#E60023" />
        <path
          fill="#FFFFFF"
          d="M12.2 5.5c-3.5 0-5.2 2.5-5.2 4.6 0 1.26.48 2.38 1.5 2.8.17.07.32 0 .37-.19l.15-.6c.05-.19.03-.26-.1-.42-.3-.35-.48-.8-.48-1.44 0-1.85 1.39-3.5 3.6-3.5 1.96 0 3.04 1.2 3.04 2.8 0 2.11-.93 3.89-2.32 3.89-.77 0-1.34-.63-1.16-1.41.22-.93.65-1.94.65-2.61 0-.6-.32-1.1-1-1.1-.79 0-1.43.82-1.43 1.92 0 .7.24 1.18.24 1.18l-.96 4.07c-.28 1.2-.04 2.67-.02 2.82.01.09.12.11.18.04.07-.1 1.03-1.27 1.35-2.44l.51-1.97c.25.48.99.9 1.77.9 2.33 0 3.91-2.12 3.91-4.96 0-2.15-1.82-4.15-4.59-4.15Z"
        />
      </svg>
    ),
  },
];

export function SocialIcons({
  socials,
  className = "",
}: {
  socials?: SocialLinksMap | null;
  className?: string;
}) {
  if (!socials) return null;

  const active = PLATFORMS.filter((p) => {
    const val = (socials[p.key] ?? "").trim();
    return val.length > 0;
  });

  if (active.length === 0) return null;

  return (
    <div className={`flex flex-wrap items-center gap-2.5 ${className}`}>
      {active.map((p) => {
        const href = (socials[p.key] ?? "").trim();
        const isPlaceholder = href === "#";
        return (
          <a
            key={p.key}
            href={href}
            target={isPlaceholder ? undefined : "_blank"}
            rel={isPlaceholder ? undefined : "noreferrer"}
            aria-label={p.label}
            title={p.label}
            className="inline-flex items-center justify-center rounded-full p-1 bg-white/10 hover:bg-white/20 hover:scale-110 transition-transform"
          >
            {p.renderIcon()}
          </a>
        );
      })}
    </div>
  );
}
