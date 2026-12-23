import { animate } from "motion";
import {
  createIcons,
  Droplets,
  LayoutDashboard,
  LogOut,
  Menu,
  X,
  CircleCheck,
  CircleAlert,
  Info,
  Smartphone,
  Receipt,
  Clock,
  BadgeCheck,
  Sparkles,
  ShieldCheck,
  Shirt,
  Waves,
  Wind,
  PackageCheck,
  Phone,
  Mail,
  MapPin,
  MessageCircle,
  ChevronDown,
  Check,
  Users,
  Plus,
  Pencil,
  Trash2,
  Search,
  ExternalLink,
  Inbox,
  RefreshCw,
  ChevronLeft,
  ChevronRight,
  Tags,
  Timer,
  RotateCcw,
  UserRound,
  TriangleAlert,
  BarChart3,
  ClipboardList,
  Filter,
  Printer,
  ArrowLeft,
  ReceiptText,
  Wallet,
  WashingMachine,
  ArrowUp,
  ArrowUpRight,
  Eye,
  PackageSearch,
  Save,
  Send,
  Scale,
  Sun,
  Moon,
  Flame,
  Copy,
  Hash,
  Zap,
  Bot,
  ArrowRight,
  ArrowDown,
  MessageSquareText,
  ChevronUp,
  Minus,
} from "lucide";

const iconSet = {
  Droplets,
  LayoutDashboard,
  LogOut,
  Menu,
  X,
  CircleCheck,
  CircleAlert,
  Info,
  Smartphone,
  Receipt,
  Clock,
  BadgeCheck,
  Sparkles,
  ShieldCheck,
  Shirt,
  Waves,
  Wind,
  PackageCheck,
  Phone,
  Mail,
  MapPin,
  MessageCircle,
  ChevronDown,
  Check,
  Users,
  Plus,
  Pencil,
  Trash2,
  Search,
  ExternalLink,
  Inbox,
  RefreshCw,
  ChevronLeft,
  ChevronRight,
  Tags,
  Timer,
  RotateCcw,
  UserRound,
  TriangleAlert,
  BarChart3,
  ClipboardList,
  Filter,
  Printer,
  ArrowLeft,
  ReceiptText,
  Wallet,
  WashingMachine,
  ArrowUp,
  ArrowUpRight,
  Eye,
  PackageSearch,
  Save,
  Send,
  Scale,
  Sun,
  Moon,
  Flame,
  Copy,
  Hash,
  Zap,
  Bot,
  ArrowRight,
  ArrowDown,
  MessageSquareText,
  ChevronUp,
  Minus,
};
export const icons = () => createIcons({ icons: iconSet });

const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
const dur = (s) => (reduced ? 0 : s);
const csrf = () =>
  document.querySelector('meta[name="csrf-token"]')?.content ?? "";

/* ---------- Toast ---------- */
const TOAST = {
  success: ["circle-check", "text-emerald-500"],
  error: ["circle-alert", "text-red-500"],
  info: ["info", "text-brand-500"],
};

export function toast(message, type = "success", ms = 3500) {
  const root = document.getElementById("toast-root");
  if (!root) return;
  const [icon, color] = TOAST[type] ?? TOAST.info;
  const el = document.createElement("div");
  el.setAttribute("role", type === "error" ? "alert" : "status");
  el.className =
    "flex items-start gap-3 rounded-2xl border border-slate-100 bg-white p-4 shadow-lg shadow-slate-900/10";
  el.innerHTML = `<i data-lucide="${icon}" class="mt-0.5 size-5 shrink-0 ${color}"></i>
    <p class="flex-1 text-sm font-medium"></p>
    <button type="button" aria-label="Tutup" class="text-slate-400 hover:text-slate-600"><i data-lucide="x" class="size-4"></i></button>`;
  el.querySelector("p").textContent = message;
  root.appendChild(el);
  icons();
  animate(
    el,
    { opacity: [0, 1], transform: ["translateX(24px)", "translateX(0px)"] },
    { duration: dur(0.3) },
  );

  let closed = false;
  const close = async () => {
    if (closed) return;
    closed = true;
    await animate(
      el,
      { opacity: 0, transform: "translateX(24px)" },
      { duration: dur(0.2) },
    );
    el.remove();
  };
  el.querySelector("button").addEventListener("click", close);
  setTimeout(close, ms);
}

