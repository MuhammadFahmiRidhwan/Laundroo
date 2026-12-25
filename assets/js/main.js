import {
  icons,
  toast,
  confirmModal,
  api,
  setLoading,
  showErrors,
  clearErrors,
} from "./ui.js";

window.Laundro = { toast, confirmModal, api, setLoading }; // dipakai modul berikutnya

// Form AJAX generik: <form data-ajax [data-confirm="pesan"]>
document.addEventListener("submit", async (e) => {
  const form = e.target.closest("form[data-ajax]");
  if (!form) return;
  e.preventDefault();
  clearErrors(form);

  const mismatch = form.querySelector("[data-match]");
  if (
    mismatch &&
    mismatch.value !== form.elements[mismatch.dataset.match].value
  ) {
    showErrors(form, { [mismatch.name]: "Konfirmasi kata sandi tidak sama" });
    return;
  }
  if (!form.reportValidity()) return;
  if (
    form.dataset.confirm &&
    !(await confirmModal({ message: form.dataset.confirm, confirmText: "Ya" }))
  )
    return;

  const btn = form.querySelector("[type=submit]");
  setLoading(btn, true);
  const res = await api(form.action, {
    body: Object.fromEntries(new FormData(form)),
  });

  if (res.ok) {
    toast(res.message ?? "Berhasil", "success");
    if (res.redirect)
      return setTimeout(() => (location.href = res.redirect), 700);
    setLoading(btn, false);
  } else {
    showErrors(form, res.errors);
    toast(res.message ?? "Terjadi kesalahan", "error");
    setLoading(btn, false);
  }
});

// Form GET biasa: <form data-loading> menampilkan loading sampai halaman hasil terbuka
document.addEventListener("submit", (e) => {
  const form = e.target.closest("form[data-loading]");
  if (form) setLoading(form.querySelector("[type=submit]"), true);
});
// Kembali lewat tombol back (bfcache): akhiri loading
addEventListener("pageshow", (e) => {
  if (e.persisted)
    document.querySelectorAll("form[data-loading] [type=submit]:disabled")
      .forEach((b) => setLoading(b, false));
});

// Navbar publik (transisi scroll melayang + progress bar + menu mobile)
const pubNav = document.getElementById("nav");
const pubMenu = document.getElementById("nav-menu");
const pubToggle = document.getElementById("nav-toggle");
const pubProgress = document.getElementById("scroll-progress");

if (pubNav) {
  const onScroll = () => {
    pubNav.classList.toggle("scrolled", scrollY > 24);
    if (pubProgress) {
      const max = document.documentElement.scrollHeight - innerHeight;
      const ratio = max > 0 ? Math.min(1, Math.max(0, scrollY / max)) : 0;
      pubProgress.style.transform = `scaleX(${ratio})`;
    }
  };
  onScroll();
  addEventListener("scroll", onScroll, { passive: true });
  addEventListener("resize", onScroll, { passive: true });
}

if (pubToggle && pubMenu) {
  pubToggle.addEventListener("click", () => {
    const open = pubMenu.classList.toggle("hidden") === false;
    pubToggle.setAttribute("aria-expanded", String(open));
  });
  pubMenu.querySelectorAll("a").forEach((a) =>
    a.addEventListener("click", () => {
      pubMenu.classList.add("hidden");
      pubToggle.setAttribute("aria-expanded", "false");
    }),
  );
}

// Sidebar mobile
const sidebar = document.getElementById("sidebar");
const overlay = document.getElementById("sidebar-overlay");
const toggleSidebar = () => {
  sidebar?.classList.toggle("-translate-x-full");
  overlay?.classList.toggle("hidden");
};
document
  .querySelectorAll("[data-sidebar-toggle]")
  .forEach((b) => b.addEventListener("click", toggleSidebar));
overlay?.addEventListener("click", toggleSidebar);

icons();
