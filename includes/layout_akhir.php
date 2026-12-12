<?php
/*
|--------------------------------------------------------------------------
| ADMISTRA — Kerangka halaman admin (bagian akhir)
|--------------------------------------------------------------------------
*/
?>
        <footer class="kaki-halaman">
            <span>© <?= date('Y') ?> ADMISTRA — Administrative Smart Service Transformation</span>
            <span>Panel pelayanan surat desa</span>
        </footer>

    </div><!-- /.utama -->

</div><!-- /.shell -->

<script>
/* =====================================================
   Kerangka: menu geser & notifikasi
===================================================== */
(function () {
    var body = document.body;
    var lonceng = document.getElementById('lonceng');

    document.querySelectorAll('[data-buka-menu]').forEach(function (el) {
        el.addEventListener('click', function () { body.classList.add('menu-buka'); });
    });

    document.querySelectorAll('[data-tutup-menu]').forEach(function (el) {
        el.addEventListener('click', function () { body.classList.remove('menu-buka'); });
    });

    if (lonceng) {
        var tombol = lonceng.querySelector('[data-lonceng]');

        tombol.addEventListener('click', function (e) {
            e.stopPropagation();
            var buka = lonceng.classList.toggle('buka');
            tombol.setAttribute('aria-expanded', buka ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!lonceng.contains(e.target)) {
                lonceng.classList.remove('buka');
                tombol.setAttribute('aria-expanded', 'false');
            }
        });
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            body.classList.remove('menu-buka');
            if (lonceng) { lonceng.classList.remove('buka'); }
        }
    });
})();
</script>