/* ---------- Modal konfirmasi (return Promise<boolean>) ---------- */
export function confirmModal({
  title = "Konfirmasi",
  message = "",
  confirmText = "Ya, lanjutkan",
  cancelText = "Batal",
  danger = false,
} = {}) {
  return new Promise((resolve) => {
    const wrap = document.createElement("div");
    wrap.className = "fixed inset-0 z-[90] grid place-items-center p-4";
    wrap.setAttribute("data-confirm-open", "");
    wrap.innerHTML = `<div class="absolute inset-0 bg-night/55 backdrop-blur-sm"></div>
      <div role="dialog" aria-modal="true" class="relative w-full max-w-sm rounded-3xl bg-white p-6 shadow-2xl">
        <h3 class="text-lg font-bold"></h3><p class="mt-2 text-sm text-slate-500"></p>
        <div class="mt-6 flex justify-end gap-2">
          <button type="button" data-no class="btn-ghost"></button><button type="button" data-yes class="btn-primary"></button>
        </div></div>`;
    const panel = wrap.querySelector("[role=dialog]");
    wrap.querySelector("h3").textContent = title;
    wrap.querySelector("p").textContent = message;
    const yes = wrap.querySelector("[data-yes]"),
      no = wrap.querySelector("[data-no]");
    yes.textContent = confirmText;
    no.textContent = cancelText;
    if (danger) yes.className = "btn-danger";
    document.body.appendChild(wrap);
    animate(wrap, { opacity: [0, 1] }, { duration: dur(0.2) });
    animate(
      panel,
      { transform: ["scale(.95)", "scale(1)"] },
      { duration: dur(0.2) },
    );
    no.focus();

    const done = async (v) => {
      document.removeEventListener("keydown", onKey);
      await animate(wrap, { opacity: 0 }, { duration: dur(0.15) });
      wrap.remove();
      resolve(v);
    };
    const onKey = (e) => e.key === "Escape" && done(false);
    document.addEventListener("keydown", onKey);
    yes.addEventListener("click", () => done(true));
    no.addEventListener("click", () => done(false));
    wrap.firstElementChild.addEventListener("click", () => done(false));
  });
}

/* ---------- Fetch wrapper (JSON + CSRF) ---------- */
export async function api(url, { method = "POST", body } = {}) {
  try {
    const res = await fetch(url, {
      method,
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
        "X-Requested-With": "fetch",
        "X-CSRF-Token": csrf(),
      },
      body: body ? JSON.stringify(body) : undefined,
    });
    const data = await res.json().catch(() => ({}));
    return { ok: res.ok && data.ok !== false, status: res.status, ...data };
  } catch {
    return { ok: false, status: 0, message: "Tidak dapat terhubung ke server" };
  }
}

/* ---------- Loading tombol ---------- */
export function setLoading(btn, on) {
  if (!btn) return;
  if (on) {
    btn.dataset.html = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML =
      '<span class="size-4 animate-spin rounded-full border-2 border-current border-t-transparent"></span> Memproses...';
  } else {
    btn.disabled = false;
    if (btn.dataset.html) btn.innerHTML = btn.dataset.html;
  }
}

