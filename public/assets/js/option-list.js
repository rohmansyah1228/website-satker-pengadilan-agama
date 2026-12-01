/* Kelola daftar pilihan (kelompok pegawai, jenis data pengawasan): tambah, hapus, dan ubah urutan baris. */
(function () {
    'use strict';
    var body = document.getElementById('optRows');
    var tpl = document.getElementById('optTpl');
    if (!body || !tpl) return;
    function refresh() {
        var rows = body.querySelectorAll('tr');
        rows.forEach(function (tr, i) {
            var up = tr.querySelector('[data-opt-up]'), down = tr.querySelector('[data-opt-down]');
            if (up) up.disabled = i === 0;
            if (down) down.disabled = i === rows.length - 1;
        });
    }
    body.addEventListener('click', function (e) {
        var b = e.target.closest('button');
        if (!b || !body.contains(b)) return;
        var tr = b.closest('tr');
        if (b.hasAttribute('data-opt-up') && tr.previousElementSibling) {
            body.insertBefore(tr, tr.previousElementSibling); b.focus();
        } else if (b.hasAttribute('data-opt-down') && tr.nextElementSibling) {
            body.insertBefore(tr.nextElementSibling, tr); b.focus();
        } else if (b.hasAttribute('data-opt-del')) {
            if (body.querySelectorAll('tr').length <= 1) return;
            tr.remove();
        }
        refresh();
    });
    document.getElementById('optAdd').addEventListener('click', function () {
        body.appendChild(tpl.content.cloneNode(true));
        refresh();
        var inp = body.querySelector('tr:last-child input[name="label[]"]');
        if (inp) inp.focus();
    });
    refresh();
})();
