/* =====================================================
   DAAM KOTO — HER ADMIN (assets/admin.js). One handler of each kind; edit in place.
   1. PRODUCT FORM (Day 12): Add a product / Edit, inc/shop-admin.php (dk_admin_product).
      Photos (WordPress media window, drag to reorder) · option presets and rows · kinds
      of top (rows of the stock table; "Which top" on each option) · the pant row ·
      stock totals · the preview card · checks before saving.
   2. ORDERS + CUSTOMERS + PROMO LIST (Day 13): inc/shop-orders.php, inc/shop-customers.php,
      inc/shop-promos.php. Ticking orders for the bulk bar · "are you sure?" links · copy buttons
      (data-dk-copy) · the Customers sort menu applies at once.
   3. PROMO CODE FORM (Day 13): inc/shop-promos.php (dk_promo_form). Make one up · show the
      fields for % / ৳ / Free delivery and whole order / category / pieces · live tag, sample bag,
      the line to post.
   4. SHOP SETTINGS (Day 13): inc/shop-settings.php. Fields that follow a switch (closed message,
      announcement text, WhatsApp = phone) · the live "Where it shows" column.
   5. CATEGORIES (Day 13): inc/shop-cats.php. The picture (WordPress media window) · the tile's name
      as she types · Picture only for main categories. "Are you sure?" on Delete is section 2's.
===================================================== */
jQuery(function ($) {
  var form = document.getElementById("dkProductForm");
  if (!form) return;
  var wrap = form.closest(".dk-adm-product");
  var opts = document.getElementById("dkOptions");
  var optTpl = document.getElementById("dkOptionTpl");
  var topBody = document.querySelector("#dkStockTop tbody");
  var topTable = document.getElementById("dkStockTop");
  var topTpl = document.getElementById("dkTopTpl");
  var presetInput = document.getElementById("dkPreset");
  var counter = 1000;

  var taka = function (n) {
    return "৳" + Math.round(n).toLocaleString("en-US");
  };

  /* ── Photos ── */
  var list = document.getElementById("dkPhotoList");
  var idsInput = document.getElementById("dkPhotos");
  var syncPhotos = function () {
    var ids = [].map.call(list.querySelectorAll("li"), function (li) { return li.getAttribute("data-id"); });
    idsInput.value = ids.join(",");
    var first = list.querySelector("li");
    var prev = document.getElementById("dkPrevPhoto");
    prev.style.backgroundImage = first ? first.style.backgroundImage : "";
    prev.classList.toggle("has-photo", !!first);
    document.getElementById("dkPrevPhotos").textContent = ids.length;
  };
  var frame = null;
  document.getElementById("dkAddPhotos").addEventListener("click", function () {
    if (!window.wp || !wp.media) return;
    if (!frame) {
      frame = wp.media({ title: "Add photos", button: { text: "Add to this product" }, library: { type: "image" }, multiple: "add" });
      frame.on("select", function () {
        frame.state().get("selection").each(function (a) {
          var att = a.toJSON();
          if (list.querySelector('li[data-id="' + att.id + '"]')) return;
          var size = (att.sizes && (att.sizes.woocommerce_thumbnail || att.sizes.medium || att.sizes.thumbnail)) || att;
          var li = document.createElement("li");
          li.setAttribute("data-id", att.id);
          li.style.backgroundImage = "url('" + size.url + "')";
          li.innerHTML = '<button type="button" class="dk-adm-x" aria-label="Remove this photo">×</button>';
          list.appendChild(li);
        });
        syncPhotos();
      });
    }
    frame.open();
  });
  list.addEventListener("click", function (e) {
    if (e.target.classList.contains("dk-adm-x")) {
      e.target.closest("li").remove();
      syncPhotos();
    }
  });
  $(list).sortable({ items: "li", tolerance: "pointer", update: syncPhotos });

  /* ── Category: its kinds (subcategories) ── */
  form.querySelectorAll('input[name="dk[cat]"]').forEach(function (r) {
    r.addEventListener("change", function () {
      form.querySelectorAll(".dk-adm-sub").forEach(function (s) {
        var on = s.getAttribute("data-parent") === r.value;
        s.hidden = !on;
        if (!on) {
          var none = s.querySelector('input[value="0"]');
          if (none) none.checked = true;
        }
      });
      preview();
    });
  });

  /* ── Kinds of top ── */
  var tops = function () {
    return [].map.call(topBody.querySelectorAll("tr"), function (tr) {
      return { key: tr.getAttribute("data-key"), name: tr.querySelector(".dk-adm-topname").value.trim() || "Top" };
    });
  };
  var syncTops = function () {
    var t = tops();
    var multi = t.length > 1;
    [opts, wrap, topTable].forEach(function (el) { el.classList.toggle("is-multi", multi); });
    topBody.querySelectorAll(".dk-adm-topname").forEach(function (inp) {
      inp.readOnly = !multi;
      inp.tabIndex = multi ? 0 : -1;
    });
    opts.querySelectorAll(".dk-adm-topsel").forEach(function (sel) {
      var was = sel.value;
      sel.innerHTML = t.map(function (k) {
        return '<option value="' + k.key + '">' + k.name.replace(/[<>&"]/g, "") + "</option>";
      }).join("");
      sel.value = t.some(function (k) { return k.key === was; }) ? was : t[0].key;
    });
  };
  var addTop = function (name) {
    var key = "new" + counter++;
    var html = topTpl.innerHTML.split("__k__").join(key);
    topBody.insertAdjacentHTML("beforeend", html);
    var tr = topBody.lastElementChild;
    tr.querySelector(".dk-adm-topname").value = name || "";
    return tr;
  };
  var setTops = function (names) {
    // Keep a row whose name matches (its counts stay), add the rest, drop the others.
    var keep = [];
    names.forEach(function (n) {
      var found = [].filter.call(topBody.querySelectorAll("tr"), function (tr) {
        return tr.querySelector(".dk-adm-topname").value.trim().toLowerCase() === n.toLowerCase() && keep.indexOf(tr) === -1;
      })[0];
      keep.push(found || addTop(n));
    });
    [].forEach.call(topBody.querySelectorAll("tr"), function (tr) {
      if (keep.indexOf(tr) === -1) tr.remove();
    });
    keep.forEach(function (tr) { topBody.appendChild(tr); });
    syncTops();
  };
  document.getElementById("dkAddTop").addEventListener("click", function () {
    var tr = addTop("");
    if (tops().length === 2) {
      var firstName = topBody.querySelector("tr .dk-adm-topname");
      if (firstName.value.trim() === "Top") firstName.value = "";
    }
    syncTops();
    (topBody.querySelector("tr .dk-adm-topname[value='']") || tr.querySelector(".dk-adm-topname")).focus();
  });
  topBody.addEventListener("click", function (e) {
    if (!e.target.classList.contains("dk-adm-rmtop") || tops().length < 2) return;
    e.target.closest("tr").remove();
    if (tops().length === 1) topBody.querySelector(".dk-adm-topname").value = "Top";
    syncTops();
    totals();
  });
  topBody.addEventListener("input", function (e) {
    if (e.target.classList.contains("dk-adm-topname")) syncTops();
  });

  /* ── Options ── */
  var addOption = function (o) {
    var html = optTpl.innerHTML.split("__i__").join(String(counter++));
    opts.insertAdjacentHTML("beforeend", html);
    var row = opts.lastElementChild;
    row.querySelector(".dk-adm-optname").value = o.name || "";
    row.querySelector(".dk-adm-price").value = o.price || "";
    row.querySelector(".dk-adm-pant").checked = !!o.pant;
    return row;
  };
  var rows = function () { return [].slice.call(opts.querySelectorAll(".dk-adm-opt")); };
  var priceOf = function (name) {
    var r = rows().filter(function (row) { return row.querySelector(".dk-adm-optname").value.trim().toLowerCase() === name.toLowerCase(); })[0];
    return r ? r.querySelector(".dk-adm-price").value : "";
  };
  var setPreset = function (p, fresh) {
    presetInput.value = p;
    document.querySelectorAll("#dkPresets button").forEach(function (b) {
      b.setAttribute("aria-pressed", b.getAttribute("data-preset") === p ? "true" : "false");
    });
    opts.classList.remove("is-set", "is-length", "is-one", "is-own");
    opts.classList.add("is-" + p);
    if (!fresh) return;
    var keep = {};
    rows().forEach(function (r) { keep[r.querySelector(".dk-adm-optname").value.trim().toLowerCase()] = r.querySelector(".dk-adm-price").value; });
    var list = [];
    if (p === "set") {
      setTops(["Top"]);
      list = [{ name: "Full set", pant: true }, { name: "Single top" }];
    } else if (p === "length") {
      setTops(["Short", "Long"]);
      list = [{ name: "Short", top: "Short" }, { name: "Long", top: "Long" }];
    } else if (p === "one") {
      setTops(["Top"]);
      var any = rows()[0];
      list = [{ name: "Standard", price: any ? any.querySelector(".dk-adm-price").value : "", pant: any ? any.querySelector(".dk-adm-pant").checked : false }];
    } else {
      return; // My own: the rows stay, names become hers to change
    }
    opts.innerHTML = "";
    list.forEach(function (o) {
      o.price = o.price || keep[o.name.toLowerCase()] || "";
      var row = addOption(o);
      if (o.top) {
        var match = tops().filter(function (t) { return t.name === o.top; })[0];
        if (match) row.querySelector(".dk-adm-topsel").value = match.key;
      }
    });
    syncTops();
    pantRow();
    preview();
  };
  document.getElementById("dkPresets").addEventListener("click", function (e) {
    var b = e.target.closest("button[data-preset]");
    if (!b || b.getAttribute("aria-pressed") === "true") return;
    setPreset(b.getAttribute("data-preset"), true);
  });
  document.getElementById("dkAddOption").addEventListener("click", function () {
    if (presetInput.value !== "own") setPreset("own", false);
    var row = addOption({});
    syncTops();
    row.querySelector(".dk-adm-optname").focus();
  });
  opts.addEventListener("click", function (e) {
    if (!e.target.classList.contains("dk-adm-rmopt") || rows().length < 2) return;
    e.target.closest(".dk-adm-opt").remove();
    if (presetInput.value !== "own" && presetInput.value !== "one") setPreset("own", false);
    pantRow();
    preview();
  });
  opts.addEventListener("input", function (e) {
    if (e.target.classList.contains("dk-adm-optname") && presetInput.value !== "own" && presetInput.value !== "one") setPreset("own", false);
    preview();
  });
  opts.addEventListener("change", function (e) {
    if (e.target.classList.contains("dk-adm-pant")) pantRow();
  });

  /* ── Pant row: only when an option comes with a pant ── */
  var pantRow = function () {
    var any = rows().some(function (r) { return r.querySelector(".dk-adm-pant").checked; });
    document.getElementById("dkStockPant").hidden = !any;
    totals();
  };

  /* ── Stock ── */
  var stockOn = document.getElementById("dkStockOn");
  stockOn.addEventListener("change", function () {
    document.getElementById("dkStockWrap").classList.toggle("is-off", !stockOn.checked);
    document.getElementById("dkStockHint").textContent = stockOn.checked
      ? "How many you have of each. 0 = sold out on the shop. Orders take them off; cancelled orders put them back."
      : "Not counting: every size can always be ordered (for made-to-order pieces).";
  });
  var totals = function () {
    var sum = function (sel) {
      return [].reduce.call(document.querySelectorAll(sel), function (n, i) { return n + (parseInt(i.value, 10) || 0); }, 0);
    };
    var t = sum("#dkStockTop .dk-adm-num");
    var p = document.getElementById("dkStockPant").hidden ? null : sum("#dkStockPant .dk-adm-num");
    document.getElementById("dkStockTotals").textContent = t + (t === 1 ? " top" : " tops") + (p === null ? "" : " · " + p + (p === 1 ? " pant" : " pants")) + " in stock";
  };
  form.addEventListener("input", function (e) {
    if (e.target.classList.contains("dk-adm-num")) {
      e.target.classList.toggle("is-zero", !(parseInt(e.target.value, 10) > 0));
      totals();
    }
  });
  form.addEventListener("focusin", function (e) {
    if (e.target.classList.contains("dk-adm-num")) e.target.select();
  });

  /* ── Preview ── */
  var preview = function () {
    var name = document.getElementById("dkName").value.trim();
    document.getElementById("dkPrevName").textContent = name || "New product";
    var prices = rows().map(function (r) {
      var p = parseFloat(r.querySelector(".dk-adm-price").value) || 0;
      var s = parseFloat(r.querySelector(".dk-adm-sale").value) || 0;
      return s > 0 && s < p ? s : p;
    }).filter(function (n) { return n > 0; });
    var cat = form.querySelector('input[name="dk[cat]"]:checked');
    var bits = [];
    if (prices.length) {
      var lo = Math.min.apply(null, prices);
      bits.push((Math.max.apply(null, prices) > lo ? "From " : "") + taka(lo));
    }
    if (cat) bits.push(cat.nextElementSibling.textContent);
    document.getElementById("dkPrevMeta").textContent = bits.join(" · ") || "Price and category show here";
    document.getElementById("dkPrevOptions").textContent = rows().length;
  };
  document.getElementById("dkName").addEventListener("input", preview);

  /* ── Before saving ── */
  form.addEventListener("submit", function (e) {
    var btn = e.submitter;
    if (btn && btn.getAttribute("data-confirm") && !window.confirm(btn.getAttribute("data-confirm"))) {
      e.preventDefault();
      return;
    }
    if (btn && btn.value === "trash") return;
    var problem = "";
    if (!document.getElementById("dkName").value.trim()) problem = "Give the product a name.";
    else if (!form.querySelector('input[name="dk[cat]"]:checked')) problem = "Pick a category.";
    else if (!rows().some(function (r) { return parseFloat(r.querySelector(".dk-adm-price").value) > 0; })) problem = "Give at least one option a price.";
    else if (btn && btn.value === "publish" && !list.querySelector("li")) problem = "Add at least one photo before publishing (or save as a draft).";
    if (problem) {
      e.preventDefault();
      var msg = document.querySelector(".dk-adm-msg.is-error");
      if (!msg) {
        msg = document.createElement("p");
        msg.className = "dk-adm-msg is-error";
        msg.setAttribute("role", "alert");
        form.parentNode.insertBefore(msg, form);
      }
      msg.textContent = problem;
      msg.scrollIntoView({ behavior: "smooth", block: "center" });
    }
  });
  // Leaving with changes not saved
  var dirty = false;
  form.addEventListener("input", function () { dirty = true; });
  form.addEventListener("submit", function () { dirty = false; });
  window.addEventListener("beforeunload", function (e) {
    if (dirty) { e.preventDefault(); e.returnValue = ""; }
  });

  setPreset(presetInput.value, false);
  syncTops();
  syncPhotos();
  pantRow();
  preview();
});

/* ── 2. ORDERS + CUSTOMERS ── */
(function () {
  var page = document.querySelector(".dk-adm-orderspage, .dk-adm-orderpage, .dk-adm-custpage, .dk-adm-promopage, .dk-adm-catspage");
  if (!page) return;

  // Bulk bar: count, enable the buttons, tick all.
  var bulk = document.getElementById("dkOrdBulk");
  var bar = document.getElementById("dkBulkBar");
  if (bulk && bar) {
    var boxes = [].slice.call(bulk.querySelectorAll('.dk-adm-orow > input[type="checkbox"]'));
    var all = document.getElementById("dkBulkAll");
    var count = document.getElementById("dkBulkCount");
    var sync = function () {
      var n = 0;
      boxes.forEach(function (b) {
        if (b.checked) n++;
        b.closest(".dk-adm-orow").classList.toggle("is-sel", b.checked);
      });
      count.textContent = n ? n + " selected" : "Tick orders";
      all.checked = n > 0 && n === boxes.length;
      all.indeterminate = n > 0 && n < boxes.length;
      [].forEach.call(bar.querySelectorAll("button"), function (btn) { btn.disabled = !n; });
    };
    bulk.addEventListener("change", function (e) {
      if (e.target === all) boxes.forEach(function (b) { b.checked = all.checked; });
      sync();
    });
    sync();
  }

  // Sort menu: apply at once.
  page.addEventListener("change", function (e) {
    if (e.target.matches("[data-dk-autosubmit]")) e.target.form.submit();
  });

  // Are you sure?
  page.addEventListener("click", function (e) {
    var a = e.target.closest("[data-dk-confirm]");
    if (a && !window.confirm(a.getAttribute("data-dk-confirm"))) e.preventDefault();
  });

  // Copy buttons: Copy for courier, Copy code, Copy (http on LocalWP has no navigator.clipboard: fall back
  // to a hidden box).
  page.addEventListener("click", function (e) {
    var btn = e.target.closest("[data-dk-copy]");
    if (!btn) return;
    var text = btn.getAttribute("data-dk-copy");
    var label = btn.querySelector("span");
    var was = label ? (label.getAttribute("data-was") || label.textContent) : "";
    if (label) label.setAttribute("data-was", was);
    var done = function () {
      btn.classList.add("is-copied");
      if (label) label.textContent = btn.getAttribute("data-dk-copied") || "Copied";
      setTimeout(function () { btn.classList.remove("is-copied"); if (label) label.textContent = was; }, 2000);
    };
    var fallback = function () {
      var box = document.createElement("textarea");
      box.value = text;
      box.setAttribute("readonly", "");
      box.style.position = "fixed";
      box.style.opacity = "0";
      document.body.appendChild(box);
      box.select();
      try { document.execCommand("copy"); done(); } catch (err) { window.prompt("Copy this:", text); }
      document.body.removeChild(box);
    };
    if (navigator.clipboard && window.isSecureContext) navigator.clipboard.writeText(text).then(done, fallback);
    else fallback();
  });
})();

/* ── 3. PROMO CODE FORM ── */
(function () {
  var form = document.getElementById("dkPromoForm");
  if (!form) return;
  var $ = function (sel) { return form.querySelector(sel); };
  var code = $("#dkPcCode"), amt = $("#dkPcAmt"), on = $("#dkPcOn"), min = $("#dkPcMin"), ends = $("#dkPcEnds");
  var tk = function (n) { return "৳" + Math.round(n).toLocaleString("en-US"); };
  var num = function (el) { return parseFloat(String(el.value).replace(/[^\d.]/g, "")) || 0; };
  var kind = function () { var r = form.querySelector('input[name="dk_promo[kind]"]:checked'); return r ? r.value : "percent"; };
  var months = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

  var paint = function () {
    var k = kind(), a = num(amt), m = num(min), c = (code.value || "CODE").toUpperCase();
    // Which fields show.
    [].forEach.call(form.querySelectorAll("[data-dk-show]"), function (el) {
      el.hidden = el.getAttribute("data-dk-show").split(" ").indexOf(k) < 0;
    });
    [].forEach.call(form.querySelectorAll("[data-dk-on]"), function (el) {
      el.hidden = el.getAttribute("data-dk-on") !== on.value;
    });
    [].forEach.call(form.querySelectorAll(".dk-pc-kinds label"), function (l) {
      l.classList.toggle("is-on", l.querySelector("input").checked);
    });
    // The tag.
    var big = k === "delivery" ? "Free delivery" : k === "percent" ? (a ? a + "% off" : "…% off") : (a ? tk(a) + " off" : "৳… off");
    var small = "the whole order";
    if (k === "delivery") small = "anywhere in Bangladesh";
    else if (on.value === "cat") {
      var o = form.querySelector('select[name="dk_promo[cat]"]');
      small = o && o.selectedIndex > -1 ? o.options[o.selectedIndex].text.replace(/^— /, "") + " only" : "one category";
    } else if (on.value === "products") {
      var ticked = form.querySelectorAll('.dk-pc-pieces input:checked');
      small = ticked.length === 1 ? ticked[0].parentNode.textContent.trim() + " only" : ticked.length + " pieces only";
    }
    form.querySelector(".dk-pc-tcode").textContent = c;
    form.querySelector(".dk-pc-tbig").textContent = big;
    form.querySelector(".dk-pc-tsmall").textContent = small;
    // A sample bag.
    var pieces = m ? Math.ceil(m / 100) * 100 + 400 : 2400, del = 70, off = 0;
    if (k === "percent") off = Math.round(pieces * Math.min(a, 100) / 100);
    if (k === "fixed") off = Math.min(a, pieces);
    $("#dkPcPieces").textContent = tk(pieces);
    $("#dkPcPromoName").textContent = "Promo " + c;
    $("#dkPcOff").textContent = k === "delivery" ? "Free delivery" : "−" + tk(off);
    $("#dkPcDel").textContent = k === "delivery" ? "৳0" : tk(del);
    $("#dkPcTotal").textContent = tk(pieces - off + (k === "delivery" ? 0 : del));
    // The line to post.
    var say = "Use " + c + " for " + big.charAt(0).toLowerCase() + big.slice(1);
    if (small !== "the whole order" && small !== "anywhere in Bangladesh") say += " (" + small + ")";
    if (m) say += (k !== "delivery" && small === "the whole order" ? " orders of " : " on orders of ") + tk(m) + " or more";
    if (ends.value) { var p = ends.value.split("-"); say += ", till " + parseInt(p[2], 10) + " " + months[parseInt(p[1], 10) - 1]; }
    say += ".";
    $("#dkPcSay").textContent = say;
    $("#dkPcSayCopy").setAttribute("data-dk-copy", say);
  };

  // Make one up: a word she'd say on Facebook + the number.
  $("#dkPcMake").addEventListener("click", function () {
    var k = kind(), a = num(amt);
    var words = k === "delivery" ? ["FREEDEL", "FREESHIP", "NODELIVERY"] : ["EID", "WELCOME", "DAAM", "KOTO", "SAVE", "FRIEND", "FESTIVE"];
    var w = words[Math.floor(Math.random() * words.length)];
    code.value = k === "delivery" ? w : w + (a ? Math.round(a) : 10 + Math.floor(Math.random() * 90));
    paint();
  });

  code.addEventListener("input", function () {
    var at = code.selectionStart;
    code.value = code.value.toUpperCase().replace(/[^A-Z0-9-]/g, "");
    try { code.setSelectionRange(at, at); } catch (err) {}
  });
  form.addEventListener("input", paint);
  form.addEventListener("change", paint);
  paint();
})();

/* ── 4. SHOP SETTINGS ── */
(function () {
  var form = document.getElementById("dkShopForm");
  if (!form) return;
  var $ = function (id) { return document.getElementById(id); };
  var tk = function (v) { var n = parseInt(String(v).replace(/\D/g, ""), 10); return "৳" + (isNaN(n) ? "…" : n.toLocaleString("en-US")); };
  var nice = function (v) { var d = String(v).replace(/\D/g, ""); if (d.indexOf("880") === 0) d = d.slice(2); return d.length === 11 ? d.slice(0, 5) + "-" + d.slice(5) : v; };
  var txt = function (el, t) { el.textContent = t; };

  var paint = function () {
    var open = $("dkStOpen").checked, annOn = $("dkStAnnOn").checked, same = $("dkStWaSame").checked;
    form.querySelector("[data-dk-closed]").hidden = open;
    form.querySelector("[data-dk-ann]").hidden = !annOn;
    $("dkStTake").classList.toggle("is-closed", !open);
    var wa = $("dkStWa");
    wa.readOnly = same;
    if (same) wa.value = $("dkStPhone").value;

    var l = tk($("dkStCost_local").value), r = tk($("dkStCost_rest").value);
    var dl = $("dkStDays_local").value || "…", dr = $("dkStDays_rest").value || "…";
    var bar = "Delivery across Bangladesh: " + l + " in Chittagong district, " + r + " elsewhere";
    $("dkStAnnText").placeholder = bar;
    var ann = $("dkPvAnn");
    ann.className = "dk-st-ann" + (!open ? " is-closed" : (!annOn ? " is-off" : ""));
    txt(ann, !open ? ($("dkStMsg").value || "Closed for orders") : (!annOn ? "(no bar)" : ($("dkStAnnText").value.trim() || bar)));
    txt($("dkPvDel"), l + " in Chittagong district (" + dl + " days), " + r + " elsewhere (" + dr + " days)");
    var n = parseInt($("dkStEx").value, 10) || 0, cond = $("dkStCond").value.trim();
    txt($("dkPvEx"), "Within " + (n === 1 ? "1 day" : n + " days") + (cond ? ", " + cond : ""));
    var c = $("dkPvContact");
    c.innerHTML = "";
    [["WhatsApp ", nice(wa.value)], ["Call ", nice($("dkStPhone").value)], ["", $("dkStEmail").value], ["", $("dkStHours").value], ["", $("dkStStudio").value]].forEach(function (p) {
      if (!p[1]) return;
      var s = document.createElement("span"); s.textContent = p[0] + p[1]; c.appendChild(s);
    });
  };
  form.addEventListener("input", paint);
  form.addEventListener("change", paint);
  paint();
})();

/* ── 5. CATEGORIES ── */
(function () {
  var form = document.getElementById("dkCatForm");
  if (!form) return;
  var $ = function (id) { return document.getElementById(id); };
  var tile = $("dkCtTile"), img = tile.querySelector("img"), thumb = $("dkCtThumb");
  var pick = $("dkCtPick"), none = $("dkCtNoPic"), hint = $("dkCtPicHint");
  var auto = tile.getAttribute("data-auto");

  var show = function (url, chosen) {
    img.hidden = !url;
    if (url) img.src = url;
    tile.classList.toggle("is-empty", !url);
    pick.textContent = chosen ? "Change picture" : "Choose picture";
    none.hidden = !chosen;
    hint.textContent = chosen ? "" : (auto ? "Now showing the photo of its newest piece. Choose one to keep it the same." : "No picture yet. Until you choose one, the tile uses the photo of its newest piece.");
  };

  var frame = null;
  pick.addEventListener("click", function () {
    if (!window.wp || !wp.media) return;
    if (!frame) {
      frame = wp.media({ title: "Picture for the home page tile", button: { text: "Use this picture" }, library: { type: "image" }, multiple: false });
      frame.on("select", function () {
        var a = frame.state().get("selection").first().toJSON();
        var size = (a.sizes && (a.sizes.woocommerce_single || a.sizes.medium_large || a.sizes.medium)) || a;
        thumb.value = a.id;
        show(size.url, true);
      });
    }
    frame.open();
  });
  none.addEventListener("click", function () {
    thumb.value = "";
    show(auto, false);
  });

  // The tile shows the name as she types it.
  $("dkCtName").addEventListener("input", function () {
    $("dkCtTileName").textContent = this.value.trim() || "Name";
  });

  // Picture: main categories only (only they have a home tile).
  $("dkCtWhere").addEventListener("change", function () {
    form.querySelector("[data-dk-main]").hidden = this.value !== "0";
  });
})();
