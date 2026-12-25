import gsap from "gsap";
import { ScrollTrigger } from "gsap/ScrollTrigger";
import { icons } from "./ui.js";

gsap.registerPlugin(ScrollTrigger);
icons();

const isReduced = () => matchMedia("(prefers-reduced-motion: reduce)").matches;
const $$ = (sel, root = document) => gsap.utils.toArray(sel, root);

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
    if (open && !isReduced()) {
      gsap.fromTo(
        menu,
        { autoAlpha: 0, y: -6 },
        {
          autoAlpha: 1,
          y: 0,
          duration: 0.22,
          ease: "power2.out",
          clearProps: "transform,opacity,visibility",
          overwrite: "auto",
        },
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

const revealHeading = (sel, yOffset = 18) => {
  $$(sel).forEach((h) =>
    gsap.from(h, {
      y: yOffset,
      opacity: 0.01,
      duration: 0.6,
      ease: "power3.out",
      clearProps: "transform,opacity",
      scrollTrigger: { trigger: h, start: "top 90%", once: true },
    }),
  );
};

/* ---------- Animasi scroll umum (GSAP) — bagian atas sampai #proses ---------- */
mm.add(
  {
    isDesktop: "(min-width: 1024px)",
    isMobile: "(max-width: 1023px)",
    noMotionPref: "(prefers-reduced-motion: no-preference)",
  },
  (context) => {
    const { isDesktop, noMotionPref } = context.conditions;
    if (!noMotionPref) return;

    // 1. Progress bar scroll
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

    // 2. Hero (#beranda): intro tegas + layered parallax
    const intro = gsap.timeline({
      defaults: { ease: "power3.out", clearProps: "transform,opacity" },
    });
    intro
      .from("[data-line-up]", { yPercent: 105, duration: 0.8, stagger: 0.12 })
      .from("[data-hero]", { y: 18, opacity: 0.01, duration: 0.6, stagger: 0.08 }, 0.3)
      .from("#hero-machine", { scale: 0.92, duration: 1.0, clearProps: "scale" }, 0.35)
      .from("#beranda ul li", { y: 10, opacity: 0.01, duration: 0.4, stagger: 0.06 }, 0.7);

    const heroTrigger = {
      trigger: "#beranda",
      start: "top top",
      end: "bottom top",
      scrub: isDesktop ? 0.55 : 0.35,
      invalidateOnRefresh: true,
    };

    if (isDesktop) {
      // Layer teks: counter-drift halus agar tetap terbaca tajam
      gsap.to("#beranda > div:first-child > div:first-child", {
        y: -14,
        ease: "none",
        scrollTrigger: heroTrigger,
      });
      // Layer utama: mesin cuci
      gsap.to("#hero-machine", {
        y: 44,
        ease: "none",
        scrollTrigger: heroTrigger,
      });
      // Layer dekorasi: kelompok gelembung naik lebih cepat dari bodi mesin
      gsap.to("#hero-machine svg > g:last-of-type", {
        y: -28,
        ease: "none",
        scrollTrigger: heroTrigger,
      });
    } else {
      // Mobile: gerakan ringan satu layer demi kelancaran scroll sentuh
      gsap.to("#hero-machine", {
        y: 14,
        ease: "none",
        scrollTrigger: heroTrigger,
      });
    }

    // 3. Tentang (#tentang): variasi wipe pada blockquote + slide prinsip
    revealHeading("#tentang [data-heading]", isDesktop ? 18 : 12);

    const aboutText = document.querySelector("#tentang .up-body > div > p");
    if (aboutText) {
      gsap.from(aboutText, {
        y: isDesktop ? 12 : 8,
        opacity: 0.01,
        duration: 0.5,
        ease: "power2.out",
        clearProps: "transform,opacity",
        scrollTrigger: { trigger: aboutText, start: "top 90%", once: true },
      });
    }

    const aboutQuote = document.querySelector("#tentang blockquote");
    if (aboutQuote) {
      gsap.fromTo(
        aboutQuote,
        { clipPath: "inset(0 100% 0 0)", opacity: 0.01 },
        {
          clipPath: "inset(0 0% 0 0)",
          opacity: 1,
          duration: 0.65,
          ease: "power3.out",
          clearProps: "clipPath,opacity",
          scrollTrigger: { trigger: aboutQuote, start: "top 88%", once: true },
        },
      );
    }

    const principles = $$("#tentang [data-principle]");
    if (principles.length) {
      gsap.from(principles, {
        x: isDesktop ? -14 : 0,
        y: isDesktop ? 0 : 12,
        opacity: 0.01,
        stagger: 0.08,
        duration: 0.45,
        ease: "power2.out",
        clearProps: "transform,opacity",
        scrollTrigger: { trigger: "#tentang dl", start: "top 88%", once: true },
      });
    }

    // 4. Daftar harga (#harga): papan tarif memakai ScrollTrigger.batch()
    revealHeading("#harga [data-heading]", isDesktop ? 18 : 12);

    const priceSide = document.querySelector("#harga .up-side > div");
    if (priceSide) {
      gsap.from(priceSide, {
        y: 12,
        opacity: 0.01,
        duration: 0.45,
        ease: "power2.out",
        clearProps: "transform,opacity",
        scrollTrigger: { trigger: "#harga", start: "top 88%", once: true },
      });
    }

    const priceRows = $$("#harga [data-row]");
    if (priceRows.length) {
      gsap.set(priceRows, {
        x: isDesktop ? -10 : 0,
        y: isDesktop ? 0 : 8,
        opacity: 0.01,
      });
      ScrollTrigger.batch(priceRows, {
        interval: 0.08,
        batchMax: isDesktop ? 6 : 4,
        start: "top 95%",
        once: true,
        onEnter: (batch) =>
          gsap.to(batch, {
            x: 0,
            y: 0,
            opacity: 1,
            duration: 0.32,
            stagger: 0.04,
            ease: "power2.out",
            clearProps: "transform,opacity",
          }),
      });
    }

    // 5. Proses (#proses): heading di atas pinned storytelling
    revealHeading("#proses [data-heading]", isDesktop ? 18 : 12);
  },
);

/* ---------- Scroll storytelling: pin (desktop) dengan palet Utility Pop harmonis ---------- */
mm.add(
  "(min-width: 1024px) and (prefers-reduced-motion: no-preference)",
  () => {
    const root = document.getElementById("story");
    if (!root) return;
    const panels = $$("[data-panel]", root);
    const dots = $$("[data-story-dot]", root);
    const tabs = $$("[data-story-tab]", root);
    const indexLabel = document.getElementById("story-index");
    const stageTag = document.getElementById("scene-stage-tag");
    const statusText = document.getElementById("scene-status-text");
    const cueText = document.getElementById("story-cue");
    const O = "340 260";

    // Metadata tiap tahap — warna glow, progress bar, tag & status live monitor
    const stageMeta = [
      {
        label: "penerimaan",
        tag: "01 · Penerimaan",
        status: "Ditimbang, dicatat & dipilah",
        glow: "#1d3857",
        bar: "#112338",
        seek: 0.02,
      },
      {
        label: "pencucian",
        tag: "02 · Pencucian",
        status: "Drum berputar · sesuai karakter kain",
        glow: "#2d4f73",
        bar: "#112338",
        seek: 0.36,
      },
      {
        label: "pengeringan",
        tag: "03 · Pengeringan",
        status: "Pengeringan suhu terkontrol",
        glow: "#5a2a32",
        bar: "#b8372a",
        seek: 0.64,
      },
      {
        label: "pelipatan",
        tag: "04 · Pelipatan",
        status: "Dilipat presisi & dikemas rapi",
        glow: "#234463",
        bar: "#112338",
        seek: 0.96,
      },
    ];

    gsap.set("#scene-bg", { fill: "#112338" });
    gsap.set("#scene-glow", { fill: stageMeta[0].glow });
    gsap.set("#story-bar", { backgroundColor: stageMeta[0].bar });
    gsap.set(panels.slice(1), { autoAlpha: 0, y: 24 });
    gsap.set(["#s-bubbles", "#s-heat", "#s-stack", "#s-sparkles", "#s-drum"], {
      autoAlpha: 0,
    });

    let activeStep = -1;
    const updateIndicator = (step) => {
      if (step === activeStep) return;
      activeStep = step;
      const meta = stageMeta[step];
      const isHeat = step === 2;
      if (indexLabel) {
        indexLabel.textContent = `Tahap 0${step + 1} / 0${stageMeta.length}`;
      }
      if (stageTag && meta) {
        stageTag.textContent = meta.tag;
        stageTag.classList.toggle("is-heat", isHeat);
      }
      if (statusText && meta) {
        statusText.textContent = meta.status;
      }
      if (cueText) {
        cueText.textContent =
          step === stageMeta.length - 1
            ? "Tahap akhir · gulir ke keunggulan ↓"
            : "Gulir ↓ untuk lanjut";
      }
      dots.forEach((dot, i) => {
        dot.classList.toggle("bg-navy", i <= step && !isHeat);
        dot.classList.toggle("bg-brick", i <= step && isHeat);
        dot.classList.toggle("bg-navy/18", i > step);
      });
      tabs.forEach((tab, i) => {
        const active = i === step;
        tab.classList.toggle("is-active", active);
        tab.classList.toggle("is-heat", active && isHeat);
        tab.classList.toggle("is-done", i < step);
        tab.setAttribute("aria-selected", String(active));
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
          const t = self.animation ? self.animation.time() : self.progress * stageMeta.length;
          let step = 0;
          for (let i = 1; i < stageMeta.length; i++) {
            const labelTime = tl.labels[stageMeta[i].label];
            if (typeof labelTime === "number" && t >= labelTime - 0.12) step = i;
          }
          updateIndicator(step);
        },
      },
    });

    // Klik tab stepper untuk langsung melompat ke tahap yang dipilih
    const tabHandlers = tabs.map((tab, i) => {
      const handler = () => {
        const st = tl.scrollTrigger;
        if (!st) return;
        const targetY = st.start + (st.end - st.start) * stageMeta[i].seek;
        window.scrollTo({ top: targetY, behavior: "smooth" });
      };
      tab.addEventListener("click", handler);
      return [tab, handler];
    });

    stageMeta.forEach(({ label }, i) => tl.addLabel(label, i));
    tl.to("#story-bar", { scaleX: 1, duration: stageMeta.length, ease: "none" }, stageMeta[0].label);

    panels.forEach((p, i) => {
      const { label, glow, bar } = stageMeta[i];
      if (i > 0) {
        tl.to(p, { autoAlpha: 1, y: 0, duration: 0.3 }, `${label}-=0.05`);
        tl.to("#scene-glow", { fill: glow, duration: 0.5 }, `${label}-=0.1`);
        tl.to("#story-bar", { backgroundColor: bar, duration: 0.5 }, `${label}-=0.1`);
      }
      if (i < panels.length - 1) {
        tl.to(p, { autoAlpha: 0, y: -24, duration: 0.3 }, `${label}+=0.8`);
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
        `${stageMeta[0].label}+=${0.05 + i * 0.1}`,
      );
    });
    tl.to("#s-drum", { autoAlpha: 1, duration: 0.2 }, `${stageMeta[0].label}+=0.7`);

    // 2. Pencucian
    tl.fromTo(
      "#s-water",
      { scaleY: 0, transformOrigin: "50% 100%" },
      { scaleY: 1, duration: 0.6 },
      stageMeta[1].label,
    )
      .to("#s-bubbles", { autoAlpha: 1, duration: 0.2 }, stageMeta[1].label)
      .fromTo(".sb", { y: 0 }, { y: -70, stagger: 0.06, duration: 0.9 }, stageMeta[1].label)
      .fromTo(
        "#s-drum",
        { rotation: 0 },
        { rotation: 720, svgOrigin: O, duration: 1, ease: "none" },
        stageMeta[1].label,
      );

    // 3. Pengeringan
    tl.to("#s-water", { autoAlpha: 0, duration: 0.4 }, stageMeta[2].label)
      .to("#s-bubbles", { autoAlpha: 0, duration: 0.3 }, stageMeta[2].label)
      .to("#s-heat", { autoAlpha: 1, duration: 0.3 }, stageMeta[2].label)
      .fromTo(".sh", { y: 76 }, { y: 54, stagger: 0.1, duration: 0.9 }, stageMeta[2].label)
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
        stageMeta[2].label,
      );

    // 4. Pelipatan
    tl.to("#s-heat", { autoAlpha: 0, duration: 0.3 }, stageMeta[3].label)
      .to("#s-machine", { autoAlpha: 0.12, duration: 0.5 }, stageMeta[3].label)
      .to("#s-basket", { autoAlpha: 0, duration: 0.3 }, stageMeta[3].label)
      .fromTo(
        "#s-stack",
        { autoAlpha: 0, scale: 0.65, transformOrigin: "50% 50%" },
        { autoAlpha: 1, scale: 1, duration: 0.6, ease: "back.out(1.4)" },
        `${stageMeta[3].label}+=0.1`,
      )
      .fromTo(
        "#s-sparkles",
        { autoAlpha: 0, scale: 0.25, transformOrigin: "50% 50%" },
        { autoAlpha: 1, scale: 1, duration: 0.5, ease: "back.out(1.8)" },
        `${stageMeta[3].label}+=0.5`,
      );

    return () => {
      tabHandlers.forEach(([tab, handler]) => tab.removeEventListener("click", handler));
      if (indexLabel) indexLabel.textContent = `Tahap 01 / 0${stageMeta.length}`;
      if (stageTag) {
        stageTag.textContent = stageMeta[0].tag;
        stageTag.classList.remove("is-heat");
      }
      if (statusText) statusText.textContent = stageMeta[0].status;
      if (cueText) cueText.textContent = "Gulir ↓ untuk lanjut";
      dots.forEach((dot, i) => {
        dot.classList.toggle("bg-navy", i === 0);
        dot.classList.remove("bg-brick");
        dot.classList.toggle("bg-navy/18", i > 0);
      });
      tabs.forEach((tab, i) => {
        tab.classList.toggle("is-active", i === 0);
        tab.classList.remove("is-heat", "is-done");
        tab.setAttribute("aria-selected", String(i === 0));
      });
    };
  },
);

