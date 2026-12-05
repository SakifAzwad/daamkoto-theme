// Cascade-safe cleanup of astra-child/style.css.
// Removes only what cannot affect any page:
//  1. selectors naming a .dk-*/#dk* class or id that no template, PHP or JS file outputs
//     (classes inside :not()/:is()/:where()/:has() are ignored, so those selectors are kept);
//  2. declarations overridden later by a rule with the SAME selector in the SAME @media context
//     (same property, later one at least as important; within-rule fallbacks are kept);
//  3. rules left empty, @media blocks left empty, @keyframes no animation uses;
//  4. section-header comments whose section ended up empty.
// Usage: node clean.js <theme dir> <out file> <report file>
const fs = require('fs');
const path = require('path');
const postcss = require('postcss');
const sp = require('postcss-selector-parser');

const [, , THEME, OUT, REPORT] = process.argv;
const cssPath = path.join(THEME, 'style.css');
const src = fs.readFileSync(cssPath, 'utf8');

// ---------- what the code can output
function walk(dir, acc = []) {
  for (const f of fs.readdirSync(dir)) {
    const p = path.join(dir, f);
    if (fs.statSync(p).isDirectory()) walk(p, acc);
    else if (/\.(php|js|html)$/.test(f)) acc.push(p);
  }
  return acc;
}
const code = walk(THEME).map(f => fs.readFileSync(f, 'utf8')).join('\n');
const used = new Set(code.match(/\bdk[A-Za-z0-9_-]*/g) || []);
// Names built in code ('dk-badge-' . $x, `dk-${x}`, 'dk' + x): anything starting with such a stem counts as used.
const stems = new Set();
for (const m of code.matchAll(/\b(dk[A-Za-z0-9_-]*)(?=['"`]\s*[.+]|\$\{|\{\$|\$[a-z])/g)) stems.add(m[1]);
const isUsed = n => used.has(n) || [...stems].some(s => n.startsWith(s));
const isOurs = n => /^dk(-|[A-Z_])/.test(n);

const report = { deadSelectors: [], deadRules: 0, overridden: [], emptyRules: 0, keyframes: [], comments: 0 };

const root = postcss.parse(src, { from: cssPath });

// ---------- 1. dead selectors
function selectorDead(sel) {
  let dead = false;
  sp(s => {
    s.walk(n => {
      if (n.type !== 'class' && n.type !== 'id') return;
      // inside :not()/:is()/... → don't judge
      let p = n.parent;
      while (p) {
        if (p.type === 'pseudo') return;
        p = p.parent;
      }
      if (isOurs(n.value) && !isUsed(n.value)) dead = n.value;
    });
  }).processSync(sel);
  return dead;
}
root.walkRules(rule => {
  if (rule.parent && rule.parent.type === 'atrule' && /keyframes$/i.test(rule.parent.name)) return;
  const keep = [];
  for (const sel of rule.selectors) {
    const d = selectorDead(sel);
    if (d) report.deadSelectors.push({ sel: sel.trim(), why: d, line: rule.source.start.line });
    else keep.push(sel);
  }
  if (!keep.length) { report.deadRules++; rule.remove(); }
  else if (keep.length !== rule.selectors.length) rule.selectors = keep;
});

// ---------- 2. overridden declarations (same selector text, same @media chain)
const ctx = node => {
  const parts = [];
  for (let p = node.parent; p && p.type !== 'root'; p = p.parent) {
    if (p.type === 'atrule') parts.unshift('@' + p.name + ' ' + p.params.replace(/\s+/g, ' ').trim());
  }
  return parts.join(' | ');
};
const normSel = r => r.selectors.map(s => s.replace(/\s+/g, ' ').trim()).join(', ');
const rules = [];
root.walkRules(r => {
  if (r.parent && r.parent.type === 'atrule' && /keyframes$/i.test(r.parent.name)) return;
  rules.push(r);
});
// assets/site.css loads after style.css on every page: its rules override style.css's for the
// same selector. They are read here, never changed.
const siteRoot = postcss.parse(fs.readFileSync(path.join(THEME, 'assets/site.css'), 'utf8'));
siteRoot.walkRules(r => { r.__readonly = true; rules.push(r); });
// last winning declaration for (ctx, selector, prop)
const groups = new Map();
rules.forEach((r, i) => {
  const key = ctx(r) + ' :: ' + normSel(r);
  if (!groups.has(key)) groups.set(key, []);
  groups.get(key).push(r);
});
const prefixed = v => /-(webkit|moz|ms|o)-/.test(v);
for (const [key, rs] of groups) {
  if (rs.length < 2) continue;
  // walk from the last rule backwards: a property set in a later rule kills earlier copies of it
  const winner = new Map(); // prop -> important?
  for (let i = rs.length - 1; i >= 0; i--) {
    const r = rs[i];
    const here = new Map();
    r.each(d => {
      if (d.type !== 'decl') return;
      const prop = d.prop.toLowerCase();
      if (prop.startsWith('--')) return; // custom properties: keep as they are
      const w = winner.get(prop);
      if (r.__readonly) { /* site.css: never removed */ }
      else if (w && !prefixed(d.value) && !prefixed(w.value) && (w.important || !d.important)) {
        report.overridden.push({ site: !!w.node.parent.__readonly, sel: normSel(r), prop, value: d.value + (d.important ? ' !important' : ''),
          by: w.value + (w.important ? ' !important' : ''), line: d.source.start.line, byLine: w.line, ctx: ctx(r) });
        d.remove();
        return;
      }
      if (w && d.important && !w.important && !w.node.parent.__readonly && !(w.node.root() === siteRoot)) {
        // earlier !important beats a later normal one: the later one is the dead one
        report.overridden.push({ sel: normSel(r), prop, value: w.value, by: d.value + ' !important (earlier)', line: w.line, byLine: d.source.start.line, ctx: ctx(r) });
        w.node.remove();
      }
      const prev = here.get(prop);
      if (!prev || d.important || !prev.important) here.set(prop, { important: d.important, value: d.value, line: d.source.start.line, node: d });
    });
    for (const [p, v] of here) {
      const w = winner.get(p);
      if (!w || v.important || !w.important) winner.set(p, v);
    }
  }
}

// ---------- 3. empty rules, empty @media, unused keyframes
const animText = [];
root.walkDecls(/^(-webkit-)?animation(-name)?$/i, d => animText.push(d.value));
const animAll = animText.join(' ') + ' ' + code;
root.walkAtRules(/keyframes$/i, a => {
  const name = a.params.trim();
  if (!new RegExp('(^|[^\\w-])' + name.replace(/[-]/g, '\\-') + '([^\\w-]|$)').test(animAll)) {
    report.keyframes.push(name);
    a.remove();
  }
});
let changed = true;
while (changed) {
  changed = false;
  root.walkRules(r => { if (!r.nodes.some(n => n.type === 'decl')) { if (!r.nodes.length || r.nodes.every(n => n.type === 'comment')) { report.emptyRules++; r.remove(); changed = true; } } });
  root.walkAtRules(a => { if (/^(media|supports)$/i.test(a.name) && (!a.nodes || !a.nodes.some(n => n.type !== 'comment'))) { a.remove(); changed = true; } });
}

// ---------- 4. section headers left with nothing under them
const isHeader = n => n && n.type === 'comment' && /={5,}|─{3,}|-{5,}/.test(n.text);
let nodes = root.nodes.slice();
for (let i = 0; i < nodes.length; i++) {
  const n = nodes[i];
  if (!isHeader(n)) continue;
  let j = i + 1;
  while (j < nodes.length && nodes[j].type === 'comment' && !isHeader(nodes[j])) j++;
  if (j >= nodes.length || isHeader(nodes[j])) { for (let k = i; k < j; k++) { nodes[k].remove(); report.comments++; } }
}

// tidy blank lines
let out = root.toString().replace(/\n{3,}/g, '\n\n');
fs.writeFileSync(OUT, out);
fs.writeFileSync(REPORT, JSON.stringify(report, null, 1));
const imp = s => (s.match(/!important/g) || []).length;
console.log(JSON.stringify({
  linesBefore: src.split('\n').length, linesAfter: out.split('\n').length,
  bytesBefore: src.length, bytesAfter: out.length,
  importantBefore: imp(src), importantAfter: imp(out),
  deadSelectors: report.deadSelectors.length, deadRules: report.deadRules, overriddenDecls: report.overridden.length,
  emptyRules: report.emptyRules, keyframes: report.keyframes, headerCommentsRemoved: report.comments,
  stems: [...stems],
}, null, 1));
