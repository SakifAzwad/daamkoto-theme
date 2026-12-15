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
  // Stock per size (Day 12): {top: {kind: {size: n}}, pant: {size: n}}, null when not counted.
  var stock = null;
  if (cartForm) {
    try {
      stock = JSON.parse(cartForm.getAttribute("data-dk-stock") || "null");
    } catch (e) {}
  }
  var markOut = function (b, out, left) {
    b.classList.toggle("is-out", out);
    b.setAttribute("data-left", out ? 0 : left);
    if (out) {
      b.setAttribute("aria-disabled", "true");
      b.title = "Sold out";
      if (b.classList.contains("selected")) {
        b.classList.remove("selected");
        b.setAttribute("aria-pressed", "false");
      }
    } else {
      b.removeAttribute("aria-disabled");
      b.removeAttribute("title");
    }
  };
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
    // Sizes she has none of: the kinds of top still possible, any of them in that size
    var lowNote = "";
    if (stock) {
      var kinds = {};
      (m ? [m] : cands.length ? cands : vars).forEach(function (v) { kinds[v.dk_top || "top"] = 1; });
      var ks = Object.keys(kinds);
      var tops = stock.top || {};
      cartForm.querySelectorAll('.dk-pp-opt[data-pick="body"] button[data-value]').forEach(function (b) {
        var size = b.getAttribute("data-value");
        var left = ks.reduce(function (n, k) { return Math.max(n, parseInt((tops[k] || {})[size], 10) || 0); }, 0);
        markOut(b, left <= 0, left);
      });
      cartForm.querySelectorAll('.dk-pp-opt[data-pick="pant"] button[data-value]').forEach(function (b) {
        var left = parseInt((stock.pant || {})[b.getAttribute("data-value")], 10) || 0;
        markOut(b, left <= 0, left);
      });
      cartForm.querySelectorAll(".dk-pp-opt[data-pick] button.selected").forEach(function (b) {
        if (b.getAttribute("data-left") === "1" && !b.closest(".dk-pp-opt").hidden) lowNote = " · Only 1 left";
      });
    }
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
      // A One price product's hidden row is picked but has nothing to say (empty data-sum)
      if (b) {
        if (b.getAttribute("data-sum")) parts.push(b.getAttribute("data-sum"));
      } else if (!firstMissing) firstMissing = r;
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
      setMsg(parts.join(" · ") + lowNote, "success");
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
   WISHLIST (Day 11): hearts (.dk-wl-btn[data-wl]) on the cards, the home page's New
   arrivals and the product page; ✕ (.is-remove) on the wishlist page. The list is the
   cookie dk_wl ("12.34.56", newest first), so it works without an account. Logged in,
   each change is also saved to the account (admin-ajax dk_wl_save; functions.php keeps
   the cookie in step). Header count: .dk-wl-count. Pages may be cached, so the hearts
   and the count are painted here, from the cookie.
