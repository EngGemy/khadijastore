"use client";

import { useEffect, useState } from "react";
import Image from "next/image";
import Link from "next/link";
import { usePathname } from "next/navigation";
import { Menu, MessageCircle, ShoppingBag, Truck, X } from "lucide-react";
import { navLinks, site } from "@/data/site";
import { freeDelivery } from "@/data/offers";
import { buildWhatsAppLink, generalMessage } from "@/lib/whatsapp";
import { formatNumber } from "@/lib/format";
import { track } from "@/lib/pixel";
import { useCart } from "./Providers";

function AnnouncementBar() {
  const [visible, setVisible] = useState(false);

  useEffect(() => {
    const expired = Date.now() > new Date(freeDelivery.until).getTime();
    let dismissed = false;
    try {
      dismissed = sessionStorage.getItem("sanad-announce-closed") === "1";
    } catch {}
    setVisible(freeDelivery.active && !expired && !dismissed);
  }, []);

  if (!visible) return null;
  return (
    <div className="bg-sanad-green text-white">
      <div className="container-x flex items-center justify-between gap-3 py-2 text-sm font-medium sm:text-base">
        <p className="flex-1 text-center">
          <Truck className="ml-1 inline h-4 w-4 align-[-2px]" aria-hidden /> توصيل مجاني لكل مصر طول ديسمبر
          <span className="mx-2 opacity-60" aria-hidden>•</span>
          💵 الدفع عند الاستلام
        </p>
        <button
          type="button"
          aria-label="إغلاق الشريط"
          className="grid h-8 w-8 shrink-0 place-items-center rounded-full hover:bg-white/15"
          onClick={() => {
            setVisible(false);
            try {
              sessionStorage.setItem("sanad-announce-closed", "1");
            } catch {}
          }}
        >
          <X className="h-4 w-4" />
        </button>
      </div>
    </div>
  );
}

export default function SiteHeader() {
  const [open, setOpen] = useState(false);
  const pathname = usePathname();
  const { count, hydrated } = useCart();

  useEffect(() => setOpen(false), [pathname]);

  const isActive = (href: string) => (href === "/" ? pathname === "/" : pathname.startsWith(href));

  return (
    <div className="sticky top-0 z-40">
      <AnnouncementBar />
      <header className="border-b border-sanad-green/10 bg-sanad-cream/95 backdrop-blur">
        <div className="container-x flex h-16 items-center gap-3">
          <Link href="/" className="flex items-center gap-2" aria-label="سند — الصفحة الرئيسية">
            <Image src="/brand/logo.png" alt="" width={44} height={44} priority className="h-11 w-11 rounded-full" />
            <span className="leading-none">
              <span className="block font-cairo text-xl font-extrabold text-sanad-green">سند</span>
              <span className="block text-[10px] font-bold tracking-[0.3em] text-sanad-gold-deep">SANAD</span>
            </span>
          </Link>

          <nav aria-label="القائمة الرئيسية" className="mx-auto hidden items-center gap-1 lg:flex">
            {navLinks.map((l) => (
              <Link
                key={l.href}
                href={l.href}
                aria-current={isActive(l.href) ? "page" : undefined}
                className={`rounded-full px-4 py-2 font-cairo font-bold transition hover:bg-sanad-green/10 ${
                  isActive(l.href) ? "bg-sanad-green/10 text-sanad-green" : "text-sanad-ink/80"
                }`}
              >
                {l.label}
              </Link>
            ))}
          </nav>

          <div className="mr-auto flex items-center gap-2 lg:mr-0">
            <a
              href={buildWhatsAppLink(generalMessage)}
              target="_blank"
              rel="noopener noreferrer"
              onClick={() => track("Contact", { method: "whatsapp" })}
              aria-label="كلمنا على واتساب"
              className="hidden items-center gap-2 rounded-full bg-[#25D366] px-4 py-2 font-cairo font-bold text-[#06361a] sm:inline-flex"
            >
              <MessageCircle className="h-5 w-5" aria-hidden /> واتساب
            </a>
            <Link
              href="/cart"
              aria-label={`السلة${hydrated && count ? ` — ${count} منتجات` : ""}`}
              className="relative grid h-11 w-11 place-items-center rounded-full bg-white shadow-card"
            >
              <ShoppingBag className="h-5 w-5 text-sanad-green" aria-hidden />
              {hydrated && count > 0 && (
                <span className="absolute -left-1 -top-1 grid h-5 min-w-5 place-items-center rounded-full bg-sanad-gold-deep px-1 font-cairo text-xs font-bold text-white">
                  {formatNumber(count)}
                </span>
              )}
            </Link>
            <button
              type="button"
              aria-label={open ? "إغلاق القائمة" : "فتح القائمة"}
              aria-expanded={open}
              aria-controls="mobile-nav"
              onClick={() => setOpen((v) => !v)}
              className="grid h-11 w-11 place-items-center rounded-full bg-white shadow-card lg:hidden"
            >
              {open ? <X className="h-5 w-5" /> : <Menu className="h-5 w-5" />}
            </button>
          </div>
        </div>

        {open && (
          <nav id="mobile-nav" aria-label="القائمة" className="border-t border-sanad-green/10 bg-sanad-cream lg:hidden">
            <ul className="container-x py-2">
              {navLinks.map((l) => (
                <li key={l.href}>
                  <Link
                    href={l.href}
                    aria-current={isActive(l.href) ? "page" : undefined}
                    className={`block rounded-xl px-3 py-3 font-cairo text-lg font-bold ${isActive(l.href) ? "text-sanad-green" : ""}`}
                  >
                    {l.label}
                  </Link>
                </li>
              ))}
              <li className="pb-2 pt-1">
                <a href={`tel:${site.phone}`} className="block px-3 py-2 text-sanad-ink/70">
                  اتصل بينا: <span dir="ltr">{site.phone}</span>
                </a>
              </li>
            </ul>
          </nav>
        )}
      </header>
    </div>
  );
}
