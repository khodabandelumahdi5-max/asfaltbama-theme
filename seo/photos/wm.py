import json, sys
from PIL import Image, ImageDraw, ImageFont
FONT = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'
def xmp(e):
    t = e['title'].replace('&','&amp;'); a = e['alt'].replace('&','&amp;')
    return f'''<?xpacket begin="﻿" id="W5M0MpCehiHzreSzNTczkc9d"?><x:xmpmeta xmlns:x="adobe:ns:meta/"><rdf:RDF xmlns:rdf="http://www.w3.org/1999/02/22-rdf-syntax-ns#"><rdf:Description rdf:about="" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:photoshop="http://ns.adobe.com/photoshop/1.0/" xmlns:xmpRights="http://ns.adobe.com/xap/1.0/rights/" xmlns:plus="http://ns.useplus.org/ldf/xmp/1.0/" photoshop:Credit="آسفالت با ما – asfaltbama.com" xmpRights:WebStatement="https://asfaltbama.com/" xmpRights:Marked="True"><dc:title><rdf:Alt><rdf:li xml:lang="x-default">{t}</rdf:li></rdf:Alt></dc:title><dc:description><rdf:Alt><rdf:li xml:lang="x-default">{a}</rdf:li></rdf:Alt></dc:description><dc:creator><rdf:Seq><rdf:li>آسفالت با ما</rdf:li></rdf:Seq></dc:creator><dc:rights><rdf:Alt><rdf:li xml:lang="x-default">© آسفالت با ما – asfaltbama.com</rdf:li></rdf:Alt></dc:rights><plus:Licensor><rdf:Seq><rdf:li rdf:parseType="Resource"><plus:LicensorURL>https://asfaltbama.com/contact/</plus:LicensorURL></rdf:li></rdf:Seq></plus:Licensor></rdf:Description></rdf:RDF></x:xmpmeta><?xpacket end="w"?>'''
if __name__=='__main__':
  S, IMG, LOGO, OUT = sys.argv[1:5]
  spec = json.load(open(S + '/spec.json'))
  logo0 = Image.open(LOGO).convert('RGBA')
  for e in spec:
      im = Image.open(f"{IMG}/{e['src']}.jpg").convert('RGB')
      if 'crop' in e: im = im.crop(tuple(e['crop']))
      W, H = im.size
      m = min(W, H)
      # logo top-left
      ls = int(m * 0.20)
      lg = logo0.resize((ls, ls), Image.LANCZOS)
      pad = int(m * 0.03)
      im.paste(lg, (pad, pad), lg)
      # bottom bar
      bh = max(34, int(H * 0.065))
      ov = Image.new('RGBA', (W, bh), (12, 12, 12, 190))
      im.paste(ov, (0, H - bh), ov)
      d = ImageDraw.Draw(im)
      fs = int(bh * 0.48)
      txt = 'آسفالت با ما  |  asfaltbama.com  |  0919 129 9559'
      while True:
          f = ImageFont.truetype(FONT, fs)
          tw = d.textlength(txt, font=f)
          if tw < W * 0.94 or fs < 10: break
          fs -= 1
      d.rectangle([0, H - bh, W, H - bh + 3], fill=(245, 180, 0))
      d.text(((W - tw) / 2, H - bh / 2 + 1), txt, font=f, fill=(255, 255, 255), anchor='lm')
      im.save(f"{OUT}/{e['name']}.webp", 'WEBP', quality=76, method=6, xmp=xmp(e).encode('utf-8'))
      print(e['name'], im.size)
