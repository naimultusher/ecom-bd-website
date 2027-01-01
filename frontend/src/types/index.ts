export interface Category {
  id: number;
  name: string;
  slug: string;
  icon?: string | null;
  image?: string | null;
  banner_image?: string | null;
  description?: string | null;
  seo_content?: string | null;
  faq_items?: { question: string; answer: string }[];
  children?: { id: number; name: string; slug: string; icon?: string | null }[];
}

export interface Brand {
  id?: number;
  name: string;
  slug: string;
}

export interface ProductCardData {
  id: number;
  name: string;
  slug: string;
  sku: string;
  thumbnail: string | null;
  regular_price: number;
  sale_price: number | null;
  effective_price: number;
  discount_amount: number;
  stock_quantity: number;
  in_stock: boolean;
  rating_avg: number;
  review_count: number;
  brand?: Brand | null;
  category?: { name: string; slug: string } | null;
  flash_price?: number;
  sold_count?: number;
  stock_limit?: number | null;
}

export interface ProductVariant {
  id: number;
  sku: string;
  title: string;
  attributes: Record<string, string> | null;
  regular_price: number;
  sale_price: number | null;
  effective_price: number;
  stock_quantity: number;
  image: string | null;
}

export interface Banner {
  id: number;
  title: string;
  subtitle?: string | null;
  image: string;
  mobile_image?: string | null;
  link_url?: string | null;
  cta_text?: string | null;
  placement: string;
}

export interface PaymentMethodConfig {
  key: string;
  label: string;
  is_default: boolean;
  mode: string;
  config: {
    title?: string;
    description?: string;
    advance_rule?: string;
    advance_amount?: number;
  };
}

export interface StoreConfig {
  store: {
    store_name: string;
    tagline?: string;
    currency: string;
    currency_symbol: string;
    helpline: string;
    whatsapp_number?: string;
    messenger_url?: string;
    email?: string;
    address?: string;
    outlets?: { name: string; details: string }[];
    facebook_url?: string;
    youtube_url?: string;
    instagram_url?: string;
    tiktok_url?: string;
  };
  delivery_defaults: {
    default_inside_dhaka_charge: number;
    default_sub_dhaka_charge: number;
    default_outside_dhaka_charge: number;
  };
  payment_methods: PaymentMethodConfig[];
  chatbot: {
    enabled: boolean;
    config: {
      bot_name?: string;
      welcome_message?: string;
      accent_color?: string;
    };
  };
  marketing: {
    meta_pixel_enabled: boolean;
    meta_pixel_id: string | null;
    pixels?: Record<string, Record<string, string>>;
  };
  theme?: {
    site_name?: string;
    logo_light?: string | null;
    logo_dark?: string | null;
    favicon?: string | null;
    header_bg?: string;
    primary_color?: string;
    primary_hover?: string;
    accent_secondary?: string;
    body_bg?: string;
    surface_bg?: string;
    badge_success_bg?: string;
    badge_success_text?: string;
  };
  header_footer?: {
    header_variant?:
      | "classic_dark"
      | "centered_logo"
      | "minimal_clean"
      | "announcement_split"
      | "mega_search";
    header_bg?: string;
    header_text?: string;
    header_accent?: string;
    subnav_bg?: string;
    subnav_text?: string;
    show_category_bar?: boolean;
    announcement_text?: string;
    nav_links?: {
      label: string;
      url: string;
      is_highlight?: boolean;
      open_in_new_tab?: boolean;
    }[];
    footer_variant?:
      | "rich_4col"
      | "minimal_centered"
      | "newsletter_split"
      | "dark_compact"
      | "boxed_cards";
    footer_bg?: string;
    footer_text?: string;
    footer_heading?: string;
    footer_accent?: string;
    copyright_text?: string;
    footer_subtext?: string;
    footer_columns?: {
      title: string;
      links: { label: string; url: string }[];
    }[];
    footer_bottom_links?: { label: string; url: string }[];
    socials?: {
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
    };
  };
  nav_categories: Category[];
  footer_links: {
    about_us: { id: number; title: string; slug: string; template: string }[];
    policy: { id: number; title: string; slug: string; template: string }[];
  };
}

export interface CartItem {
  key: string;
  product_id: number;
  variant_id?: number | null;
  variant_title?: string | null;
  name: string;
  slug: string;
  sku: string;
  thumbnail: string | null;
  unit_price: number;
  regular_price: number;
  quantity: number;
}
