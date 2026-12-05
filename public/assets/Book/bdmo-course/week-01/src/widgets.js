/* Week 1 classroom widgets: countdown timer, tick/cross clue grid, truth-teller tester.
   make.py appends this to each deck's data.js. Markup:
   <div data-timer="25"></div>   <div data-grid="id"></div>   <div data-truth="id"></div>        */
window.WIDGETS = M => {
  const el = (tag, cls, html) => { const e = document.createElement(tag); if (cls) e.className = cls; if (html != null) e.innerHTML = html; return e; };
  const bn = s => String(s).replace(/[0-9]/g, d => '০১২৩৪৫৬৭৮৯'[d]);

  document.querySelectorAll('[data-timer]').forEach(box => {
    const total = Number(box.dataset.timer) * 60;
    let left = total, handle = null;
    const face = el('b', 'tm-face'), go = el('button', 'sm', 'শুরু'), re = el('button', 'sm', 'রিসেট');
    const draw = () => {
      face.textContent = bn(String(Math.floor(left / 60)).padStart(2, '0') + ':' + String(left % 60).padStart(2, '0'));
      box.classList.toggle('tm-low', left <= 60);
      go.textContent = handle ? 'থামাও' : 'শুরু';
    };
    const stop = () => { clearInterval(handle); handle = null; };
    go.onclick = () => {
      if (handle) stop();
      else if (left > 0) {
        let end = Date.now() + left * 1000;
        handle = setInterval(() => {
          left = Math.max(0, Math.round((end - Date.now()) / 1000));
          if (!left) { stop(); M.toast('সময় শেষ! কলম রাখো।'); }
          draw();
        }, 250);
      }
      draw();
    };
    re.onclick = () => { stop(); left = total; draw(); };
    box.classList.add('tm');
    box.append(face, go, re);
    draw();
  });

  document.querySelectorAll('[data-grid]').forEach(box => {
    const g = (window.GRIDS || {})[box.dataset.grid];
    if (!g) return;
    const marks = ['', '✗', '✓'];
    const table = el('table', 'cg'), head = el('tr');
    head.append(el('th'));
    g.cols.forEach(c => head.append(el('th', '', c)));
    table.append(head);
    const cells = g.rows.map(r => {
      const tr = el('tr');
      tr.append(el('th', '', r));
      const line = g.cols.map((c, j) => {
        const td = el('td'), b = el('button', 'cg-c', '');
        b.dataset.v = '0';
        b.setAttribute('aria-label', r + ' — ' + c);
        b.onclick = () => { const v = (Number(b.dataset.v) + 1) % 3; b.dataset.v = v; b.textContent = marks[v]; msg.textContent = ''; };
        td.append(b); tr.append(td);
        return b;
      });
      table.append(tr);
      return line;
    });
    const row = el('div', 'row'), msg = el('b', 'cg-msg');
    const test = el('button', 'sm', 'মিলিয়ে দেখো'), clear = el('button', 'sm', 'মুছে ফেলো');
    test.onclick = () => {
      const right = cells.every((line, i) => line.every((b, j) => (b.dataset.v === '2') === (g.sol[i] === j)));
      msg.textContent = right ? 'রহস্যের সমাধান হয়েছে!' : 'এখনো মেলেনি। সূত্রগুলো আবার পড়ো।';
      msg.className = 'cg-msg ' + (right ? 'yes' : 'nope');
      if (right) M.confetti(30); else M.shake(table);
    };
    clear.onclick = () => { cells.flat().forEach(b => { b.dataset.v = '0'; b.textContent = ''; }); msg.textContent = ''; };
    row.append(test, clear, msg);
    box.append(table, row);
  });

  document.querySelectorAll('[data-truth]').forEach(box => {
    const c = (window.TRUTH || {})[box.dataset.truth];
    if (!c) return;
    const kind = c.people.map(() => null);
    const label = v => v === null ? 'ধরে নাও: ?' : v ? 'ধরে নাও: সত্যবাদী' : 'ধরে নাও: মিথ্যাবাদী';
    const msg = el('b', 'cg-msg');
    const rows = c.people.map((p, i) => {
      const r = el('div', 'tt-row'), who = el('p', 'tt-say', '<b>' + p[0] + ':</b> “' + p[1] + '”');
      const b = el('button', 'sm tt-kind', label(null)), res = el('span', 'tt-res');
      b.onclick = () => { kind[i] = kind[i] === null ? true : !kind[i]; b.textContent = label(kind[i]); judge(); };
      r.append(who, b, res); box.append(r);
      return { b, res };
    });
    function judge() {
      if (kind.includes(null)) { msg.textContent = ''; rows.forEach(r => { r.res.textContent = ''; }); return; }
      let all = true;
      rows.forEach((r, i) => {
        const said = c.truth[i](kind), fits = said === kind[i];
        all = all && fits;
        r.res.textContent = (said ? 'কথাটি সত্য হয়' : 'কথাটি মিথ্যা হয়') + (fits ? ' ✓ মিলল' : ' ✗ বিরোধ');
        r.res.className = 'tt-res ' + (fits ? 'yes' : 'nope');
      });
      msg.textContent = all ? 'কোনো বিরোধ নেই। এটি একটি সমাধান!' : 'বিরোধ আছে। অন্য কেস দেখো।';
      msg.className = 'cg-msg ' + (all ? 'yes' : 'nope');
    }
    const reset = el('button', 'sm', 'নতুন করে');
    reset.onclick = () => { kind.fill(null); rows.forEach(r => { r.b.textContent = label(null); }); judge(); };
    const foot = el('div', 'row'); foot.append(reset, msg); box.append(foot);
  });
};
