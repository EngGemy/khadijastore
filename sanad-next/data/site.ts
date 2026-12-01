export const site = {
  name: "سند",
  nameEn: "SANAD",
  tagline: "سندك الطبيعي كل يوم",
  phone: "01005504837",
  whatsappNumber: "201005504837",
  facebookUrl: "https://www.facebook.com/", // TODO(owner): put the exact Facebook page URL
  instagramUrl: "https://www.instagram.com/sanadroots/",
  instagramHandle: "@sanadroots",
  url: process.env.NEXT_PUBLIC_SITE_URL ?? "http://localhost:3000",
};

/** Reviews stay hidden until real reviews exist. Set NEXT_PUBLIC_SHOW_REVIEWS=true to enable. */
export const SHOW_REVIEWS = process.env.NEXT_PUBLIC_SHOW_REVIEWS === "true";

export const governorates = [
  "القاهرة", "الجيزة", "الإسكندرية", "الدقهلية", "البحر الأحمر", "البحيرة", "الفيوم",
  "الغربية", "الإسماعيلية", "المنوفية", "المنيا", "القليوبية", "الوادي الجديد", "السويس",
  "أسوان", "أسيوط", "بني سويف", "بورسعيد", "دمياط", "الشرقية", "جنوب سيناء",
  "كفر الشيخ", "مطروح", "الأقصر", "قنا", "شمال سيناء", "سوهاج",
] as const;

export const navLinks = [
  { href: "/", label: "الرئيسية" },
  { href: "/offers", label: "العروض" },
  { href: "/products", label: "المنتجات" },
  { href: "/wholesale", label: "الجملة" },
  { href: "/contact", label: "تواصل معانا" },
];

export const EGYPT_PHONE_REGEX = /^01[0125][0-9]{8}$/;
