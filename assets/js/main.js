/* サテライト中洲  公開ページの動き（ライブラリなし） */
(function () {
  'use strict';

  // ---------- ヘッダーの高さ（固定する帯の位置合わせに使う） ----------
  const header = document.querySelector('.site-header');
  const setHH = () => {
    // スマホでメニューを開いているあいだは、閉じたときの高さを使う
    const inner = header.querySelector('.site-header__inner');
    const nav = document.getElementById('gnav');
    const h = nav && nav.classList.contains('is-open') ? inner.offsetHeight : header.offsetHeight;
    document.documentElement.style.setProperty('--hh', h + 'px');
  };
  if (header) {
    setHH();
    addEventListener('resize', setHH);
    let compact = false;
    addEventListener('scroll', () => {
      // 境目でちらつかないよう、畳む位置と戻す位置をずらす
      const c = innerWidth >= 960 && (compact ? scrollY > 80 : scrollY > 260);
      if (c === compact) return;
      compact = c;
      header.classList.toggle('is-compact', c);
      setHH();
    }, { passive: true });
  }

  // ---------- スマホのメニュー ----------
  const btn = document.querySelector('.menu-btn');
  const nav = document.getElementById('gnav');
  if (btn && nav) {
    btn.addEventListener('click', () => {
      const open = btn.getAttribute('aria-expanded') !== 'true';
      btn.setAttribute('aria-expanded', String(open));
      nav.classList.toggle('is-open', open);
    });
  }

  // ---------- スライド（左右どちらにも、ずっとつながる） ----------
  // 前後に「最後の画像」「最初の画像」の写しを並べておき、写しで止まったら
  // 見た目を変えずに本物の位置へ瞬時に戻す。最初から左に最後の画像が見える。
  document.querySelectorAll('.js-slider').forEach((slider) => {
    const track = slider.querySelector('.slider__track');
    const real = [...track.children];
    const n = real.length;
    const dots = slider.querySelector('.slider__dots');
    if (n < 2) return;
    const C = 3; // 前後に置く写しの枚数（広い画面でも端が空かないように）
    const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const interval = Number(slider.dataset.interval) || 6000;

    const makeClone = (el) => {
      const c = el.cloneNode(true);
      c.setAttribute('aria-hidden', 'true');
      c.classList.add('is-clone');
      c.querySelectorAll('a, button').forEach((a) => a.setAttribute('tabindex', '-1'));
      c.querySelectorAll('img').forEach((img) => { img.loading = 'eager'; });
      return c;
    };
    for (let i = 0; i < C; i++) {
      track.insertBefore(makeClone(real[(n - 1 - i + n * C) % n]), track.firstChild); // 前：最後の画像から
      track.appendChild(makeClone(real[i % n]));                                     // 後：最初の画像から
    }
    const all = [...track.children]; // 写し(C) + 本物(n) + 写し(C)
    let pos = C;                     // いま真ん中にある all の番号
    let timer = null;

    const dotBtns = real.map((_, i) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.setAttribute('role', 'tab');
      b.setAttribute('aria-label', (i + 1) + '枚目');
      b.addEventListener('click', () => { go(C + i); stop(); });
      dots.appendChild(b);
      return b;
    });

    const leftOf = (i) => all[i].offsetLeft - (track.clientWidth - all[i].clientWidth) / 2;
    function jump(i) {
      // スナップを一瞬止めて、見た目を変えずに位置だけ移す
      track.style.scrollSnapType = 'none';
      slider.classList.add('is-jumping');   // 写しから本物へ移るときは、大きさの動きを見せない
      track.scrollTo({ left: leftOf(i), behavior: 'auto' });
      track.offsetWidth; // 反映させる
      track.style.scrollSnapType = '';
      pos = i;
      mark();
      requestAnimationFrame(() => requestAnimationFrame(() => slider.classList.remove('is-jumping')));
    }
    function go(i) {
      pos = i;
      track.scrollTo({ left: leftOf(i), behavior: reduce ? 'auto' : 'smooth' });
      mark();
    }
    function mark() {
      const r = ((pos - C) % n + n) % n;
      dotBtns.forEach((b, i) => b.setAttribute('aria-selected', String(i === r)));
      all.forEach((el, i) => el.classList.toggle('is-active', i === pos));   // 真ん中の画像を主役に
    }
    function nearest() {
      const center = track.scrollLeft + track.clientWidth / 2;
      let best = 0, dist = Infinity;
      all.forEach((it, i) => {
        const d = Math.abs(it.offsetLeft + it.clientWidth / 2 - center);
        if (d < dist) { dist = d; best = i; }
      });
      return best;
    }
    function play() { if (!reduce && !timer) timer = setInterval(() => go(pos + 1), interval); }
    function stop() { clearInterval(timer); timer = null; }

    // 止まったら位置を確かめ、写しの上なら本物へ戻す
    let t;
    track.addEventListener('scroll', () => {
      clearTimeout(t);
      t = setTimeout(() => {
        const c = nearest();
        if (c < C) jump(c + n);
        else if (c >= C + n) jump(c - n);
        else { pos = c; mark(); }
      }, 120);
    }, { passive: true });
    // 画面の幅が変わったら、いまの画像を真ん中に合わせ直す
    addEventListener('resize', () => jump(pos));

    slider.querySelector('.slider__btn--prev').addEventListener('click', () => { go(pos - 1); stop(); });
    slider.querySelector('.slider__btn--next').addEventListener('click', () => { go(pos + 1); stop(); });
    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', play);
    slider.addEventListener('focusin', stop);
    track.addEventListener('touchstart', stop, { passive: true });

    // 再読み込みのときにブラウザが前の位置を戻すことがあるので、
    // まだ触られていなければ、読み込み後にも1枚目へ合わせ直す
    let touched = false;
    ['pointerdown', 'touchstart', 'keydown', 'wheel'].forEach((ev) => slider.addEventListener(ev, () => { touched = true; }, { passive: true }));
    jump(C);
    slider.classList.add('is-ready');   // 左右を小さく、真ん中を主役にする見せ方を始める
    addEventListener('load', () => { if (!touched) jump(C); });
    addEventListener('pageshow', () => { if (!touched) jump(C); });
    play();
  });

  // ---------- タブ（トップのお知らせ） ----------
  document.querySelectorAll('.js-tabs').forEach((list) => {
    const tabs = [...list.querySelectorAll('[role="tab"]')];
    function select(tab) {
      tabs.forEach((t) => {
        const on = t === tab;
        t.setAttribute('aria-selected', String(on));
        t.tabIndex = on ? 0 : -1;
        document.getElementById(t.getAttribute('aria-controls')).hidden = !on;
      });
    }
    tabs.forEach((tab, i) => {
      tab.tabIndex = tab.getAttribute('aria-selected') === 'true' ? 0 : -1;
      tab.addEventListener('click', () => select(tab));
      tab.addEventListener('keydown', (e) => {
        const d = e.key === 'ArrowRight' ? 1 : e.key === 'ArrowLeft' ? -1 : 0;
        if (!d) return;
        const next = tabs[(i + d + tabs.length) % tabs.length];
        select(next);
        next.focus();
      });
    });
  });

  // ---------- 横スライド（詳細ページの開催スケジュールなど） ----------
  document.querySelectorAll('.js-hscroll').forEach((box) => {
    const track = box.querySelector('.sch-months__track');
    const items = [...track.children];
    const prev = box.querySelector('.hs-btn--prev');
    const next = box.querySelector('.hs-btn--next');
    const dots = [...box.querySelectorAll('.hs-dots span')];
    // 1枚目を0とした、各カードの横の位置
    const pos = (it) => it.offsetLeft - items[0].offsetLeft;
    // いま左端にあるのは何枚目か
    const current = () => {
      const x = track.scrollLeft;
      let best = 0;
      items.forEach((it, i) => { if (Math.abs(pos(it) - x) < Math.abs(pos(items[best]) - x)) best = i; });
      return best;
    };
    const update = () => {
      const i = current();
      const end = track.scrollLeft + track.clientWidth >= track.scrollWidth - 4;
      prev.disabled = track.scrollLeft <= 8;
      next.disabled = end;
      dots.forEach((d, j) => d.classList.toggle('is-on', end ? j === dots.length - 1 : j === i));
    };
    const go = (i) => {
      const t = items[Math.max(0, Math.min(items.length - 1, i))];
      track.scrollTo({ left: pos(t), behavior: 'smooth' });
    };
    prev.addEventListener('click', () => go(current() - 1));
    next.addEventListener('click', () => go(current() + 1));
    track.addEventListener('scroll', () => requestAnimationFrame(update), { passive: true });
    addEventListener('resize', update);
    update();
  });

  // ---------- ご案内動画：押したら YouTube を読み込んで再生 ----------
  document.querySelectorAll('.js-video').forEach((box) => {
    box.querySelector('button').addEventListener('click', () => {
      const f = document.createElement('iframe');
      f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(box.dataset.id) + '?autoplay=1&rel=0';
      f.title = 'サテライト中洲のご案内動画';
      f.allow = 'accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture';
      f.allowFullscreen = true;
      box.innerHTML = '';
      box.appendChild(f);
      f.focus();
    }, { once: true });
  });

  // ---------- ページ先頭へ ----------
  const top = document.querySelector('.to-top');
  if (top) {
    addEventListener('scroll', () => top.classList.toggle('is-show', scrollY > 600), { passive: true });
  }

  // ---------- スクロールで現れる ----------
  // 部品ごとに現れ方を決めておく（HTMLを書き換えなくても全ページに効く）
  const revealRules = [
    ['.news-list > li, .news-cards > li > .news-card, .step, .route, .facility, .floor-specs > *, .sch-month', ''],
    ['.schedule-grid > :nth-child(odd)', 'left'],
    ['.schedule-grid > :nth-child(even)', 'right'],
    ['.venue, .video-facade, .bubble-wrap, .insta-banner, .floor, .floor-map > img', 'zoom'],
    ['.info-bar__inner, .sns-more, .rules, .guide, .access__map, .access__info, .lead, .floor-lead, .post-body > *', ''],
  ];
  const motionOK = 'IntersectionObserver' in window && !matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (motionOK) {
    revealRules.forEach(([sel, kind]) => document.querySelectorAll(sel).forEach((el) => {
      el.classList.add('reveal');
      if (kind && !el.dataset.reveal) el.dataset.reveal = kind;
    }));
    const targets = document.querySelectorAll('.reveal, .sec-title');
    document.documentElement.classList.add('js-reveal');
    const io = new IntersectionObserver((entries) => {
      entries.forEach((en) => {
        if (!en.isIntersecting) return;
        const el = en.target;
        // 同じ並びの中で何番目か → 少しずつずらして出す（4つごとに戻す）
        const item = el.parentElement && el.parentElement.tagName === 'LI' ? el.parentElement : el;
        const sibs = item.parentElement ? [...item.parentElement.children] : [item];
        const k = sibs.indexOf(item);
        el.style.transitionDelay = (k > 0 ? (k % 4) * 90 : 0) + 'ms';
        el.classList.add('is-in');
        io.unobserve(el);
      });
    }, { rootMargin: '0px 0px -10% 0px' });
    targets.forEach((el) => io.observe(el));
    // 念のため：4秒たっても出ていないもので、画面に入っているものは出す（中身が見えないままにしない）
    setTimeout(() => targets.forEach((el) => { if (el.getBoundingClientRect().top < innerHeight) el.classList.add('is-in'); }), 4000);
  }

  // ---------- スクロールの進み具合（ヘッダー下の帯） ----------
  const bar = document.querySelector('.scroll-bar');
  if (bar) {
    const upd = () => {
      const max = document.documentElement.scrollHeight - innerHeight;
      bar.style.setProperty('--p', max > 0 ? Math.min(1, scrollY / max).toFixed(4) : 0);
    };
    addEventListener('scroll', () => requestAnimationFrame(upd), { passive: true });
    addEventListener('resize', upd);
    upd();
  }

  // ---------- スマホの固定ボタン：下にスクロール中は隠す ----------
  const dock = document.querySelector('.js-dock');
  if (dock) {
    let lastY = scrollY;
    addEventListener('scroll', () => {
      const y = scrollY;
      if (Math.abs(y - lastY) < 8) return;
      dock.classList.toggle('is-hidden', y > lastY && y > 300);
      lastY = y;
    }, { passive: true });
  }

  // ---------- 画像の拡大表示 ----------
  document.addEventListener('click', (e) => {
    const a = e.target.closest('.js-zoom');
    if (!a) return;
    e.preventDefault();
    const box = document.createElement('div');
    box.className = 'zoom';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-label', '画像の拡大表示');
    box.innerHTML = '<img alt=""><button type="button" aria-label="閉じる"><svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 6l12 12M18 6 6 18"/></svg></button>';
    box.querySelector('img').src = a.href;
    box.querySelector('img').alt = a.dataset.caption || '';
    const close = () => { box.remove(); document.removeEventListener('keydown', esc); a.focus(); };
    const esc = (ev) => { if (ev.key === 'Escape') close(); };
    box.addEventListener('click', close);
    document.addEventListener('keydown', esc);
    document.body.appendChild(box);
    box.querySelector('button').focus();
  });
})();
