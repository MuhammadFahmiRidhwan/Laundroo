import { animate, stagger } from "motion";
import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { icons } from "./ui.js";

gsap.registerPlugin(ScrollTrigger);
icons();

const reduced = matchMedia("(prefers-reduced-motion: reduce)").matches;
const $$ = (sel, root = document) => gsap.utils.toArray(sel, root);
const EASE_OUT = [0.22, 1, 0.36, 1];

/* ---------- Navbar (transisi scroll + menu mobile) ---------- */
const nav = document.getElementById("nav");
const menu = document.getElementById("nav-menu");
const toggle = document.getElementById("nav-toggle");

if (nav) {
  const links = $$(".nav-link", nav);
  const onScroll = () => {
    nav.classList.toggle("scrolled", scrollY > 24);

    let active = null;
    let best = -Infinity;
    links.forEach((a) => {
      const top = document
        .querySelector(a.getAttribute("href"))
        ?.getBoundingClientRect().top;
      if (top <= 120 && top > best) [active, best] = [a, top];
    });

        if (
          innerHeight + scrollY >=
          document.documentElement.scrollHeight - 2
        ) {
          active = links.at(-1);
        }

    links.forEach((a) =>
      a === active
        ? a.setAttribute("aria-current", "true")
        : a.removeAttribute("aria-current"),
    );
  };
  onScroll();
  addEventListener("scroll", onScroll, { passive: true });
}

if (toggle && menu) {
  toggle.addEventListener("click", () => {
    const open = menu.classList.toggle("hidden") === false;
    toggle.setAttribute("aria-expanded", String(open));
    if (open && !reduced) {
      animate(
        menu,
        { opacity: [0, 1], transform: ["translateY(-6px)", "translateY(0px)"] },
        { duration: 0.22, ease: EASE_OUT },
      );
    }
  });

  menu.querySelectorAll("a").forEach((a) =>
    a.addEventListener("click", () => {
      menu.classList.add("hidden");
      toggle.setAttribute("aria-expanded", "false");
    }),
  );
}

/* ---------- Tombol kembali ke atas ---------- */
const toTop = document.getElementById("to-top");
if (toTop) {
  const onTop = () => {
    const show = scrollY > 400;
    toTop.classList.toggle("invisible", !show);
    toTop.classList.toggle("opacity-0", !show);
  };
  onTop();
  addEventListener("scroll", onTop, { passive: true });
}

/* ---------- Buka/tutup chat Laura ---------- */
const laura = document.getElementById("laura");
const lauraOpen = document.getElementById("laura-open");
if (laura && lauraOpen) {
  lauraOpen.addEventListener("click", () => {
    // HP: modal selayar penuh. Desktop: panel biasa, halaman tetap bisa dipakai.
    if (matchMedia("(max-width: 639px)").matches) laura.showModal();
    else {
      laura.show();
      document.getElementById("chat-input")?.focus();
    }
    lauraOpen.classList.add("invisible");
    const log = document.getElementById("chat-messages");
    log.scrollTop = log.scrollHeight;
  });
  document.getElementById("laura-close").addEventListener("click", () => laura.close());
  laura.addEventListener("keydown", (e) => e.key === "Escape" && laura.close());
  laura.addEventListener("close", () => {
    lauraOpen.classList.remove("invisible");
    lauraOpen.focus({ preventScroll: true });
  });
}

const mm = gsap.matchMedia();

