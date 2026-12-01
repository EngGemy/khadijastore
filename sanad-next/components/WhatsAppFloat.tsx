"use client";

import { MessageCircle } from "lucide-react";
import { buildWhatsAppLink, generalMessage } from "@/lib/whatsapp";
import { track } from "@/lib/pixel";

export default function WhatsAppFloat() {
  return (
    <a
      href={buildWhatsAppLink(generalMessage)}
      target="_blank"
      rel="noopener noreferrer"
      onClick={() => track("Contact", { method: "whatsapp" })}
      aria-label="كلمنا على واتساب"
      className="fixed bottom-4 left-4 z-50 grid h-14 w-14 place-items-center rounded-full bg-[#25D366] text-white shadow-soft transition hover:scale-105"
    >
      <MessageCircle className="h-7 w-7" aria-hidden />
    </a>
  );
}