/* ---------- Scroll storytelling: vertical scroll (mobile & tablet < 1024px) ---------- */
mm.add(
  "(max-width: 1023px) and (prefers-reduced-motion: no-preference)",
  () => {
    const list = document.querySelector(".story-list");
    if (!list) return;

    const q = gsap.utils.selector(list);
    const items = q("[data-story-item]");
    const vbar = list.querySelector("[data-story-vbar]");
    if (!items.length) return;

    const clampProgress = gsap.utils.clamp(0, 1);

    const setActiveStage = (idx) => {
      items.forEach((item, i) => {
        item.toggleAttribute("data-active", i === idx);
      });
      if (vbar) {
        gsap.to(vbar, {
          scaleY: clampProgress((idx + 1) / items.length),
          duration: 0.35,
          ease: "power2.out",
          overwrite: "auto",
        });
      }
    };

    // Reveal ringan per tahap (tanpa pin / scrub panjang)
    const pendingItems = items.filter((item) => item.getBoundingClientRect().top >= 0);
    if (pendingItems.length) {
      gsap.set(pendingItems, { y: 16, opacity: 0.01 });
      ScrollTrigger.batch(pendingItems, {
        interval: 0.08,
        batchMax: 2,
        start: "top 90%",
        once: true,
        onEnter: (batch) =>
          gsap.to(batch, {
            y: 0,
            opacity: 1,
            duration: 0.45,
            stagger: 0.08,
            ease: "power2.out",
            clearProps: "transform,opacity",
          }),
      });
    }

    // Vertical progress indicator mengikuti tahap aktif
    setActiveStage(0);
    items.forEach((item, idx) => {
      ScrollTrigger.create({
        trigger: item,
        start: "top 65%",
        end: "bottom 45%",
        onEnter: () => setActiveStage(idx),
        onEnterBack: () => setActiveStage(idx),
      });
    });

    return () => {
      items.forEach((item) => item.removeAttribute("data-active"));
      if (vbar) gsap.set(vbar, { clearProps: "transform" });
    };
  },
);

