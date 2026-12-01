const nf = new Intl.NumberFormat("ar-EG", { maximumFractionDigits: 0 });

/** 1499 → ١٬٤٩٩ (Arabic-Indic digits) */
export const formatNumber = (n: number) => nf.format(Math.round(n));

/** 1499 → «١٬٤٩٩ جنيه» */
export const formatEGP = (n: number) => `${formatNumber(n)} جنيه`;

/** 250 → «٢٥٠ جم»  |  1000 → «١ كيلو» */
export const formatGrams = (g: number) =>
  g >= 1000 && g % 1000 === 0 ? `${formatNumber(g / 1000)} كيلو` : `${formatNumber(g)} جم`;

/** ISO date → «٣١ ديسمبر» (Africa/Cairo) */
export const formatDayMonth = (iso: string) =>
  new Intl.DateTimeFormat("ar-EG", { day: "numeric", month: "long", timeZone: "Africa/Cairo" }).format(new Date(iso));
