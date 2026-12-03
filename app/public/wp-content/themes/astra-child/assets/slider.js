/* Daam Koto - main JS (single clean version) */
function dkSwitchTab(target, scroll) {
  var btns = document.querySelectorAll(".dk-tab-btn");
  var panels = document.querySelectorAll(".dk-tab-panel");
  btns.forEach(function (b) {
    b.classList.remove("active");
  });
  panels.forEach(function (p) {
    p.classList.remove("active");
  });
  var btn = document.querySelector('[data-tab="' + target + '"]');
  if (btn) btn.classList.add("active");
  var panel = document.getElementById("dk-tab-" + target);
  if (panel) panel.classList.add("active");
  if (scroll) {
    var wrap = document.querySelector(".dk-single-tabs-wrap");
    if (wrap) {
      setTimeout(function () {
        wrap.scrollIntoView({ behavior: "smooth", block: "start" });
      }, 50);
    }
  }
}
document.addEventListener("DOMContentLoaded", function () {
  /* HERO SLIDER (homepage): "দাম কতো?" is answered by the price of the piece
     on screen. Each slide carries data-name / data-price / data-link; the
     answer block fades out, takes the new values and fades back in. */
  var hero = document.getElementById("dkHero");
  var slides = hero ? hero.querySelectorAll(".dk-qa-slide") : [];
  var dots = hero ? hero.querySelectorAll(".dk-qa-dot") : [];
  var answer = document.getElementById("dkHeroAnswer");
  var nameEl = document.getElementById("dkHeroName");
  var priceEl = document.getElementById("dkHeroPrice");
  var reduceMotion =
    window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  var current = 0,
    timer = null;
  if (slides.length > 1) {
    var showAnswer = function (s) {
      if (nameEl) {
        nameEl.textContent = s.getAttribute("data-name") || "";
        nameEl.href = s.getAttribute("data-link") || "#";
      }
      if (priceEl) priceEl.textContent = s.getAttribute("data-price") || "";
    };
    var go = function (i) {
      if (i === current) return;
      slides[current].classList.remove("active");
      slides[current].setAttribute("tabindex", "-1");
      slides[current].setAttribute("aria-hidden", "true");
      if (dots[current]) {
        dots[current].classList.remove("active");
        dots[current].removeAttribute("aria-current");
      }
      current = i;
      var s = slides[current];
      s.classList.add("active");
      s.removeAttribute("tabindex");
      s.removeAttribute("aria-hidden");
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
  /* TABS */
  document.querySelectorAll(".dk-tab-btn").forEach(function (btn) {
    btn.addEventListener("click", function () {
      dkSwitchTab(this.getAttribute("data-tab"));
    });
  });
  /* GALLERY */
  var mainImg = document.getElementById("dkMainImgEl");
  document.querySelectorAll(".dk-thumb").forEach(function (t) {
    t.addEventListener("click", function () {
      var src = this.getAttribute("data-img");
      if (mainImg && src) {
        mainImg.style.opacity = "0";
        setTimeout(function () {
          mainImg.src = src;
          mainImg.style.opacity = "1";
          initZoom();
        }, 200);
      }
      document.querySelectorAll(".dk-thumb").forEach(function (x) {
        x.classList.remove("active");
      });
      this.classList.add("active");
    });
  });
  /* ZOOM */
/* ZOOM */
/* ZOOM - inner, no side panel */
  function initZoom(){
    if(window.innerWidth<=1024)return;
    var img=document.getElementById('dkMainImgEl');
    var box=document.getElementById('dkMainImgContainer');
    var hint=document.getElementById('dkZoomHint');
    var res=document.getElementById('dkZoomResult');
    if(res)res.style.display='none'; /* never use side panel */
    if(!img||!box)return;
    box.onmouseenter=function(){
      img.style.transition='none';
      img.style.transformOrigin='center center';
      img.style.transform='scale(2.2)';
      if(hint)hint.style.opacity='0';
    };
    box.onmouseleave=function(){
      img.style.transform='scale(1)';
      img.style.transformOrigin='center center';
      if(hint)hint.style.opacity='1';
    };
    box.onmousemove=function(e){
      var r=box.getBoundingClientRect();
      var x=((e.clientX-r.left)/r.width)*100;
      var y=((e.clientY-r.top)/r.height)*100;
      x=Math.max(0,Math.min(100,x));
      y=Math.max(0,Math.min(100,y));
      img.style.transformOrigin=x+'% '+y+'%';
    };
  }
  initZoom();
  /* QTY - single handler */
  var qty = document.getElementById("dkQtyInput");
  var minus = document.querySelector(".dk-qty-minus");
  var plus = document.querySelector(".dk-qty-plus");
  if (qty && minus)
    minus.addEventListener("click", function () {
      var v = parseInt(qty.value) || 1;
      if (v > 1) qty.value = v - 1;
    });
  if (qty && plus)
    plus.addEventListener("click", function () {
      var v = parseInt(qty.value) || 1;
      qty.value = v + 1;
    });
  /* SIZE SWATCHES + VARIATION - single handler */
  var groups = document.querySelectorAll(".dk-size-swatches");
  var vmsg = document.getElementById("dkVarMsg");
  var atc = document.getElementById("dkAtcBtn");
  var vid = document.getElementById("dkVariationId");
  var wcForm=document.querySelector('form.dk-cart-form');
  var vars = [];
  if (wcForm) {
    try {
      vars = JSON.parse(wcForm.getAttribute("data-product_variations") || "[]");
    } catch (e) {}
  }
  var isVar = vars.length > 0;
  var sel = {};
  groups.forEach(function (g) {
    var attr = g.getAttribute("data-attr") || "size";
    sel[attr] = "";
    g.querySelectorAll(".dk-size-swatch").forEach(function (sw) {
      sw.addEventListener("click", function () {
        var val = this.getAttribute("data-value");
        if (this.classList.contains("selected")) {
          this.classList.remove("selected");
          sel[attr] = "";
        } else {
          g.querySelectorAll(".dk-size-swatch").forEach(function (s) {
            s.classList.remove("selected");
          });
          this.classList.add("selected");
          sel[attr] = val;
          var hs = document.getElementById(attr);
          if (hs) {
            hs.value = val;
            hs.dispatchEvent(new Event("change", { bubbles: true }));
          }
        }
        if (isVar) match();
        else simple();
      });
    });
  });
  function simple() {
    var v = "";
    groups.forEach(function (g) {
      var s = g.querySelector(".dk-size-swatch.selected");
      if (s) v = s.getAttribute("data-value");
    });
    var si = document.getElementById("dkSelectedSize");
    if (si) si.value = v;
    if (vmsg) {
      if (v) {
        vmsg.className = "dk-variation-msg success";
        vmsg.textContent = "\u2713 Size " + v + " selected";
      } else {
        vmsg.className = "dk-variation-msg";
        vmsg.textContent = "Please select a size to continue";
      }
    }
  }
  function match() {
    var all = true;
    for (var k in sel) {
      if (!sel[k]) {
        all = false;
        break;
      }
    }
    if (!all) {
      if (vmsg) {
        vmsg.className = "dk-variation-msg";
        vmsg.textContent = "Please select a size to continue";
      }
      if (atc) {
        atc.disabled = true;
        atc.textContent = "Select a Size";
      }
      return;
    }
    var m = null;
    for (var i = 0; i < vars.length; i++) {
      var v = vars[i],
        ok = true;
      for (var a in sel) {
        var ca = a.replace("attribute_", "");
        var va =
          v.attributes["attribute_" + ca] ||
          v.attributes[ca] ||
          v.attributes[a] ||
          "";
        if (
          va !== "" &&
          sel[a] !== "" &&
          va.toLowerCase() !== sel[a].toLowerCase()
        ) {
          ok = false;
          break;
        }
      }
      if (ok) {
        m = v;
        break;
      }
    }
    if (m) {
      if (vid) vid.value = m.variation_id;
      var ins = m.is_purchasable && m.is_in_stock;
      if (vmsg) {
        vmsg.className = "dk-variation-msg " + (ins ? "success" : "error");
        vmsg.textContent = ins
          ? "\u2713 Size selected \u2014 ready to add to cart"
          : "\u2717 This size is out of stock";
      }
      if (atc) {
        atc.disabled = !ins;
        atc.textContent = ins ? "Add to Cart" : "Out of Stock";
      }
      if (m.price_html) {
        var pe = document.getElementById("dkPriceDisplay");
        if (pe) pe.innerHTML = m.price_html;
      }
    } else {
      if (vmsg) {
        vmsg.className = "dk-variation-msg";
        vmsg.textContent = "Please select all options";
      }
      if (atc) {
        atc.disabled = true;
        atc.textContent = "Select a Size";
      }
    }
  }
  /* SUBMIT VALIDATION - single handler */
  var form = document.querySelector(".dk-cart-form");
  if (form) {
    form.addEventListener("submit", function (e) {
      var picked = false;
      groups.forEach(function (g) {
        if (g.querySelector(".dk-size-swatch.selected")) picked = true;
      });
      if (groups.length && !picked) {
        e.preventDefault();
        if (vmsg) {
          vmsg.className = "dk-variation-msg error";
          vmsg.textContent =
            "\u2717 Please select a size before adding to cart";
        }
        groups.forEach(function (g) {
          g.style.animation = "none";
          g.offsetHeight;
          g.style.animation = "dkShake 0.4s ease";
        });
        return false;
      }
      if (isVar && vid && !vid.value) {
        e.preventDefault();
        if (vmsg) {
          vmsg.className = "dk-variation-msg error";
          vmsg.textContent = "\u2717 Please select a valid size";
        }
        return false;
      }
    });
  }
  /* STICKY */
  var sticky = document.getElementById("dkStickyAtc");
  var gal = document.querySelector(".dk-single-gallery");
  if (sticky && gal && window.innerWidth <= 768) {
    window.addEventListener("scroll", function () {
      sticky.style.display =
        gal.getBoundingClientRect().bottom < 0 ? "flex" : "none";
    });
  }



/* ===================================================== 
   CART PAGE — live qty / remove / coupon toggle
   (append inside DOMContentLoaded in slider.js)
===================================================== */
(function initCartPage(){
  var cartItems = document.getElementById('dkCartItems');
  if (!cartItems || typeof dkCart === 'undefined') return;

  function updateItem(key, qty, card){
    var fd = new FormData();
    fd.append('action', 'dk_update_cart');
    fd.append('nonce', dkCart.nonce);
    fd.append('key', key);
    fd.append('qty', qty);

    fetch(dkCart.ajaxUrl, { method:'POST', body:fd, credentials:'same-origin' })
      .then(function(r){ return r.json(); })
      .then(function(res){
        if (!res.success) return;
        var d = res.data;

        // update nav cart count badges
        document.querySelectorAll('.dk-cart-count').forEach(function(b){
          b.textContent = d.count;
          if (d.count > 0) b.classList.add('has-items'); else b.classList.remove('has-items');
        });

        // update totals
        var sub = document.getElementById('dkCartSubtotal');
        var tot = document.getElementById('dkCartTotal');
        if (sub) sub.innerHTML = d.subtotal;
        if (tot) tot.innerHTML = d.total;

        if (d.removed) {
          card.classList.add('dk-removing');
          setTimeout(function(){
            card.remove();
            if (d.cart_empty) window.location.reload();
          }, 300);
        } else {
          var priceEl = card.querySelector('.dk-cart-card-price');
          if (priceEl && d.item_sub) priceEl.innerHTML = d.item_sub;
        }
      })
      .catch(function(){ window.location.reload(); });
  }

  cartItems.querySelectorAll('.dk-cart-card').forEach(function(card){
    var key   = card.getAttribute('data-key');
    var input = card.querySelector('.dk-cart-qty-input');
    var minus = card.querySelector('.dk-cart-minus');
    var plus  = card.querySelector('.dk-cart-plus');
    var rm    = card.querySelector('.dk-cart-remove');

    if (minus) minus.addEventListener('click', function(){
      var v = parseInt(input.value) || 1;
      if (v > 1){ v--; input.value = v; updateItem(key, v, card); }
    });
    if (plus) plus.addEventListener('click', function(){
      var v = parseInt(input.value) || 1;
      v++; input.value = v; updateItem(key, v, card);
    });
    if (rm) rm.addEventListener('click', function(){
      updateItem(key, 0, card);
    });
  });

  // Coupon toggle
  var ctoggle = document.getElementById('dkCouponToggle');
  var cbody   = document.getElementById('dkCouponBody');
  if (ctoggle && cbody){
    ctoggle.addEventListener('click', function(){
      ctoggle.classList.toggle('open');
      cbody.classList.toggle('open');
    });
  }
})();







});
