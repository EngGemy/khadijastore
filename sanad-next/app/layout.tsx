import type { Metadata, Viewport } from "next";
import { Cairo, Tajawal } from "next/font/google";
import "./globals.css";
import { site } from "@/data/site";
import Providers from "@/components/Providers";
import SiteHeader from "@/components/SiteHeader";
import SiteFooter from "@/components/SiteFooter";
import WhatsAppFloat from "@/components/WhatsAppFloat";
import Analytics from "@/components/Analytics";
import JsonLd from "@/components/JsonLd";

const cairo = Cairo({
  subsets: ["arabic", "latin"],
  weight: ["700", "800"],
  variable: "--font-cairo",
  display: "swap",
});
const tajawal = Tajawal({
  subsets: ["arabic", "latin"],
  weight: ["400", "500", "700"],
  variable: "--font-tajawal",
  display: "swap",
});

export const metadata: Metadata = {
  metadataBase: new URL(site.url),
  title: {
    default: "سند | SANAD — منتجات طبيعية بتوصيل لكل مصر",
    template: "%s | سند",
  },
  description:
    "سند — جينسنج أحمر كوري، ماكا، تونكات، توت جوجي، شاي أزرق، ماتشا بريميوم وورد محمدي. عروض ديسمبر بتوصيل مجاني لكل المحافظات والدفع عند الاستلام.",
  openGraph: {
    type: "website",
    locale: "ar_EG",
    siteName: "سند | SANAD",
    images: [{ url: "/brand/logo.png" }],
  },
  alternates: { canonical: "/" },
};

export const viewport: Viewport = {
  themeColor: "#1F4D3A",
  width: "device-width",
  initialScale: 1,
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="ar" dir="rtl" className={`${cairo.variable} ${tajawal.variable}`}>
      <body className="min-h-dvh antialiased">
        <Providers>
          <SiteHeader />
          <main>{children}</main>
          <SiteFooter />
          <WhatsAppFloat />
        </Providers>
        <JsonLd
          data={{
            "@context": "https://schema.org",
            "@type": "Organization",
            name: "سند | SANAD",
            url: site.url,
            logo: `${site.url}/brand/logo.png`,
            telephone: "+201005504837",
            sameAs: [site.facebookUrl, site.instagramUrl],
          }}
        />
        <Analytics />
      </body>
    </html>
  );
}
