export type OfferItem = { name: string; grams: number; gift?: boolean };
export type Offer = {
  slug: string; title: string; keyword: string; accent: string;
  items: OfferItem[]; price: number; compareAt?: number;
  priceAfterDeadline?: number; endsAt?: string; // ISO date, Africa/Cairo
  shortPitch: string; image: string; featured: boolean; order: number;
};

/**
 * ============================================================
 *  عروض ديسمبر — عدّل الأسعار والعروض من هنا فقط
 * ============================================================
 */
export const offers: Offer[] = [
  {
    slug: "power", title: "عرض القوة", keyword: "قوة", accent: "#B23A2E",
    items: [
      { name: "جينسنج أحمر كوري ١٢ سنة", grams: 200 },
      { name: "تونكات", grams: 50 },
    ],
    price: 1499, compareAt: 2200, priceAfterDeadline: 2200,
    endsAt: "2026-12-31T23:59:59+02:00",
    shortPitch: "أشهر جذرين في بوكس واحد بسعر لحد آخر ديسمبر",
    image: "/offers/power.jpg", featured: true, order: 1,
  },
  {
    slug: "energy", title: "عرض الطاقة", keyword: "طاقة", accent: "#E8A33D",
    items: [
      { name: "جينسنج أحمر كوري", grams: 100 },
      { name: "ماكا", grams: 100 },
    ],
    price: 920, compareAt: 1500,
    shortPitch: "اتنين في بوكس واحد لروتينك اليومي",
    image: "/offers/energy.jpg", featured: true, order: 2,
  },
  {
    slug: "balance", title: "عرض التوازن", keyword: "توازن", accent: "#3C6FB0",
    items: [
      { name: "ماكا", grams: 100 },
      { name: "توت جوجي", grams: 100 },
      { name: "شاي أزرق", grams: 100 },
    ],
    price: 1100, compareAt: 1600, priceAfterDeadline: 1600,
    endsAt: "2026-12-31T23:59:59+02:00",
    shortPitch: "تلات منتجات طبيعية لروتين متوازن",
    image: "/offers/balance.jpg", featured: true, order: 3,
  },
  {
    slug: "groom", title: "بوكس العريس", keyword: "عريس", accent: "#22313F",
    items: [
      { name: "جينسنج أحمر كوري ١٢ سنة", grams: 200 },
      { name: "ماكا سودا", grams: 100 },
      { name: "تونكات", grams: 50 },
      { name: "عشبة العنزة", grams: 50 },
      { name: "بربارين", grams: 100 },
      { name: "شاي أزرق (هدية)", grams: 20, gift: true },
    ],
    price: 2200, compareAt: 2630,
    shortPitch: "تجهيزات العريس كلها في بوكس واحد",
    image: "/offers/groom.jpg", featured: true, order: 4,
  },
  {
    slug: "bride", title: "باقة الوردة للعروسة", keyword: "عروسة", accent: "#D98BA6",
    items: [
      { name: "ماتشا بريميوم", grams: 100 },
      { name: "شاي أزرق", grams: 100 },
      { name: "ورد محمدي", grams: 100 },
      { name: "توت جوجي", grams: 100 },
      { name: "ريتا", grams: 100 },
      { name: "ماكا", grams: 100 },
      { name: "ماكا (هدية)", grams: 20, gift: true },
    ],
    price: 1350, compareAt: 2200,
    shortPitch: "٦ منتجات طبيعية في باقة واحدة للعروسة",
    image: "/offers/bride.jpg", featured: true, order: 5,
  },
  {
    slug: "matcha", title: "ماتشا بريميوم", keyword: "ماتشا", accent: "#7BA05B",
    items: [{ name: "ماتشا بريميوم (الكيس بيعمل حوالي ٥٠ كوباية)", grams: 100 }],
    price: 350,
    shortPitch: "الكيس بـ٣٥٠ — والكيسين بـ٦٠٠ لحد آخر ديسمبر",
    image: "/offers/matcha.jpg", featured: true, order: 6,
  },
];

// Matcha bundle rule: 2 bags = 600 EGP until 2026-12-31 (show as a quantity tier on the matcha card/cart).
export const matchaTier = { qty: 2, price: 600, endsAt: "2026-12-31T23:59:59+02:00" };

export const freeDelivery = { active: true, until: "2026-12-31T23:59:59+02:00", label: "توصيل مجاني طول ديسمبر" };