/* ---------- Animasi scroll umum (GSAP) ---------- */
mm.add("(prefers-reduced-motion: no-preference)", () => {
  // Progress bar scroll
  const progressBar = document.getElementById("scroll-progress");
  if (progressBar) {
    gsap.to(progressBar, {
      scaleX: 1,
      ease: "none",
      scrollTrigger: {
        trigger: document.documentElement,
        start: 0,
        end: "max",
        scrub: 0.2,
      },
    });
  }

  // Hero: judul naik per baris, lalu teks, tombol, mesin, dan strip info
  const intro = gsap.timeline({ defaults: { ease: "power3.out", clearProps: "transform,opacity" } });
  intro
    .from("[data-line-up]", { yPercent: 105, duration: 0.8, stagger: 0.12 })
    .from("[data-hero]", { y: 18, opacity: 0.01, duration: 0.6, stagger: 0.08 }, 0.3)
    .from("#hero-machine", { scale: 0.92, duration: 1.1, clearProps: "" }, 0.35)
    .from("#beranda ul li", { y: 10, opacity: 0.01, duration: 0.4, stagger: 0.06 }, 0.7);

  // Entrance berurutan per section
  const rise = (targets, trigger, vars = {}) => {
    const els = $$(targets);
    if (!els.length) return;
    gsap.from(els, {
      y: 24,
      opacity: 0.01,
      duration: 0.55,
      stagger: 0.07,
      ease: "power3.out",
      clearProps: "transform,opacity",
      scrollTrigger: { trigger, start: "top 88%", once: true },
      ...vars,
    });
  };
  rise("#tentang .up-body > div > *", "#tentang .up-body");
  rise("#harga .up-side > div", "#harga");
  rise("[data-feature]", "#keunggulan .up-body");
  rise("#faq details", "#faq details", { y: 14 });
  rise("#kontak .up-wrap.grid > div", "#kontak", { y: 16 });

  // Mesin cuci bergeser halus saat scroll
  gsap.to("#hero-machine", {
    y: 36,
    ease: "none",
    scrollTrigger: { trigger: "#beranda", start: "top top", end: "bottom top", scrub: 0.6 },
  });

  // Judul section: reveal halus dengan y kecil tanpa hilang permanen
  $$("[data-heading]").forEach((h) =>
    gsap.from(h, {
      y: 22,
      opacity: 0.01,
      duration: 0.65,
      ease: "power3.out",
      clearProps: "transform,opacity",
      scrollTrigger: { trigger: h, start: "top 90%", once: true },
    }),
  );

  // Tentang: prinsip masuk bergantian dengan jarak vertikal pendek (tanpa overflow horizontal mobile)
  const principles = $$("#tentang [data-principle]");
  if (principles.length) {
    gsap.from(principles, {
      y: 16,
      opacity: 0.01,
      stagger: 0.08,
      duration: 0.5,
      ease: "power2.out",
      clearProps: "transform,opacity",
      scrollTrigger: { trigger: "#tentang dl", start: "top 88%", once: true },
    });
  }

  // Daftar harga: baris muncul tenang dan cepat tanpa mereset angka ke Rp 0 (anti-flicker)
  $$("#harga [data-row]").forEach((row, idx) => {
    gsap.from(row, {
      y: 10,
      opacity: 0.01,
      duration: 0.35,
      delay: Math.min(idx * 0.03, 0.12),
      ease: "power2.out",
      clearProps: "transform,opacity",
      scrollTrigger: { trigger: row, start: "top 95%", once: true },
    });
  });

  // Keunggulan: garis hairline tergambar dari kiri ke kanan
  $$("[data-line]").forEach((line) => {
    gsap.from(line, {
      scaleX: 0,
      duration: 0.75,
      ease: "power3.out",
      clearProps: "transform",
      scrollTrigger: { trigger: line, start: "top 92%", once: true },
    });
  });

  // CTA penutup
  const cta = document.querySelector("[data-cta]");
  if (cta) {
    gsap.from(cta, {
      y: 18,
      opacity: 0.01,
      duration: 0.7,
      ease: "power3.out",
      clearProps: "transform,opacity",
      scrollTrigger: { trigger: cta, start: "top 92%", once: true },
    });
  }
});

