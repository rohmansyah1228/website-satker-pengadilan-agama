/* Penyusun isi halaman berbasis blok: teks, tabel, gambar, sematan. Tanpa handler inline. */
(function () {
    'use strict';

    const list = document.getElementById('pbList');
    if (!list) return;
    const form = list.closest('form');
    const out = document.getElementById('pbJson');
    const cfg = JSON.parse(document.getElementById('pbConfig').textContent);
    const initial = JSON.parse(document.getElementById('pbData').textContent || '[]');
    const media = list.dataset.media || '/';
    const live = document.getElementById('adminLive');
    const MAX_COLS = 12;
    let dirty = false;
    let seq = 0;

    const say = (m) => { if (live) { live.textContent = ''; setTimeout(() => { live.textContent = m; }, 30); } };
    const nid = () => 'k' + Date.now().toString(36) + (seq++).toString(36);
    const isUrl = (v) => /^(https?:\/\/\S+|\/(?!\/)\S*|www\.\S+)$/i.test(v.trim());

    /** h('tag', {attr}, ...anak) */
    function h(tag, attrs, ...kids) {
        const el = document.createElement(tag);
        Object.entries(attrs || {}).forEach(([k, v]) => {
            if (v === null || v === undefined || v === false) return;
            if (k === 'class') el.className = v;
            else if (k === 'text') el.textContent = v;
            else if (k.startsWith('on') && typeof v === 'function') el.addEventListener(k.slice(2), v);
            else el.setAttribute(k, v === true ? '' : v);
        });
        kids.flat().forEach((c) => { if (c !== null && c !== undefined && c !== false) el.append(c.nodeType ? c : document.createTextNode(String(c))); });
        return el;
    }
    const icon = (n) => h('i', { class: 'bi ' + n, 'aria-hidden': 'true' });
    const iconBtn = (ic, label, fn, cls) => h('button', { type: 'button', class: 'btn btn-sm ' + (cls || 'btn-light border'), title: label, 'aria-label': label, onclick: fn }, icon(ic));
    let fieldSeq = 0;
    function field(label, input, help) {
        const id = input.id || (input.id = 'pbf' + (fieldSeq++));
        return h('div', { class: 'mb-2' }, h('label', { for: id, class: 'form-label small fw-semibold mb-1', text: label }), input, help ? h('div', { class: 'form-text', text: help }) : null);
    }
    function select(opts, val) {
        const s = h('select', { class: 'form-select form-select-sm' });
        Object.entries(opts).forEach(([k, l]) => s.append(h('option', { value: k, selected: k === val }, l)));
        return s;
    }

    // ------------------------------------------------------------ pengenal tautan (cermin PageBlocks::previewUrl)
    function preview(u) {
        let p;
        try { p = new URL(u, location.href); } catch (e) { return null; }
        const host = p.hostname.toLowerCase(), path = p.pathname;
        let m;
        if (host === 'drive.google.com') {
            if ((m = path.match(/\/file\/d\/([\w-]+)/))) return { src: 'https://drive.google.com/file/d/' + m[1] + '/preview', kind: 'Berkas Google Drive' };
            if ((m = path.match(/\/folders\/([\w-]+)/))) return { src: 'https://drive.google.com/embeddedfolderview?id=' + m[1] + '#list', kind: 'Folder Google Drive' };
            const id = p.searchParams.get('id');
            return id ? { src: 'https://drive.google.com/file/d/' + id + '/preview', kind: 'Berkas Google Drive' } : null;
        }
        if (host === 'docs.google.com') {
            if ((m = path.match(/^\/forms\/(?:u\/\d+\/)?d\/(e\/)?([\w-]+)/))) return { src: 'https://docs.google.com/forms/d/' + (m[1] || '') + m[2] + '/viewform?embedded=true', kind: 'Google Form' };
            if ((m = path.match(/^\/(document|spreadsheets|presentation)\/(?:u\/\d+\/)?d\/(e\/)?([\w-]+)/))) {
                const names = { document: 'Google Docs', spreadsheets: 'Google Sheets', presentation: 'Google Slides' };
                const src = m[2] ? 'https://docs.google.com/' + m[1] + '/d/e/' + m[3] + '/' + (m[1] === 'presentation' ? 'embed' : 'pubhtml?widget=true') : 'https://docs.google.com/' + m[1] + '/d/' + m[3] + '/preview';
                return { src, kind: names[m[1]] };
            }
            return null;
        }
        if (/^(www\.|m\.)?youtube\.com$|^youtu\.be$/.test(host)) {
            const id = host === 'youtu.be' ? path.slice(1) : (p.searchParams.get('v') || ((m = path.match(/^\/(?:embed|shorts|live)\/([\w-]+)/)) ? m[1] : ''));
            return /^[\w-]{6,20}$/.test(id) ? { src: 'https://www.youtube-nocookie.com/embed/' + id, kind: 'Video YouTube' } : null;
        }
        if (/\.pdf$/i.test(path)) return { src: p.href, kind: 'Berkas PDF' };
        return null;
    }
    function embedInfo(u) {
        const v = u.trim();
        if (!v) return null;
        const full = /^https?:\/\//i.test(v) || v.startsWith('/') ? v : 'https://' + v;
        if (/^https?:\/\/(www\.)?google\.[a-z.]+\/maps\/embed/i.test(full)) return { src: full, kind: 'Google Maps' };
        return preview(full) || { src: full, kind: 'Halaman website' };
    }

    // ------------------------------------------------------------ cangkang blok
    function shell(type, body, api) {
        const t = cfg.types[type];
        const sum = h('span', { class: 'pb-sum text-secondary small text-truncate' });
        // lencana kecil: tampilan / jenis kolom yang sedang dipakai blok ini (mis. "Tabel", "Angka / Rupiah ×4")
        const badge = h('span', { class: 'pb-badge badge rounded-pill', hidden: true });
        const bodyWrap = h('div', { class: 'pb-body' }, body);
        const handle = h('button', { type: 'button', class: 'btn btn-sm pb-handle', title: 'Seret untuk memindah (atau pakai panah)', 'aria-label': 'Pindahkan blok ' + t.label }, icon('bi-grip-vertical'));
        const collapse = iconBtn('bi-chevron-up', 'Ciutkan/bentangkan', () => {
            const c = el.classList.toggle('pb-collapsed');
            collapse.firstChild.className = 'bi ' + (c ? 'bi-chevron-down' : 'bi-chevron-up');
            collapse.setAttribute('aria-expanded', c ? 'false' : 'true');
            refreshSum();
        });
        collapse.setAttribute('aria-expanded', 'true');

        const insertMenu = h('div', { class: 'dropdown d-inline-block' },
            h('button', { type: 'button', class: 'btn btn-sm btn-light border', 'data-bs-toggle': 'dropdown', 'aria-expanded': 'false', title: 'Sisipkan blok di bawah ini', 'aria-label': 'Sisipkan blok di bawah ini' }, icon('bi-plus-lg')),
            h('ul', { class: 'dropdown-menu dropdown-menu-end' }, Object.entries(cfg.types).map(([k, v]) =>
                h('li', {}, h('button', { type: 'button', class: 'dropdown-item', onclick: () => add(k, {}, el) }, icon(v.icon), ' ', v.label)))));

        const el = h('section', { class: 'pb-block', 'data-type': type, 'aria-label': 'Blok ' + t.label },
            h('div', { class: 'pb-head' },
                handle,
                h('span', { class: 'pb-type' }, icon(t.icon), ' ', h('strong', { text: t.label })),
                badge,
                sum,
                h('div', { class: 'pb-tools' },
                    iconBtn('bi-arrow-up', 'Naikkan', () => move(el, -1)),
                    iconBtn('bi-arrow-down', 'Turunkan', () => move(el, 1)),
                    insertMenu,
                    iconBtn('bi-copy', 'Gandakan', () => { const d = el._pb.get(); delete d.key; if (d.type === 'image') { d.file = null; } add(type, d, el); say('Blok digandakan'); }),
                    collapse,
                    iconBtn('bi-trash', 'Hapus blok', () => remove(el), 'btn-outline-danger'))),
            bodyWrap);
        const refreshSum = () => {
            sum.textContent = api.summary ? api.summary() : '';
            const b = api.badge ? api.badge() : '';
            badge.textContent = b; badge.hidden = !b;
            badge.title = b ? 'Sedang dipakai: ' + b : '';
        };
        el._pb = api;
        el._refresh = refreshSum;

        // seret-lepas memakai pegangan
        handle.addEventListener('pointerdown', () => {
            el.draggable = true;
            editors('detach'); // editor berbasis iframe harus dilepas sebelum blok dipindah
            window.addEventListener('pointerup', () => setTimeout(() => { if (!list.querySelector('.pb-dragging')) editors('attach'); }, 0), { once: true });
        });
        handle.addEventListener('keydown', (e) => {
            if (e.key === 'ArrowUp' || e.key === 'ArrowDown') { e.preventDefault(); move(el, e.key === 'ArrowUp' ? -1 : 1); handle.focus(); }
        });
        el.addEventListener('dragstart', (e) => { el.classList.add('pb-dragging'); e.dataTransfer.effectAllowed = 'move'; try { e.dataTransfer.setData('text/plain', ''); } catch (x) { /* abaikan */ } });
        el.addEventListener('dragend', () => { el.draggable = false; el.classList.remove('pb-dragging'); editors('attach'); dirty = true; renumber(); });
        document.addEventListener('pointerup', () => { if (!el.classList.contains('pb-dragging')) el.draggable = false; });
        refreshSum();
        return el;
    }

    list.addEventListener('dragover', (e) => {
        const dragging = list.querySelector('.pb-dragging');
        if (!dragging) return;
        e.preventDefault();
        const after = [...list.querySelectorAll('.pb-block:not(.pb-dragging)')].find((b) => {
            const r = b.getBoundingClientRect();
            return e.clientY < r.top + r.height / 2;
        });
        if (after) { if (dragging.nextElementSibling !== after) list.insertBefore(dragging, after); }
        else if (list.lastElementChild !== dragging) list.append(dragging);
    });

    const editors = (fn) => [...list.children].forEach((b) => b._editor && b._editor[fn]());
    function move(el, dir) {
        const sib = dir < 0 ? el.previousElementSibling : el.nextElementSibling;
        if (!sib) return;
        editors('detach');
        dir < 0 ? list.insertBefore(el, sib) : list.insertBefore(sib, el);
        editors('attach');
        dirty = true;
        renumber();
        el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
        say('Blok dipindah ke urutan ' + ([...list.children].indexOf(el) + 1));
    }
    function remove(el) {
        if (!window.confirm('Hapus blok ' + cfg.types[el.dataset.type].label.toLowerCase() + ' ini?')) return;
        const next = el.nextElementSibling || el.previousElementSibling;
        if (el._editor && el._editor.detach) el._editor.detach(); // lepas TinyMCE agar tidak tersisa instance 'hantu'
        el.remove();
        dirty = true;
        renumber();
        say('Blok dihapus');
        const f = next ? next.querySelector('.pb-handle') : list.parentElement.querySelector('.pb-add-bottom [data-pb-add]');
        f && f.focus();
    }
    function renumber() {
        const blocks = [...list.children];
        blocks.forEach((b, i) => { b.dataset.no = i + 1; });
        list.classList.toggle('pb-empty', blocks.length === 0);
    }

    // ------------------------------------------------------------ TEKS
    function textBlock(d) {
        const ta = h('textarea', { class: 'form-control', rows: 10, 'aria-label': 'Isi teks' });
        ta.value = d.html || '';
        const wrap = h('div', { class: 'pb-text' }, ta);
        let el = null;
        let api;
        if (window.SatkerEditor) {
            api = window.SatkerEditor.init(ta, { height: 420, sticky: false, onChange: () => { dirty = true; el && el._refresh(); } });
        } else {
            ta.addEventListener('input', () => { dirty = true; });
            api = { getContent: () => ta.value, focus: () => ta.focus(), text: () => ta.value.replace(/<[^>]+>/g, ' '), detach() {}, attach() {} };
        }
        el = shell('text', wrap, {
            get: () => { const html = api.getContent(); const t = document.createElement('div'); t.innerHTML = html; return { type: 'text', html: (t.textContent || '').trim() === '' && !/<(img|iframe|table|hr)/i.test(html) ? '' : html }; },
            summary: () => api.text().trim().slice(0, 80)
        });
        el._focus = () => api.focus();
        el._editor = api;
        return el;
    }

    // ------------------------------------------------------------ TABEL
    function parseTsv(text) {
        const rows = [];
        let row = [], cell = '', q = false;
        const t = text.replace(/\r\n?/g, '\n');
        for (let i = 0; i < t.length; i++) {
            const c = t[i];
            if (q) {
                if (c === '"' && t[i + 1] === '"') { cell += '"'; i++; }
                else if (c === '"') q = false;
                else cell += c;
            } else if (c === '"' && cell === '') q = true;
            else if (c === '\t') { row.push(cell); cell = ''; }
            else if (c === '\n') { row.push(cell); rows.push(row); row = []; cell = ''; }
            else cell += c;
        }
        if (cell !== '' || row.length) { row.push(cell); rows.push(row); }
        return rows.map((r) => r.map((v) => v.trim()));
    }

    // Template tabel siap pakai (kolom + baris awal). Nama template hanya untuk lencana di editor.
    const BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    const thisYear = () => new Date().getFullYear();
    const TABLE_TEMPLATES = {
        keuangan: {
            label: 'Rekap keuangan perkara bulanan',
            hint: 'Kolom: Bulan, Saldo Awal, Masuk, Keluar, Saldo Akhir (Angka) · 12 bulan sudah terisi.',
            heading: () => 'Rekap Laporan Keuangan Perkara ' + thisYear(), note: 'Dalam rupiah', numbered: true,
            cols: [{ label: 'Bulan', kind: 'text' }, { label: 'Saldo Awal', kind: 'number' }, { label: 'Masuk', kind: 'number' }, { label: 'Keluar', kind: 'number' }, { label: 'Saldo Akhir', kind: 'number' }],
            rows: () => BULAN.map((b) => [b])
        },
        anggaran: {
            label: 'Realisasi anggaran (pagu & realisasi)',
            hint: 'Kolom: Uraian, Pagu, Realisasi, Sisa (Angka). Isi baris uraian sesuai DIPA.',
            heading: () => 'Realisasi Anggaran ' + thisYear(), note: 'Dalam rupiah', numbered: true,
            cols: [{ label: 'Uraian', kind: 'text' }, { label: 'Pagu', kind: 'number' }, { label: 'Realisasi', kind: 'number' }, { label: 'Sisa', kind: 'number' }],
            rows: () => [['Belanja Pegawai'], ['Belanja Barang'], ['Belanja Modal']]
        },
        perkara: {
            label: 'Rekap perkara bulanan',
            hint: 'Kolom: Bulan, Sisa Bulan Lalu, Diterima, Diputus, Sisa (Angka) · 12 bulan sudah terisi.',
            heading: () => 'Rekap Perkara ' + thisYear(), note: '', numbered: true,
            cols: [{ label: 'Bulan', kind: 'text' }, { label: 'Sisa Bulan Lalu', kind: 'number' }, { label: 'Diterima', kind: 'number' }, { label: 'Diputus', kind: 'number' }, { label: 'Sisa', kind: 'number' }],
            rows: () => BULAN.map((b) => [b])
        },
        bulanan: {
            label: 'Dokumen per bulan',
            hint: 'Kolom: Bulan, Dokumen (tombol Lihat) · 12 bulan sudah terisi, tinggal tempel tautan.',
            heading: () => '', note: '', numbered: true,
            cols: [{ label: 'Bulan', kind: 'text' }, { label: 'Dokumen', kind: 'link', button: 'Lihat' }],
            rows: () => BULAN.map((b) => [b])
        },
        tahunan: {
            label: 'Dokumen per tahun',
            hint: 'Kolom: Tahun, Uraian, Dokumen (tombol Lihat) · 5 tahun terakhir sudah terisi.',
            heading: () => '', note: '', numbered: true,
            cols: [{ label: 'Tahun', kind: 'text' }, { label: 'Uraian', kind: 'text' }, { label: 'Dokumen', kind: 'link', button: 'Lihat' }],
            rows: () => [0, 1, 2, 3, 4].map((i) => [String(thisYear() - i)])
        },
        daftar: {
            label: 'Daftar dokumen',
            hint: 'Kolom: Uraian, Dokumen (tombol Lihat).',
            heading: () => '', note: '', numbered: true,
            cols: [{ label: 'Uraian', kind: 'text' }, { label: 'Dokumen', kind: 'link', button: 'Lihat' }],
            rows: () => [[''], [''], ['']]
        }
    };

    const isTpl = (k) => typeof k === 'string' && Object.prototype.hasOwnProperty.call(TABLE_TEMPLATES, k);
    // label template hanya dipakai selama susunan kolom (jumlah & jenis) masih sama dengan templatenya
    const tplMatches = (k, cols) => isTpl(k) && TABLE_TEMPLATES[k].cols.length === cols.length && TABLE_TEMPLATES[k].cols.every((c, i) => c.kind === cols[i].kind);

    function tableBlock(d) {
        const st = {
            heading: d.heading || '',
            note: d.note || '',
            template: isTpl(d.template) ? d.template : '',
            numbered: d.numbered !== undefined ? !!d.numbered : true,
            cols: (d.cols && d.cols.length ? d.cols : [{ label: 'Uraian', kind: 'text' }, { label: 'Dokumen', kind: 'link', button: 'Lihat' }])
                .map((c) => ({ label: c.label || '', kind: c.kind === 'link' || c.kind === 'number' ? c.kind : 'text', button: c.button || 'Lihat', open: c.open || 'popup', newtab: c.newtab !== false })),
            rows: (d.rows && d.rows.length ? d.rows : [['', ''], ['', '']]).map((r) => [...r])
        };
        let el = null;
        const fit = () => st.rows.forEach((r) => { while (r.length < st.cols.length) r.push(''); r.length = st.cols.length; });
        fit();

        const heading = h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 200, placeholder: 'mis. Profil Pejabat & Pegawai', value: st.heading, oninput: (e) => { st.heading = e.target.value; dirty = true; el._refresh(); } });
        const note = h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 200, placeholder: 'mis. Dalam rupiah', value: st.note, oninput: (e) => { st.note = e.target.value; dirty = true; } });
        const numbered = h('input', { type: 'checkbox', class: 'form-check-input', id: 'pbn' + nid(), checked: st.numbered, onchange: (e) => { st.numbered = e.target.checked; dirty = true; } });
        const gridWrap = h('div', { class: 'pb-grid-wrap' });

        function markUrl(inp) {
            const v = inp.value.trim();
            inp.classList.toggle('is-invalid', v !== '' && !isUrl(v));
            const pv = v && isUrl(v) ? preview(/^www\./i.test(v) ? 'https://' + v : v) : null;
            inp.title = v === '' ? '' : (pv ? pv.kind + ' — dibuka sebagai pratinjau (popup)' : (isUrl(v) ? 'Tautan biasa' : 'Tautan harus diawali https://'));
        }

        // sama dengan PageBlocks::formatNumber() di server; null = tidak valid
        function fmtNum(v) {
            let s = String(v).replace(/\u00a0/g, ' ').trim();
            if (/^[-—–]$/.test(s)) return '—';
            if (/^(nihil|nil|kosong|tidak ada)$/i.test(s)) return s.toLowerCase().replace(/(^|\s)\S/g, (c) => c.toUpperCase());
            let neg = false, m;
            if ((m = s.match(/^\((.*)\)$/))) { neg = true; s = m[1].trim(); }
            if (/^[-−]/.test(s)) { neg = true; s = s.slice(1).trim(); }
            s = s.replace(/^rp\.?\s*/i, '').replace(/\s+/g, '').replace(/(,-+|,—|\.-+|,)$/, '');
            if (/^\d{1,3}(?:,\d{3}){2,}(?:\.\d{1,4})?$/.test(s)) s = s.replace(/[.,]/g, (c) => (c === ',' ? '.' : ',')); // 1,500,000 (Excel Inggris)
            if (!(m = s.match(/^(\d{1,3}(?:\.\d{3})+|\d+)(?:,(\d{1,4}))?$/))) return null;
            if (/^0\d/.test(m[1]) || (m[1].length > 15 && m[1].indexOf('.') < 0)) return null; // telepon 0821…, NIP/NIK
            if ((m[2] || '').length === 3 && m[1].indexOf('.') < 0) return null; // 1,500: 1,5 atau 1500? biar admin memastikan
            const int = m[1].replace(/\./g, '').replace(/^0+/, '') || '0';
            const dec = (m[2] || '').replace(/0+$/, '');
            const out = int.replace(/\B(?=(\d{3})+(?!\d))/g, '.') + (dec ? ',' + dec : '');
            return (neg && (int !== '0' || dec) ? '-' : '') + out;
        }
        // rapikan isi kolom angka yang valid (yang salah dibiarkan apa adanya & ditandai merah)
        function tidyNumCol(ci) {
            st.rows.forEach((r) => { const v = (r[ci] || '').trim(); const f = v === '' ? null : fmtNum(v); if (f !== null) r[ci] = f; });
        }
        function markNum(inp) {
            const v = inp.value.trim();
            const ok = v === '' || fmtNum(v) !== null;
            inp.classList.toggle('is-invalid', !ok);
            inp.title = ok ? '' : 'Angka tidak valid — periksa titik dan jumlah angka nol, mis. 26.762.500. NIP/NIK/telepon: pilih jenis kolom Teks';
        }

        function pasteInto(r0, c0, text) {
            const data = parseTsv(text);
            if (!data.length) return;
            const width = Math.min(MAX_COLS, c0 + Math.max(...data.map((r) => r.length)));
            while (st.cols.length < width) st.cols.push({ label: 'Kolom ' + (st.cols.length + 1), kind: 'text', button: 'Lihat', open: 'popup', newtab: true });
            while (st.rows.length < r0 + data.length) st.rows.push([]);
            fit();
            data.forEach((r, ri) => r.forEach((v, ci) => { if (c0 + ci < st.cols.length) st.rows[r0 + ri][c0 + ci] = v; }));
            autoLinkCols();
            dirty = true;
            render();
            say(data.length + ' baris ditempel');
        }
        function autoLinkCols() {
            st.cols.forEach((c, ci) => {
                const vals = st.rows.map((r) => (r[ci] || '').trim()).filter(Boolean);
                if (c.kind === 'text' && vals.length && vals.every((v) => /^(https?:\/\/|\/(?!\/))\S+$/i.test(v))) { c.kind = 'link'; c.button = c.button || 'Lihat'; }
                // kolom uang dari Excel (mis. 4.601.000,- atau 37563500) → Angka / Rupiah; tahun (2026) tetap teks
                // (cukup 80% sel berupa angka, agar salah ketik seperti 26.762.5000 tetap ketahuan dan ditandai merah)
                else if (c.kind === 'text' && vals.length >= 2 && vals.filter((v) => fmtNum(v) !== null).length >= Math.ceil(vals.length * 0.8) && vals.some((v) => /[.,]|\d{5}/.test(v)) && vals.some((v) => /\d/.test(v))) c.kind = 'number';
                if (c.kind === 'number') tidyNumCol(ci);
            });
        }

        function render(focus) {
            fit();
            const thead = h('tr', {},
                h('th', { class: 'pb-rownum', scope: 'col' }, '#'),
                st.cols.map((c, ci) => {
                    const lab = h('input', { type: 'text', class: 'form-control form-control-sm fw-semibold', value: c.label, placeholder: 'Judul kolom', 'aria-label': 'Judul kolom ' + (ci + 1), oninput: (e) => { c.label = e.target.value; dirty = true; } });
                    const kind = select({ text: 'Teks', number: 'Angka / Rupiah', link: 'Tombol tautan' }, c.kind);
                    kind.setAttribute('aria-label', 'Jenis kolom ' + (ci + 1));
                    kind.addEventListener('change', () => { c.kind = kind.value; if (c.kind === 'number') tidyNumCol(ci); dirty = true; render(); });
                    const btn = c.kind === 'link' ? h('input', { type: 'text', class: 'form-control form-control-sm', value: c.button, maxlength: 30, placeholder: 'Lihat', 'aria-label': 'Tulisan tombol kolom ' + (ci + 1), title: 'Tulisan pada tombol', oninput: (e) => { c.button = e.target.value; dirty = true; } }) : null;
                    let openOpts = null;
                    if (c.kind === 'link') {
                        c.open = c.open || 'popup';
                        if (c.newtab === undefined) c.newtab = true;
                        const open = select({ popup: 'Tampilkan di halaman ini (popup)', tab: 'Buka di tab baru', same: 'Pindah ke halaman tujuan' }, c.open);
                        open.setAttribute('aria-label', 'Cara membuka tautan kolom ' + (ci + 1));
                        open.title = 'Cara membuka tautan';
                        const nt = h('input', { type: 'checkbox', class: 'form-check-input', id: 'pbnt' + nid(), checked: c.newtab });
                        nt.addEventListener('change', () => { c.newtab = nt.checked; dirty = true; });
                        const ntWrap = h('div', { class: 'form-check small mb-0', hidden: c.open !== 'popup' }, nt, h('label', { class: 'form-check-label', for: nt.id, text: 'Tampilkan tombol "Buka di tab baru"' }));
                        open.addEventListener('change', () => { c.open = open.value; ntWrap.hidden = c.open !== 'popup'; dirty = true; });
                        openOpts = h('div', { class: 'd-flex flex-column gap-1' }, open, ntWrap);
                    }
                    return h('th', { scope: 'col', class: c.kind === 'link' ? 'pb-col-link' : (c.kind === 'number' ? 'pb-col-num' : '') },
                        h('div', { class: 'pb-colhead' }, lab, h('div', { class: 'd-flex gap-1' }, kind, btn), openOpts,
                            h('div', { class: 'pb-coltools' },
                                iconBtn('bi-arrow-left', 'Geser kolom ke kiri', () => { if (ci > 0) { swapCol(ci, ci - 1); } }),
                                iconBtn('bi-arrow-right', 'Geser kolom ke kanan', () => { if (ci < st.cols.length - 1) { swapCol(ci, ci + 1); } }),
                                iconBtn('bi-x-lg', 'Hapus kolom', () => {
                                    if (st.cols.length < 2) return;
                                    if (st.rows.some((r) => (r[ci] || '') !== '') && !window.confirm('Hapus kolom “' + (c.label || ci + 1) + '” beserta isinya?')) return;
                                    st.cols.splice(ci, 1); st.rows.forEach((r) => r.splice(ci, 1)); dirty = true; render();
                                }, 'btn-outline-danger'))));
                }),
                h('th', { class: 'pb-rowtools', scope: 'col' }, h('span', { class: 'visually-hidden', text: 'Aksi baris' })));

            const tbody = h('tbody');
            st.rows.forEach((r, ri) => {
                tbody.append(h('tr', {},
                    h('td', { class: 'pb-rownum' }, String(ri + 1)),
                    st.cols.map((c, ci) => {
                        const inp = c.kind === 'link'
                            ? h('input', { type: 'text', inputmode: 'url', class: 'form-control form-control-sm font-monospace pb-url', value: r[ci] || '', placeholder: 'https://drive.google.com/…', spellcheck: 'false' })
                            : (c.kind === 'number'
                                ? h('input', { type: 'text', inputmode: 'decimal', class: 'form-control form-control-sm text-end pb-num', value: r[ci] || '', spellcheck: 'false' })
                                : h('textarea', { class: 'form-control form-control-sm', rows: 1, placeholder: '' }));
                        if (c.kind === 'text') inp.value = r[ci] || '';
                        inp.setAttribute('aria-label', (c.label || 'Kolom ' + (ci + 1)) + ', baris ' + (ri + 1));
                        inp.dataset.r = ri; inp.dataset.c = ci;
                        inp.addEventListener('input', () => { r[ci] = inp.value; dirty = true; if (c.kind === 'link') markUrl(inp); if (c.kind === 'number') markNum(inp); });
                        if (c.kind === 'number') inp.addEventListener('blur', () => { const f = fmtNum(inp.value); if (f !== null && inp.value.trim() !== '' && f !== inp.value) { inp.value = r[ci] = f; dirty = true; } markNum(inp); });
                        inp.addEventListener('paste', (e) => {
                            const t = (e.clipboardData || window.clipboardData).getData('text');
                            if (/[\t\n]/.test(t.trim())) { e.preventDefault(); pasteInto(ri, ci, t); }
                        });
                        inp.addEventListener('keydown', (e) => {
                            if (e.key === 'Enter' && !e.shiftKey && (c.kind !== 'text' || !e.altKey)) {
                                if (c.kind !== 'text' || e.ctrlKey) {
                                    e.preventDefault();
                                    if (ri === st.rows.length - 1) { st.rows.push(st.cols.map(() => '')); dirty = true; render([ri + 1, ci]); }
                                    else gridWrap.querySelector('[data-r="' + (ri + 1) + '"][data-c="' + ci + '"]').focus();
                                }
                            }
                        });
                        if (c.kind === 'link') markUrl(inp);
                        if (c.kind === 'number') markNum(inp);
                        return h('td', {}, inp);
                    }),
                    h('td', { class: 'pb-rowtools' },
                        iconBtn('bi-arrow-up', 'Naikkan baris ' + (ri + 1), () => { if (ri > 0) { [st.rows[ri - 1], st.rows[ri]] = [st.rows[ri], st.rows[ri - 1]]; dirty = true; render([ri - 1, 0]); } }),
                        iconBtn('bi-arrow-down', 'Turunkan baris ' + (ri + 1), () => { if (ri < st.rows.length - 1) { [st.rows[ri + 1], st.rows[ri]] = [st.rows[ri], st.rows[ri + 1]]; dirty = true; render([ri + 1, 0]); } }),
                        iconBtn('bi-x-lg', 'Hapus baris ' + (ri + 1), () => { st.rows.splice(ri, 1); dirty = true; render(st.rows.length ? [Math.min(ri, st.rows.length - 1), 0] : null); }, 'btn-outline-danger'))));
            });
            gridWrap.replaceChildren(h('table', { class: 'table table-sm table-bordered pb-grid mb-0' }, h('thead', {}, thead), tbody));
            if (focus) { const f = gridWrap.querySelector('[data-r="' + focus[0] + '"][data-c="' + focus[1] + '"]'); f && f.focus(); }
            el && el._refresh();
        }
        function swapCol(a, b) {
            [st.cols[a], st.cols[b]] = [st.cols[b], st.cols[a]];
            st.rows.forEach((r) => { [r[a], r[b]] = [r[b], r[a]]; });
            dirty = true; render();
        }

        // panel tempel dari Excel / Google Sheets
        const pasteArea = h('textarea', { class: 'form-control form-control-sm font-monospace', rows: 5, placeholder: 'Salin sel dari Excel / Google Sheets lalu tempel (Ctrl+V) di sini…' });
        const firstHeader = h('input', { type: 'checkbox', class: 'form-check-input', id: 'pbh' + nid(), checked: true });
        const pastePanel = h('div', { class: 'pb-paste border rounded p-2 mt-2', hidden: true },
            field('Data dari spreadsheet', pasteArea),
            h('div', { class: 'form-check mb-2' }, firstHeader, h('label', { class: 'form-check-label small', for: firstHeader.id, text: 'Baris pertama adalah judul kolom' })),
            h('div', { class: 'd-flex flex-wrap gap-2' },
                h('button', { type: 'button', class: 'btn btn-sm btn-pa-primary', onclick: () => applyPaste(true) }, 'Ganti isi tabel'),
                h('button', { type: 'button', class: 'btn btn-sm btn-outline-success', onclick: () => applyPaste(false) }, 'Tambahkan ke bawah'),
                h('button', { type: 'button', class: 'btn btn-sm btn-link', onclick: () => { pastePanel.hidden = true; } }, 'Batal')));
        function applyPaste(replace) {
            let data = parseTsv(pasteArea.value).filter((r) => r.some((v) => v !== ''));
            if (!data.length) { pasteArea.focus(); return; }
            if (replace) {
                const head = firstHeader.checked ? data.shift() : null;
                const w = Math.min(MAX_COLS, Math.max(...(head ? [head] : []).concat(data).map((r) => r.length)));
                // buang kolom "No" bila penomoran otomatis aktif
                let skip = head && st.numbered && /^no\.?$/i.test(head[0] || '') ? 1 : 0;
                st.template = '';
                st.cols = Array.from({ length: w - skip }, (_, i) => ({ label: head ? (head[i + skip] || '') : 'Kolom ' + (i + 1), kind: 'text', button: 'Lihat' }));
                st.rows = data.map((r) => r.slice(skip, w));
            } else {
                if (firstHeader.checked) data.shift();
                data.forEach((r) => st.rows.push(r.slice(0, st.cols.length)));
            }
            autoLinkCols();
            pasteArea.value = '';
            pastePanel.hidden = true;
            dirty = true;
            render();
            say('Data tabel ditempel: ' + st.rows.length + ' baris');
        }

        // template tabel siap pakai
        const tpl = h('select', { class: 'form-select form-select-sm', 'aria-label': 'Pakai template tabel' },
            h('option', { value: '' }, 'Pilih template…'),
            ...Object.entries(TABLE_TEMPLATES).map(([k, v]) => h('option', { value: k }, v.label)));
        const tplHint = h('div', { class: 'form-text' });
        tplHint.id = 'pbtpl' + nid();
        tpl.setAttribute('aria-describedby', tplHint.id);
        tpl.addEventListener('change', () => {
            const t = isTpl(tpl.value) ? TABLE_TEMPLATES[tpl.value] : null;
            tplHint.textContent = t ? t.hint : '';
        });
        const applyTpl = () => {
            const k = tpl.value, t = isTpl(k) ? TABLE_TEMPLATES[k] : null;
            if (!t) { tpl.focus(); return; }
            const filled = st.rows.some((r) => r.some((v) => String(v || '').trim() !== ''));
            if (filled && !window.confirm('Ganti kolom dan isi tabel ini dengan template "' + t.label + '"? Isi tabel yang sekarang akan dihapus.')) return;
            st.template = k;
            st.cols = t.cols.map((c) => ({ label: c.label, kind: c.kind, button: c.button || 'Lihat', open: 'popup', newtab: true }));
            st.rows = t.rows().map((r) => { const x = [...r]; while (x.length < st.cols.length) x.push(''); return x; });
            st.numbered = t.numbered;
            numbered.checked = t.numbered;
            if (!st.note && t.note) { st.note = t.note; note.value = t.note; }
            if (!st.heading && t.heading) { st.heading = t.heading(); heading.value = st.heading; }
            tpl.value = ''; tplHint.textContent = '';
            dirty = true; render([0, Math.min(1, st.cols.length - 1)]);
            say('Template "' + t.label + '" dipakai — tinggal isi angka/tautannya');
        };
        const tplBar = h('div', { class: 'pb-tpl d-flex flex-wrap align-items-center gap-2 mb-2 p-2 rounded' },
            h('span', { class: 'small fw-semibold text-pa-primary' }, icon('bi-grid-3x3-gap'), ' Template tabel'),
            h('div', { class: 'flex-grow-1', style: 'max-width: 22rem' }, tpl),
            h('button', { type: 'button', class: 'btn btn-sm btn-outline-success', onclick: applyTpl }, 'Pakai template'),
            h('div', { class: 'w-100' }, tplHint));

        const body = h('div', {},
            tplBar,
            h('div', { class: 'row g-2 align-items-end mb-2' },
                h('div', { class: 'col-md-5' }, field('Judul tabel (opsional)', heading)),
                h('div', { class: 'col-md-4' }, field('Keterangan kecil di bawah judul (opsional)', note)),
                h('div', { class: 'col-md-3' }, h('div', { class: 'form-check mb-2' }, numbered, h('label', { class: 'form-check-label small', for: numbered.id, text: 'Nomor urut otomatis (No.)' })))),
            gridWrap,
            h('div', { class: 'd-flex flex-wrap gap-2 mt-2' },
                h('button', { type: 'button', class: 'btn btn-sm btn-outline-success', onclick: () => { st.rows.push(st.cols.map(() => '')); dirty = true; render([st.rows.length - 1, 0]); } }, icon('bi-plus-lg'), ' Baris'),
                h('button', { type: 'button', class: 'btn btn-sm btn-outline-success', onclick: () => {
                    if (st.cols.length >= MAX_COLS) { say('Maksimal ' + MAX_COLS + ' kolom'); return; }
                    st.cols.push({ label: '', kind: 'text', button: 'Lihat' }); dirty = true; render();
                    const ths = gridWrap.querySelectorAll('thead th input'); ths.length && ths[ths.length - 2] && ths[ths.length - 2].focus();
                } }, icon('bi-plus-lg'), ' Kolom'),
                h('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', onclick: () => { pastePanel.hidden = !pastePanel.hidden; if (!pastePanel.hidden) pasteArea.focus(); } }, icon('bi-clipboard-plus'), ' Tempel dari Excel'),
                h('span', { class: 'form-text ms-auto' }, 'Kolom "Angka / Rupiah": tulis 32676000 atau 32.676.000,- — otomatis dirapikan & rata kanan. Kolom "Tombol tautan": isi tautan Google Drive/Docs atau halaman lain.')),
            pastePanel);

        el = shell('table', body, {
            get: () => ({ type: 'table', heading: st.heading, note: st.note, template: tplMatches(st.template, st.cols) ? st.template : '', numbered: st.numbered, cols: st.cols, rows: st.rows }),
            summary: () => (st.heading ? st.heading + ' · ' : '') + st.rows.length + ' baris × ' + st.cols.length + ' kolom',
            badge: () => {
                const n = { number: 0, link: 0 };
                st.cols.forEach((c) => { if (n[c.kind] !== undefined) n[c.kind]++; });
                const p = [];
                if (n.number) p.push('Angka' + (n.number > 1 ? ' ×' + n.number : ''));
                if (n.link) p.push('Tautan' + (n.link > 1 ? ' ×' + n.link : ''));
                return (tplMatches(st.template, st.cols) ? TABLE_TEMPLATES[st.template].label : 'Tabel bebas') + (p.length ? ' · ' + p.join(', ') : '');
            }
        });
        render();
        el._focus = () => heading.focus();
        return el;
    }

    // ------------------------------------------------------------ GAMBAR
    function imageBlock(d) {
        const st = { src: d.src || '', key: nid(), alt: d.alt || '', caption: d.caption || '', link: d.link || '', size: d.size || 'full', align: d.align || 'center' };
        const img = h('img', { class: 'pb-img-preview rounded border', alt: '', hidden: !st.src, src: st.src ? media + st.src : null });
        const empty = h('div', { class: 'pb-img-empty', hidden: !!st.src }, icon('bi-image'), h('span', { text: 'Belum ada gambar' }));
        const file = h('input', { type: 'file', name: 'block_file[' + st.key + ']', accept: 'image/jpeg,image/png,image/webp', class: 'form-control form-control-sm' });
        file.addEventListener('change', () => {
            const f = file.files[0];
            if (!f) return;
            if (f.size > 5 * 1048576) say('Ukuran gambar besar; batas server mungkin terlampaui');
            img.src = URL.createObjectURL(f); img.hidden = false; empty.hidden = true; dirty = true; el._refresh();
            if (!caption.value && !alt.value) alt.value = st.alt = f.name.replace(/\.[^.]+$/, '').replace(/[-_]+/g, ' ');
        });
        const bind = (inp, k) => { inp.addEventListener('input', () => { st[k] = inp.value; dirty = true; el._refresh(); }); return inp; };
        const alt = bind(h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 200, value: st.alt }), 'alt');
        const caption = bind(h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 300, value: st.caption }), 'caption');
        const link = bind(h('input', { type: 'text', inputmode: 'url', class: 'form-control form-control-sm font-monospace', value: st.link, placeholder: 'https://… (opsional)' }), 'link');
        const size = select(cfg.sizes, st.size); size.addEventListener('change', () => { st.size = size.value; dirty = true; });
        const align = select(cfg.aligns, st.align); align.addEventListener('change', () => { st.align = align.value; dirty = true; });

        const body = h('div', { class: 'row g-3' },
            h('div', { class: 'col-md-4' }, h('div', { class: 'pb-img-box' }, img, empty)),
            h('div', { class: 'col-md-8' },
                field(st.src ? 'Ganti gambar' : 'Pilih gambar', file, 'JPG/PNG/WebP. Otomatis diperkecil & dikonversi ke WebP.'),
                field('Teks alternatif (deskripsi gambar)', alt, 'Dibacakan pembaca layar, mis. "Bagan struktur organisasi".'),
                field('Keterangan di bawah gambar (opsional)', caption),
                field('Tautan saat gambar diklik (opsional)', link),
                h('div', { class: 'row g-2' }, h('div', { class: 'col-6' }, field('Ukuran', size)), h('div', { class: 'col-6' }, field('Posisi', align)))));
        const el = shell('image', body, {
            get: () => ({ type: 'image', src: st.src, key: file.files.length ? st.key : '', alt: st.alt, caption: st.caption, link: st.link, size: st.size, align: st.align }),
            summary: () => st.caption || st.alt || (file.files[0] ? file.files[0].name : '')
        });
        el._focus = () => file.focus();
        return el;
    }

    // ------------------------------------------------------------ SEMATAN
    function embedBlock(d) {
        const st = { url: d.url || '', heading: d.heading || '', height: d.height || 640 };
        const badge = h('span', { class: 'badge text-bg-light border ms-1' });
        const frameBox = h('div', { class: 'pb-embed-preview mt-2', hidden: true });
        const url = h('input', { type: 'text', inputmode: 'url', class: 'form-control font-monospace', value: st.url, placeholder: 'https://drive.google.com/file/d/…  atau  https://situs-lain.go.id/halaman', spellcheck: 'false' });
        const heading = h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 200, value: st.heading, placeholder: 'mis. Laporan Keuangan 2026' });
        const height = h('input', { type: 'number', class: 'form-control form-control-sm', min: 200, max: 2000, step: 20, value: st.height });
        const pvBtn = h('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', onclick: () => togglePreview() }, icon('bi-eye'), ' Pratinjau');

        function info() {
            const i = embedInfo(st.url);
            url.classList.toggle('is-invalid', st.url.trim() !== '' && !isUrl(st.url));
            badge.textContent = i && isUrl(st.url) ? i.kind : '';
            badge.hidden = !badge.textContent;
            if (!frameBox.hidden) showPreview();
        }
        function showPreview() {
            const i = embedInfo(st.url);
            if (!i || !isUrl(st.url)) { frameBox.hidden = true; return; }
            const old = frameBox.querySelector('iframe');
            if (old && old.dataset.src === i.src) { old.style.height = Math.min(st.height, 600) + 'px'; return; }
            frameBox.replaceChildren(h('iframe', { src: i.src, 'data-src': i.src, title: 'Pratinjau sematan', loading: 'lazy', style: 'height:' + Math.min(st.height, 600) + 'px', sandbox: 'allow-scripts allow-same-origin allow-forms allow-popups allow-presentation', referrerpolicy: 'strict-origin-when-cross-origin' }),
                h('p', { class: 'form-text mb-0', text: 'Jika kotak di atas kosong atau menampilkan pesan penolakan, situs tersebut tidak mengizinkan ditampilkan di situs lain. Pengunjung tetap mendapat tautan "Buka di tab baru".' }));
        }
        function togglePreview() { frameBox.hidden = !frameBox.hidden; if (!frameBox.hidden) showPreview(); else frameBox.replaceChildren(); }

        url.addEventListener('input', () => { st.url = url.value; dirty = true; info(); el._refresh(); });
        heading.addEventListener('input', () => { st.heading = heading.value; dirty = true; el._refresh(); });
        height.addEventListener('input', () => { st.height = parseInt(height.value, 10) || 640; dirty = true; if (!frameBox.hidden) showPreview(); });

        const urlField = field('Alamat yang disematkan', url, 'Bisa: berkas/folder Google Drive, Google Docs/Sheets/Slides/Form, video YouTube, berkas PDF, Google Maps (alamat "embed"), atau halaman website lain.');
        urlField.querySelector('label').append(badge);
        const body = h('div', {},
            urlField,
            h('div', { class: 'row g-2 align-items-end' },
                h('div', { class: 'col-md-7' }, field('Judul (opsional)', heading)),
                h('div', { class: 'col-6 col-md-3' }, field('Tinggi (piksel)', height)),
                h('div', { class: 'col-6 col-md-2 mb-2' }, pvBtn)),
            frameBox);
        const el = shell('embed', body, {
            get: () => ({ type: 'embed', url: st.url, heading: st.heading, height: st.height }),
            summary: () => st.heading || st.url
        });
        info();
        el._focus = () => url.focus();
        return el;
    }

    // ------------------------------------------------------------ BAGAN STRUKTUR DARI SIMTEPA
    const SIMTEPA_RE = /^https?:\/\/simtepa\.mahkamahagung\.go\.id\/share\/(?:struktur_organisasi|profil_[a-z]+\/(?:html|json))\/([a-f0-9]{32})\/?(?:[?#].*)?$/i;
    function simtepaBlock(d) {
        const allG = Object.keys(cfg.simtepaGroups || {});
        const st = { url: d.url || '', heading: d.heading || '', view: d.view === 'kartu' ? 'kartu' : 'bagan', groups: (d.groups && d.groups.length ? d.groups : allG).slice() };
        st.showF = d.show_fungsional !== false; st.showP = d.show_pelaksana !== false;
        st.bg = d.bg === 'custom' ? 'custom' : 'none'; st.bgSrc = d.bg_src || ''; st.bgKey = nid();
        const bgSel = select({ none: 'Tanpa gambar latar', custom: 'Gambar latar sendiri (unggah, mis. foto gedung kantor)' }, st.bg);
        const bgFile = h('input', { type: 'file', name: 'block_file[' + st.bgKey + ']', accept: 'image/jpeg,image/png,image/webp', class: 'form-control form-control-sm' });
        const bgPrev = h('img', { class: 'img-thumbnail mt-1', style: 'max-height:90px', alt: 'Latar bagan saat ini', hidden: !st.bgSrc, src: st.bgSrc ? (cfg.mediaBase || '/') + st.bgSrc.replace(/^\//, '') : null });
        bgFile.addEventListener('change', () => { const f = bgFile.files[0]; if (f) { bgPrev.src = URL.createObjectURL(f); bgPrev.hidden = false; } dirty = true; });
        const bgFileBox = h('div', {}, field(st.bgSrc ? 'Ganti gambar latar' : 'Pilih gambar latar', bgFile, 'JPG/PNG/WebP, mendatar (mis. 1920×1080). Gambar dibuat agak pudar otomatis agar nama tetap terbaca.'), bgPrev);
        bgSel.addEventListener('change', () => { st.bg = bgSel.value; dirty = true; check(); });
        const chk = (label, key) => {
            const cb = h('input', { type: 'checkbox', class: 'form-check-input', id: 'pbg' + (fieldSeq++), checked: st[key] });
            cb.addEventListener('change', () => { st[key] = cb.checked; dirty = true; });
            return h('div', { class: 'form-check' }, cb, h('label', { class: 'form-check-label small', for: cb.id, text: label }));
        };
        const baganBox = h('div', { class: 'border rounded p-2 mb-2' }, h('div', { class: 'small fw-semibold mb-1', text: 'Kotak kelompok di bagan' }),
            chk('Tampilkan Kelompok Jabatan Fungsional (Panitera Pengganti & Juru Sita)', 'showF'),
            chk('Tampilkan Fungsional & Pelaksana', 'showP'),
            h('div', { class: 'mt-2' }, field('Gambar latar bagan (opsional)', bgSel), bgFileBox));
        const url = h('input', { type: 'text', inputmode: 'url', class: 'form-control font-monospace', value: st.url, placeholder: 'https://simtepa.mahkamahagung.go.id/share/struktur_organisasi/…', spellcheck: 'false' });
        const heading = h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 200, value: st.heading, placeholder: 'mis. Bagan Struktur Organisasi (opsional)' });
        const ok = h('div', { class: 'small text-success mb-2', hidden: true }, icon('bi-check-circle-fill'), ' Tautan dikenali. Nama, foto, pangkat & riwayat diambil otomatis dari SIMTEPA dan diperbarui tiap 6 jam.');
        const view = select({ bagan: 'Bagan struktur organisasi', kartu: 'Kartu pegawai per kelompok (Ketua, Hakim, Pejabat Kepaniteraan, …)' }, st.view);
        const groupsBox = h('div', { class: 'border rounded p-2 mb-2' }, h('div', { class: 'small fw-semibold mb-1', text: 'Kelompok yang ditampilkan' }),
            ...Object.entries(cfg.simtepaGroups || {}).map(([k, l]) => {
                const cb = h('input', { type: 'checkbox', class: 'form-check-input', id: 'pbg' + (fieldSeq++), checked: st.groups.includes(k) });
                cb.addEventListener('change', () => {
                    st.groups = allG.filter((g) => g === k ? cb.checked : st.groups.includes(g));
                    dirty = true;
                });
                return h('div', { class: 'form-check form-check-inline' }, cb, h('label', { class: 'form-check-label small', for: cb.id, text: l }));
            }));
        const list = (v) => (Array.isArray(v) ? v : []).join('\n');
        st.addF = list(d.add_fungsional); st.toP = list(d.to_pelaksana);
        const area = (key, ph) => {
            const t = h('textarea', { class: 'form-control form-control-sm', rows: 3, placeholder: ph, spellcheck: 'false' });
            t.value = st[key];
            t.addEventListener('input', () => { st[key] = t.value; dirty = true; });
            return t;
        };
        const jabBox = h('div', { class: 'border rounded p-2 mb-2' },
            h('div', { class: 'small fw-semibold mb-1', text: 'Jabatan sendiri (opsional)' }),
            h('div', { class: 'row g-2' },
                h('div', { class: 'col-md-6' }, field('Tambahkan ke "Pejabat Fungsional"', area('addF', 'Satu jabatan per baris, mis.\nPranata Komputer\nAnalis Hukum'))),
                h('div', { class: 'col-md-6' }, field('Masukkan ke "Pelaksana / Staf"', area('toP', 'Satu jabatan per baris, mis.\nArsiparis')))),
            h('div', { class: 'form-text', text: 'Cukup awal nama jabatan; huruf besar/kecil tidak berpengaruh. Bawaan Pejabat Fungsional: Panitera Pengganti, Juru Sita (Pengganti), Pranata Komputer, Arsiparis, Pustakawan, Pranata/Analis Keuangan APBN, Pengelola Pengadaan Barang/Jasa, Analis SDM Aparatur, dll.' }));
        // tambahan manual (mis. jabatan kosong yang tidak ada di SIMTEPA)
        st.manual = (Array.isArray(d.manual) ? d.manual : []).map((m) => ({ group: m.group || 'fungsional', group_label: m.group_label || '', jabatan: m.jabatan || '', nama: m.nama || '', pangkat: m.pangkat || '' }));
        const manList = h('div', { class: 'd-flex flex-column gap-2 mb-2' });
        const manRow = (m) => {
            const g = select(Object.assign({}, cfg.simtepaGroups || {}, { lain: 'Kelompok lain (ketik sendiri)…' }), m.group);
            const gl = h('input', { type: 'text', class: 'form-control form-control-sm mt-1' + (m.group === 'lain' && !m.group_label.trim() && m.jabatan.trim() ? ' is-invalid' : ''), maxlength: 80, placeholder: 'Nama kelompok, mis. Fungsional Tertentu', value: m.group_label, 'aria-label': 'Nama kelompok', hidden: m.group !== 'lain', list: 'pbOwnGroups' });
            gl.addEventListener('input', () => { m.group_label = gl.value; gl.classList.toggle('is-invalid', !gl.value.trim() && !!m.jabatan.trim()); dirty = true; refreshOwn(); });
            const inp = (key, ph, label, max) => {
                const x = h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: max, placeholder: ph, value: m[key], 'aria-label': label });
                x.addEventListener('input', () => { m[key] = x.value; dirty = true; });
                return x;
            };
            g.setAttribute('aria-label', 'Kelompok');
            g.addEventListener('change', () => { m.group = g.value; gl.hidden = g.value !== 'lain'; if (!gl.hidden) gl.focus(); dirty = true; });
            const del = h('button', { type: 'button', class: 'btn btn-sm btn-outline-danger', title: 'Hapus baris', 'aria-label': 'Hapus baris' }, icon('bi-x-lg'));
            const row = h('div', { class: 'row g-1 align-items-center pb-2 border-bottom pb-manual' },
                h('div', { class: 'col-sm-5' }, g, gl),
                h('div', { class: 'col-sm-7' }, inp('jabatan', 'Jabatan, mis. Jurusita', 'Jabatan', 120)),
                h('div', { class: 'col-sm-6' }, inp('nama', 'Nama (kosongkan bila jabatan kosong)', 'Nama', 150)),
                h('div', { class: 'col-9 col-sm-5' }, inp('pangkat', 'Pangkat/Gol. (opsional)', 'Pangkat/Golongan', 80)),
                h('div', { class: 'col-3 col-sm-1 text-end' }, del));
            del.addEventListener('click', () => { st.manual.splice(st.manual.indexOf(m), 1); row.remove(); dirty = true; });
            return row;
        };
        // usulan nama kelompok yang sudah diketik (agar baris berikutnya tinggal pilih)
        let ownList = document.getElementById('pbOwnGroups');
        if (!ownList) { ownList = h('datalist', { id: 'pbOwnGroups' }); document.body.append(ownList); }
        function refreshOwn() {
            const seen = new Set();
            const names = [...document.querySelectorAll('[aria-label="Nama kelompok"]')].map((x) => x.value.trim())
                .filter((v) => v && !seen.has(v.toLowerCase()) && seen.add(v.toLowerCase()));
            ownList.replaceChildren(...names.map((n) => h('option', { value: n })));
        }
        st.manual.forEach((m) => manList.append(manRow(m)));
        setTimeout(refreshOwn, 0);
        const manAdd = h('button', { type: 'button', class: 'btn btn-sm btn-outline-success', onclick: () => {
            if (st.manual.length >= 50) { alert('Maksimal 50 baris tambahan.'); return; }
            const last = st.manual[st.manual.length - 1];
            const m = { group: last ? last.group : 'fungsional', group_label: last ? last.group_label : '', jabatan: '', nama: '', pangkat: '' }; // ikut kelompok baris sebelumnya
            st.manual.push(m); const r = manRow(m); manList.append(r); r.querySelector('input').focus(); dirty = true;
        } }, icon('bi-plus-lg'), ' Tambah baris');
        const manBox = h('div', { class: 'border rounded p-2 mb-2' },
            h('div', { class: 'small fw-semibold mb-1', text: 'Tambahan manual (opsional)' }),
            h('div', { class: 'form-text mt-0 mb-2', text: 'Untuk jabatan yang tidak ada di SIMTEPA, mis. Jurusita yang sedang kosong (belum ada pejabatnya). Nama dikosongkan → kartu bertuliskan "Kosong". Tampil di akhir kelompoknya. Pilih "Kelompok lain" untuk membuat kelompok sendiri, mis. Fungsional Tertentu (tampil setelah kelompok bawaan).' }),
            manList, manAdd);
        function check() {
            const good = SIMTEPA_RE.test(st.url.trim());
            url.classList.toggle('is-invalid', st.url.trim() !== '' && !good);
            ok.hidden = !good;
            groupsBox.hidden = st.view !== 'kartu';
            jabBox.hidden = st.view !== 'kartu';
            manBox.hidden = st.view !== 'kartu';
            baganBox.hidden = st.view === 'kartu';
            bgFileBox.hidden = st.bg !== 'custom';
        }
        url.addEventListener('input', () => { st.url = url.value; dirty = true; check(); el._refresh(); });
        heading.addEventListener('input', () => { st.heading = heading.value; dirty = true; el._refresh(); });
        view.addEventListener('change', () => { st.view = view.value; dirty = true; check(); el._refresh(); });
        const body = h('div', {},
            field('Tautan struktur organisasi SIMTEPA', url, 'Buka SIMTEPA → Struktur Organisasi → salin tautan bagikan (share). Tautan profil SIMTEPA satker yang sama juga bisa dipakai. Tampilan menyesuaikan sendiri bila ada mutasi/pegawai baru di SIMTEPA.'),
            ok,
            field('Tampilan', view),
            groupsBox,
            jabBox,
            manBox,
            baganBox,
            field('Judul (opsional)', heading));
        const el = shell('simtepa', body, {
            get: () => ({ type: 'simtepa', url: st.url.trim(), heading: st.heading, view: st.view, groups: st.groups, show_fungsional: st.showF, show_pelaksana: st.showP, bg: st.bg, bg_src: st.bgSrc, bg_key: bgFile.files.length ? st.bgKey : '',
                add_fungsional: st.addF.split('\n').map((x) => x.trim()).filter(Boolean), to_pelaksana: st.toP.split('\n').map((x) => x.trim()).filter(Boolean),
                manual: st.manual.filter((m) => m.jabatan.trim()).map((m) => ({ group: m.group, group_label: m.group === 'lain' ? m.group_label.trim() : '', jabatan: m.jabatan.trim(), nama: m.nama.trim(), pangkat: m.pangkat.trim() })) }),
            summary: () => (st.view === 'kartu' ? 'Kartu pegawai' : 'Bagan struktur') + (st.heading ? ' · ' + st.heading : ''),
            badge: () => 'Tampilan: ' + (st.view === 'kartu' ? 'Kartu pegawai' : 'Bagan')
        });
        check();
        el._focus = () => url.focus();
        return el;
    }

    // ------------------------------------------------------------ ARSIP BULANAN (tahun × baris × 12 bulan)
    const MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    function monthlyBlock(d) {
        const blank = () => ({ label: '', links: Array(12).fill('') });
        const st = {
            year: parseInt(d.year, 10) || new Date().getFullYear(),
            heading: d.heading || '',
            open: d.open || 'popup',
            layout: d.layout === 'table' ? 'table' : 'cards',
            rows: (d.rows && d.rows.length ? d.rows : [blank()]).map((r) => ({ label: r.label || '', links: Array.from({ length: 12 }, (_, i) => ((r.links || [])[i] || '')) }))
        };
        const year = h('input', { type: 'number', class: 'form-control form-control-sm', min: 2000, max: 2100, value: st.year });
        const heading = h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 200, value: st.heading });
        const open = select({ popup: 'Tampilkan di halaman ini (popup)', tab: 'Buka di tab baru', same: 'Pindah ke halaman tujuan' }, st.open);
        const layout = select({ cards: 'Kartu per bulan', table: 'Tabel (bulan ke bawah)' }, st.layout);
        layout.addEventListener('change', () => { st.layout = layout.value; dirty = true; el._refresh(); });
        const rowsBox = h('div', { class: 'pb-monthly-rows' });
        const count = h('span', { class: 'badge text-bg-light border' });
        const setPh = () => { heading.placeholder = 'Kosongkan = "Arsip Terjadwal ' + st.year + '"'; };
        const markUrl = (inp) => { const v = inp.value.trim(); inp.classList.toggle('is-invalid', v !== '' && !isUrl(v)); inp.classList.toggle('is-valid', v !== '' && isUrl(v)); };
        const updCount = () => {
            let n = 0;
            st.rows.forEach((r) => r.links.forEach((u) => { if (u.trim()) n++; }));
            count.textContent = n + ' / ' + (st.rows.length * 12) + ' bulan terisi';
        };
        function render(focusRow) {
            rowsBox.replaceChildren(...st.rows.map((r, ri) => {
                const lab = h('input', { type: 'text', class: 'form-control form-control-sm fw-semibold', maxlength: 120, value: r.label, placeholder: 'Nama baris, mis. SERAPAN 01', 'aria-label': 'Nama baris ' + (ri + 1) });
                lab.addEventListener('input', () => { r.label = lab.value; dirty = true; el._refresh(); });
                const grid = h('div', { class: 'row g-2' }, MONTHS.map((mn, mi) => {
                    const inp = h('input', { type: 'text', inputmode: 'url', class: 'form-control form-control-sm font-monospace', value: r.links[mi], placeholder: 'https://…', spellcheck: 'false' });
                    inp.id = 'pbm' + (fieldSeq++);
                    inp.addEventListener('input', () => { r.links[mi] = inp.value.trim(); markUrl(inp); dirty = true; updCount(); });
                    // tempel beberapa tautan sekaligus (satu per baris / kolom Excel) → diisi mulai bulan ini
                    inp.addEventListener('paste', (e) => {
                        const t = (e.clipboardData || window.clipboardData).getData('text');
                        const parts = t.split(/[\r\n\t]+/).map((x) => x.trim()).filter(Boolean);
                        if (parts.length < 2) return;
                        e.preventDefault();
                        parts.slice(0, 12 - mi).forEach((x, k) => { r.links[mi + k] = x; });
                        dirty = true;
                        render();
                        say(Math.min(parts.length, 12 - mi) + ' tautan ditempel mulai ' + mn);
                    });
                    markUrl(inp);
                    return h('div', { class: 'col-6 col-md-4 col-xl-3' }, h('label', { class: 'form-label small mb-0', for: inp.id, text: mn }), inp);
                }));
                const swap = (a, b2) => { if (b2 < 0 || b2 >= st.rows.length) return; [st.rows[a], st.rows[b2]] = [st.rows[b2], st.rows[a]]; dirty = true; render(); };
                const tools = h('div', { class: 'd-flex gap-1 flex-shrink-0' },
                    iconBtn('bi-arrow-up', 'Naikkan baris', () => swap(ri, ri - 1)),
                    iconBtn('bi-arrow-down', 'Turunkan baris', () => swap(ri, ri + 1)),
                    iconBtn('bi-trash', 'Hapus baris', () => {
                        if (!window.confirm('Hapus baris ' + (r.label || (ri + 1)) + '?')) return;
                        st.rows.splice(ri, 1);
                        if (!st.rows.length) st.rows.push(blank());
                        dirty = true; render(); el._refresh();
                    }, 'btn-outline-danger'));
                const box = h('div', { class: 'pb-monthly-row border rounded p-2 mb-2 bg-light-subtle' }, h('div', { class: 'd-flex gap-2 mb-2' }, lab, tools), grid);
                if (focusRow === ri) setTimeout(() => lab.focus(), 0);
                return box;
            }));
            updCount();
        }
        year.addEventListener('input', () => { st.year = parseInt(year.value, 10) || new Date().getFullYear(); setPh(); dirty = true; el._refresh(); });
        heading.addEventListener('input', () => { st.heading = heading.value; dirty = true; el._refresh(); });
        open.addEventListener('change', () => { st.open = open.value; dirty = true; });
        const addRow = h('button', { type: 'button', class: 'btn btn-sm btn-outline-success', onclick: () => { st.rows.push(blank()); dirty = true; render(st.rows.length - 1); el._refresh(); } }, icon('bi-plus-lg'), ' Tambah baris');
        const body = h('div', {},
            h('div', { class: 'row g-2' },
                h('div', { class: 'col-6 col-md-2' }, field('Tahun', year)),
                h('div', { class: 'col-12 col-md-4 order-md-0' }, field('Label (opsional)', heading)),
                h('div', { class: 'col-6 col-md-3' }, field('Tampilan', layout)),
                h('div', { class: 'col-6 col-md-3' }, field('Saat bulan diklik', open))),
            h('div', { class: 'd-flex justify-content-between align-items-center mb-1' }, h('span', { class: 'small fw-semibold', text: 'Baris & tautan dokumen per bulan' }), count),
            rowsBox,
            h('div', { class: 'd-flex flex-wrap align-items-center gap-2' }, addRow,
                h('span', { class: 'form-text m-0', text: 'Bulan yang tautannya kosong tampil "Menunggu Publikasi". Tip: salin 12 tautan dari Excel (satu kolom) lalu tempel di kotak Januari.' })));
        setPh();
        render();
        const el = shell('monthly', body, {
            get: () => ({ type: 'monthly', year: st.year, heading: st.heading, open: st.open, layout: st.layout, rows: st.rows }),
            summary: () => (st.heading || 'Arsip Terjadwal') + ' ' + st.year + (st.rows.some((r) => r.label) ? ' · ' + st.rows.map((r) => r.label).filter(Boolean).join(', ') : ''),
            badge: () => (st.layout === 'table' ? 'Tampilan: Tabel' : 'Tampilan: Kartu')
        });
        el._focus = () => { const f = rowsBox.querySelector('input'); f && f.focus(); };
        return el;
    }

    // ------------------------------------------------------------ daftar unduhan
    const adminMeta = (() => { try { return JSON.parse(document.querySelector('meta[name="satker-admin"]').content); } catch (e) { return {}; } })();
    async function uploadFile(file) {
        const fd = new FormData();
        fd.append('file', file, file.name);
        const tok = document.querySelector('input[name="' + (adminMeta.csrfName || 'csrf_test_name') + '"]');
        if (tok) fd.append(tok.name, tok.value);
        const r = await fetch((adminMeta.base || '/') + 'editor/berkas', { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        let j = {};
        try { j = await r.json(); } catch (e) { /* abaikan */ }
        if (j.csrf) document.querySelectorAll('input[name="' + j.csrf.name + '"]').forEach((i) => { i.value = j.csrf.hash; });
        if (!r.ok || j.error) throw new Error(j.error || ('Unggah gagal (' + r.status + ')'));
        return j;
    }
    const ACCEPT = '.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.rtf';
    const fmtSize = (n) => n >= 1048576 ? (n / 1048576).toFixed(1).replace('.', ',') + ' MB' : Math.max(1, Math.round(n / 1024)) + ' KB';

    function downloadsBlock(d) {
        const blank = () => ({ name: '', note: '', file: '', url: '', info: '' });
        const mapItem = (it) => ({ name: it.name || '', note: it.note || '', file: it.file || '', url: it.url || '', info: it.file ? 'Berkas terunggah' : '' });
        const srcTabs = d.tabs && d.tabs.length ? d.tabs : [{ label: '', items: d.items || [] }];
        const st = {
            heading: d.heading || '',
            search: d.search === undefined ? true : !!d.search,
            tabs: srcTabs.map((t) => ({ label: t.label || '', items: (t.items && t.items.length ? t.items : [blank()]).map(mapItem) }))
        };
        const heading = h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 200, value: st.heading, placeholder: 'mis. Formulir & Panduan Layanan' });
        const search = h('input', { type: 'checkbox', class: 'form-check-input', checked: st.search });
        search.id = 'pbs' + (fieldSeq++);
        const tabsBox = h('div', {});
        const count = h('span', { class: 'badge text-bg-light border' });
        const allItems = () => st.tabs.flatMap((t) => t.items);
        const updCount = () => { const a = allItems(); count.textContent = a.filter((it) => it.file || it.url).length + ' berkas siap' + (st.tabs.length > 1 ? ' · ' + st.tabs.length + ' tab' : ''); };

        function itemRow(tab, it, ri, focus) {
            const name = h('input', { type: 'text', class: 'form-control form-control-sm fw-semibold', maxlength: 200, value: it.name, placeholder: 'Nama berkas, mis. Formulir Cerai Gugat', 'aria-label': 'Nama berkas ' + (ri + 1) });
            name.addEventListener('input', () => { it.name = name.value; dirty = true; el._refresh(); });
            const note = h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 300, value: it.note, placeholder: 'Keterangan (opsional)', 'aria-label': 'Keterangan berkas ' + (ri + 1) });
            note.addEventListener('input', () => { it.note = note.value; dirty = true; });
            const url = h('input', { type: 'text', inputmode: 'url', class: 'form-control form-control-sm font-monospace', value: it.url, placeholder: 'atau tempel tautan Google Drive / https://…', spellcheck: 'false', 'aria-label': 'Tautan berkas ' + (ri + 1) });
            url.addEventListener('input', () => { it.url = url.value.trim(); url.classList.toggle('is-invalid', it.url !== '' && !isUrl(it.url)); dirty = true; updCount(); });
            const status = h('span', { class: 'small ' + (it.file ? 'text-success' : 'text-secondary') }, it.file ? [icon('bi-check-circle-fill'), ' ', it.info || 'Berkas terunggah'] : 'Belum ada berkas');
            const pick = h('input', { type: 'file', accept: ACCEPT, hidden: true });
            const upBtn = h('button', { type: 'button', class: 'btn btn-sm btn-outline-success', onclick: () => pick.click() }, icon('bi-upload'), it.file ? ' Ganti berkas' : ' Unggah berkas');
            const clearBtn = it.file ? h('button', { type: 'button', class: 'btn btn-sm btn-link text-danger p-0', onclick: () => { it.file = ''; it.info = ''; dirty = true; render(); } }, 'lepas') : null;
            pick.addEventListener('change', async () => {
                const f = pick.files[0];
                if (!f) return;
                upBtn.disabled = true;
                status.className = 'small text-secondary';
                status.textContent = 'Mengunggah ' + f.name + '…';
                try {
                    const j = await uploadFile(f);
                    it.file = j.uuid; it.url = '';
                    it.info = f.name + ' · ' + fmtSize(j.size);
                    if (!it.name.trim()) it.name = j.name.replace(/[_-]+/g, ' ');
                    dirty = true; render(); el._refresh();
                    say('Berkas ' + f.name + ' terunggah');
                } catch (e) {
                    upBtn.disabled = false;
                    status.className = 'small text-danger';
                    status.textContent = e.message;
                }
            });
            const swap = (a, b2) => { if (b2 < 0 || b2 >= tab.items.length) return; [tab.items[a], tab.items[b2]] = [tab.items[b2], tab.items[a]]; dirty = true; render(); };
            const tools = h('div', { class: 'd-flex gap-1 flex-shrink-0' },
                iconBtn('bi-arrow-up', 'Naikkan', () => swap(ri, ri - 1)),
                iconBtn('bi-arrow-down', 'Turunkan', () => swap(ri, ri + 1)),
                iconBtn('bi-trash', 'Hapus baris', () => {
                    if ((it.name || it.file) && !window.confirm('Hapus ' + (it.name || 'baris ' + (ri + 1)) + ' dari daftar?')) return;
                    tab.items.splice(ri, 1);
                    if (!tab.items.length) tab.items.push(blank());
                    dirty = true; render(); el._refresh();
                }, 'btn-outline-danger'));
            const box = h('div', { class: 'border rounded p-2 mb-2 bg-white' },
                h('div', { class: 'd-flex gap-2 mb-2 align-items-center' }, h('span', { class: 'badge text-bg-secondary', text: String(ri + 1) }), name, tools),
                h('div', { class: 'row g-2 align-items-center' },
                    h('div', { class: 'col-md-5' }, note),
                    h('div', { class: 'col-md-7 d-flex flex-wrap align-items-center gap-2' }, upBtn, pick, status, clearBtn),
                    it.file ? null : h('div', { class: 'col-12' }, url)));
            if (focus) setTimeout(() => name.focus(), 0);
            return box;
        }

        function tabBox(tab, ti, focus) {
            const multi = st.tabs.length > 1;
            const label = h('input', { type: 'text', class: 'form-control form-control-sm fw-semibold', maxlength: 80, value: tab.label,
                placeholder: multi ? 'Nama tab, mis. Contoh Format Gugatan' : 'Nama tab (opsional; isi bila ingin beberapa tab)', 'aria-label': 'Nama tab ' + (ti + 1) });
            label.addEventListener('input', () => { tab.label = label.value; dirty = true; el._refresh(); });
            const swapTab = (a, b2) => { if (b2 < 0 || b2 >= st.tabs.length) return; [st.tabs[a], st.tabs[b2]] = [st.tabs[b2], st.tabs[a]]; dirty = true; render(); };
            const tools = multi ? h('div', { class: 'd-flex gap-1 flex-shrink-0' },
                iconBtn('bi-arrow-left', 'Geser tab ke kiri', () => swapTab(ti, ti - 1)),
                iconBtn('bi-arrow-right', 'Geser tab ke kanan', () => swapTab(ti, ti + 1)),
                iconBtn('bi-x-lg', 'Hapus tab', () => {
                    const n = tab.items.filter((it) => it.name || it.file || it.url).length;
                    if (!window.confirm('Hapus tab ' + (tab.label || (ti + 1)) + (n ? ' beserta ' + n + ' berkasnya' : '') + '?')) return;
                    st.tabs.splice(ti, 1); dirty = true; render(); el._refresh();
                }, 'btn-outline-danger')) : null;
            const rows = h('div', {}, tab.items.map((it, ri) => itemRow(tab, it, ri, focus === ri)));
            const addRow = h('button', { type: 'button', class: 'btn btn-sm btn-outline-success', onclick: () => { tab.items.push(blank()); dirty = true; render(); setTimeout(() => { const ins = tabsBox.children[ti].querySelectorAll('input.fw-semibold'); ins[ins.length - 1].focus(); }, 0); } }, icon('bi-plus-lg'), ' Tambah berkas');
            const multiPick = h('input', { type: 'file', accept: ACCEPT, multiple: true, hidden: true });
            const addMany = h('button', { type: 'button', class: 'btn btn-sm btn-outline-secondary', onclick: () => multiPick.click() }, icon('bi-files'), ' Unggah banyak sekaligus');
            const multiStatus = h('span', { class: 'small text-secondary' });
            multiPick.addEventListener('change', async () => {
                const fs = [...multiPick.files];
                multiPick.value = '';
                if (!fs.length) return;
                tab.items = tab.items.filter((it) => it.name || it.file || it.url);
                let ok = 0;
                for (const f of fs) {
                    multiStatus.className = 'small text-secondary';
                    multiStatus.textContent = 'Mengunggah ' + (ok + 1) + '/' + fs.length + ': ' + f.name + '…';
                    try {
                        const j = await uploadFile(f);
                        tab.items.push({ name: j.name.replace(/[_-]+/g, ' '), note: '', file: j.uuid, url: '', info: f.name + ' · ' + fmtSize(j.size) });
                        ok++;
                    } catch (e) {
                        multiStatus.className = 'small text-danger';
                        multiStatus.textContent = f.name + ': ' + e.message;
                        await new Promise((r) => setTimeout(r, 1500));
                    }
                }
                if (!tab.items.length) tab.items.push(blank());
                dirty = true; render(); el._refresh();
                say(ok + ' berkas terunggah ke tab ' + (tab.label || (ti + 1)));
            });
            return h('div', { class: 'pb-dl-tab border rounded p-2 mb-3' + (multi ? ' border-success-subtle bg-success-subtle bg-opacity-25' : ' bg-light-subtle') },
                h('div', { class: 'd-flex gap-2 mb-2 align-items-center' }, h('span', { class: 'small fw-semibold text-nowrap', text: multi ? 'Tab ' + (ti + 1) : 'Tab' }), label, tools),
                rows,
                h('div', { class: 'd-flex flex-wrap align-items-center gap-2' }, addRow, addMany, multiPick, multiStatus));
        }

        function render() {
            tabsBox.replaceChildren(...st.tabs.map((t, ti) => tabBox(t, ti)));
            updCount();
        }
        heading.addEventListener('input', () => { st.heading = heading.value; dirty = true; el._refresh(); });
        search.addEventListener('change', () => { st.search = search.checked; dirty = true; });
        const addTab = h('button', { type: 'button', class: 'btn btn-sm btn-success', onclick: () => {
            if (st.tabs.length >= 12) { window.alert('Maksimal 12 tab per blok.'); return; }
            st.tabs.push({ label: '', items: [blank()] }); dirty = true; render(); el._refresh();
            setTimeout(() => { const last = tabsBox.lastElementChild; last.scrollIntoView({ block: 'center', behavior: 'smooth' }); last.querySelector('input').focus(); }, 0);
        } }, icon('bi-folder-plus'), ' Tambah tab');
        const body = h('div', {},
            h('div', { class: 'row g-2 align-items-end' },
                h('div', { class: 'col-md-8' }, field('Judul daftar (opsional)', heading)),
                h('div', { class: 'col-md-4' }, h('div', { class: 'form-check mb-2' }, search, h('label', { class: 'form-check-label small', for: search.id, text: 'Tampilkan kotak pencarian' })))),
            h('div', { class: 'd-flex justify-content-between align-items-center mb-1' }, h('span', { class: 'small fw-semibold', text: 'Tab & berkas' }), count),
            tabsBox,
            h('div', { class: 'd-flex flex-wrap align-items-center gap-2' }, addTab,
                h('span', { class: 'form-text m-0', text: 'Buat beberapa tab, mis. Formulir Layanan PTSP | Contoh Format Gugatan | Tutorial e-Court.' })),
            h('div', { class: 'form-text', text: 'PDF, Word, Excel, PowerPoint, ODT/ODS, atau RTF, maks. 20 MB per berkas. PDF dibuka di peramban; berkas lain langsung terunduh. Bisa juga memakai tautan Google Drive.' }));
        render();
        const el = shell('downloads', body, {
            get: () => ({ type: 'downloads', heading: st.heading, search: st.search,
                tabs: st.tabs.map((t) => ({ label: t.label, items: t.items.map((it) => ({ name: it.name, note: it.note, file: it.file, url: it.url })) })) }),
            summary: () => (st.heading || 'Daftar Unduhan') + ' · ' + (st.tabs.length > 1 ? st.tabs.map((t) => t.label || '?').join(' | ') + ' · ' : '') + allItems().filter((it) => it.name).length + ' berkas'
        });
        el._focus = () => { const f = tabsBox.querySelector('input'); f && f.focus(); };
        return el;
    }

    // ------------------------------------------------------------ kartu tautan
    function linksBlock(d) {
        const blank = () => ({ title: '', url: '', note: '' });
        const st = {
            heading: d.heading || '',
            groups: (d.groups && d.groups.length ? d.groups : [{ label: '', items: [] }]).map((g) => ({ label: g.label || '', items: (g.items && g.items.length ? g.items : [blank()]).map((it) => ({ title: it.title || '', url: it.url || '', note: it.note || '' })) }))
        };
        const heading = h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 200, value: st.heading, placeholder: 'Judul (opsional)' });
        heading.addEventListener('input', () => { st.heading = heading.value; dirty = true; el._refresh(); });
        const box = h('div', {});
        const count = h('span', { class: 'badge text-bg-light border' });
        const all = () => st.groups.flatMap((g) => g.items);
        const updCount = () => { count.textContent = all().filter((it) => it.title && it.url).length + ' kartu' + (st.groups.length > 1 ? ' · ' + st.groups.length + ' kelompok' : ''); };

        function row(g, it, ri) {
            const title = h('input', { type: 'text', class: 'form-control form-control-sm fw-semibold', maxlength: 150, value: it.title, placeholder: 'Judul kartu, mis. Keadaan Perkara', 'aria-label': 'Judul kartu ' + (ri + 1) });
            title.addEventListener('input', () => { it.title = title.value; dirty = true; updCount(); el._refresh(); });
            const url = h('input', { type: 'text', inputmode: 'url', class: 'form-control form-control-sm font-monospace', value: it.url, placeholder: '/informasi/keadaan-perkara atau https://…', spellcheck: 'false', 'aria-label': 'Tautan kartu ' + (ri + 1) });
            url.addEventListener('input', () => { it.url = url.value.trim(); url.classList.toggle('is-invalid', it.url !== '' && !isUrl(it.url)); dirty = true; updCount(); });
            const note = h('input', { type: 'text', class: 'form-control form-control-sm', maxlength: 150, value: it.note, placeholder: 'Keterangan (kosongkan = otomatis dari Arsip Bulanan)', 'aria-label': 'Keterangan kartu ' + (ri + 1) });
            note.addEventListener('input', () => { it.note = note.value; dirty = true; });
            const swap = (a, b2) => { if (b2 < 0 || b2 >= g.items.length) return; [g.items[a], g.items[b2]] = [g.items[b2], g.items[a]]; dirty = true; render(); };
            const tools = h('div', { class: 'd-flex gap-1 flex-shrink-0' },
                iconBtn('bi-arrow-up', 'Naikkan kartu ' + (ri + 1), () => swap(ri, ri - 1)),
                iconBtn('bi-arrow-down', 'Turunkan kartu ' + (ri + 1), () => swap(ri, ri + 1)),
                iconBtn('bi-trash', 'Hapus kartu ' + (ri + 1), () => { g.items.splice(ri, 1); if (!g.items.length) g.items.push(blank()); dirty = true; render(); el._refresh(); }, 'btn-outline-danger'));
            return h('div', { class: 'border rounded p-2 mb-2 bg-white' },
                h('div', { class: 'd-flex gap-2 mb-2 align-items-center' }, h('span', { class: 'badge text-bg-secondary', text: String(ri + 1) }), title, tools),
                h('div', { class: 'row g-2' }, h('div', { class: 'col-md-6' }, url), h('div', { class: 'col-md-6' }, note)));
        }

        function group(g, gi) {
            const multi = st.groups.length > 1;
            const label = h('input', { type: 'text', class: 'form-control form-control-sm fw-semibold', maxlength: 80, value: g.label, placeholder: 'Nama kelompok, mis. Perkara (opsional)', 'aria-label': 'Nama kelompok ' + (gi + 1) });
            label.addEventListener('input', () => { g.label = label.value; dirty = true; el._refresh(); });
            const swapG = (a, b2) => { if (b2 < 0 || b2 >= st.groups.length) return; [st.groups[a], st.groups[b2]] = [st.groups[b2], st.groups[a]]; dirty = true; render(); };
            const tools = multi ? h('div', { class: 'd-flex gap-1 flex-shrink-0' },
                iconBtn('bi-arrow-up', 'Naikkan kelompok ' + (gi + 1), () => swapG(gi, gi - 1)),
                iconBtn('bi-arrow-down', 'Turunkan kelompok ' + (gi + 1), () => swapG(gi, gi + 1)),
                iconBtn('bi-x-lg', 'Hapus kelompok ' + (gi + 1), () => { if (!window.confirm('Hapus kelompok ' + (g.label || (gi + 1)) + ' beserta kartunya?')) return; st.groups.splice(gi, 1); dirty = true; render(); el._refresh(); }, 'btn-outline-danger')) : null;
            const add = h('button', { type: 'button', class: 'btn btn-sm btn-outline-success', onclick: () => { g.items.push(blank()); dirty = true; render(); setTimeout(() => { const ins = box.children[gi].querySelectorAll('input.fw-semibold'); ins[ins.length - 1].focus(); }, 0); } }, icon('bi-plus-lg'), ' Tambah kartu');
            return h('div', { class: 'border rounded p-2 mb-3 ' + (multi ? 'border-success-subtle' : 'bg-light-subtle') },
                h('div', { class: 'd-flex gap-2 mb-2 align-items-center' }, h('span', { class: 'small fw-semibold text-nowrap', text: 'Kelompok' + (multi ? ' ' + (gi + 1) : '') }), label, tools),
                ...g.items.map((it, ri) => row(g, it, ri)), add);
        }

        function render() { box.replaceChildren(...st.groups.map(group)); updCount(); }
        const addGroup = h('button', { type: 'button', class: 'btn btn-sm btn-success', onclick: () => {
            if (st.groups.length >= 10) { window.alert('Maksimal 10 kelompok per blok.'); return; }
            st.groups.push({ label: '', items: [blank()] }); dirty = true; render(); el._refresh();
            setTimeout(() => { const last = box.lastElementChild; last.scrollIntoView({ block: 'center', behavior: 'smooth' }); last.querySelector('input').focus(); }, 0);
        } }, icon('bi-folder-plus'), ' Tambah kelompok');
        const body = h('div', {},
            field('Judul blok (opsional)', heading),
            h('div', { class: 'd-flex justify-content-between align-items-center mb-1' }, h('span', { class: 'small fw-semibold', text: 'Kelompok & kartu' }), count),
            box,
            h('div', { class: 'd-flex flex-wrap align-items-center gap-2' }, addGroup,
                h('span', { class: 'form-text m-0', text: 'Kartu bisa menuju halaman website ini (/bagian/halaman) atau situs lain (https://…). Keterangan yang dikosongkan diisi otomatis dengan bulan terbaru bila halaman tujuan memakai Arsip Bulanan.' })));
        render();
        const el = shell('links', body, {
            get: () => ({ type: 'links', heading: st.heading, groups: st.groups.map((g) => ({ label: g.label, items: g.items.map((it) => ({ title: it.title, url: it.url, note: it.note })) })) }),
            summary: () => (st.heading || 'Kartu Tautan') + ' · ' + all().filter((it) => it.title).length + ' kartu'
        });
        el._focus = () => { const f = box.querySelector('input'); f && f.focus(); };
        return el;
    }

    // ------------------------------------------------------------ umum
    const makers = { text: textBlock, table: tableBlock, image: imageBlock, embed: embedBlock, monthly: monthlyBlock, downloads: downloadsBlock, links: linksBlock, simtepa: simtepaBlock };
    function add(type, data, after, top) {
        const el = makers[type](data || {});
        if (after) after.after(el); else if (top) list.prepend(el); else list.append(el);
        renumber();
        return el;
    }

    initial.forEach((b) => { if (makers[b.type]) add(b.type, b); });
    if (!initial.length) add('text', {});
    renumber();
    dirty = false;

    document.querySelectorAll('[data-pb-add]').forEach((b) => b.addEventListener('click', () => {
        const top = b.dataset.pbWhere === 'top';
        const el = add(b.dataset.pbAdd, {}, null, top);
        dirty = true;
        el.scrollIntoView({ block: 'center', behavior: 'smooth' });
        setTimeout(() => el._focus && el._focus(), 250);
        say('Blok ' + cfg.types[b.dataset.pbAdd].label + ' ditambahkan di ' + (top ? 'paling atas' : 'paling bawah'));
    }));
    list.addEventListener('input', () => { dirty = true; });

    form.addEventListener('submit', () => {
        out.value = JSON.stringify([...list.children].map((b) => b._pb.get()));
        dirty = false;
    });
    window.addEventListener('beforeunload', (e) => { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
})();