/* ---------- Util ---------- */
export const esc = (v) =>
  String(v ?? "").replace(
    /[&<>"']/g,
    (c) =>
      ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[
        c
      ],
  );
export const debounce = (fn, ms = 300) => {
  let t;
  return (...a) => {
    clearTimeout(t);
    t = setTimeout(() => fn(...a), ms);
  };
};

/* ---------- Error validasi per field ---------- */
export function showErrors(form, errors = {}) {
  Object.entries(errors).forEach(([name, msg]) => {
    const p = form.querySelector(`[data-error-for="${name}"]`);
    if (p) {
      p.textContent = msg;
      p.classList.remove("hidden");
    }
    form.elements[name]?.classList.add("has-error");
  });
}
export function clearErrors(form) {
  form.querySelectorAll("[data-error-for]").forEach((p) => {
    p.textContent = "";
    p.classList.add("hidden");
  });
  form
    .querySelectorAll(".has-error")
    .forEach((i) => i.classList.remove("has-error"));
}

/* ---------- Modal umum (isi bebas) ---------- */
export function openModal({ title = "", content, size = "max-w-lg" } = {}) {
  const wrap = document.createElement("div");
  wrap.className =
    "fixed inset-0 z-[80] grid place-items-center overflow-y-auto p-4";
  wrap.innerHTML = `<div data-backdrop class="fixed inset-0 bg-night/55 backdrop-blur-sm"></div>
    <div role="dialog" aria-modal="true" class="relative my-auto w-full ${size} rounded-3xl bg-white shadow-2xl">
      <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-4">
        <h3 class="font-display text-lg font-bold"></h3>
        <button type="button" data-close aria-label="Tutup" class="icon-btn"><i data-lucide="x" class="size-5"></i></button>
      </div>
      <div data-body class="p-6"></div>
    </div>`;
  wrap.querySelector("h3").textContent = title;
  const body = wrap.querySelector("[data-body]");
  body.append(content);
  document.body.append(wrap);
  document.body.classList.add("overflow-hidden");
  icons();
  animate(wrap, { opacity: [0, 1] }, { duration: dur(0.2) });
  animate(
    wrap.querySelector("[role=dialog]"),
    {
      opacity: [0, 1],
      transform: ["translateY(12px) scale(.98)", "translateY(0px) scale(1)"],
    },
    { duration: dur(0.25) },
  );

  let closed = false;
  const close = async () => {
    if (closed) return;
    closed = true;
    document.removeEventListener("keydown", onKey);
    await animate(wrap, { opacity: 0 }, { duration: dur(0.15) });
    wrap.remove();
    document.body.classList.remove("overflow-hidden");
  };
  const onKey = (e) =>
    e.key === "Escape" &&
    !document.querySelector("[data-confirm-open]") &&
    close();
  document.addEventListener("keydown", onKey);
  wrap.querySelector("[data-close]").addEventListener("click", close);
  wrap.querySelector("[data-backdrop]").addEventListener("click", close);
  setTimeout(
    () =>
      body.querySelector("input:not([type=hidden]), select, textarea")?.focus(),
    50,
  );
  return { el: wrap, body, close };
}

/* ---------- State: loading / empty / error ---------- */
export function stateView(
  container,
  type,
  { title = "", text = "", onRetry } = {},
) {
  if (type === "loading") {
    container.innerHTML = `<div class="grid gap-3" aria-busy="true" aria-label="Memuat">${'<div class="h-20 animate-pulse rounded-2xl bg-slate-100"></div>'.repeat(3)}</div>`;
    return;
  }
  const cfg =
    type === "error"
      ? { icon: "triangle-alert", tint: "bg-red-50 text-red-500" }
      : { icon: "inbox", tint: "bg-brand-50 text-brand-500" };
  container.innerHTML = `<div class="grid place-items-center rounded-3xl border border-dashed border-slate-200 bg-white px-6 py-16 text-center">
      <div class="grid size-14 place-items-center rounded-2xl ${cfg.tint}"><i data-lucide="${cfg.icon}" class="size-7"></i></div>
      <h3 class="mt-4 font-display text-lg font-bold">${esc(title)}</h3>
      <p class="mt-1 max-w-sm text-sm text-slate-500">${esc(text)}</p>
      ${onRetry ? '<button type="button" data-retry class="btn-outline mt-5"><i data-lucide="refresh-cw" class="size-4"></i> Coba lagi</button>' : ""}
    </div>`;
  container.querySelector("[data-retry]")?.addEventListener("click", onRetry);
  icons();
}