/* ---------- Scroll storytelling: pin (desktop) dengan palet Atelier harmonis ---------- */
mm.add(
  "(min-width: 1024px) and (prefers-reduced-motion: no-preference)",
  () => {
    const root = document.getElementById("story");
    if (!root) return;
    const panels = $$("[data-panel]", root);
    const dots = $$("[data-story-dot]", root);
    const indexLabel = document.getElementById("story-index");
    const O = "340 260";

    // [latar section, latar scene, glow scene, warna progress bar]
    const tone = [
      ["#f5f6f2", "#112338", "#1d3857", "#112338"],
      ["#f5f6f2", "#112338", "#2d4f73", "#112338"],
      ["#f5f6f2", "#112338", "#4a2b36", "#b8372a"],
      ["#f5f6f2", "#112338", "#234463", "#112338"],
    ];

    gsap.set("#scene-bg", { fill: tone[0][1] });
    gsap.set("#scene-glow", { fill: tone[0][2] });
    gsap.set(panels.slice(1), { autoAlpha: 0, y: 24 });
    gsap.set(["#s-bubbles", "#s-heat", "#s-stack", "#s-sparkles", "#s-drum"], {
      autoAlpha: 0,
    });

    let activeStep = -1;
    const updateIndicator = (step) => {
      if (step === activeStep) return;
      activeStep = step;
      if (indexLabel) {
        indexLabel.textContent = `Tahap 0${step + 1} / 04`;
      }
      dots.forEach((dot, i) => {
        dot.classList.toggle("bg-navy", i <= step);
        dot.classList.toggle("bg-navy/20", i > step);
      });
    };
    updateIndicator(0);

    const tl = gsap.timeline({
      defaults: { ease: "power1.inOut" },
      scrollTrigger: {
        trigger: root,
        start: "top top",
        end: "+=3000",
        pin: true,
        scrub: 0.6,
        anticipatePin: 1,
        onUpdate: (self) => {
          const t = self.animation ? self.animation.time() : self.progress * 4;
          const step = t < 0.88 ? 0 : t < 1.88 ? 1 : t < 2.88 ? 2 : 3;
          updateIndicator(step);
        },
      },
    });

    tl.to("#story-bar", { scaleX: 1, duration: 4, ease: "none" }, 0);

    panels.forEach((p, i) => {
      if (i > 0) {
        tl.to(p, { autoAlpha: 1, y: 0, duration: 0.3 }, i - 0.05);
        tl.to(
          "#proses",
          { backgroundColor: tone[i][0], duration: 0.5 },
          i - 0.1,
        );
        tl.to("#scene-bg", { fill: tone[i][1], duration: 0.5 }, i - 0.1);
        tl.to("#scene-glow", { fill: tone[i][2], duration: 0.5 }, i - 0.1);
        tl.to(
          "#story-bar",
          { backgroundColor: tone[i][3], duration: 0.5 },
          i - 0.1,
        );
      }
      if (i < panels.length - 1) {
        tl.to(p, { autoAlpha: 0, y: -24, duration: 0.3 }, i + 0.8);
      }
    });

    // 1. Penerimaan
    [
      ["#c1", 266, -44],
      ["#c2", 230, -38],
      ["#c3", 195, -44],
    ].forEach(([id, x, y], i) => {
      tl.to(
        id,
        { x, y, scale: 0.4, rotation: 36, autoAlpha: 0, duration: 0.8 },
        0.05 + i * 0.1,
      );
    });
    tl.to("#s-drum", { autoAlpha: 1, duration: 0.2 }, 0.7);

    // 2. Pencucian
    tl.fromTo(
      "#s-water",
      { scaleY: 0, transformOrigin: "50% 100%" },
      { scaleY: 1, duration: 0.6 },
      1,
    )
      .to("#s-bubbles", { autoAlpha: 1, duration: 0.2 }, 1)
      .fromTo(".sb", { y: 0 }, { y: -70, stagger: 0.06, duration: 0.9 }, 1)
      .fromTo(
        "#s-drum",
        { rotation: 0 },
        { rotation: 720, svgOrigin: O, duration: 1, ease: "none" },
        1,
      );

    // 3. Pengeringan
    tl.to("#s-water", { autoAlpha: 0, duration: 0.4 }, 2)
      .to("#s-bubbles", { autoAlpha: 0, duration: 0.3 }, 2)
      .to("#s-heat", { autoAlpha: 1, duration: 0.3 }, 2)
      .fromTo(".sh", { y: 76 }, { y: 54, stagger: 0.1, duration: 0.9 }, 2)
      .fromTo(
        "#s-drum",
        { rotation: 720 },
        {
          rotation: 1440,
          svgOrigin: O,
          duration: 1,
          ease: "none",
          immediateRender: false,
        },
        2,
      );

    // 4. Pelipatan
    tl.to("#s-heat", { autoAlpha: 0, duration: 0.3 }, 3)
      .to("#s-machine", { autoAlpha: 0.12, duration: 0.5 }, 3)
      .to("#s-basket", { autoAlpha: 0, duration: 0.3 }, 3)
      .fromTo(
        "#s-stack",
        { autoAlpha: 0, scale: 0.65 },
        { autoAlpha: 1, scale: 1, duration: 0.6, ease: "back.out(1.4)" },
        3.1,
      )
      .fromTo(
        "#s-sparkles",
        { autoAlpha: 0, scale: 0.25 },
        { autoAlpha: 1, scale: 1, duration: 0.5, ease: "back.out(1.8)" },
        3.5,
      );
  },
);

if (document.fonts?.ready) {
  document.fonts.ready.then(() => ScrollTrigger.refresh());
}

/* ---------- AI Chatbot Laura (sementara inline di Fase 2; diupgrade di Fase 3) ---------- */
window.__laundroLandingEnhanced = true;

const chatForm = document.getElementById("chat-form");

