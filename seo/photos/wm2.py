import json, sys
from PIL import Image, ImageDraw, ImageFont, ImageFilter
S, IMG, LOGO, OUT = sys.argv[1:5]
ONLY = sys.argv[5:] 
spec = json.load(open(S + '/spec.json'))
sys.path.insert(0, S)
from wm import xmp  # reuse metadata builder
logo0 = Image.open(LOGO).convert('RGBA')
FONT = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'
def centered_logo(im, frac=0.34, opacity=0.62):
    W, H = im.size; m = min(W, H); ls = int(m * frac)
    lg = logo0.resize((ls, ls), Image.LANCZOS)
    # soft shadow
    sh = Image.new('RGBA', (ls + 40, ls + 40), (0, 0, 0, 0))
    a = lg.split()[3].point(lambda v: int(v * 0.45))
    sh.paste((0, 0, 0, 255), (20, 24), a); sh = sh.filter(ImageFilter.GaussianBlur(10))
    lg.putalpha(lg.split()[3].point(lambda v: int(v * opacity)))
    # phone pill under the logo
    pf = ImageFont.truetype(FONT, max(12, int(ls * 0.15)))
    ptxt = '0919 129 9559'
    tmp = ImageDraw.Draw(Image.new('RGBA', (1, 1)))
    pw = int(tmp.textlength(ptxt, font=pf)); ph = int(pf.size * 1.55)
    gap = int(ls * 0.05)
    x, y = (W - ls) // 2, (H - ls - gap - ph) // 2
    base = im.convert('RGBA')
    base.alpha_composite(sh, (x - 20, y - 20))
    base.alpha_composite(lg, (x, y))
    pill = Image.new('RGBA', (pw + ph, ph), (0, 0, 0, 0))
    pd = ImageDraw.Draw(pill)
    pd.rounded_rectangle([0, 0, pw + ph - 1, ph - 1], radius=ph // 2, fill=(10, 14, 22, int(255 * opacity * 1.15)), outline=(245, 180, 0, int(255 * min(1, opacity * 1.4))), width=max(2, ph // 14))
    pd.text(((pw + ph) / 2, ph / 2 + 1), ptxt, font=pf, fill=(255, 255, 255, int(255 * min(1, opacity * 1.5))), anchor='mm')
    base.alpha_composite(pill, ((W - pw - ph) // 2, y + ls + gap))
    return base
def bar(im):
    W, H = im.size; bh = max(36, int(H * 0.07))
    g = Image.new('RGBA', (W, bh + 30))
    gd = ImageDraw.Draw(g)
    for i in range(bh + 30):  # fade from transparent to dark
        al = int(215 * min(1, i / 30)) if i < 30 else 215
        gd.line([(0, i), (W, i)], fill=(10, 14, 22, al))
    im.alpha_composite(g, (0, H - bh - 30))
    d = ImageDraw.Draw(im)
    d.rectangle([int(W*0.06), H - bh, int(W*0.94), H - bh + 2], fill=(245, 180, 0, 255))
    fs = int(bh * 0.46)
    txt = 'آسفالت با ما  •  asfaltbama.com  •  آسفالت، ایزوگام، قیرگونی'
    while True:
        f = ImageFont.truetype(FONT, fs); tw = d.textlength(txt, font=f)
        if tw < W * 0.92 or fs < 10: break
        fs -= 1
    d.text((W / 2, H - bh / 2 + 2), txt, font=f, fill=(255, 255, 255, 255), anchor='mm')
    return im
for e in spec:
    if ONLY and e['src'] not in ONLY: continue
    im = Image.open(f"{IMG}/{e['src']}.jpg").convert('RGB')
    if 'crop' in e: im = im.crop(tuple(e['crop']))
    im = bar(centered_logo(im)).convert('RGB')
    im.save(f"{OUT}/{e['name']}.webp", 'WEBP', quality=76, method=6, xmp=xmp(e).encode('utf-8'))
    print(e['name'], im.size)
