/* 管理画面の動き */
(function () {
  'use strict';

  // ---------- 変更があれば保存ボタンを赤くし、保存せずに離れるときは確認 ----------
  document.querySelectorAll('form.js-dirty').forEach((form) => {
    // form.id ではなく getAttribute：中に name="id" の入力欄があると form.id がその欄を指してしまうため
    const saveBtns = document.querySelectorAll('[data-save][form="' + form.getAttribute('id') + '"]');
    let dirty = false;
    let leaving = false;
    const mark = () => {
      dirty = true;
      saveBtns.forEach((b) => b.classList.add('is-dirty'));
    };
    form.addEventListener('input', mark);
    form.addEventListener('change', mark);
    form.addEventListener('app:dirty', mark);
    form.addEventListener('submit', () => {
      leaving = true;
      saveBtns.forEach((b) => { b.disabled = true; b.classList.add('is-busy'); });
    });
    // 別のフォーム（削除・ログアウト）を送るときは確認しない
    document.querySelectorAll('form:not(.js-dirty)').forEach((f) => f.addEventListener('submit', () => { leaving = true; }));
    addEventListener('beforeunload', (e) => {
      if (dirty && !leaving) { e.preventDefault(); e.returnValue = ''; }
    });
  });
  const dirtyOf = (el) => {
    const f = el.closest('form.js-dirty');
    if (f) f.dispatchEvent(new Event('app:dirty'));
  };

  // ---------- 削除などの確認 ----------
  document.querySelectorAll('form.js-confirm').forEach((f) => {
    f.addEventListener('submit', (e) => {
      if (!confirm(f.dataset.confirm || 'よろしいですか？')) e.preventDefault();
    });
  });

  // ---------- 並べ替え・外す ----------
  function renumber(list) {
    list.querySelectorAll('.a-slide__no').forEach((n, i) => { n.textContent = i + 1; });
  }
  document.addEventListener('click', (e) => {
    const mv = e.target.closest('.js-move');
    if (mv) {
      const item = mv.closest('li');
      const list = item.parentElement;
      if (mv.dataset.dir === '-1' && item.previousElementSibling) list.insertBefore(item, item.previousElementSibling);
      if (mv.dataset.dir === '1' && item.nextElementSibling) list.insertBefore(item.nextElementSibling, item);
      renumber(list);
      mv.focus();
      dirtyOf(list);
      return;
    }
    const rm = e.target.closest('.js-remove');
    if (rm) {
      const item = rm.closest('li');
      const list = item.parentElement;
      dirtyOf(list);
      item.remove();
      return;
    }
    const rs = e.target.closest('.js-remove-slide');
    if (rs) {
      if (!confirm('このスライドを削除します（保存すると確定します）。よろしいですか？')) return;
      const item = rs.closest('li');
      const list = item.parentElement;
      const form = item.closest('form');
      const h = document.createElement('input');
      h.type = 'hidden';
      h.name = 'delete[]';
      h.value = item.dataset.id;
      form.appendChild(h);
      dirtyOf(list);
      item.remove();
      renumber(list);
    }
  });

  // ---------- 画像を選んだら、その場で見本を出す ----------
  function previewFiles(input, box) {
    box.innerHTML = '';
    [...input.files].forEach((f) => {
      const li = document.createElement('li');
      li.className = 'a-image a-image--new';
      const img = document.createElement('img');
      img.src = URL.createObjectURL(f);
      img.alt = '';
      const cap = document.createElement('span');
      cap.className = 'a-image__name';
      cap.textContent = '追加：' + f.name;
      li.append(img, cap);
      box.appendChild(li);
    });
  }
  function initDrop(drop) {
    const input = drop.querySelector('input[type=file]');
    let box = drop.nextElementSibling;
    if (!box || !box.classList.contains('js-new-preview')) box = null;
    input.addEventListener('change', () => { if (box) previewFiles(input, box); });
    ['dragenter', 'dragover'].forEach((t) => drop.addEventListener(t, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
    ['dragleave', 'drop'].forEach((t) => drop.addEventListener(t, () => drop.classList.remove('is-over')));
    drop.addEventListener('drop', (e) => {
      e.preventDefault();
      if (!e.dataTransfer.files.length) return;
      input.files = e.dataTransfer.files;
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }
  document.querySelectorAll('.js-drop').forEach(initDrop);

  // ---------- 開催スケジュール：月を足す・消す ----------
  // 次の月（「2026-12」→「2027-01」）
  const nextMonth = (ym) => {
    const [y, m] = ym.split('-').map(Number);
    const d = new Date(y, m, 1);
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0');
  };
  let seq = 0;
  document.querySelectorAll('.js-add-month').forEach((btn) => {
    btn.addEventListener('click', () => {
      const panel = btn.closest('.a-panel');
      const list = panel.querySelector('.js-months');
      const tpl = panel.querySelector('.js-month-tpl');
      const key = 'n' + Date.now() + (seq++);
      const box = document.createElement('div');
      box.innerHTML = tpl.innerHTML.replaceAll('__KEY__', key);
      const li = box.firstElementChild;
      // いちばん後ろの月の次の月を入れておく
      const months = [...list.querySelectorAll('input[type=month]')].map((i) => i.value).filter(Boolean).sort();
      const now = new Date();
      li.querySelector('input[type=month]').value = months.length
        ? nextMonth(months[months.length - 1])
        : now.getFullYear() + '-' + String(now.getMonth() + 1).padStart(2, '0');
      list.appendChild(li);
      initDrop(li.querySelector('.js-drop'));
      dirtyOf(list);
      li.querySelector('input[type=month]').focus();
    });
  });
  document.addEventListener('click', (e) => {
    const rm = e.target.closest('.js-remove-month');
    if (!rm) return;
    const li = rm.closest('.a-month');
    const ym = li.querySelector('input[type=month]').value;
    if (!confirm((ym ? ym.replace('-', '年').replace(/-?0?(\d+)$/, '$1') + '月分' : 'この月') + 'を削除します（保存すると確定します）。よろしいですか？')) return;
    const list = li.parentElement;
    dirtyOf(list);
    li.remove();
  });
  // スライド画像の差し替え
  document.querySelectorAll('.a-slide__replace input[type=file]').forEach((input) => {
    input.addEventListener('change', () => {
      if (!input.files[0]) return;
      const img = input.closest('.a-slide__img').querySelector('img');
      img.src = URL.createObjectURL(input.files[0]);
      input.closest('.a-slide__replace').classList.add('is-set');
    });
  });

  // ---------- パスワード：決まりを満たしているかを、入力に合わせて表示 ----------
  const pwTests = {
    len: (v) => v.length >= 8,
    lower: (v) => /[a-z]/.test(v),
    upper: (v) => /[A-Z]/.test(v),
    digit: (v) => /[0-9]/.test(v),
    sym: (v) => /[!-\/:-@\[-`{-~]/.test(v),
    noid: (v, id) => v !== '' && (!id || !v.toLowerCase().includes(id.toLowerCase())),
  };
  document.querySelectorAll('.js-pw').forEach((inp) => {
    const rules = inp.closest('form').querySelector('.js-pw-rules');
    if (!rules) return;
    const check = () => {
      const idInput = inp.form.querySelector('input[name="id"]');
      const id = idInput ? idInput.value : inp.dataset.id;
      rules.querySelectorAll('[data-rule]').forEach((li) => li.classList.toggle('is-ok', pwTests[li.dataset.rule](inp.value, id)));
    };
    inp.addEventListener('input', check);
    check();
  });
  // 入力した文字を表示する
  document.querySelectorAll('.js-pw-show').forEach((cb) => cb.addEventListener('change', () => {
    cb.closest('form').querySelectorAll('input[type=password], input.js-was-pw').forEach((i) => {
      i.classList.add('js-was-pw');
      i.type = cb.checked ? 'text' : 'password';
    });
  }));
  // 「自分で決める」を選んだときだけ入力欄を出す
  document.querySelectorAll('input[name="pw_mode"]').forEach((r) => r.addEventListener('change', () => {
    const box = r.closest('form').querySelector('.js-pw-input');
    const on = r.form.querySelector('.js-pw-input-mode').checked;
    box.hidden = !on;
    box.querySelector('input').required = on;
    if (on) box.querySelector('input').focus();
  }));
  // 表示したパスワードのコピー
  document.querySelectorAll('.js-copy').forEach((b) => b.addEventListener('click', async () => {
    const t = b.parentElement.querySelector('.js-copy-src').textContent;
    try { await navigator.clipboard.writeText(t); b.textContent = 'コピーしました'; } catch (e) { b.textContent = '選んでコピーしてください'; }
  }));
  // 時間のかかる送信：二度押しを防ぐ
  document.querySelectorAll('form.js-busy').forEach((f) => f.addEventListener('submit', () => {
    f.querySelectorAll('button').forEach((b) => { b.disabled = true; b.textContent = '更新しています…'; });
  }));
})();
