/* Meta Pixel + GA4 helpers. Safe no-ops when the scripts are not loaded. */
type Fbq = (...args: unknown[]) => void;
type Gtag = (...args: unknown[]) => void;

declare global {
  interface Window {
    fbq?: Fbq;
    gtag?: Gtag;
  }
}

export type PixelEvent = "ViewContent" | "AddToCart" | "InitiateCheckout" | "Purchase" | "Contact";

export function track(event: PixelEvent, params?: Record<string, unknown>) {
  if (typeof window === "undefined") return;
  try {
    window.fbq?.("track", event, params);
    window.gtag?.("event", event, params);
  } catch {
    /* tracking must never break the UI */
  }
}