===================================================== */
(function initWishlist() {
  var cfg = window.dkSite || {};
  var read = function () {
    var m = document.cookie.match(/(?:^|;\s*)dk_wl=([^;]*)/);
    if (!m) return [];
    return decodeURIComponent(m[1]).split(".").map(function (x) {
      return parseInt(x, 10);
    }).filter(function (x, i, a) {
      return x > 0 && a.indexOf(x) === i;
    });
  };
  var write = function (ids) {
    var v = ids.slice(0, 60).join(".");
    document.cookie = "dk_wl=" + v + "; path=/; max-age=" + (v ? 31536000 : 0) + "; SameSite=Lax" +
      (location.protocol === "https:" ? "; Secure" : "");
  };
  var save = function (ids) {
    if (!cfg.loggedIn || !cfg.wlNonce || !window.fetch) return;
    var body = new URLSearchParams();
    body.append("action", "dk_wl_save");
    body.append("nonce", cfg.wlNonce);
    body.append("ids", ids.join("."));
    fetch(cfg.ajaxUrl, { method: "POST", body: body, credentials: "same-origin", keepalive: true }).catch(function () {});
  };
  var paint = function () {
    var ids = read();
    document.querySelectorAll(".dk-wl-btn[data-wl]:not(.is-remove)").forEach(function (b) {
      var on = ids.indexOf(parseInt(b.getAttribute("data-wl"), 10)) > -1;
      b.classList.toggle("is-on", on);
      b.setAttribute("aria-pressed", on ? "true" : "false");
      var label = b.querySelector("span");
      if (label) label.textContent = on ? "Saved" : "Save for later";
    });
    document.querySelectorAll(".dk-wl-count").forEach(function (c) {
      c.textContent = ids.length;
      c.hidden = !ids.length;
    });
  };
  document.addEventListener("click", function (e) {
    var b = e.target.closest ? e.target.closest(".dk-wl-btn[data-wl]") : null;
    if (!b) return;
    e.preventDefault();
    var id = parseInt(b.getAttribute("data-wl"), 10);
    var ids = read();
    var at = ids.indexOf(id);
    var removing = b.classList.contains("is-remove");
    if (at > -1) ids.splice(at, 1);
    else if (!removing) ids.unshift(id);
    write(ids);
    save(ids);
    paint();
    if (removing) {
      // Wishlist page: the card goes, the count follows; empty → the empty note.
      var li = b.closest("li");
      if (li) li.parentNode.removeChild(li);
      var grid = document.getElementById("dkWlGrid");
      var left = grid ? grid.children.length : 0;
      var count = document.getElementById("dkWlCount");
      if (count) count.textContent = left === 1 ? "1 piece" : left + " pieces";
      if (!left) {
        var empty = document.getElementById("dkWlEmpty");
        if (empty) empty.hidden = false;
        document.querySelectorAll(".dk-wl-note").forEach(function (n) { n.hidden = true; });
      }
    } else if (at < 0) {
      b.classList.remove("is-pop");
      b.offsetWidth;
      b.classList.add("is-pop");
    }
  });
  paint();
  window.addEventListener("pageshow", paint); // Back: another page may have changed it
})();

