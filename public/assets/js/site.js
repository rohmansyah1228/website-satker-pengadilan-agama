/* Website Satker Peradilan Agama — skrip publik (tanpa handler inline). */
(function () {
    'use strict';

    // ---------- Penyimpanan preferensi (aman jika localStorage tidak tersedia) ----------
    const store = {
        get(k) { try { return localStorage.getItem(k); } catch (e) { return null; } },
        set(k, v) { try { localStorage.setItem(k, v); } catch (e) { /* abaikan */ } },
        del(k) { try { localStorage.removeItem(k); } catch (e) { /* abaikan */ } }
    };

    // ---------- Gambar yang berkasnya hilang (mis. sesudah pindah hosting): ganti bidang abu-abu berikon, bukan teks alt berantakan ----------
    const BROKEN_IMG = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 600 360"><rect width="600" height="360" fill="#e9ecef"/>'
        + '<g fill="none" stroke="#adb5bd" stroke-width="10" stroke-linejoin="round"><rect x="245" y="130" width="110" height="90" rx="8"/>'
        + '<path d="M250 205l35-35 25 25 15-15 25 25"/></g><circle cx="328" cy="155" r="9" fill="#adb5bd"/></svg>');
    const markBroken = (img) => {
        if (!img || img.tagName !== 'IMG' || img.dataset.broken || !img.getAttribute('src') || img.src === BROKEN_IMG) return;
        if (img.dataset.ini !== undefined) { // foto pegawai di bagan: ganti inisial nama
            const s = document.createElement('span');
            s.className = img.className + ' org-person__ini';
            s.textContent = img.dataset.ini;
            s.setAttribute('aria-hidden', 'true');
            img.replaceWith(s);
            return;
        }
        img.dataset.broken = '1';
        img.classList.add('img-broken');
        img.removeAttribute('srcset');
        // <picture>: sumber lain (mis. gambar khusus HP) juga dilepas agar pengganti benar-benar tampil
        if (img.parentElement && img.parentElement.tagName === 'PICTURE') img.parentElement.querySelectorAll('source').forEach((s) => s.remove());
        img.src = BROKEN_IMG;
    };
    document.addEventListener('error', (e) => markBroken(e.target), true);
    document.querySelectorAll('img').forEach((img) => { if (img.complete && !img.naturalWidth) markBroken(img); });

    // ---------- Slider Beranda: semua slide setinggi slide tertinggi agar isi di bawahnya tidak naik-turun ----------
    const hero = document.getElementById('hero-carousel');
    if (hero) {
        const items = [...hero.querySelectorAll('.carousel-item')];
        const equalize = () => {
            items.forEach((it) => { it.style.minHeight = ''; });
            if (items.length < 2) return;
            let max = 0;
            items.forEach((it) => {
                const hidden = !it.classList.contains('active');
                if (hidden) Object.assign(it.style, { display: 'block', visibility: 'hidden', position: 'absolute', width: '100%' });
                max = Math.max(max, it.offsetHeight);
                if (hidden) Object.assign(it.style, { display: '', visibility: '', position: '', width: '' });
            });
            if (max) items.forEach((it) => { it.style.minHeight = max + 'px'; });
        };
        let t;
        equalize();
        window.addEventListener('resize', () => { clearTimeout(t); t = setTimeout(equalize, 150); });
        if (document.fonts && document.fonts.ready) document.fonts.ready.then(equalize);
        window.addEventListener('load', equalize);
        hero.querySelectorAll('img').forEach((im) => im.complete || im.addEventListener('load', () => { clearTimeout(t); t = setTimeout(equalize, 100); }, { once: true }));
    }

    // ---------- Aksesibilitas: ukuran teks & kontras tinggi (dipertahankan antar halaman) ----------
    const root = document.documentElement;
    // ukuran dasar dari Pengaturan → Tampilan → Ukuran huruf website (bawaan 16 px)
    const baseFont = parseInt(root.dataset.fontBase || '16', 10) || 16;
    let fontSize = parseInt(store.get('a11y-font') || String(baseFont), 10) || baseFont;
    const applyFont = () => { root.style.setProperty('--base-font-size', fontSize + 'px'); root.classList.toggle('font-besar', fontSize > 16); };
    applyFont();
    if (store.get('a11y-contrast') === '1') document.body.classList.add('high-contrast');

    const panel = document.getElementById('a11yPanel');
    const toggleBtn = document.getElementById('a11yToggle');
    const setPanel = (open) => {
        if (!panel) return;
        panel.classList.toggle('show', open);
        toggleBtn && toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) { const f = panel.querySelector('button'); f && f.focus(); }
    };
    toggleBtn && toggleBtn.addEventListener('click', () => setPanel(!panel.classList.contains('show')));
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && panel && panel.classList.contains('show')) { setPanel(false); toggleBtn && toggleBtn.focus(); }
    });

    const status = document.getElementById('a11yStatus');
    const announce = (msg) => { if (status) { status.textContent = ''; setTimeout(() => { status.textContent = msg; }, 50); } };

    let speaking = false;
    const srLabel = document.getElementById('srLabel');
    const stopSpeech = () => {
        if ('speechSynthesis' in window) window.speechSynthesis.cancel();
        speaking = false;
        if (srLabel) srLabel.textContent = 'Bacakan Isi Halaman';
    };

    // ---------- Suara Panduan: sambutan otomatis + membacakan yang diklik (aktif secara bawaan) ----------
    const canSpeak = 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window;
    let voiceOn = canSpeak && store.get('a11y-voice') !== '0';
    const voiceLabel = document.getElementById('voiceLabel');
    const voiceBtn = document.querySelector('[data-a11y="voice"]');
    const syncVoice = () => {
        if (voiceLabel) voiceLabel.textContent = 'Suara Panduan: ' + (voiceOn ? 'Aktif' : 'Nonaktif');
        if (voiceBtn) voiceBtn.setAttribute('aria-pressed', voiceOn ? 'true' : 'false');
        if (!canSpeak && voiceBtn) voiceBtn.hidden = true;
        const hint = document.getElementById('selectHint');
        if (hint) hint.hidden = !voiceOn;
    };
    syncVoice();
    let idVoice = null;
    const voiceId = () => {
        if (idVoice || !canSpeak) return idVoice;
        const vs = window.speechSynthesis.getVoices();
        idVoice = vs.find((v) => /^id(-|_|$)/i.test(v.lang)) || vs.find((v) => /indonesia/i.test(v.name)) || null;
        return idVoice;
    };
    if (canSpeak) { voiceId(); window.speechSynthesis.addEventListener && window.speechSynthesis.addEventListener('voiceschanged', () => { idVoice = null; voiceId(); }); }
    // ucapkan teks (tanpa antre: yang baru menggantikan yang lama, kecuali queue=true)
    const say = (text, onDone, queue) => {
        if (!canSpeak || !text) { onDone && onDone(); return null; }
        if (!queue) window.speechSynthesis.cancel();
        const u = new SpeechSynthesisUtterance(text);
        u.lang = 'id-ID';
        if (voiceId()) u.voice = voiceId();
        u.rate = 1;
        let done = false;
        const fin = () => { if (!done) { done = true; onDone && onDone(); } };
        u.onend = fin;
        u.onerror = fin;
        window.speechSynthesis.speak(u);
        return u;
    };
    const widget = document.querySelector('.a11y-widget');
    const siteName = (widget && widget.dataset.siteName) || document.title.split('—').pop().trim();
    const welcomeText = 'Selamat datang di website ' + siteName;
    const session = { get(k) { try { return sessionStorage.getItem(k); } catch (e) { return null; } }, set(k, v) { try { sessionStorage.setItem(k, v); } catch (e) { /* abaikan */ } } };
    let welcomed = session.get('a11y-welcomed') === '1';
    const playWelcome = (queueAfter) => {
        if (welcomed || !voiceOn) return false;
        welcomed = true;
        session.set('a11y-welcomed', '1'); // sekali per kunjungan (tidak diulang di setiap halaman)
        say(welcomeText, null, false);
        return true;
    };
    // halaman tujuan setelah klik menu: umumkan nama halaman yang dibuka
    const arrive = session.get('a11y-arrive');
    if (arrive !== null) {
        try { sessionStorage.removeItem('a11y-arrive'); } catch (e) { /* abaikan */ }
        if (voiceOn) setTimeout(() => say(arrive), 150);
    }
    // Peramban tidak lagi mengizinkan suara sebelum pengunjung berinteraksi (API usang di Chrome): bila belum ada
    // interaksi, sambutan menunggu klik/ketukan/tombol pertama (ditangani playWelcome di bawah).
    const activated = !('userActivation' in navigator) || navigator.userActivation.hasBeenActive;
    if (voiceOn && !welcomed && arrive === null && activated) {
        // coba langsung; peramban yang mewajibkan interaksi akan menolak → diputar pada interaksi pertama
        const u = say(welcomeText);
        if (u) {
            u.onstart = () => { welcomed = true; session.set('a11y-welcomed', '1'); };
        }
    }
    // label yang dibacakan untuk elemen yang diklik
    const labelOf = (el) => {
        const head = el.querySelector('.font-display, h1, h2, h3, h4, h5, .shortcut-button-label, .video-title');
        const t = el.getAttribute('aria-label') || el.dataset.previewTitle || el.getAttribute('title')
            || (head && head.innerText.replace(/\s+/g, ' ').trim())
            || (el.innerText || el.textContent || '').replace(/\s+/g, ' ').trim()
            || (el.querySelector('img[alt]') || {}).alt || el.value || '';
        return t.replace(/\(membuka tab baru\)/i, '').replace(/[→›»←‹«]/g, '').trim().slice(0, 160);
    };
    const CLICKABLE = 'a[href], button, [role="button"], [role="tab"], [role="menuitem"], summary, input[type="submit"], input[type="button"], label[for]';
    document.addEventListener('click', (e) => {
        if (!voiceOn) return;
        const el = e.target.closest(CLICKABLE);
        if (!el || el.closest('[data-a11y], [data-no-speak]')) { playWelcome(); return; }
        const label = labelOf(el);
        const greeted = playWelcome();
        if (!label) return;
        // tautan pindah halaman di tab yang sama: tunggu ucapan selesai agar tidak terpotong (maks. 2,5 detik)
        const nav = !e.defaultPrevented && el.matches('a[href]') && !el.target && !el.hasAttribute('download') && !el.matches('[data-preview], [data-bs-toggle]')
            && !e.ctrlKey && !e.metaKey && !e.shiftKey && !e.altKey && e.button === 0
            && el.getAttribute('href') !== '#' && !el.getAttribute('href').startsWith('#') && /^https?:$/.test(el.protocol);
        if (nav) {
            // langsung pindah halaman tanpa menunggu; ucapan dimulai sekarang dan diulang di halaman tujuan
            say(label, null, greeted);
            session.set('a11y-arrive', (greeted ? welcomeText + '. ' : '') + label);
        } else {
            say(label, null, greeted);
        }
    }, true);
    // pengguna keyboard: bacakan elemen yang mendapat fokus dengan Tab
    document.addEventListener('keydown', (e) => { if (voiceOn && !welcomed && e.key !== 'Tab') playWelcome(); });
    document.addEventListener('focusin', (e) => {
        if (!voiceOn) return;
        const el = e.target.closest && e.target.closest(CLICKABLE + ', input, select, textarea');
        if (!el || !el.matches(':focus-visible')) return;
        playWelcome() || say(labelOf(el) || (el.labels && el.labels[0] ? el.labels[0].innerText : ''));
    });

    // ---------- Blok (sorot) teks → langsung dibacakan (bila Suara Panduan aktif) ----------
    // teks panjang dipecah per kalimat: Chrome menghentikan satu ucapan yang terlalu panjang
    const sayLong = (text) => {
        const parts = [];
        text.split(/(?<=[.!?;:])\s+/).forEach((s) => {
            while (s.length > 220) {
                const cut = s.lastIndexOf(' ', 220) > 80 ? s.lastIndexOf(' ', 220) : 220;
                parts.push(s.slice(0, cut)); s = s.slice(cut).trim();
            }
            if (s) parts.push(s);
        });
        parts.forEach((p, i) => say(p, null, i > 0));
    };
    let lastSel = '';
    let selTimer = null;
    const readSelection = () => {
        if (!voiceOn || !window.getSelection) return;
        const s = window.getSelection();
        if (!s || s.isCollapsed || !s.rangeCount) { lastSel = ''; return; }
        const n = s.anchorNode && (s.anchorNode.nodeType === 1 ? s.anchorNode : s.anchorNode.parentElement);
        if (n && n.closest('input, textarea, select, [contenteditable=""], [contenteditable="true"], .a11y-widget, [data-no-speak]')) return;
        const text = String(s).replace(/\s+/g, ' ').trim();
        if (text.length < 2 || text === lastSel) return;
        lastSel = text;
        if (!welcomed) { welcomed = true; session.set('a11y-welcomed', '1'); } // jangan potong dengan sambutan
        if (speaking) stopSpeech();
        sayLong(text.slice(0, 5000));
    };
    if (canSpeak) {
        document.addEventListener('selectionchange', () => {
            const s = window.getSelection && window.getSelection();
            if (!s || s.isCollapsed) lastSel = ''; // blok yang sama boleh dibacakan lagi setelah dilepas
            clearTimeout(selTimer);
            selTimer = setTimeout(readSelection, 700); // tunggu sampai selesai memblok (layar sentuh/keyboard)
        });
        document.addEventListener('pointerup', () => { clearTimeout(selTimer); selTimer = setTimeout(readSelection, 150); });
    }

    const actions = {
        'font-up': () => { fontSize = Math.min(24, fontSize + 2); applyFont(); store.set('a11y-font', fontSize); announce('Ukuran teks ' + fontSize + ' piksel'); },
        'font-down': () => { fontSize = Math.max(12, fontSize - 2); applyFont(); store.set('a11y-font', fontSize); announce('Ukuran teks ' + fontSize + ' piksel'); },
        'contrast': () => {
            const on = document.body.classList.toggle('high-contrast');
            store.set('a11y-contrast', on ? '1' : '0');
            announce(on ? 'Mode kontras tinggi aktif' : 'Mode kontras tinggi nonaktif');
        },
        'speak': () => {
            if (!('speechSynthesis' in window)) { announce('Peramban tidak mendukung pembaca layar suara'); return; }
            if (speaking) { stopSpeech(); return; }
            const main = document.getElementById('main-content');
            const sel = window.getSelection && String(window.getSelection());
            const text = (sel && sel.trim().length > 2 ? sel : (main ? main.innerText : document.body.innerText)).slice(0, 4000);
            const u = new SpeechSynthesisUtterance(text);
            u.lang = 'id-ID';
            if (voiceId()) u.voice = voiceId();
            u.onend = stopSpeech;
            window.speechSynthesis.cancel();
            window.speechSynthesis.speak(u);
            speaking = true;
            if (srLabel) srLabel.textContent = 'Hentikan Pembacaan';
        },
        'voice': () => {
            voiceOn = !voiceOn;
            store.set('a11y-voice', voiceOn ? '1' : '0');
            syncVoice();
            if (voiceOn) { say('Suara panduan diaktifkan'); } else { window.speechSynthesis && window.speechSynthesis.cancel(); announce('Suara panduan dinonaktifkan'); }
        },
        'reset': () => {
            fontSize = baseFont; applyFont(); store.del('a11y-font'); store.del('a11y-contrast');
            document.body.classList.remove('high-contrast'); stopSpeech(); announce('Tampilan dikembalikan ke standar');
        },
        'close': () => { setPanel(false); toggleBtn && toggleBtn.focus(); }
    };
    document.querySelectorAll('[data-a11y]').forEach((b) => b.addEventListener('click', () => (actions[b.dataset.a11y] || (() => {}))()));
    window.addEventListener('pagehide', () => { if (speaking) stopSpeech(); }); // ucapan nama menu dibiarkan selesai

    // ---------- Dialog pencarian (native <dialog>) ----------
    const dlg = document.getElementById('searchDialog');
    document.querySelectorAll('[data-open-search]').forEach((b) => b.addEventListener('click', () => {
        if (dlg && typeof dlg.showModal === 'function') { dlg.showModal(); }
        else { window.location.href = b.dataset.fallback || '/cari'; }
    }));
    dlg && dlg.querySelectorAll('[data-close-dialog]').forEach((b) => b.addEventListener('click', () => dlg.close()));
    if (dlg) {
        dlg.addEventListener('click', (e) => {
            const r = dlg.getBoundingClientRect();
            if (e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom) dlg.close();
        });
    }

    // ---------- Jadwal sidang: ganti tanggal otomatis kirim ----------
    document.querySelectorAll('[data-autosubmit]').forEach((el) => el.addEventListener('change', () => el.form && el.form.submit()));

    // ---------- Penampil di dalam website: tombol "Lihat" (tabel) & tautan bertarget "tampil" (editor) ----------
    // Google Drive/Docs/YouTube diubah ke alamat tampilan; situs lain ditampilkan apa adanya.
    const viewerSrc = (u) => {
        let p;
        try { p = new URL(u, location.href); } catch (e) { return u; }
        const host = p.hostname.toLowerCase(), path = p.pathname;
        let m;
        if (host === 'drive.google.com') {
            if ((m = path.match(/\/file\/d\/([\w-]+)/))) return 'https://drive.google.com/file/d/' + m[1] + '/preview';
            if ((m = path.match(/\/folders\/([\w-]+)/))) return 'https://drive.google.com/embeddedfolderview?id=' + m[1] + '#list';
            if (p.searchParams.get('id')) return 'https://drive.google.com/file/d/' + p.searchParams.get('id') + '/preview';
        }
        if (host === 'docs.google.com') {
            if ((m = path.match(/^\/forms\/(?:u\/\d+\/)?d\/(e\/)?([\w-]+)/))) return 'https://docs.google.com/forms/d/' + (m[1] || '') + m[2] + '/viewform?embedded=true';
            if ((m = path.match(/^\/(document|spreadsheets|presentation)\/(?:u\/\d+\/)?d\/([\w-]+)/))) return 'https://docs.google.com/' + m[1] + '/d/' + m[2] + '/preview';
        }
        if (/^(www\.|m\.)?youtube\.com$|^youtu\.be$/.test(host)) {
            const id = host === 'youtu.be' ? path.slice(1) : (p.searchParams.get('v') || '');
            if (/^[\w-]{6,20}$/.test(id)) return 'https://www.youtube-nocookie.com/embed/' + id;
        }
        return p.href;
    };
    const pv = document.getElementById('previewDialog');
    if (pv && typeof pv.showModal === 'function') {
        const frame = document.getElementById('previewFrame');
        const open = document.getElementById('previewOpen');
        const title = document.getElementById('previewTitle');
        const hint = document.getElementById('previewHint');
        let opener = null;
        document.addEventListener('click', (e) => {
            const a = e.target.closest('a[data-preview], a[target="tampil"], a[target="tampil-saja"]');
            if (!a || e.ctrlKey || e.metaKey || e.shiftKey || e.button !== 0) return;
            if (!/^https?:$/.test(a.protocol)) return;
            e.preventDefault();
            opener = a;
            const row = a.closest('tr');
            const rowLabel = row ? [...row.cells].map((c) => c.textContent.trim()).find((t) => t && !/^\d+\.?$/.test(t) && t !== a.textContent.trim()) : '';
            let label = a.dataset.previewTitle || a.title || a.textContent.trim();
            if (!label || label.length < 3 || /^(lihat|detail|unduh|klik|buka)/i.test(label)) label = rowLabel || a.hostname;
            title.textContent = label;
            frame.title = 'Tampilan: ' + title.textContent;
            open.href = a.href;
            const showNewTab = a.dataset.newtab !== '0' && a.target !== 'tampil-saja';
            open.hidden = !showNewTab;
            if (hint) hint.classList.toggle('d-lg-inline', showNewTab);
            frame.src = a.dataset.preview || viewerSrc(a.href);
            pv.showModal();
        });
        pv.querySelector('[data-close-preview]').addEventListener('click', () => pv.close());
        pv.addEventListener('click', (e) => { if (e.target === pv) pv.close(); });
        pv.addEventListener('close', () => { frame.src = 'about:blank'; opener && opener.focus(); });
    }

    // ---------- Bagan struktur organisasi (blok "Bagan Struktur dari SIMTEPA") ----------
    document.querySelectorAll('.org-block').forEach((blk) => {
        const chart = blk.querySelector('.org-chart');
        const scroll = blk.querySelector('.org-scroll');
        const json = blk.querySelector('[data-org-data]');
        if (!json) return;
        let data = {};
        try { data = JSON.parse(json.textContent); } catch (e) { return; }
        if (chart) {
        // ukuran tampilan: 0 = pas dengan lebar kotak (50–100%)
        const zoom = (z) => {
            let f = z / 100;
            if (!z) {
                chart.style.zoom = 1;
                f = Math.max(0.2, Math.min(1, (scroll.clientWidth - 24) / chart.scrollWidth)); // HP: bagan utuh dikecilkan
            }
            chart.style.zoom = f;
            blk.querySelectorAll('[data-org-zoom]').forEach((b) => { const on = +b.dataset.orgZoom === z; b.classList.toggle('active', on); b.setAttribute('aria-pressed', on ? 'true' : 'false'); });
            scroll.scrollLeft = (scroll.scrollWidth - scroll.clientWidth) / 2;
        };
        blk.querySelectorAll('[data-org-zoom]').forEach((b) => b.addEventListener('click', () => zoom(+b.dataset.orgZoom)));
        const fit = () => zoom(0);
        let rz;
        window.addEventListener('resize', () => { clearTimeout(rz); rz = setTimeout(() => { if (blk.querySelector('[data-org-zoom="0"].active')) fit(); }, 200); });
        document.addEventListener('fullscreenchange', () => { if (blk.querySelector('[data-org-zoom="0"].active')) setTimeout(fit, 100); });
        requestAnimationFrame(fit);
        // unduh gambar PNG (halaman bagan tersendiri) — memakai html-to-image, tanpa layanan luar
        const dl = blk.querySelector('[data-org-download]');
        if (dl) {
            dl.addEventListener('click', async () => {
                if (!window.htmlToImage) { alert('Fitur unduh belum termuat. Muat ulang halaman lalu coba lagi.'); return; }
                const label = dl.innerHTML;
                dl.disabled = true; dl.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span> Menyiapkan gambar…';
                const old = chart.style.zoom;
                chart.style.zoom = 1;
                chart.classList.add('org-capture'); // latar & tepi gambar diatur lewat CSS agar ikut tersalin
                blk.classList.add('org-desktop');   // di HP pun gambar memakai susunan bagan lengkap
                await new Promise((r) => requestAnimationFrame(() => requestAnimationFrame(r)));
                try {
                    // beberapa percobaan: ekstensi browser (penerjemah, pembaca layar, dll.) bisa menyisipkan CSS/huruf
                    // dari luar website yang membuat pembuatan gambar gagal → coba lagi tanpa menanam huruf, lalu resolusi lebih kecil
                    const base = {
                        backgroundColor: '#ffffff',
                        imagePlaceholder: 'data:image/gif;base64,R0lGODlhAQABAAAAACw=',
                        width: chart.scrollWidth,
                        height: chart.scrollHeight,
                        filter: (n) => !(n.tagName && (n.tagName.includes('-') || /^(SCRIPT|NOSCRIPT|IFRAME)$/.test(n.tagName))),
                        cacheBust: false
                    };
                    const tries = [{ pixelRatio: 2 }, { pixelRatio: 2, skipFonts: true }, { pixelRatio: 1, skipFonts: true }];
                    let url = null, lastErr = null;
                    for (const t of tries) {
                        try { url = await window.htmlToImage.toPng(chart, Object.assign({}, base, t)); if (url && url.length > 2000) break; url = null; }
                        catch (e) { lastErr = e; if (window.console) console.warn('Unduh bagan: percobaan gagal', t, e); }
                    }
                    if (!url) throw lastErr || new Error('gambar kosong');
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = (document.title.split(' — ').pop() || 'struktur-organisasi').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') + '-struktur-organisasi.png';
                    document.body.append(a); a.click(); a.remove();
                } catch (e) {
                    const why = e && (e.message || (e.type ? 'event ' + e.type + (e.target && e.target.src ? ' ' + String(e.target.src).slice(0, 80) : '') : String(e)));
                    alert('Gambar gagal dibuat. Coba matikan sementara ekstensi browser (mis. penerjemah/pembaca layar) atau gunakan tombol Cetak / Simpan PDF.\n\nKeterangan teknis: ' + (why || '-'));
                } finally {
                    chart.classList.remove('org-capture');
                    blk.classList.remove('org-desktop');
                    chart.style.zoom = old;
                    dl.disabled = false; dl.innerHTML = label;
                }
            });
        }
        const pr = blk.querySelector('[data-org-print]');
        if (pr) pr.addEventListener('click', () => window.print());
        // cetak: bagan diperkecil agar muat satu halaman A3 mendatar
        // A3 mendatar (margin 8 mm) ≈ 1480 × 1010 px: perkecil agar lebar DAN tinggi muat satu halaman
        window.addEventListener('beforeprint', () => { chart.style.zoom = 1; chart.style.zoom = Math.min(1, 1480 / chart.scrollWidth, 1010 / chart.scrollHeight); });
        window.addEventListener('afterprint', () => fit());
        // layar penuh
        const full = blk.querySelector('[data-org-full]');
        if (full) {
            if (!blk.requestFullscreen) full.hidden = true;
            full.addEventListener('click', () => { document.fullscreenElement ? document.exitFullscreen() : blk.requestFullscreen().catch(() => {}); });
            document.addEventListener('fullscreenchange', () => {
                const on = document.fullscreenElement === blk;
                full.innerHTML = on ? '<i class="bi bi-fullscreen-exit" aria-hidden="true"></i> Keluar layar penuh' : '<i class="bi bi-arrows-fullscreen" aria-hidden="true"></i> Layar penuh';
            });
        }
        }
        // detail profil
        let dlg = document.getElementById('orgDialog');
        if (!dlg) {
            dlg = document.createElement('dialog');
            dlg.id = 'orgDialog';
            dlg.className = 'org-dialog';
            dlg.setAttribute('aria-labelledby', 'orgDialogName');
            document.body.append(dlg);
            dlg.addEventListener('click', (e) => { if (e.target === dlg || e.target.closest('[data-org-close]')) dlg.close(); });
        }
        const el = (tag, cls, text) => { const x = document.createElement(tag); if (cls) x.className = cls; if (text !== undefined) x.textContent = text; return x; };
        blk.addEventListener('click', (e) => {
            const btn = e.target.closest('[data-org-id]');
            const p = btn && data[btn.dataset.orgId];
            if (!p) return;
            const head = el('div', 'org-dialog__head');
            const close = el('button', 'btn btn-sm btn-light org-dialog__x');
            close.type = 'button'; close.dataset.orgClose = ''; close.setAttribute('aria-label', 'Tutup'); close.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
            const ph = btn.querySelector('.org-person__img') || (btn.closest('.emp-card') && btn.closest('.emp-card').querySelector('.org-person__img'));
            let pic;
            if (ph && ph.tagName === 'IMG') { pic = el('img', 'org-dialog__img'); pic.src = ph.currentSrc || ph.src; pic.alt = 'Foto ' + p.n; }
            else { pic = el('span', 'org-dialog__img org-person__ini', ph ? ph.textContent : ''); }
            const who = el('div');
            const nm = el('h2', 'h5 fw-bold mb-1', p.n); nm.id = 'orgDialogName';
            who.append(nm, el('div', 'org-dialog__job', p.j || btn.dataset.orgRole || ''));
            if (p.p) who.append(el('span', 'badge rounded-pill org-dialog__rank', p.p));
            head.append(pic, who, close);
            const body = el('div', 'org-dialog__body');
            const facts = el('dl', 'org-dialog__facts');
            [['TMT Jabatan Terakhir', p.t], ['Agama / Jenis Kelamin', p.a]].forEach(([k, v]) => { if (v) facts.append(el('dt', '', k), el('dd', '', v)); });
            if (facts.children.length) body.append(facts);
            Object.entries(p.h || {}).forEach(([k, items]) => {
                const sec = el('section', 'org-dialog__sec');
                sec.append(el('h3', 'h6 fw-bold', k));
                const ol = el('ol');
                items.forEach((it) => ol.append(el('li', '', it)));
                sec.append(ol);
                body.append(sec);
            });
            if (!body.children.length) body.append(el('p', 'text-secondary small mb-0', 'Rincian profil belum tersedia di SIMTEPA.'));
            dlg.replaceChildren(head, body);
            (document.fullscreenElement || document.body).append(dlg);
            dlg.showModal();
            close.focus();
            dlg.addEventListener('close', () => btn.focus(), { once: true });
        });
    });

    // ---------- Popup pembuka (Pengaturan → Popup Pembuka) ----------
    const pop = document.getElementById('sitePopup');
    if (pop && typeof pop.showModal === 'function') {
        const k = 'popup-' + pop.dataset.key;
        const freq = pop.dataset.freq || 'session';
        const today = new Date().toISOString().slice(0, 10);
        const seen = freq === 'always' ? false : freq === 'day' ? store.get(k) === today : session.get(k) === '1';
        if (!seen) {
            setTimeout(() => {
                if (document.querySelector('dialog[open]')) return; // jangan menumpuk dialog lain
                pop.showModal();
                const c = pop.querySelector('.site-popup-close'); c && c.focus();
            }, 400);
            const mark = () => { if (freq === 'day') store.set(k, today); else if (freq === 'session') session.set(k, '1'); };
            pop.addEventListener('close', mark);
            pop.querySelectorAll('[data-popup-close]').forEach((b) => b.addEventListener('click', () => pop.close()));
            pop.addEventListener('click', (e) => { if (e.target === pop) pop.close(); }); // klik di luar gambar
        }
    }

    // ---------- Tahun berjalan ----------
    document.querySelectorAll('[data-year]').forEach((el) => { el.textContent = new Date().getFullYear(); });

    // ---------- Daftar Unduhan: saring baris sesuai kata yang diketik ----------
    // (berlaku di semua tab; jumlah di tiap tab ikut diperbarui, tab pertama yang berisi hasil dibuka otomatis)
    document.querySelectorAll('input[data-dl-filter]').forEach((inp) => {
        const box = document.getElementById(inp.dataset.dlFilter);
        if (!box) return;
        const panes = [...box.querySelectorAll('[data-dl-pane]')];
        const sec = box.closest('.dl-list');
        const tabs = sec ? [...sec.querySelectorAll('.dl-tabs .nav-link')] : [];
        inp.addEventListener('input', () => {
            const q = inp.value.trim().toLowerCase();
            const hits = panes.map((p, i) => {
                let n = 0;
                p.querySelectorAll('tr[data-dl-row]').forEach((r) => { const hit = !q || r.textContent.toLowerCase().includes(q); r.hidden = !hit; if (hit) n++; });
                const empty = p.querySelector('.dl-empty');
                if (empty) empty.hidden = n > 0;
                const c = tabs[i] && tabs[i].querySelector('[data-dl-count]');
                if (c) c.textContent = n;
                return n;
            });
            const active = tabs.findIndex((t) => t.classList.contains('active'));
            if (q && tabs.length && active >= 0 && !hits[active]) {
                const first = hits.findIndex((n) => n > 0);
                if (first >= 0 && window.bootstrap) bootstrap.Tab.getOrCreateInstance(tabs[first]).show();
            }
        });
    });

    // ---------- Foto dapat diklik untuk dilihat besar (Pengaturan → Tampilan) ----------
    if (document.body.hasAttribute('data-img-zoom') && window.bootstrap) {
        const IMG_FILE = /\.(jpe?g|png|gif|webp|avif)(\?.*)?$/i;
        const main = document.getElementById('main-content');
        // foto bagan & kartu pegawai SIMTEPA punya tampilan detail sendiri — tidak ikut penampil gambar
        const SKIP = 'header, nav, footer, .modal, .no-zoom, [data-no-zoom], .btn, .bi, .navbar, .accordion-button, .org-block, .emp-sec, .emp-card';
        // foto yang layak diperbesar: di konten utama, bukan ikon/logo kecil
        const zoomable = (img) => img && main && main.contains(img) && !img.closest(SKIP) && !img.dataset.broken
            && (img.naturalWidth || img.width) >= 200 && (img.naturalHeight || img.height) >= 120;
        const fullSrc = (img) => {
            const a = img.closest('a[href]');
            if (a && IMG_FILE.test(a.getAttribute('href'))) return a.href;       // tautan ke berkas gambar aslinya
            if (img.srcset) {                                                   // ambil yang terbesar
                const best = img.srcset.split(',').map((c) => c.trim().split(/\s+/))
                    .sort((x, y) => parseInt(y[1] || '0', 10) - parseInt(x[1] || '0', 10))[0];
                if (best && best[0]) return new URL(best[0], location.href).href;
            }
            return img.currentSrc || img.src;
        };
        // foto yang ditaut ke halaman lain (bukan berkas gambar) tetap membuka tautannya
        const linkedAway = (img) => { const a = img.closest('a[href]'); return a && !IMG_FILE.test(a.getAttribute('href')); };

        let modal; let pic; let cap; let prev; let next; let group = []; let pos = 0;
        const build = () => {
            const el = document.createElement('div');
            el.className = 'modal fade imgbox';
            el.tabIndex = -1;
            el.setAttribute('aria-label', 'Foto ukuran besar');
            el.setAttribute('aria-modal', 'true');
            el.setAttribute('role', 'dialog');
            el.innerHTML = '<div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down imgbox-dialog"><div class="modal-content">'
                + '<button type="button" class="btn-close btn-close-white imgbox-close" data-bs-dismiss="modal" aria-label="Tutup"></button>'
                + '<button type="button" class="imgbox-nav imgbox-prev" aria-label="Foto sebelumnya"><i class="bi bi-chevron-left" aria-hidden="true"></i></button>'
                + '<img class="imgbox-pic" alt="">'
                + '<button type="button" class="imgbox-nav imgbox-next" aria-label="Foto berikutnya"><i class="bi bi-chevron-right" aria-hidden="true"></i></button>'
                + '<div class="imgbox-cap"></div></div></div>';
            document.body.appendChild(el);
            pic = el.querySelector('.imgbox-pic');
            cap = el.querySelector('.imgbox-cap');
            prev = el.querySelector('.imgbox-prev');
            next = el.querySelector('.imgbox-next');
            prev.addEventListener('click', () => show(pos - 1));
            next.addEventListener('click', () => show(pos + 1));
            pic.addEventListener('click', () => { if (group.length > 1) show(pos + 1); });
            el.addEventListener('keydown', (e) => {
                if (e.key === 'ArrowLeft') show(pos - 1);
                if (e.key === 'ArrowRight') show(pos + 1);
            });
            let x0 = null; // geser di HP
            el.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
            el.addEventListener('touchend', (e) => {
                if (x0 === null) return;
                const dx = e.changedTouches[0].clientX - x0; x0 = null;
                if (Math.abs(dx) > 50) show(pos + (dx < 0 ? 1 : -1));
            });
            modal = bootstrap.Modal.getOrCreateInstance(el);
        };
        const show = (i) => {
            if (!group.length) return;
            pos = (i + group.length) % group.length;
            const img = group[pos];
            pic.src = fullSrc(img);
            pic.alt = img.alt || '';
            const fig = img.closest('figure');
            const fc = fig && fig.querySelector('figcaption');
            const text = (fc ? fc.textContent : '') || img.alt || '';
            cap.textContent = text.trim() + (group.length > 1 ? (text.trim() ? ' · ' : '') + (pos + 1) + ' / ' + group.length : '');
            cap.hidden = cap.textContent === '';
            prev.hidden = next.hidden = group.length < 2;
        };
        const open = (img) => {
            if (!modal) build();
            // kelompok: foto lain di wadah yang sama (slider, satu kotak Beranda, isi berita/halaman, galeri) agar bisa digeser;
            // wadah terdekat yang dipakai, jadi foto di kotak Beranda lain tidak ikut
            // Di halaman berblok: foto dari blok Gambar digabung dengan blok Gambar lain di halaman itu saja;
            // foto di dalam blok lain (mis. teks) hanya dengan foto di blok yang sama.
            const fig = img.closest('.page-figure');
            const box = fig ? (fig.closest('article') || main)
                : (img.closest('.carousel, .home-widget, .home-block, .page-block, article, .post-content, .page-content, .gallery, .row, section') || main);
            // foto di slide yang belum tampil belum dimuat (ukurannya masih 0) — tetap ikut bila di dalam slider
            const pending = (x) => x.closest('.carousel-item') && main.contains(x) && !x.closest(SKIP) && !x.naturalWidth;
            group = [...box.querySelectorAll(fig ? '.page-figure img' : 'img')].filter((x) => (zoomable(x) || pending(x)) && !linkedAway(x));
            if (!group.includes(img)) group = [img];
            show(group.indexOf(img));
            modal.show();
        };

        main && main.addEventListener('click', (e) => {
            if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey) return;
            let img = e.target.closest('img');
            // slider Beranda: tulisan menutupi foto — klik di area kosong slide memperbesar fotonya
            if (!img) {
                const slide = e.target.closest('.carousel-item.has-img');
                if (slide && !e.target.closest('a, button, input, select, textarea, label')) img = slide.querySelector('img');
            }
            if (!img || !zoomable(img) || linkedAway(img)) return;
            e.preventDefault();
            open(img);
        });
        // penanda kursor (hanya untuk foto yang benar-benar bisa diperbesar)
        const mark = (img) => { if (zoomable(img) && !linkedAway(img)) { img.classList.add('zoomable'); const s = img.closest('.carousel-item.has-img'); if (s) s.classList.add('zoomable'); } };
        main && main.querySelectorAll('img').forEach((img) => (img.complete ? mark(img) : img.addEventListener('load', () => mark(img), { once: true })));
    }

    // ---------------------------------------------------------------- jadwal sidang beranda: gulir otomatis pelan
    // Hanya berjalan selama tabel terlihat di layar (mulai dari atas saat pertama terlihat) dan isinya memang
    // lebih panjang dari kotaknya — dicek ulang setiap kali terlihat, mis. tabel yang disembunyikan di HP lalu
    // tampil setelah layar diputar. Berhenti saat kursor di atas tabel, tabel disentuh/difokus, tab tidak
    // terlihat, atau tombol Jeda ditekan. Tidak berjalan bila pengguna memilih "kurangi gerakan".
    (function () {
        const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (reduce || !('IntersectionObserver' in window)) return;
        document.querySelectorAll('.hearing-scroll[data-autoscroll]').forEach((box) => {
            const btn = box.parentElement.querySelector('.hearing-scroll-toggle');
            let paused = false, hold = false, wait = 2500, last = 0, pos = 0, seen = false, raf = 0;
            const setBtn = () => {
                if (!btn) return;
                btn.setAttribute('aria-pressed', paused ? 'true' : 'false');
                btn.querySelector('i').className = 'bi ' + (paused ? 'bi-play-fill' : 'bi-pause-fill');
                btn.querySelector('span').textContent = paused ? 'Putar' : 'Jeda';
                btn.setAttribute('aria-label', paused ? 'Putar gulir otomatis jadwal sidang' : 'Jeda gulir otomatis jadwal sidang');
            };
            const long = () => box.scrollHeight - box.clientHeight >= 40;
            if (btn) btn.addEventListener('click', () => { paused = !paused; wait = 600; pos = box.scrollTop; setBtn(); });
            box.addEventListener('mouseenter', () => { hold = true; });
            box.addEventListener('mouseleave', () => { hold = false; wait = 1500; pos = box.scrollTop; });
            box.addEventListener('focusin', () => { hold = true; });
            box.addEventListener('focusout', () => { hold = false; wait = 1500; pos = box.scrollTop; });
            box.addEventListener('touchstart', () => { paused = true; setBtn(); }, { passive: true });
            box.addEventListener('wheel', () => { pos = box.scrollTop; }, { passive: true });
            const step = (t) => {
                const dt = last ? Math.min(t - last, 100) : 0; last = t;
                if (!paused && !hold && !document.hidden) {
                    if (wait > 0) wait -= dt;
                    else {
                        const max = box.scrollHeight - box.clientHeight;
                        if (pos >= max - 1) { box.scrollTo({ top: 0, behavior: 'smooth' }); pos = 0; wait = 3000; }
                        else { pos = Math.min(max, pos + dt * 0.02); box.scrollTop = pos; } // ±20 px/detik
                    }
                }
                raf = requestAnimationFrame(step);
            };
            new IntersectionObserver((entries) => {
                const e = entries[entries.length - 1];
                cancelAnimationFrame(raf); raf = 0; last = 0;
                if (!e.isIntersecting || !long()) return;
                if (btn && btn.hidden) { btn.hidden = false; setBtn(); }
                if (!seen) { seen = true; box.scrollTop = 0; wait = 2500; }
                pos = box.scrollTop;
                raf = requestAnimationFrame(step);
            }, { threshold: 0.3 }).observe(box);
        });
    })();

    // Halaman Agenda Kegiatan: #agenda-{id} (dari Beranda / pencarian) → gulir ke agenda itu & sorot sebentar.
    // Kartu (HP) dan baris tabel (layar lebar) sama-sama ber-data-agenda; dipilih yang sedang terlihat.
    (function () {
        var m = /^#agenda-(\d+)$/.exec(location.hash);
        if (!m) return;
        var el = Array.prototype.filter.call(document.querySelectorAll('[data-agenda="' + m[1] + '"]'), function (x) { return x.offsetParent !== null; })[0];
        if (!el) return;
        el.classList.add('agenda-target');
        el.setAttribute('tabindex', '-1');
        var go = function () { el.scrollIntoView({ block: 'center', behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); el.focus({ preventScroll: true }); };
        if (document.readyState === 'complete') go(); else window.addEventListener('load', go);
        setTimeout(function () { el.classList.remove('agenda-target'); }, 6000);
    })();
})();
