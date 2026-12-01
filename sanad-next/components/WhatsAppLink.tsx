"use client";

import { MessageCircle } from "lucide-react";
import { track } from "@/lib/pixel";

export default function WhatsAppLink({
  href, children = "اسأل على واتساب", className = "btn btn-whatsapp", icon = true,
}: { href: string; children?: React.ReactNode; className?: string; icon?: boolean }) {
  return (
    <a
      href={href}
      target="_blank"
      rel="noopener noreferrer"
      className={className}
      onClick={() => track("Contact", { method: "whatsapp" })}
    >
      {icon && <MessageCircle className="h-5 w-5" aria-hidden />}
      {children}
    </a>
  );
}