/* =====================================================
   SEARCH (Day 11): the header's box / icon ([data-dk-search-open]) opens #dkSearch
   (functions.php prints it in the footer). From the 2nd letter, results come from
   dkSite.searchUrl (?q=), 180 ms after the last key, the last 30 kept. ↑ ↓ move,
   Enter opens the marked one (else the full results page), Esc / ✕ / outside closes.
===================================================== */
(function initSearch() {
  var box = document.getElementById("dkSearch");
  var cfg = window.dkSite || {};
  if (!box || !cfg.searchUrl) return;
  var form = box.querySelector("form");
  var input = document.getElementById("dkSearchInput");
  var list = document.getElementById("dkSearchList");
  var count = document.getElementById("dkSearchCount");
  var cats = document.getElementById("dkSearchCats");
  var all = document.getElementById("dkSearchAll");
  var start = { list: list.innerHTML, count: count.textContent, cats: cats.innerHTML, all: all.textContent, allHref: all.getAttribute("href") };
  var cache = {};
  var keys = [];
  var timer = null;
  var ctrl = null;
  var active = -1;
  var back = null;

  var esc = function (s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c];
    });
  };
  // The typed words in amber: split the plain text, escape every piece.
  var mark = function (text, q) {
    var words = q.split(/\s+/).filter(function (w) { return w.length > 1; }).map(function (w) {
      return w.replace(/[.*+?^${}()|[\]\\]/g, "\\$&");
    });
    if (!words.length) return esc(text);
    return String(text).split(new RegExp("(" + words.join("|") + ")", "gi")).map(function (part, i) {
      return i % 2 ? "<mark>" + esc(part) + "</mark>" : esc(part);
    }).join("");
  };
  var items = function () { return list.querySelectorAll(".dk-so-item"); };
  var setActive = function (i) {
    var els = items();
    els.forEach(function (el) { el.classList.remove("is-active"); el.setAttribute("aria-selected", "false"); });
    active = els.length ? (i + els.length) % els.length : -1;
    if (active > -1) {
      els[active].classList.add("is-active");
      els[active].setAttribute("aria-selected", "true");
      els[active].scrollIntoView({ block: "nearest" });
    }
  };
  var reset = function () {
    list.innerHTML = start.list;
    count.textContent = start.count;
    cats.innerHTML = start.cats;
    all.textContent = start.all;
    all.setAttribute("href", start.allHref);
    all.hidden = false;
    active = -1;
  };
  var render = function (d) {
    var q = d.q || "";
    list.innerHTML = d.products.length
      ? d.products.map(function (p) {
          return '<a class="dk-so-item' + (p.out ? " is-out" : "") + '" role="option" aria-selected="false" href="' + esc(p.url) + '">' +
            '<img src="' + esc(p.img) + '" alt="" loading="lazy" width="48" height="62" />' +
            '<span class="dk-so-name">' + mark(p.name, q) + "<small>" + esc(p.cat) + (p.out ? " · Sold out" : "") + "</small></span>" +
            '<span class="dk-so-price">' + esc(p.price) + "</span></a>";
        }).join("")
      : '<p class="dk-so-none">Nothing for “' + esc(q) + '”. Try another word, or pick a category.</p>';
    count.textContent = d.total ? (d.total === 1 ? "1 piece" : d.total + " pieces") : "No pieces";
    cats.innerHTML = d.cats.length
      ? d.cats.map(function (c) {
          return '<a href="' + esc(c.url) + '"><b>' + mark(c.name, q) + "</b> · " + c.count + "</a>";
        }).join("")
      : start.cats;
    all.hidden = !d.total;
    all.textContent = d.total > d.products.length ? "See all " + d.total + " results" : "See them on one page";
    all.setAttribute("href", d.all);
    active = -1;
  };
  var run = function (q) {
    if (cache[q]) { render(cache[q]); return; }
    if (ctrl && ctrl.abort) ctrl.abort();
    ctrl = window.AbortController ? new AbortController() : null;
    box.classList.add("is-busy");
    fetch(cfg.searchUrl + (cfg.searchUrl.indexOf("?") > -1 ? "&" : "?") + "q=" + encodeURIComponent(q), ctrl ? { signal: ctrl.signal } : {})
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d || !d.products) return;
        cache[q] = d;
        keys.push(q);
        if (keys.length > 30) delete cache[keys.shift()];
        if (input.value.trim() === q) render(d);
      })
      .catch(function () {})
      .then(function () { box.classList.remove("is-busy"); });
  };
  var open = function () {
    back = document.activeElement;
    box.hidden = false;
    document.documentElement.classList.add("dk-so-open");
    setTimeout(function () { input.focus(); input.select(); }, 30);
  };
  var close = function () {
    box.hidden = true;
    document.documentElement.classList.remove("dk-so-open");
    if (back && back.focus) back.focus();
  };

  document.querySelectorAll("[data-dk-search-open]").forEach(function (b) {
    b.addEventListener("click", function (e) { e.preventDefault(); open(); });
  });
  box.querySelectorAll("[data-dk-search-close]").forEach(function (b) { b.addEventListener("click", close); });
  box.addEventListener("click", function (e) { if (e.target === box) close(); });
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape" && !box.hidden) close();
  });
  input.addEventListener("input", function () {
    clearTimeout(timer);
    var q = input.value.trim();
    if (q.length < 2) { reset(); return; }
    timer = setTimeout(function () { run(q); }, 180);
  });
  input.addEventListener("keydown", function (e) {
    if (e.key === "ArrowDown") { e.preventDefault(); setActive(active + 1); }
    else if (e.key === "ArrowUp") { e.preventDefault(); setActive(active - 1); }
    else if (e.key === "Enter" && active > -1) {
      e.preventDefault();
      window.location.href = items()[active].getAttribute("href");
    }
  });
  form.addEventListener("submit", function (e) {
    if (!input.value.trim()) e.preventDefault();
  });
})();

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