/* ---------- Animasi scroll umum (GSAP) — section di bawah #proses ---------- */
mm.add(
  {
    isDesktop: "(min-width: 1024px)",
    isMobile: "(max-width: 1023px)",
    noMotionPref: "(prefers-reduced-motion: no-preference)",
  },
  (context) => {
    const { isDesktop, noMotionPref } = context.conditions;
    if (!noMotionPref) return;

    // 6. Keunggulan (#keunggulan): hairline draw + batch per baris grid
    revealHeading("#keunggulan [data-heading]", isDesktop ? 18 : 12);

    const featureLines = $$("#keunggulan [data-line]");
    if (featureLines.length) {
      gsap.set(featureLines, { scaleX: 0 });
      ScrollTrigger.batch(featureLines, {
        interval: 0.08,
        batchMax: isDesktop ? 3 : 2,
        start: "top 92%",
        once: true,
        onEnter: (batch) =>
          gsap.to(batch, {
            scaleX: 1,
            duration: 0.65,
            stagger: 0.08,
            ease: "power3.out",
            clearProps: "transform",
          }),
      });
    }

    const features = $$("#keunggulan [data-feature]");
    if (features.length) {
      gsap.set(features, { y: 12, scale: 0.98, opacity: 0.01 });
      ScrollTrigger.batch(features, {
        interval: 0.08,
        batchMax: isDesktop ? 3 : 2,
        start: "top 90%",
        once: true,
        onEnter: (batch) =>
          gsap.to(batch, {
            y: 0,
            scale: 1,
            opacity: 1,
            duration: 0.45,
            stagger: 0.07,
            ease: "power2.out",
            clearProps: "transform,opacity",
          }),
      });
    }

    // 7. FAQ (#faq): batch reveal tenang
    revealHeading("#faq [data-heading]", isDesktop ? 18 : 12);
    const faqItems = $$("#faq details");
    if (faqItems.length) {
      gsap.set(faqItems, { y: 10, opacity: 0.01 });
      ScrollTrigger.batch(faqItems, {
        interval: 0.08,
        batchMax: 5,
        start: "top 92%",
        once: true,
        onEnter: (batch) =>
          gsap.to(batch, {
            y: 0,
            opacity: 1,
            duration: 0.35,
            stagger: 0.05,
            ease: "power2.out",
            clearProps: "transform,opacity",
          }),
      });
    }

    // 8. Footer (#kontak): penutup tenang
    const footerCols = $$("#kontak .up-wrap.grid > div");
    if (footerCols.length) {
      gsap.from(footerCols, {
        y: 8,
        opacity: 0.01,
        duration: 0.45,
        stagger: 0.06,
        ease: "power2.out",
        clearProps: "transform,opacity",
        scrollTrigger: { trigger: "#kontak", start: "top 94%", once: true },
      });
    }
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
        <span class="size-1.5 rounded-full bg-navy motion-safe:animate-bounce motion-reduce:opacity-60"></span>
        <span class="size-1.5 rounded-full bg-navy motion-safe:animate-bounce [animation-delay:150ms] motion-reduce:opacity-80"></span>
        <span class="size-1.5 rounded-full bg-navy motion-safe:animate-bounce [animation-delay:300ms]"></span>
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