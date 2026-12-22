#!/usr/bin/env python3
"""
確認用に、サイトを「見た目だけのページ」に書き出す（GitHub Pages などに置くため）。
PHP が動かない場所でも見られるように、各ページを .html にして、リンクを書き換える。
管理画面は書き出さない（書き出したページでは動かないため）。

使い方（先に手元のサーバーを動かしておく）：
  php -S localhost:8091 router.php
  python3 tools/export_static.py --base http://localhost:8091 --out ../書き出し --prefix /satellite-nakasu_hp/

  --prefix は置く場所。GitHub Pages なら /リポジトリ名/
"""
import argparse
import html
import os
import re
import shutil
import urllib.error
import urllib.parse
import urllib.request

LABEL = ('<style>.preview-label{position:fixed;left:8px;bottom:8px;z-index:200;margin:0;padding:4px 10px;border-radius:99px;'
         'background:rgba(0,0,0,.65);color:#fff;font-size:11px;pointer-events:none}'
         '@media (max-width:959px){.preview-label{bottom:auto;top:4px;left:50%;transform:translateX(-50%);font-size:10px}}</style>'
         '<p class="preview-label">確認用の試作です（管理画面は動きません）</p>')
ROOT = os.path.dirname(os.path.dirname(os.path.abspath(__file__)))


def page_file(path, query):
    """サイトの URL → 書き出すファイル名（prefix からの相対）"""
    q = dict(urllib.parse.parse_qsl(query))
    if path in ('/', '/index.php'):
        return 'index.html'
    if path == '/news/' or path == '/news/index.php':
        cat, page = q.get('cat'), q.get('page')
        name = 'index' if not cat else 'cat-' + re.sub(r'[^a-z0-9_-]', '', cat)
        if page and page != '1':
            name += '-' + re.sub(r'\D', '', page)
        return 'news/' + name + '.html'
    if path == '/news/detail.php':
        return 'news/' + re.sub(r'\D', '', q.get('id', '0')) + '.html'
    if path.endswith('.php'):
        return path.lstrip('/')[:-4] + '.html'
    return None


def is_page(path):
    return path.endswith('.php') or path.endswith('/')


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--base', default='http://localhost:8091')
    ap.add_argument('--out', required=True)
    ap.add_argument('--prefix', default='/')
    a = ap.parse_args()
    prefix = '/' + a.prefix.strip('/') + '/' if a.prefix.strip('/') else '/'

    if os.path.isdir(a.out):
        shutil.rmtree(a.out)
    os.makedirs(a.out)

    def fetch(url):
        try:
            with urllib.request.urlopen(a.base + url, timeout=20) as r:
                return r.read().decode('utf-8')
        except urllib.error.HTTPError as e:   # 404 ページも中身は使う
            return e.read().decode('utf-8')

    queue = ['/', '/404.php']
    seen = set()
    assets = set()
    attr = re.compile(r'(\b(?:href|src|action|poster)=")(/[^"]*)(")')
    srcset = re.compile(r'(\bsrcset=")([^"]*)(")')

    def convert(raw):
        """サイト内の URL を、書き出した先の URL に変える"""
        u = html.unescape(raw)
        p = urllib.parse.urlsplit(u)
        path = urllib.parse.unquote(p.path)
        frag = ('#' + p.fragment) if p.fragment else ''
        if path.startswith('/admin'):
            return raw
        if path.startswith(('/assets/', '/uploads/')):
            assets.add(path)
            return html.escape(prefix + path.lstrip('/') + (('?' + p.query) if p.query else '') + frag, quote=True)
        if is_page(path):
            f = page_file(path, p.query)
            if f:
                key = path + ('?' + p.query if p.query else '')
                if key not in seen and key not in queue:
                    queue.append(key)
                return html.escape(prefix + ('' if f == 'index.html' else f) + frag, quote=True)
        return raw

    count = 0
    while queue:
        key = queue.pop(0)
        if key in seen:
            continue
        seen.add(key)
        p = urllib.parse.urlsplit(key)
        f = '404.html' if p.path == '/404.php' else page_file(p.path, p.query)
        if not f:
            continue
        body = fetch(key)
        body = attr.sub(lambda m: m.group(1) + convert(m.group(2)) + m.group(3), body)
        body = srcset.sub(lambda m: m.group(1) + ', '.join(
            (convert(x.strip().split(' ')[0]) + (' ' + ' '.join(x.strip().split(' ')[1:]) if ' ' in x.strip() else ''))
            if x.strip().startswith('/') else x.strip() for x in m.group(2).split(',')) + m.group(3), body)
        # 確認用：検索に出さない・確認用であることを示す
        body = body.replace('<head>', '<head>\n<meta name="robots" content="noindex, nofollow">', 1)
        body = re.sub(r'<meta name="robots" content="(?!noindex, nofollow")[^"]*">\n?', '', body)
        body = body.replace('</body>', LABEL + '\n</body>', 1)
        dst = os.path.join(a.out, f)
        os.makedirs(os.path.dirname(dst), exist_ok=True)
        with open(dst, 'w', encoding='utf-8') as fp:
            fp.write(body)
        count += 1

    # CSS・JS・画像をそのまま写す（CSS の中の url(/...) も書き換える）
    for path in sorted(assets):
        src = os.path.join(ROOT, path.lstrip('/'))
        if not os.path.isfile(src):
            print('見つからない:', path)
            continue
        dst = os.path.join(a.out, path.lstrip('/'))
        os.makedirs(os.path.dirname(dst), exist_ok=True)
        if path.endswith('.css'):
            css = open(src, encoding='utf-8').read()
            css = re.sub(r'url\((["\']?)/(?!/)', lambda m: 'url(' + m.group(1) + prefix, css)
            open(dst, 'w', encoding='utf-8').write(css)
        else:
            shutil.copyfile(src, dst)
    open(os.path.join(a.out, '.nojekyll'), 'w').close()   # GitHub Pages にそのまま出させる
    print('ページ', count, '枚・ファイル', len(assets), '個を書き出しました →', a.out)


if __name__ == '__main__':
    main()
