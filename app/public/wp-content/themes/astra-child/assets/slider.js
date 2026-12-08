/* Daam Koto - main JS (single clean version) */
document.addEventListener("DOMContentLoaded", function () {
  /* HERO SLIDER (homepage): "দাম কতো?" is answered by the paper price tag on
     the photo. Each slide carries data-name / data-price / data-link; the tag
     fades out, takes the new values and fades back in. */
  var hero = document.getElementById("dkHero");
  var slides = hero ? hero.querySelectorAll(".dk-hh-slide") : [];
  var dots = hero ? hero.querySelectorAll(".dk-hh-dot") : [];
  var answer = document.getElementById("dkHeroTag");
  var nameEl = document.getElementById("dkHeroName");
  var priceEl = document.getElementById("dkHeroPrice");
  var reduceMotion =
    window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var current = 0,
    timer = null;
  if (slides.length > 1) {
    var showAnswer = function (s) {
      if (nameEl) nameEl.textContent = s.getAttribute("data-name") || "";
      if (answer) answer.href = s.getAttribute("data-link") || "#";
      if (priceEl) priceEl.textContent = s.getAttribute("data-price") || "";
    };
    var go = function (i) {
      if (i === current) return;
      slides[current].classList.remove("active");
      if (dots[current]) {
        dots[current].classList.remove("active");
        dots[current].removeAttribute("aria-current");
      }
      current = i;
      var s = slides[current];
      s.classList.add("active");
      if (dots[current]) {
        dots[current].classList.add("active");
        dots[current].setAttribute("aria-current", "true");
      }
      if (reduceMotion || !answer) {
        showAnswer(s);
        return;
      }
      answer.classList.add("is-changing");
      setTimeout(function () {
        showAnswer(s);
        answer.classList.remove("is-changing");
      }, 280);
    };
    var stop = function () {
      if (timer) clearInterval(timer);
      timer = null;
    };
    var start = function () {
      if (reduceMotion) return;
      stop();
      timer = setInterval(function () {
        go((current + 1) % slides.length);
      }, 5000);
    };
    dots.forEach(function (d, i) {
      d.addEventListener("click", function () {
        go(i);
        start();
      });
    });
    hero.addEventListener("mouseenter", stop);
    hero.addEventListener("mouseleave", start);
    hero.addEventListener("focusin", stop);
    start();
  }
  /* BURGER */
  var burger = document.getElementById("dkBurger");
  var mnav = document.getElementById("dkMobileNav");
  if (burger && mnav) {
    burger.addEventListener("click", function () {
      burger.classList.toggle("open");
      mnav.classList.toggle("open");
    });
    mnav.querySelectorAll("a").forEach(function (a) {
      a.addEventListener("click", function () {
        burger.classList.remove("open");
        mnav.classList.remove("open");
      });
    });
  }
  /* =====================================================
     PRODUCT PAGE (single-product.php, Day 5). One handler of each kind.
     Ids: dkMainImgEl, dkMainImgContainer, dkZoomHint, dkQtyInput, dkVarMsg,
     dkAtcBtn, dkVariationId, dkPriceNow/From/Save/Was/Off, dkBuy, dkStickyAtc;
     option rows .dk-pp-opt (Day 9).
  ===================================================== */
  /* Photos: thumbnails swap the main photo */
  var mainImg = document.getElementById("dkMainImgEl");
  document.querySelectorAll(".dk-pp-thumb").forEach(function (t) {
    t.addEventListener("click", function () {
      var src = this.getAttribute("data-img");
      if (mainImg && src) {
        mainImg.style.opacity = "0";
        setTimeout(function () {
          mainImg.removeAttribute("srcset");
          mainImg.src = src;
          mainImg.style.opacity = "1";
        }, 200);
      }
      document.querySelectorAll(".dk-pp-thumb").forEach(function (x) {
        x.classList.remove("active");
      });
      this.classList.add("active");
    });
  });
  /* Zoom: inside the photo (2.2x, follows the cursor), desktop only. No side panel. */
  (function initZoom() {
    var box = document.getElementById("dkMainImgContainer");
    var hint = document.getElementById("dkZoomHint");
    if (!box || !mainImg || window.innerWidth <= 900) return;
    box.addEventListener("mouseenter", function () {
      mainImg.style.transform = "scale(2.2)";
      if (hint) hint.style.opacity = "0";
    });
    box.addEventListener("mouseleave", function () {
      mainImg.style.transform = "scale(1)";
      mainImg.style.transformOrigin = "center center";
      if (hint) hint.style.opacity = "1";
    });
    box.addEventListener("mousemove", function (e) {
      var r = box.getBoundingClientRect();
      var x = Math.max(0, Math.min(100, ((e.clientX - r.left) / r.width) * 100));
      var y = Math.max(0, Math.min(100, ((e.clientY - r.top) / r.height) * 100));
      mainImg.style.transformOrigin = x + "% " + y + "%";
    });
  })();
  /* Quantity stepper */
  var qty = document.getElementById("dkQtyInput");
  var minus = document.querySelector(".dk-qty-minus");
  var plus = document.querySelector(".dk-qty-plus");
  if (qty && minus)
    minus.addEventListener("click", function () {
      var v = parseInt(qty.value, 10) || 1;
      if (v > 1) qty.value = v - 1;
    });
  if (qty && plus)
    plus.addEventListener("click", function () {
      var v = parseInt(qty.value, 10) || 1;
      qty.value = v + 1;
    });
  /* Options → variation → price tag, message and button (Day 9).
     Rows (.dk-pp-opt): data-attr = a variation attribute (Set, Length, Sleeve inner, the
     old Size); data-pick = body / pant, saved with the cart item (functions.php).
     The pant row shows only when every variation still possible comes with a pant. */
  var cartForm = document.querySelector("form.dk-cart-form");
  var vmsg = document.getElementById("dkVarMsg");
  var atc = document.getElementById("dkAtcBtn");
  var vid = document.getElementById("dkVariationId");
  var vars = [];
  if (cartForm) {
    try {
      vars = JSON.parse(cartForm.getAttribute("data-product_variations") || "[]");
    } catch (e) {}
  }
  var optRows = cartForm ? [].slice.call(cartForm.querySelectorAll(".dk-pp-opt")) : [];
  var taka = function (n) {
    return "৳" + Math.round(n).toLocaleString("en-US");
  };
  var setMsg = function (text, state) {
    if (!vmsg) return;
    vmsg.className = "dk-pp-msg" + (state ? " " + state : "");
    vmsg.textContent = text;
  };
  var priceStart = null; // the tag as the page drew it, restored when nothing decides the price
  var setPrice = function (v) {
    var now = document.getElementById("dkPriceNow");
    var from = document.getElementById("dkPriceFrom");
    var save = document.getElementById("dkPriceSave");
    if (!now) return;
    if (!priceStart) {
      priceStart = {
        now: now.textContent,
        from: from ? from.hidden : true,
        save: save ? save.hidden : true,
        was: save ? document.getElementById("dkPriceWas").textContent : "",
        off: save ? document.getElementById("dkPriceOff").textContent : "",
      };
    }
    if (!v) {
      now.textContent = priceStart.now;
      if (from) from.hidden = priceStart.from;
      if (save) {
        save.hidden = priceStart.save;
        document.getElementById("dkPriceWas").textContent = priceStart.was;
        document.getElementById("dkPriceOff").textContent = priceStart.off;
      }
      return;
    }
    now.textContent = taka(v.display_price);
    if (from) from.hidden = true;
    var off = v.display_regular_price - v.display_price;
    if (save) {
      save.hidden = !(off > 0);
      if (off > 0) {
        document.getElementById("dkPriceWas").textContent = taka(v.display_regular_price);
        document.getElementById("dkPriceOff").textContent = taka(off);
      }
    }
  };
  var pickedIn = function (row) {
    return row.querySelector("button.selected");
  };
  var fits = function (v, attr, val) {
    var va = (v.attributes && v.attributes[attr]) || "";
    return va === "" || va.toLowerCase() === val.toLowerCase();
  };
  var firstMissing = null;
  var updateOptions = function () {
    var attrRows = optRows.filter(function (r) {
      return r.hasAttribute("data-attr");
    });
    // Variations that still fit what is picked so far
    var cands = vars.filter(function (v) {
      return attrRows.every(function (r) {
        var b = pickedIn(r);
        return !b || fits(v, r.getAttribute("data-attr"), b.getAttribute("data-value"));
      });
    });
    var pantRow = cartForm.querySelector('.dk-pp-opt[data-pick="pant"]');
    if (pantRow && vars.length) {
      pantRow.hidden = !(cands.length && cands.every(function (v) { return v.dk_pant; }));
    }
    var all = attrRows.every(function (r) { return pickedIn(r); });
    var m = vars.length && all ? cands[0] || null : null;
    // The price: the variation, or what every remaining one costs
    var same = cands.length && cands.every(function (v) { return v.display_price === cands[0].display_price; });
    setPrice(m || (attrRows.length && same && cands.length < vars.length ? cands[0] : null));

    var parts = [];
    firstMissing = null;
    optRows.forEach(function (r) {
      var b = pickedIn(r);
      var inp = r.querySelector('input[type="hidden"]');
      if (inp) inp.value = b && !r.hidden ? b.getAttribute("data-value") : "";
      if (r.hidden) return;
      if (b) parts.push(b.getAttribute("data-sum"));
      else if (!firstMissing) firstMissing = r;
    });
    var ok = !firstMissing && (!vars.length || (m && m.is_purchasable && m.is_in_stock));
    if (vid) vid.value = ok && m ? m.variation_id : "";
    if (firstMissing) {
      var label = firstMissing.getAttribute("data-label").toLowerCase();
      setMsg(parts.length ? parts.join(" · ") : "Pick your " + label);
      if (atc) {
        atc.disabled = true;
        atc.textContent = "Select " + label;
      }
    } else if (!ok) {
      setMsg(parts.join(" · ") + " is sold out", "error");
      if (atc) {
        atc.disabled = true;
        atc.textContent = "Sold out";
      }
    } else {
      setMsg(parts.join(" · "), "success");
      if (atc) {
        atc.disabled = false;
        atc.textContent = "Add to cart";
      }
    }
  };
  if (cartForm && optRows.length) {
    optRows.forEach(function (row) {
      row.querySelectorAll("button[data-value]").forEach(function (btn) {
        btn.addEventListener("click", function () {
          if (this.classList.contains("is-out")) {
            setMsg(this.getAttribute("data-sum") + " is sold out", "error");
            return;
          }
          row.querySelectorAll("button[data-value]").forEach(function (b) {
            b.classList.remove("selected");
            b.setAttribute("aria-pressed", "false");
          });
          this.classList.add("selected");
          this.setAttribute("aria-pressed", "true");
          updateOptions();
        });
      });
    });
    updateOptions();
    /* Submit: every row picked */
    cartForm.addEventListener("submit", function (e) {
      updateOptions();
      if (firstMissing || (vid && !vid.value)) {
        e.preventDefault();
        var g = (firstMissing || cartForm).querySelector("[role=group]");
        if (g) {
          g.style.animation = "none";
          g.offsetHeight;
          g.style.animation = "dkShake 0.4s ease";
        }
      }
    });
  }
  /* "Size guide" link opens its section */
  document.querySelectorAll("[data-dk-open]").forEach(function (a) {
    a.addEventListener("click", function (e) {
      var d = document.getElementById(this.getAttribute("data-dk-open"));
      if (!d) return;
      e.preventDefault();
      d.open = true;
      d.scrollIntoView({ behavior: "smooth", block: "start" });
    });
  });
  /* Phones: buy bar once the size buttons and Add to cart have scrolled out of view */
  var sticky = document.getElementById("dkStickyAtc");
  var buyBox = document.getElementById("dkBuy");
  if (sticky && buyBox) {
    var onScroll = function () {
      var show = window.innerWidth <= 900 && buyBox.getBoundingClientRect().bottom < 0;
      sticky.classList.toggle("show", show);
    };
    window.addEventListener("scroll", onScroll, { passive: true });
    window.addEventListener("resize", onScroll);
  }

/* =====================================================
   PAGE LOADER (Day 6): a stitch runs across the top of the screen, pulled by a needle,
   while the next page loads (styles: site.css "LOADERS"). Shown only if the page takes
   longer than 0.25 s; never covers the page or blocks a click; cleared on Back (pageshow).
   Not for: other sites, new tabs, downloads, #links, mailto/tel, clicks a script already
   handled, or WooCommerce's AJAX checkout (it has its own overlay, the machine).
===================================================== */
(function initPageLoader() {
  var bar = document.createElement("div");
  bar.className = "dk-stitchbar";
  bar.setAttribute("aria-hidden", "true");
  document.body.appendChild(bar);
  var timer = null;
  var start = function () {
    clearTimeout(timer);
    timer = setTimeout(function () {
      bar.classList.remove("on");
      void bar.offsetWidth; // restart the run
      bar.classList.add("on");
    }, 250);
  };
  var stop = function () {
    clearTimeout(timer);
    bar.classList.remove("on");
  };
  document.addEventListener("click", function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target && e.target.closest ? e.target.closest("a[href]") : null;
    if (!a || (a.target && a.target !== "_self") || a.hasAttribute("download")) return;
    var href = a.getAttribute("href") || "";
    if (!href || href.charAt(0) === "#" || /^(mailto|tel|javascript|whatsapp):/i.test(href)) return;
    var url;
    try { url = new URL(a.href, location.href); } catch (err) { return; }
    if (url.origin !== location.origin) return;
    if (url.pathname === location.pathname && url.search === location.search) return; // only the #hash changes
    start();
  });
  document.addEventListener("submit", function (e) {
    var f = e.target;
    if (e.defaultPrevented || !f || (f.matches && f.matches("form.checkout"))) return;
    if ((f.getAttribute("target") || "_self") !== "_self") return;
    start();
  });
  window.addEventListener("pageshow", stop);
})();

/* =====================================================
   CART PAGE ([dk_cart], Day 6): live qty / remove, promo toggle.
   Ids: dkCartItems, dkCartSubtotal, dkCartTotal, dkCartCount, dkCouponToggle, dkCouponForm.
   Server: dk_update_cart (functions.php) returns the totals already formatted.
===================================================== */
(function initCartPage() {
  var list = document.getElementById("dkCartItems");
  if (list && typeof dkCart !== "undefined") {
    var update = function (li, qty) {
      var fd = new FormData();
      fd.append("action", "dk_update_cart");
      fd.append("nonce", dkCart.nonce);
      fd.append("key", li.getAttribute("data-key"));
      fd.append("qty", qty);
      li.style.opacity = "0.5";
      fetch(dkCart.ajaxUrl, { method: "POST", body: fd, credentials: "same-origin" })
        .then(function (r) { return r.json(); })
        .then(function (res) {
          if (!res || !res.success) { window.location.reload(); return; }
          var d = res.data;
          document.querySelectorAll(".dk-cart-count").forEach(function (b) {
            b.textContent = d.count;
            b.classList.toggle("has-items", d.count > 0);
          });
          var set = function (id, v) { var el = document.getElementById(id); if (el) el.textContent = v; };
          set("dkCartSubtotal", d.subtotal);
          set("dkCartTotal", d.total);
          set("dkCartCount", d.count_text);
          if (d.cart_empty) { window.location.reload(); return; }
          if (d.removed) {
            li.classList.add("is-removing");
            setTimeout(function () { li.remove(); }, 300);
          } else {
            li.style.opacity = "";
            var line = li.querySelector('[data-role="line"]');
            if (line && d.line) line.textContent = d.line;
          }
        })
        .catch(function () { window.location.reload(); });
    };
    list.querySelectorAll(".dk-ca-item").forEach(function (li) {
      var input = li.querySelector("input");
      var minus = li.querySelector(".dk-ca-minus");
      var plus = li.querySelector(".dk-ca-plus");
      var rm = li.querySelector(".dk-ca-remove");
      if (minus) minus.addEventListener("click", function () {
        var v = parseInt(input.value, 10) || 1;
        if (v > 1) { input.value = v - 1; update(li, v - 1); }
      });
      if (plus) plus.addEventListener("click", function () {
        var v = (parseInt(input.value, 10) || 1) + 1;
        input.value = v;
        update(li, v);
      });
      if (rm) rm.addEventListener("click", function () { update(li, 0); });
    });
  }
  var toggle = document.getElementById("dkCouponToggle");
  var form = document.getElementById("dkCouponForm");
  if (toggle && form) {
    toggle.addEventListener("click", function () {
      var open = form.classList.toggle("open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      if (open) { var i = form.querySelector("input"); if (i) i.focus(); }
    });
  }
})();







});
