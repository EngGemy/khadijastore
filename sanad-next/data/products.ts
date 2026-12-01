export type Product = {
  slug: string; name: string; category: "ginseng"|"tongkat"|"herbs"|"tea"|"superfood"|"stones";
  pricePerKg?: number;          // wholesale (جملة) price per kilo
  retailPer100g?: number;       // retail price per 100 g (if not set: pricePerKg / 10)
  unitNote?: string; image: string; inStockKg?: number; requestPrice?: boolean;
};

/**
 * ============================================================
 *  المنتجات — قطاعي وجملة. عدّل الأسعار من هنا فقط
 *  Rule: retail per 100 g = pricePerKg / 10, unless retailPer100g is set.
 * ============================================================
 *
 * TODO(owner): confirm the matcha WHOLESALE kilo price (4000 below is a placeholder
 *              derived from the retail 400/100g — please confirm).
 * TODO(owner): confirm the unit (قطعة؟ جرام؟) and price for حجر جهنم.
 *              Until confirmed they use `requestPrice: true` → no price is shown,
 *              the customer sees «اسأل عن السعر» (WhatsApp).
 */
export const products: Product[] = [
  { slug: "ginseng-fresh",      name: "جينسنج أحمر كوري فريش",         category: "ginseng",  pricePerKg: 7500, image: "/products/ginseng-fresh.jpg", inStockKg: 40 },
  { slug: "ginseng-dry",        name: "جينسنج ناشف (على الطحن)",        category: "ginseng",  pricePerKg: 8000, image: "/products/ginseng-dry.jpg",   inStockKg: 40 },
  { slug: "ginseng-powder",     name: "جينسنج بودر بيور",               category: "ginseng",  pricePerKg: 9000, image: "/products/ginseng-powder.jpg",inStockKg: 40 },
  { slug: "tongkat-pebbles",    name: "تونكات حصى",                     category: "tongkat",  pricePerKg: 3600, image: "/products/tongkat-pebbles.jpg", inStockKg: 40 },
  { slug: "tongkat-powder",     name: "تونكات بودر",                    category: "tongkat",  pricePerKg: 5000, image: "/products/tongkat-powder.jpg",  inStockKg: 40 },
  { slug: "goat-weed-leaf",     name: "عشبة العنزة ورق",                category: "herbs",    pricePerKg: 3900, image: "/products/goat-weed-leaf.jpg",  inStockKg: 40 },
  { slug: "goat-weed-powder",   name: "عشبة العنزة بودر",               category: "herbs",    pricePerKg: 4000, image: "/products/goat-weed-powder.jpg",inStockKg: 40 },
  { slug: "maca",               name: "ماكا",                           category: "superfood",pricePerKg: 3500, image: "/products/maca.jpg",              inStockKg: 40 },
  { slug: "barberry",           name: "بربرين (توت جوجي)",              category: "superfood",pricePerKg: 3000, retailPer100g: 500, image: "/products/barberry.jpg", inStockKg: 40 },
  { slug: "blue-tea",           name: "شاي أزرق",                       category: "tea",      pricePerKg: 3600, image: "/products/blue-tea.jpg",          inStockKg: 40 },
  { slug: "jasmine-balls",      name: "ياسمين كورة",                    category: "tea",      pricePerKg: 3900, image: "/products/jasmine-balls.jpg",     inStockKg: 40 },
  { slug: "damask-rose",        name: "ورد محمدي",                      category: "tea",      pricePerKg: 2300, image: "/products/damask-rose.jpg",       inStockKg: 40 },
  { slug: "matcha-premium",     name: "ماتشا بريميوم",                  category: "tea",      pricePerKg: 4000, retailPer100g: 400, image: "/products/matcha.jpg", inStockKg: 40 },
  { slug: "hell-stone-red",     name: "حجر جهنم أحمر",                  category: "stones",   requestPrice: true, unitNote: "السعر بالوحدة — اسأل على واتساب", image: "/products/hell-stone-red.jpg" },
  { slug: "hell-stone-brown",   name: "حجر جهنم بني",                   category: "stones",   requestPrice: true, unitNote: "السعر بالوحدة — اسأل على واتساب", image: "/products/hell-stone-brown.jpg" },
];

export const categoryLabels: Record<Product["category"], string> = {
  ginseng: "جينسنج",
  tongkat: "تونكات",
  herbs: "أعشاب",
  tea: "شاي ومشروبات",
  superfood: "سوبر فود",
  stones: "أحجار",
};
