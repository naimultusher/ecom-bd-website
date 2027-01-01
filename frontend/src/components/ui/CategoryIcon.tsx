"use client";

import * as LucideIcons from "lucide-react";

function toPascalCase(name: string): string {
  return name
    .trim()
    .replace(/[-_\s]+(.)?/g, (_, c) => (c ? c.toUpperCase() : ""))
    .replace(/^(.)/, (m) => m.toUpperCase());
}

export function CategoryIcon({
  name,
  className = "w-5 h-5",
}: {
  name?: string | null;
  className?: string;
}) {
  const iconsMap = LucideIcons as unknown as Record<
    string,
    React.ComponentType<{ className?: string }>
  >;

  if (name) {
    const pascal = toPascalCase(name);
    const Matched = iconsMap[name] || iconsMap[pascal];
    if (Matched) {
      return <Matched className={className} />;
    }
  }

  return <LucideIcons.LayoutGrid className={className} />;
}
