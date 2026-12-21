document.addEventListener("DOMContentLoaded", () => {
  // Мобильное меню
  const burger = document.querySelector("[data-burger]");
  const nav = document.querySelector("[data-nav]");
  if (burger && nav) {
    burger.addEventListener("click", () => {
      const open = nav.classList.toggle("is-open");
      burger.classList.toggle("is-open", open);
      burger.setAttribute("aria-expanded", String(open));
      document.body.classList.toggle("nav-open", open);
    });
    nav.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", () => {
        nav.classList.remove("is-open");
        burger.classList.remove("is-open");
        burger.setAttribute("aria-expanded", "false");
        document.body.classList.remove("nav-open");
      });
    });
  }

  // Слайдеры галереи и интерьерных студий
  document.querySelectorAll("[data-slider]").forEach((slider) => {
    const slides = Array.from(slider.querySelectorAll(".slide"));
    const dots = Array.from(slider.querySelectorAll("[data-slide-to]"));
    const prevBtn = slider.querySelector("[data-prev]");
    const nextBtn = slider.querySelector("[data-next]");
    const counters = Array.from(slider.querySelectorAll("[data-slide-counter]"));
    const panelTitle = slider.querySelector("[data-slide-title]");
    const panelCat = slider.querySelector("[data-slide-cat]");
    const panelDesc = slider.querySelector("[data-slide-desc]");
    const panelCta = slider.querySelector("[data-slide-cta]");
    const panelCtaLabel = slider.querySelector("[data-slide-cta-label]");

    if (slides.length === 0) return;

    let current = slides.findIndex((s) => s.classList.contains("is-active"));
    if (current < 0) current = 0;

    const pad = (n) => String(n).padStart(2, "0");

    const syncMeta = (index) => {
      const activeSlide = slides[index];
      const counterText = `${pad(index + 1)} / ${pad(slides.length)}`;
      counters.forEach((el) => {
        el.textContent = counterText;
      });

      if (!activeSlide) return;
      if (panelTitle && activeSlide.dataset.title) {
        panelTitle.textContent = activeSlide.dataset.title;
      }
      if (panelCat && activeSlide.dataset.cat) {
        panelCat.textContent = activeSlide.dataset.cat;
      }
      if (panelDesc && activeSlide.dataset.desc) {
        panelDesc.textContent = activeSlide.dataset.desc;
      }
      if (panelCta && activeSlide.dataset.ctaUrl) {
        panelCta.setAttribute("href", activeSlide.dataset.ctaUrl);
      }
      if (panelCtaLabel && activeSlide.dataset.ctaText) {
        panelCtaLabel.textContent = activeSlide.dataset.ctaText;
      }
    };

    syncMeta(current);

    if (slides.length <= 1) return;

    const autoplayMs = Number(slider.getAttribute("data-autoplay")) || 5500;
    let timer = null;

    const show = (index) => {
      current = (index + slides.length) % slides.length;
      slides.forEach((s, i) => s.classList.toggle("is-active", i === current));
      dots.forEach((d, i) => {
        const active = i === current;
        d.classList.toggle("is-active", active);
        d.setAttribute("aria-pressed", String(active));
      });
      syncMeta(current);
    };

    const startAuto = () => {
      stopAuto();
      timer = window.setInterval(() => show(current + 1), autoplayMs);
    };

    const stopAuto = () => {
      if (timer) window.clearInterval(timer);
    };

    prevBtn?.addEventListener("click", () => {
      show(current - 1);
      startAuto();
    });

    nextBtn?.addEventListener("click", () => {
      show(current + 1);
      startAuto();
    });

    dots.forEach((dot) => {
      dot.addEventListener("click", () => {
        show(Number(dot.getAttribute("data-slide-to")));
        startAuto();
      });
    });

    slider.addEventListener("mouseenter", stopAuto);
    slider.addEventListener("mouseleave", startAuto);

    // Переключение свайпом на сенсорных экранах
    let touchStartX = 0;
    slider.addEventListener(
      "touchstart",
      (e) => {
        touchStartX = e.changedTouches[0].screenX;
      },
      { passive: true }
    );
    slider.addEventListener(
      "touchend",
      (e) => {
        const dx = e.changedTouches[0].screenX - touchStartX;
        if (Math.abs(dx) > 45) {
          show(dx < 0 ? current + 1 : current - 1);
          startAuto();
        }
      },
      { passive: true }
    );

    startAuto();
  });

  // Не даём выбрать прошедшую дату в форме бронирования
  document.querySelectorAll('input[name="event_date"]').forEach((input) => {
    const today = new Date().toISOString().split("T")[0];
    input.min = today;
  });

  // Отправка формы заявки через AJAX (с фолбэком для статического превью)
  document.querySelectorAll("[data-booking-form]").forEach((form) => {
    form.addEventListener("submit", async (e) => {
      const feedback = form.querySelector("[data-form-feedback]");
      const submitBtn = form.querySelector('button[type="submit"]');
      if (!feedback) return;

      e.preventDefault();
      const formData = new FormData(form);
      const fio = String(formData.get("fio") || "").trim();
      const eventName = String(formData.get("event") || "").trim();
      const eventDate = String(formData.get("event_date") || "").trim();

      const setFeedback = (ok, message) => {
        feedback.textContent = message;
        feedback.classList.remove("is-success", "is-error");
        feedback.classList.add(ok ? "is-success" : "is-error");
      };

      // В WordPress отправляем данные на admin-ajax.php
      if (window.studioKissData && window.studioKissData.ajaxUrl) {
        formData.append("action", "studiokiss_booking");
        formData.append("nonce", window.studioKissData.nonce);
        submitBtn.disabled = true;
        try {
          const res = await fetch(window.studioKissData.ajaxUrl, {
            method: "POST",
            body: formData,
          });
          const payload = await res.json();
          if (payload.success) {
            setFeedback(true, payload.data?.message || "Заявка принята");
            form.reset();
          } else {
            setFeedback(false, payload.data?.message || "Проверьте правильность заполнения полей");
          }
        } catch {
          setFeedback(false, "Не удалось отправить заявку, попробуйте позже");
        } finally {
          submitBtn.disabled = false;
        }
        return;
      }

      // В превью без сервера просто показываем сообщение об успехе
      if (!eventName || !fio || !eventDate) {
        setFeedback(false, "Заполните все обязательные поля формы");
        return;
      }
      setFeedback(
        true,
        `Заявка принята: ${fio} — «${eventName}» на ${eventDate}. Администратор в СПб свяжется с вами в течение 15 минут.`
      );
      form.reset();
    });
  });

  // Лайтбокс для галереи
  const modal = document.querySelector("[data-lightbox-modal]");
  if (modal) {
    const imgEl = modal.querySelector("[data-lightbox-img]");
    const capEl = modal.querySelector("[data-lightbox-caption]");
    const catEl = modal.querySelector("[data-lightbox-cat]");
    const closeBtn = modal.querySelector("[data-lightbox-close]");

    const closeModal = () => {
      modal.classList.remove("is-open");
      modal.setAttribute("aria-hidden", "true");
    };

    document.querySelectorAll("[data-lightbox]").forEach((item) => {
      item.addEventListener("click", () => {
        imgEl.src = item.getAttribute("data-lightbox") || "";
        imgEl.alt = item.getAttribute("data-caption") || "";
        capEl.textContent = item.getAttribute("data-caption") || "";
        if (catEl) {
          catEl.textContent = item.getAttribute("data-category") || "Архив StudioKiss";
        }
        modal.classList.add("is-open");
        modal.setAttribute("aria-hidden", "false");
      });
    });

    closeBtn?.addEventListener("click", closeModal);
    modal.addEventListener("click", (e) => {
      if (e.target === modal) closeModal();
    });
    document.addEventListener("keydown", (e) => {
      if (e.key === "Escape") closeModal();
    });
  }
});
