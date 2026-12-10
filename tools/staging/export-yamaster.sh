#!/bin/bash
# Publishes the pre-rendered «Ямастер» site into site/ for GitHub Pages.
# Input : /tmp/yamaster/cache        (Cache::warm output, one html per page)
# Output: <repo>/site                (flat html files + assets/ + sitemap, robots, 404)
set -euo pipefail
REPO=/home/user/Bot_aicms
SRC=/tmp/yamaster/cache
OUT=$REPO/site

[ -d "$SRC" ] || { echo "no cache at $SRC — run build-yamaster.php first" >&2; exit 1; }

rm -rf "$OUT"
mkdir -p "$OUT/assets"

# 1. Pages: everything served straight from the cache.
cp "$SRC"/*.html "$OUT"/

# 2. Static assets: only what the pages actually reference.
cp "$REPO"/assets/app.css "$REPO"/assets/app.js "$REPO"/assets/cookie.js "$OUT/assets/"
mkdir -p "$OUT/assets/vendor/lucide" "$OUT/assets/vendor/swiper" "$OUT/assets/vendor/countup"
cp "$REPO"/assets/vendor/lucide/sprite.svg "$OUT/assets/vendor/lucide/"
cp "$REPO"/assets/vendor/swiper/swiper-bundle.min.css "$REPO"/assets/vendor/swiper/swiper-bundle.min.js "$OUT/assets/vendor/swiper/"
cp "$REPO"/assets/vendor/countup/countUp.umd.js "$OUT/assets/vendor/countup/"

# 3. Absolute site paths -> relative file links (Pages serves the folder as the root).
python3 - "$OUT" <<'PY'
import glob, io, os, re, sys

out = sys.argv[1]
SITE = 'https://rimlin-unc.github.io/Bot_aicms'


def one(html: str) -> str:
    # /assets/...?v=123 -> assets/... (the cache-busting query means nothing in a static export)
    html = re.sub(r'(["\'])/assets/([^"\']*?)["\']',
                  lambda m: m.group(1) + 'assets/' + re.sub(r'\?v=\d+$', '', m.group(2)) + m.group(1),
                  html)
    # /#anchor and / -> index.html
    html = html.replace('href="/#', 'href="index.html#')
    html = html.replace('href="/"', 'href="index.html"')
    # /slug and /slug#anchor -> slug.html and slug.html#anchor
    html = re.sub(r'(href|action)="/([a-z0-9][a-z0-9-]*)(#[^"]*)?"',
                  lambda m: f'{m.group(1)}="{m.group(2)}.html{m.group(3) or ""}"',
                  html)
    return html


for path in sorted(glob.glob(os.path.join(out, '*.html'))):
    slug = os.path.basename(path)[:-5]
    raw = one(io.open(path, encoding='utf-8').read())
    if slug != 'index':
        # canonical / og:url must point at the file name Pages actually serves
        raw = raw.replace(f'"{SITE}/{slug}"', f'"{SITE}/{slug}.html"')
    io.open(path, 'w', encoding='utf-8').write(raw)
    print('rewritten:', slug)

# 4. Sitemap and robots.
pages = sorted(os.path.basename(p)[:-5] for p in glob.glob(os.path.join(out, '*.html')))
with io.open(os.path.join(out, 'sitemap.xml'), 'w', encoding='utf-8') as fh:
    fh.write('<?xml version="1.0" encoding="UTF-8"?>\n')
    fh.write('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n')
    for slug in pages:
        loc = SITE + '/' if slug == 'index' else f'{SITE}/{slug}.html'
        fh.write(f'  <url><loc>{loc}</loc></url>\n')
    fh.write('</urlset>\n')
with io.open(os.path.join(out, 'robots.txt'), 'w', encoding='utf-8') as fh:
    fh.write(f'User-agent: *\nAllow: /\nSitemap: {SITE}/sitemap.xml\n')

# 5. GitHub Pages 404: keep the visitor inside the site.
index_html = io.open(os.path.join(out, 'index.html'), encoding='utf-8').read()
not_found = index_html.split('</head>')[0] + '''</head>
<body>
<main class="container narrow" style="padding:80px 20px;text-align:center">
  <h1>Страница не найдена</h1>
  <p class="prose">Возможно, адрес изменился. Вернитесь на главную или посмотрите проекты домов.</p>
  <div class="btn-row align-center">
    <a class="btn btn-primary" href="index.html">На главную</a>
    <a class="btn btn-secondary" href="index.html#projects">Проекты домов</a>
    <a class="btn btn-secondary" href="blog.html">Блог</a>
  </div>
</main>
</body>
</html>
'''
not_found = re.sub(r'<title>.*?</title>', '<title>Страница не найдена — Ямастер</title>', not_found, count=1, flags=re.S)
not_found = re.sub(r'<meta name="robots"[^>]*>', '<meta name="robots" content="noindex, follow">', not_found, count=1)
io.open(os.path.join(out, '404.html'), 'w', encoding='utf-8').write(not_found)
print('written: sitemap.xml, robots.txt, 404.html')
PY

# 6. GitHub Pages must not run Jekyll over the export.
touch "$OUT/.nojekyll"

echo "--- site/ ---"
du -sh "$OUT"
find "$OUT" -maxdepth 1 -name '*.html' | wc -l
