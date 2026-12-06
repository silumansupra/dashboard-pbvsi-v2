<?php
/**
 * Plugin Name: PBVSI Sertifikat Direktori
 * Description: Menampilkan direktori, pencarian multi-peran (Pemain, Pelatih, Wasit, Official, Panitia), dan unduhan sertifikat resmi PBVSI dari Dashboard PBVSI v2. Gunakan shortcode [pbvsi_sertifikat].
 * Version: 1.0.0
 * Author: PP. PBVSI
 */

if (!defined('ABSPATH')) {
    exit;
}

add_shortcode('pbvsi_sertifikat', function ($atts) {
    $atts = shortcode_atts([
        'api_base' => 'https://dashboard.pbvsi.or.id',
        'mode' => 'api', // 'api' (native WP UI) atau 'iframe'
    ], $atts, 'pbvsi_sertifikat');

    $base = rtrim(esc_url_raw($atts['api_base']), '/');

    if ($atts['mode'] === 'iframe') {
        $iframeSrc = esc_url($base . '/sertifikat?embed=1');
        return '<div style="width:100%;min-height:820px;">'
            . '<iframe src="' . $iframeSrc . '" style="width:100%;min-height:820px;border:0;border-radius:12px;" loading="lazy"></iframe>'
            . '</div>';
    }

    $containerId = 'pbvsi-sertifikat-app-' . wp_rand(100, 9999);
    ob_start();
    ?>
    <div id="<?php echo esc_attr($containerId); ?>" class="pbvsi-cert-wrap">
        <style>
            .pbvsi-cert-wrap { font-family: system-ui, -apple-system, sans-serif; max-width: 1080px; margin: 0 auto; }
            .pbvsi-cert-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 16px; margin-top: 16px; }
            .pbvsi-cert-card { background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; padding: 16px; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 2px 6px rgba(0,0,0,.04); }
            .pbvsi-cert-btn { display: inline-block; background: #cc1f2d; color: #fff !important; padding: 8px 14px; border-radius: 8px; text-decoration: none !important; font-weight: 600; font-size: 13px; border: 0; cursor: pointer; }
            .pbvsi-cert-btn-outline { background: #fff; color: #374151 !important; border: 1px solid #d1d5db; }
            .pbvsi-cert-filters { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 16px; }
            .pbvsi-cert-input { padding: 8px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; flex: 1; min-width: 180px; }
            .pbvsi-cert-list { list-style: none; padding: 0; margin: 0; border: 1px solid #e5e7eb; border-radius: 12px; background: #fff; overflow: hidden; }
            .pbvsi-cert-list li { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 16px; border-bottom: 1px solid #f3f4f6; }
            .pbvsi-cert-list li:last-child { border-bottom: 0; }
            .pbvsi-badge { display: inline-block; background: #fee2e2; color: #991b1b; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 99px; }
        </style>
        <div class="pbvsi-cert-body">Memuat direktori sertifikat PBVSI...</div>
    </div>
    <script>
    (function() {
        const root = document.getElementById('<?php echo esc_js($containerId); ?>').querySelector('.pbvsi-cert-body');
        const apiBase = '<?php echo esc_js($base); ?>';

        async function loadDirectory() {
            root.innerHTML = '<p>Memuat daftar kejuaraan & kegiatan...</p>';
            try {
                const res = await fetch(apiBase + '/api/public/sertifikat/edisi');
                const json = await res.json();
                const items = json.data || [];
                if (!items.length) {
                    root.innerHTML = '<p>Belum ada sertifikat tersedia.</p>';
                    return;
                }
                let html = '<div class="pbvsi-cert-grid">';
                items.forEach(ed => {
                    html += `
                        <div class="pbvsi-cert-card">
                            <div style="display:flex;gap:12px;align-items:flex-start;">
                                <img src="${ed.logo_url}" style="width:52px;height:52px;object-fit:contain;border-radius:8px;border:1px solid #eee;padding:4px;" alt="">
                                <div>
                                    <span class="pbvsi-badge">Tahun ${ed.tahun}</span>
                                    <h4 style="margin:6px 0 4px;font-size:15px;">${ed.nama_edisi}</h4>
                                    <small style="color:#6b7280;">${ed.total_sertifikat} Sertifikat</small>
                                </div>
                            </div>
                            <div style="margin-top:14px;text-align:right;">
                                <button type="button" class="pbvsi-cert-btn" data-slug="${ed.slug}">Lihat Sertifikat</button>
                            </div>
                        </div>`;
                });
                html += '</div>';
                root.innerHTML = html;
                root.querySelectorAll('button[data-slug]').forEach(btn => {
                    btn.addEventListener('click', () => loadEvent(btn.getAttribute('data-slug'), 1));
                });
            } catch (e) {
                root.innerHTML = '<p>Gagal memuat direktori sertifikat.</p>';
            }
        }

        async function loadEvent(slug, page, q = '', tipe = '') {
            root.innerHTML = '<p>Memuat daftar penerima sertifikat...</p>';
            const params = new URLSearchParams({ page, q, tipe });
            try {
                const res = await fetch(`${apiBase}/api/public/sertifikat/edisi/${encodeURIComponent(slug)}?${params}`);
                const json = await res.json();
                const rows = json.data || [];
                let html = `
                    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;flex-wrap:wrap;gap:8px;">
                        <h3 style="margin:0;">${json.edisi.nama_edisi}</h3>
                        <button type="button" class="pbvsi-cert-btn pbvsi-cert-btn-outline" id="pbvsi-back">Kembali ke Direktori</button>
                    </div>
                    <form id="pbvsi-search-form" class="pbvsi-cert-filters">
                        <input type="text" id="pbvsi-q" class="pbvsi-cert-input" placeholder="Cari nama / tim / nomor..." value="${q}">
                        <select id="pbvsi-tipe" class="pbvsi-cert-input" style="max-width:180px;">
                            <option value="">Semua Kategori</option>
                            <option value="PEMAIN" ${tipe==='PEMAIN'?'selected':''}>PEMAIN</option>
                            <option value="PELATIH" ${tipe==='PELATIH'?'selected':''}>PELATIH</option>
                            <option value="WASIT" ${tipe==='WASIT'?'selected':''}>WASIT</option>
                            <option value="OFFICIAL" ${tipe==='OFFICIAL'?'selected':''}>OFFICIAL</option>
                            <option value="PANITIA" ${tipe==='PANITIA'?'selected':''}>PANITIA</option>
                        </select>
                        <button type="submit" class="pbvsi-cert-btn">Cari</button>
                    </form>
                    <ul class="pbvsi-cert-list">`;

                if (!rows.length) {
                    html += '<li style="justify-content:center;color:#6b7280;">Tidak ada data ditemukan.</li>';
                } else {
                    rows.forEach(r => {
                        html += `
                            <li>
                                <div>
                                    <strong>${r.nama_penerima}</strong><br>
                                    <small style="color:#6b7280;"><span class="pbvsi-badge">${r.penerima_tipe}</span> ${r.jabatan_peran || ''} &bull; ${r.asal_instansi_tim || 'PP. PBVSI'} &bull; <strong>${r.predikat || 'PESERTA'}</strong></small>
                                </div>
                                <div style="display:flex;gap:8px;">
                                    <a href="${r.validasi_url}" target="_blank" class="pbvsi-cert-btn pbvsi-cert-btn-outline">Validasi</a>
                                    <a href="${r.download_url}" target="_blank" class="pbvsi-cert-btn">Download PDF</a>
                                </div>
                            </li>`;
                    });
                }
                html += '</ul>';
                if (json.meta && json.meta.last_page > 1) {
                    html += '<div style="margin-top:12px;display:flex;gap:8px;justify-content:center;">';
                    if (page > 1) html += `<button type="button" class="pbvsi-cert-btn pbvsi-cert-btn-outline" data-page="${page-1}">Sebelumnya</button>`;
                    html += `<span style="align-self:center;font-size:13px;">Halaman ${page} / ${json.meta.last_page}</span>`;
                    if (page < json.meta.last_page) html += `<button type="button" class="pbvsi-cert-btn pbvsi-cert-btn-outline" data-page="${page+1}">Berikutnya</button>`;
                    html += '</div>';
                }

                root.innerHTML = html;
                root.querySelector('#pbvsi-back').addEventListener('click', loadDirectory);
                root.querySelector('#pbvsi-search-form').addEventListener('submit', e => {
                    e.preventDefault();
                    loadEvent(slug, 1, root.querySelector('#pbvsi-q').value, root.querySelector('#pbvsi-tipe').value);
                });
                root.querySelectorAll('button[data-page]').forEach(b => {
                    b.addEventListener('click', () => loadEvent(slug, parseInt(b.getAttribute('data-page')), q, tipe));
                });
            } catch (e) {
                root.innerHTML = '<p>Gagal memuat data sertifikat.</p>';
            }
        }

        loadDirectory();
    })();
    </script>
    <?php
    return ob_get_clean();
});