if (chatForm) {
  const chatMessages = document.getElementById("chat-messages");
  const chatInput = document.getElementById("chat-input");
  const chatSend = document.getElementById("chat-send");
  const chatSuggestions =
    document.getElementById("chat-suggestions") ||
    document.getElementById("chat-chips");

  const chatHistory = [];

  const scrollDown = () => {
    if (chatMessages) chatMessages.scrollTop = chatMessages.scrollHeight;
  };

  const BOT_AVATAR = "laura-avatar";
  const BOT_BUBBLE = "laura-bot";
  const USER_BUBBLE = "laura-user";

  const formatBot = (bubble, text) => {
    let list = null;
    text
      .replace(/\*\*/g, "")
      .split("\n")
      .forEach((line) => {
        line = line.trim();
        if (!line) return (list = null);

        const item = line.match(/^(?:[-•*]|\d+\.)\s+(.*)$/);
        if (!item) {
          list = null;
          const p = document.createElement("p");
          p.textContent = line;
          return bubble.appendChild(p);
        }

        if (!list) list = bubble.appendChild(document.createElement("ul"));
        const li = list.appendChild(document.createElement("li"));
        const [, name, value] = item[1].match(/^(.*?):\s+(.+)$/) ?? [
          null,
          item[1],
        ];
        li.appendChild(document.createElement("span")).textContent = name;
        if (value)
          li.appendChild(document.createElement("strong")).textContent = value;
      });
  };

  const addMessage = (message, sender = "bot") => {
    if (!chatMessages) return null;
    const isUser = sender === "user";
    const row = document.createElement("div");
    row.className =
      "flex max-w-[92%] items-start gap-2.5 " +
      (isUser ? "self-end" : "self-start");

    if (!isUser) {
      const avatar = document.createElement("span");
      avatar.className = BOT_AVATAR;
      avatar.textContent = "L";
      row.appendChild(avatar);
    }

    const bubble = document.createElement("div");
    bubble.className = isUser ? USER_BUBBLE : BOT_BUBBLE;
    // textContent mencegah teks pengguna maupun respons diperlakukan sebagai HTML
    if (isUser) bubble.textContent = message;
    else formatBot(bubble, message);
    row.appendChild(bubble);

    chatMessages.appendChild(row);
    scrollDown();
    return row;
  };

  const showTyping = () => {
    const row = document.createElement("div");
    row.className = "flex items-start gap-2.5 self-start";
    row.innerHTML = `
      <span class="${BOT_AVATAR}">L</span>
      <div class="laura-bot flex gap-1.5">
        <span class="size-1.5 animate-bounce rounded-full bg-navy"></span>
        <span class="size-1.5 animate-bounce rounded-full bg-navy [animation-delay:150ms]"></span>
        <span class="size-1.5 animate-bounce rounded-full bg-navy [animation-delay:300ms]"></span>
      </div>`;
    chatMessages?.appendChild(row);
    scrollDown();
    return row;
  };

  const ask = async (message) => {
    if (!message || !chatSend || chatSend.disabled) return;

    addMessage(message, "user");
    chatSuggestions?.classList.add("hidden");
    if (chatInput) chatInput.value = "";
    chatSend.disabled = true;

    const typing = showTyping();
    let reply;
    let ok = false;

    try {
      const response = await fetch(chatForm.dataset.endpoint, {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          Accept: "application/json",
        },
        body: JSON.stringify({ message, history: chatHistory.slice(-6) }),
      });

      const result = await response.json();

      if (!response.ok || !result.ok) {
        throw new Error(result.message || "Terjadi kesalahan.");
      }

      reply = result.reply;
      ok = true;
    } catch (error) {
      reply =
        error.message || "Maaf Kak, chatbot sedang tidak dapat dihubungi.";
    }

    typing.remove();
    addMessage(reply);

    if (ok) {
      chatHistory.push(
        { role: "user", text: message },
        { role: "bot", text: reply },
      );
    }

    chatSend.disabled = false;
    chatInput?.focus();
  };

  chatForm.addEventListener("submit", (event) => {
    event.preventDefault();
    ask(chatInput?.value.trim() || "");
  });

  chatSuggestions?.addEventListener("click", (event) => {
    const button = event.target.closest("[data-chat-prompt], [data-chip]");
    if (button) ask(button.dataset.chatPrompt || button.dataset.chip || "");
  });
}

/* ---------- Sapaan Laura ---------- */
const teaser = document.getElementById("laura-teaser");
if (teaser && lauraOpen) {
  const hide = () => {
    teaser.hidden = true;
    clearTimeout(timer);
    sessionStorage.setItem("lauraTeaser", "1");
  };
  const timer = sessionStorage.getItem("lauraTeaser")
    ? null
    : setTimeout(() => (teaser.hidden = false), 2500);

  teaser.querySelector("[data-teaser-close]").addEventListener("click", hide);
  lauraOpen.addEventListener("click", hide);
  teaser.querySelectorAll("[data-teaser-ask]").forEach((b) =>
    b.addEventListener("click", () => {
      lauraOpen.click();
      document.querySelector(`#chat-chips [data-chip="${b.dataset.teaserAsk}"]`)?.click();
    }),
  );
}