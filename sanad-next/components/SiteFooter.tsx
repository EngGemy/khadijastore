import Image from "next/image";
import Link from "next/link";
import { MessageCircle, Phone } from "lucide-react";
import { FacebookIcon, InstagramIcon } from "./SocialIcons";
import { navLinks, site } from "@/data/site";
import { buildWhatsAppLink, generalMessage } from "@/lib/whatsapp";

export default function SiteFooter() {
  return (
    <footer className="mt-20 bg-sanad-green text-white">
      <div className="container-x grid gap-10 py-12 md:grid-cols-3">
        <div>
          <div className="flex items-center gap-3">
            <Image src="/brand/logo.png" alt="" width={56} height={56} className="h-14 w-14 rounded-full" />
            <div>
              <p className="font-cairo text-2xl font-extrabold">سند</p>
              <p className="text-xs font-bold tracking-[0.3em] text-sanad-gold">SANAD</p>
            </div>
          </div>
          <p className="mt-4 font-cairo text-lg font-bold">«{site.tagline}»</p>
          <p className="mt-2 text-white/80">منتجات طبيعية مختارة بجودة عالية — توصيل لحد باب البيت في كل محافظات مصر.</p>
        </div>

        <nav aria-label="روابط الموقع">
          <h2 className="font-cairo text-lg font-bold text-sanad-gold">الموقع</h2>
          <ul className="mt-3 space-y-2">
            {navLinks.map((l) => (
              <li key={l.href}><Link href={l.href} className="text-white/85 hover:text-white">{l.label}</Link></li>
            ))}
          </ul>
        </nav>

        <div>
          <h2 className="font-cairo text-lg font-bold text-sanad-gold">تواصل معانا</h2>
          <ul className="mt-3 space-y-3">
            <li>
              <a href={buildWhatsAppLink(generalMessage)} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-2 hover:underline">
                <MessageCircle className="h-5 w-5" aria-hidden /> واتساب: <span dir="ltr">{site.phone}</span>
              </a>
            </li>
            <li>
              <a href={`tel:${site.phone}`} className="inline-flex items-center gap-2 hover:underline">
                <Phone className="h-5 w-5" aria-hidden /> اتصال: <span dir="ltr">{site.phone}</span>
              </a>
            </li>
            <li>
              <a href={site.facebookUrl} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-2 hover:underline">
                <FacebookIcon className="h-5 w-5" aria-hidden /> فيسبوك: سند
              </a>
            </li>
            <li>
              <a href={site.instagramUrl} target="_blank" rel="noopener noreferrer" className="inline-flex items-center gap-2 hover:underline">
                <InstagramIcon className="h-5 w-5" aria-hidden /> إنستجرام: <span dir="ltr">{site.instagramHandle}</span>
              </a>
            </li>
          </ul>
          <ul className="mt-5 flex flex-wrap gap-2 text-sm">
            <li className="rounded-full bg-white/10 px-3 py-1">💵 الدفع عند الاستلام</li>
            <li className="rounded-full bg-white/10 px-3 py-1">📦 توصيل ٢–٣ أيام</li>
          </ul>
        </div>
      </div>
      <div className="border-t border-white/15 py-4 text-center text-sm text-white/75">
        جميع الحقوق محفوظة © سند
      </div>
    </footer>
  );
}
