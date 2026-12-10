// Membuat public/assets/vendor/tabler-1.6.1/tabler.compat.css dari tabler.min.css.
// File ini dipakai browser lama (lihat App\Support\BrowserLama), mis. handheld scanner AutoID SEUIC.
//
// Jalankan ulang setiap kali Tabler di-update:
//   npm i --no-save postcss puppeteer-core
//   node scripts/tabler-compat.cjs public/assets/vendor/tabler-1.6.1/tabler.min.css public/assets/vendor/tabler-1.6.1/tabler.compat.css
// Butuh Google Chrome terpasang (path bisa diganti lewat env CHROME).
//
// Buat versi Tabler CSS yang bisa dibaca browser lama (Chrome < 111, mis. WebView handheld scanner):
// - oklch()/color-mix()/light-dark()/relative color  -> rgb()/rgba() (dihitung oleh Chrome modern, tema terang)
// - selector :has() dibuang per-selector (bukan seluruh aturan)
const postcss = require('postcss');
const fs = require('fs');
const puppeteer = require('puppeteer-core');

const [, , SRC, OUT] = process.argv;
const root = postcss.parse(fs.readFileSync(SRC, 'utf8'));

const MODERN = /color-mix\(|oklch\(|oklab\(|light-dark\(|\(from\s/;
const isDark = (sel) => /theme-dark|data-bs-theme=dark|data-theme=dark|navbar-dark/.test(sel);
const inDarkMedia = (node) => { for (let p = node.parent; p; p = p.parent) if (p.type === 'atrule' && /prefers-color-scheme:\s*dark/.test(p.params)) return true; return false; };

// ---------- lingkungan variabel ----------
const rootEnv = {}, darkEnv = {}, global = {};
root.walkRules((r) => {
  if (inDarkMedia(r)) return;
  const sels = r.selectors || [];
  const isRoot = sels.some((s) => /^(:host|:root|\[data-bs-theme=light\]|\[data-theme=light\])$/.test(s.trim())) && !isDark(r.selector);
  const isDarkRoot = /^\.theme-dark,\[data-bs-theme=dark\]/.test(r.selector) && !r.selector.includes(' ');
  r.each((d) => {
    if (d.type !== 'decl' || !d.prop.startsWith('--')) return;
    if (r.parent.type === 'atrule' && !/max-width|min-width/.test(r.parent.params) && r.parent.type !== 'root') { /* @print dll */ }
    if (isRoot && r.parent.type === 'root') rootEnv[d.prop] = d.value;
    else if (isDarkRoot) darkEnv[d.prop] = d.value;
    if (!isDark(r.selector)) (global[d.prop] ||= new Set()).add(d.value);
  });
});

// cari argumen fungsi dengan kurung bersarang
function findFunc(str, name, from = 0) {
  const i = str.indexOf(name + '(', from);
  if (i < 0) return null;
  let depth = 0;
  for (let j = i + name.length; j < str.length; j++) {
    if (str[j] === '(') depth++;
    else if (str[j] === ')') { depth--; if (depth === 0) return { start: i, end: j + 1, inner: str.slice(i + name.length + 1, j) }; }
  }
  return null;
}
function splitTop(inner) {
  const out = []; let depth = 0, cur = '';
  for (const ch of inner) {
    if (ch === '(') depth++; if (ch === ')') depth--;
    if (ch === ',' && depth === 0) { out.push(cur); cur = ''; } else cur += ch;
  }
  out.push(cur); return out.map((s) => s.trim());
}

let unresolved = 0; const contohGagal = [];
function resolveVars(value, local, dark, depth = 0) {
  if (depth > 25) return null;
  let v = value, f;
  // light-dark(a, b) -> a (tema terang) / b (konteks gelap)
  while ((f = findFunc(v, 'light-dark'))) { const [a, b] = splitTop(f.inner); v = v.slice(0, f.start) + (dark ? b : a) + v.slice(f.end); }
  while ((f = findFunc(v, 'var'))) {
    const [nama, ...fb] = splitTop(f.inner);
    let isi = local[nama];
    if (isi === undefined && dark) isi = darkEnv[nama];
    if (isi === undefined) isi = rootEnv[nama];
    if (isi === undefined && global[nama] && global[nama].size === 1) isi = [...global[nama]][0];
    if (isi === undefined && fb.length) isi = fb.join(',');
    if (isi === undefined) return null;
    const r = resolveVars(isi, local, dark, depth + 1);
    if (r === null) return null;
    v = v.slice(0, f.start) + r + v.slice(f.end);
  }
  return v;
}

// kumpulkan ekspresi warna modern paling luar dalam sebuah nilai
const NAMES = ['color-mix', 'oklch', 'oklab', 'rgb', 'rgba', 'hsl', 'hsla'];
function outerColorFuncs(v) {
  const hasil = []; let pos = 0;
  while (pos < v.length) {
    let best = null;
    for (const n of NAMES) {
      const re = new RegExp('(^|[^a-z-])' + n + '\\(', 'g'); re.lastIndex = pos; const m = re.exec(v);
      if (m) { const s = m.index + m[1].length; if (!best || s < best.s) best = { s, n }; }
    }
    if (!best) break;
    const f = findFunc(v, best.n, best.s);
    if (!f) break;
    const teks = v.slice(f.start, f.end);
    if (MODERN.test(teks)) hasil.push(teks);
    pos = f.end;
  }
  return hasil;
}

(async () => {
  // 1. kumpulkan semua deklarasi yang perlu dikonversi
  const kerja = [];
  root.walkDecls((d) => {
    if (!MODERN.test(d.value)) return;
    const rule = d.parent; const sel = rule.selector || '';
    const local = {};
    if (rule.each) rule.each((x) => { if (x.type === 'decl' && x.prop.startsWith('--') && x !== d) local[x.prop] = x.value; });
    const dark = isDark(sel) || inDarkMedia(d);
    const v = resolveVars(d.value, local, dark);
    if (v === null || /currentcolor/i.test(v) && /color-mix|from/.test(v)) {
      unresolved++; if (contohGagal.length < 40) contohGagal.push(sel.slice(0, 70) + ' { ' + d.prop + ': ' + d.value.slice(0, 120));
      kerja.push({ d, v: null }); return;
    }
    kerja.push({ d, v, exprs: outerColorFuncs(v) });
  });

  // 1a. pola "varian": aturan dasar (.alert) menurunkan variabel dari variabel yang diisi kelas varian (.alert-warning).
  //     Browser modern menghitungnya per elemen; untuk browser lama, tulis hasil per varian di aturan baru setelah varian.
  const sederhana = (sel) => !/[:\s>+~\[]/.test(sel);
  const indeks = new Map(); root.nodes.forEach((n, i) => indeks.set(n, i));
  const definisi = {}; // nama var -> [rule top-level sederhana yang mendefinisikannya]
  root.each((r) => {
    if (r.type !== 'rule' || !r.selectors.every(sederhana) || isDark(r.selector)) return;
    r.each((x) => { if (x.type === 'decl' && x.prop.startsWith('--')) (definisi[x.prop] ||= []).push(r); });
  });
  const varian = [];
  for (const k of kerja) {
    const d = k.d, B = d.parent;
    if (B.parent.type !== 'root' || !B.selectors.every(sederhana) || isDark(B.selector)) continue;
    const lokalB = {}; B.each((x) => { if (x.type === 'decl' && x.prop.startsWith('--') && x !== d) lokalB[x.prop] = x.value; });
    // var yang dipakai (langsung / lewat var lokal di aturan dasar)
    const dipakai = new Set(); const kumpul = (s, dlm = 0) => { if (dlm > 5) return; for (const m of s.matchAll(/var\((--[\w-]+)/g)) { dipakai.add(m[1]); if (lokalB[m[1]]) kumpul(lokalB[m[1]], dlm + 1); } };
    kumpul(d.value);
    for (const nama of dipakai) {
      for (const R of definisi[nama] || []) {
        if (R === B || R.selector === B.selector) continue;
        // properti biasa hanya untuk kelas turunan langsung (.alert -> .alert-warning), agar tidak mengenai elemen lain
        if (!d.prop.startsWith('--') && !(B.selectors.length === 1 && R.selectors.every((s) => s.startsWith(B.selector + '-')))) continue;
        const lokal = { ...lokalB }; R.each((x) => { if (x.type === 'decl' && x.prop.startsWith('--')) lokal[x.prop] = x.value; });
        const v = resolveVars(d.value, lokal, false);
        if (!v) continue;
        varian.push({ setelah: indeks.get(R) > indeks.get(B) ? R : B, selector: R.selector, prop: d.prop, v, exprs: outerColorFuncs(v) });
      }
    }
  }

  // 1b. area gelap (color-scheme: dark, mis. sidebar/header data-bs-theme="dark"): di browser modern variabel :root
  //     yang memakai light-dark() otomatis berganti nilai di sini. Browser lama tidak, jadi tulis ulang versi gelapnya.
  let darkRule = null;
  root.walkDecls('color-scheme', (d) => { if (d.value === 'dark' && d.parent.parent.type === 'root' && !darkRule) darkRule = d.parent; });
  const tambahanGelap = [];
  if (darkRule) {
    const lokalGelap = {};
    darkRule.each((x) => { if (x.type === 'decl' && x.prop.startsWith('--')) lokalGelap[x.prop] = x.value; });
    for (const [nama, nilai] of Object.entries(rootEnv)) {
      if (nama in lokalGelap) continue;
      const terang = resolveVars(nilai, {}, false), gelap = resolveVars(nilai, lokalGelap, true);
      if (!gelap || terang === gelap) continue;
      tambahanGelap.push({ prop: nama, v: gelap, exprs: outerColorFuncs(gelap) });
    }
  }

  // 2. hitung warna di Chrome modern
  // warna oklch ter-encode di dalam data URI SVG, mis. stroke='oklch%2871.55%25 0 0deg%29'
  const svgWarna = new Set();
  root.walkDecls((d) => { for (const m of d.value.matchAll(/oklch%28[^%]*(?:%25[^%]*)*?%29/g)) svgWarna.add(m[0]); });
  const svgAsli = {}; for (const s of svgWarna) svgAsli[s] = decodeURIComponent(s);

  const exprs = [...new Set([...kerja, ...tambahanGelap, ...varian].flatMap((k) => k.exprs || []).concat(Object.values(svgAsli)))];
  const b = await puppeteer.launch({ executablePath: process.env.CHROME || 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
  const p = await b.newPage();
  const hasil = await p.evaluate((list) => {
    const el = document.createElement('div'); document.body.appendChild(el);
    const lin2srgb = (c) => { c = Math.max(0, Math.min(1, c)); return c <= 0.0031308 ? 12.92 * c : 1.055 * Math.pow(c, 1 / 2.4) - 0.055; };
    const oklab2rgb = (L, a, bb) => {
      const l_ = L + 0.3963377774 * a + 0.2158037573 * bb, m_ = L - 0.1055613458 * a - 0.0638541728 * bb, s_ = L - 0.0894841775 * a - 1.2914855480 * bb;
      const l = l_ ** 3, m = m_ ** 3, s = s_ ** 3;
      return [4.0767416621 * l - 3.3077115913 * m + 0.2309699292 * s, -1.2684380046 * l + 2.6097574011 * m - 0.3413193965 * s, -0.0041960863 * l - 0.7034186147 * m + 1.7076147010 * s].map(lin2srgb);
    };
    const num = (s, pct = 1) => s.endsWith('%') ? parseFloat(s) / 100 * pct : s === 'none' ? 0 : parseFloat(s);
    const out = {};
    for (const e of list) {
      el.style.color = ''; el.style.color = e;
      if (!el.style.color) { out[e] = null; continue; }
      const c = getComputedStyle(el).color;
      let m, rgb, a = 1;
      if ((m = c.match(/^rgba?\(([^)]+)\)$/))) { const p = m[1].split(/[\s,\/]+/).filter(Boolean); rgb = p.slice(0, 3).map((x) => +x / 255); if (p[3] !== undefined) a = num(p[3]); }
      else if ((m = c.match(/^color\(srgb ([^)]+)\)$/))) { const p = m[1].split(/[\s\/]+/).filter(Boolean); rgb = p.slice(0, 3).map((x) => num(x)); if (p[3] !== undefined) a = num(p[3]); }
      else if ((m = c.match(/^color\(srgb-linear ([^)]+)\)$/))) { const p = m[1].split(/[\s\/]+/).filter(Boolean); rgb = p.slice(0, 3).map((x) => lin2srgb(num(x))); if (p[3] !== undefined) a = num(p[3]); }
      else if ((m = c.match(/^oklab\(([^)]+)\)$/))) { const p = m[1].split(/[\s\/]+/).filter(Boolean); rgb = oklab2rgb(num(p[0]), num(p[1], 0.4), num(p[2], 0.4)); if (p[3] !== undefined) a = num(p[3]); }
      else if ((m = c.match(/^oklch\(([^)]+)\)$/))) { const p = m[1].split(/[\s\/]+/).filter(Boolean); const C = num(p[1], 0.4), H = num(p[2]) * Math.PI / 180; rgb = oklab2rgb(num(p[0]), C * Math.cos(H), C * Math.sin(H)); if (p[3] !== undefined) a = num(p[3]); }
      else { out[e] = 'UNKNOWN:' + c; continue; }
      const [r, g, bl] = rgb.map((x) => Math.round(Math.max(0, Math.min(1, x)) * 255));
      a = Math.round(a * 1000) / 1000;
      out[e] = a >= 1 ? `rgb(${r},${g},${bl})` : `rgba(${r},${g},${bl},${a})`;
    }
    return out;
  }, exprs);
  await b.close();

  // 3. tulis ulang deklarasi
  let ganti = 0, gagalHitung = 0;
  for (const k of kerja) {
    if (!k.v) continue;
    let v = k.v, ok = true;
    for (const e of k.exprs) { const h = hasil[e]; if (!h || h.startsWith('UNKNOWN')) { ok = false; if (contohGagal.length < 60) contohGagal.push('HITUNG ' + e + ' => ' + h); break; } v = v.split(e).join(h); }
    if (!ok || MODERN.test(v)) { gagalHitung++; continue; }
    k.d.value = v; ganti++;
  }

  let gelapDitambah = 0;
  for (const k of tambahanGelap) {
    let v = k.v;
    for (const e of k.exprs) { const h = hasil[e]; if (!h || h.startsWith('UNKNOWN')) { v = null; break; } v = v.split(e).join(h); }
    if (!v || MODERN.test(v)) continue;
    darkRule.append({ prop: k.prop, value: v }); gelapDitambah++;
  }
  console.log('variabel gelap ditambahkan:', gelapDitambah);

  // aturan varian: dikelompokkan per (posisi, selector) agar rapi
  const grupVarian = new Map();
  for (const k of varian) {
    let v = k.v;
    for (const e of k.exprs) { const h = hasil[e]; if (!h || h.startsWith('UNKNOWN')) { v = null; break; } v = v.split(e).join(h); }
    if (!v || MODERN.test(v)) continue;
    const kunci = k.selector + '|' + indeks.get(k.setelah);
    if (!grupVarian.has(kunci)) grupVarian.set(kunci, { setelah: k.setelah, selector: k.selector, decls: new Map() });
    grupVarian.get(kunci).decls.set(k.prop, v);
  }
  // sisipkan dari posisi terakhir supaya indeks tidak bergeser
  const urut = [...grupVarian.values()].sort((a, b) => indeks.get(b.setelah) - indeks.get(a.setelah));
  for (const g of urut) {
    const r = postcss.rule({ selector: g.selector });
    for (const [prop, value] of g.decls) r.append({ prop, value });
    g.setelah.after(r);
  }
  console.log('aturan varian ditambahkan:', urut.length);

  // ganti warna SVG ter-encode
  const keHex = (rgb) => { const m = rgb.match(/\d+(\.\d+)?/g).map(Number); return '%23' + m.slice(0, 3).map((x) => x.toString(16).padStart(2, '0')).join(''); };
  let svgDiganti = 0;
  root.walkDecls((d) => {
    if (!d.value.includes('oklch%28')) return;
    for (const [enc, asli] of Object.entries(svgAsli)) if (hasil[asli] && d.value.includes(enc)) { d.value = d.value.split(enc).join(keHex(hasil[asli])); svgDiganti++; }
  });
  console.log('warna SVG diganti:', svgDiganti);

  // 4. buang selector :has() (browser lama membuang seluruh aturan bila ada 1 selector tak dikenal)
  let selBuang = 0, ruleBuang = 0;
  root.walkRules((r) => {
    if (!r.selector.includes(':has(')) return;
    const sisa = r.selectors.filter((s) => !s.includes(':has('));
    selBuang += r.selectors.length - sisa.length;
    if (sisa.length) r.selectors = sisa; else { r.remove(); ruleBuang++; }
  });

  fs.writeFileSync(OUT, '/* Tabler 1.6.1 versi kompatibel browser lama (dibuat otomatis dari tabler.min.css, tema terang) */\n' + root.toString());
  console.log({ deklarasiModern: kerja.length, diganti: ganti, tidakTerselesaikan: unresolved, gagalHitung, selectorHasDibuang: selBuang, aturanDibuang: ruleBuang });
  console.log(contohGagal.join('\n'));
})();
