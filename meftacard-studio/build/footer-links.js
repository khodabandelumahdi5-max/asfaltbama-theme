// Adds a "Popular searches" block (keyword links to the matching pages) above the footer of
// every generated Studio page. Idempotent. Run last:  node build/footer-links.js
const fs = require('fs'), path = require('path');
const ROOT = path.join(__dirname, '..');
const B = 'https://meftacard.com';
const L = {
  en: ['Popular searches', [
    ['website design Muscat', '/website-design-muscat/'], ['web design company Iraq', '/studio/iraq/'], ['website design Oman', '/studio/oman/'],
    ['SEO services Oman', '/seo-services-oman/'], ['SEO services Iraq', '/seo-services-iraq/'], ['SEO for interior designers Oman', '/seo-interior-designers-oman/'],
    ['website design cost GCC 2026', '/website-design-cost-gcc-2026/'], ['ecommerce website Oman', '/ecommerce-website-oman/'], ['WhatsApp AI agent for business', '/whatsapp-ai-agent-business-uae-saudi/'],
    ['website maintenance checklist', '/website-maintenance-checklist/'], ['website design Iraq guide', '/website-design-iraq-guide/'], ['web design Dubai', '/studio/uae/'],
  ]],
  ar: ['عمليات بحث شائعة', [
    ['تصميم مواقع في بغداد', '/website-design-baghdad-ar/'], ['اسعار تصميم المواقع في العراق', '/website-design-cost-iraq-ar/'], ['شركة سيو في العراق', '/seo-iraq-companies-ar/'],
    ['تصميم مواقع في عمان', '/website-design-oman-ar/'], ['خدمات السيو في عمان', '/seo-oman-ar/'], ['تصميم مواقع في أربيل', '/website-design-erbil-ar/'],
    ['تصميم مواقع في البصرة', '/website-design-basra-ar/'], ['تصميم مواقع في الموصل', '/website-design-mosul-ar/'], ['بوت واتساب في العراق', '/whatsapp-bot-iraq-ar/'],
    ['كم تكلفة إنشاء تطبيق في العراق', '/mobile-app-development-cost-iraq-gulf-ar/'], ['تصميم متجر إلكتروني في العراق', '/ecommerce-website-iraq-payments-ar/'], ['شركة تصميم مواقع', '/ar/studio/website-design/'],
  ]],
  fa: ['جستجوهای پرطرفدار', [
    ['خرید طراحی سایت', '/fa/studio/website-design/'], ['خرید سئو', '/fa/studio/seo-services/'], ['پشتیبانی سایت', '/fa/studio/website-support/'],
    ['پشتیبانی ایجنت هوش مصنوعی', '/fa/studio/ai-agents/'], ['طراحی اپلیکیشن موبایل', '/fa/studio/app-design/'], ['طراحی سایت در افغانستان', '/fa/studio/afghanistan/'],
    ['طراحی سایت با پرداخت تتر', '/fa/studio/'], ['Website design Oman', '/studio/oman/'], ['تصميم مواقع في العراق', '/ar/studio/iraq/'],
  ]],
};
const CSS = '<style>.pop{border-top:1px solid var(--line);padding-block:36px 8px}.pop h2{font-size:15px;font-weight:600;color:var(--ink-2);letter-spacing:0;margin-bottom:14px}.pop ul{list-style:none;display:flex;flex-wrap:wrap;gap:8px}.pop a{display:inline-block;border:1px solid var(--line);background:var(--paper);border-radius:999px;padding:7px 14px;font-size:14px;color:var(--ink)}.pop a:hover{border-color:var(--ink)}</style>';
function block(lang, self) {
  const [h, items] = L[lang];
  const li = items.filter(([, u]) => u !== self).map(([t, u]) => `<li><a href="${B}${u}">${t}</a></li>`).join('');
  return `<!--mc-pop-->${CSS}<section class="pop" aria-label="${h}"><div class="wrap"><h2>${h}</h2><ul>${li}</ul></div></section><!--/mc-pop-->\n`;
}
let n = 0;
for (const [base, lang] of [['dist/studio', 'en'], ['dist/ar/studio', 'ar'], ['dist/fa/studio', 'fa']]) {
  const dir = path.join(ROOT, base);
  const files = [path.join(dir, 'index.html')].concat(fs.readdirSync(dir).map((s) => path.join(dir, s, 'index.html')));
  for (const f of files) {
    if (!fs.existsSync(f)) continue;
    let h = fs.readFileSync(f, 'utf8').replace(/<!--mc-pop-->[\s\S]*?<!--\/mc-pop-->\n?/, '');
    const self = '/' + path.relative(path.join(ROOT, 'dist'), path.dirname(f)).split(path.sep).join('/') + '/';
    const i = h.indexOf('<footer');
    if (i < 0) continue;
    h = h.slice(0, i) + block(lang, self) + h.slice(i);
    fs.writeFileSync(f, h); n++;
  }
}
console.log('pages with popular searches:', n);
