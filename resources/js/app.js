/* Bels Fashion — interaksi ringan (modal, filter, form kasir). Tanpa dependensi. */
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const rupiah = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');

/* ---------- Modal ---------- */
function bukaModal(id, data = {}) {
    const m = document.getElementById(id);
    if (!m) return;
    const form = $('form', m);
    if (data.action && form) form.action = data.action;
    if (data.method && form) {
        const spoof = $('input[name=_method]', form);
        if (spoof) spoof.value = data.method;
    }
    Object.entries(data.fill || {}).forEach(([nama, nilai]) => {
        const radios = $$(`input[type=radio][name="${nama}"]`, m);
        if (radios.length) {
            radios.forEach((r) => { r.checked = r.value === String(nilai); });
            radios[0].dispatchEvent(new Event('change', { bubbles: true }));
            return;
        }
        const el = $(`[name="${nama}"]`, m);
        if (el && nilai !== null && nilai !== undefined) {
            el.value = nilai;
            el.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });
    m.classList.add('open');
    document.body.style.overflow = 'hidden';
    const pertama = $('input:not([type=hidden]):not([readonly]), select', m);
    if (pertama && !data.noFocus) setTimeout(() => pertama.focus(), 30);
}
function tutupModal(m) {
    m.classList.remove('open');
    if (!$('.backdrop.open')) document.body.style.overflow = '';
}

document.addEventListener('click', (e) => {
    const buka = e.target.closest('[data-open]');
    if (buka) {
        e.preventDefault();
        let data = {};
        if (buka.dataset.modal) data = JSON.parse(buka.dataset.modal);
        $$('.menu').forEach((x) => (x.hidden = true));
        bukaModal(buka.dataset.open, data);
        return;
    }
    const tutup = e.target.closest('[data-close]');
    if (tutup) return tutupModal(tutup.closest('.backdrop'));
    if (e.target.classList?.contains('backdrop')) return tutupModal(e.target);

    const menu = e.target.closest('[data-menu]');
    $$('.menu').forEach((x) => { if (!menu || x !== menu.nextElementSibling) x.hidden = true; });
    if (menu) { const mn = menu.nextElementSibling; mn.hidden = !mn.hidden; return; }

    const prof = e.target.closest('[data-profile]');
    const popup = $('#profile-popup');
    if (popup) popup.hidden = prof ? !popup.hidden : true;
});
document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') $$('.backdrop.open').forEach(tutupModal);
});

/* ---------- Detail produk (modal "Detail Produk") ---------- */
document.addEventListener('click', (e) => {
    const b = e.target.closest('[data-detail]');
    if (!b) return;
    const d = JSON.parse(b.dataset.detail);
    const rp = (v) => (v === null || v === undefined ? '—' : rupiah(v));
    const set = (k, v) => { const el = $(`[data-d="${k}"]`); if (el) el.textContent = v; };
    set('nama', d.nama); set('sku', d.sku); set('kategori', d.kategori); set('warna', d.warna);
    set('harga_beli', rp(d.harga_beli)); set('harga_jual', rp(d.harga_jual)); set('batas', d.batas + ' pcs');
    const ukuran = [...new Set(Object.values(d.matriks).flatMap((x) => Object.keys(x)))];
    set('ukuran', ukuran.join(', ') || '—');
    const cabang = Object.keys(d.matriks);
    set('cabang', cabang.length ? cabang.join(', ') : '—');
    let total = 0;
    const tb = $('[data-d="matriks"]');
    tb.innerHTML = cabang.map((c) => {
        const sub = Object.values(d.matriks[c]).reduce((a, v) => a + v, 0);
        total += sub;
        return `<tr><td>${c}</td><td>${ukuran.map((u) => `${u}: <b>${d.matriks[c][u] ?? 0}</b>`).join(' &nbsp; ')}</td><td><b>${sub}</b></td></tr>`;
    }).join('');
    set('total', total + ' pcs');
    bukaModal('modal-detail', { noFocus: true });
});

/* ---------- Filter otomatis ---------- */
$$('form[data-auto] select').forEach((s) => s.addEventListener('change', () => s.form.submit()));
$$('form[data-auto] input[type=search]').forEach((i) => {
    let t;
    i.addEventListener('input', () => { clearTimeout(t); t = setTimeout(() => i.form.submit(), 450); });
    if (i.value) { const n = i.value.length; i.focus(); i.setSelectionRange(n, n); }
});

/* ---------- Konfirmasi ---------- */
document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f.dataset.confirm && !confirm(f.dataset.confirm)) e.preventDefault();
    // Cegah klik ganda (PRD 5.2: idempotensi pada form transaksi)
    if (!e.defaultPrevented) {
        $$('button[type=submit]', f).forEach((b) => { b.disabled = true; b.style.opacity = '.7'; });
    }
});

/* ---------- Isi data contoh (Tambah Produk) ---------- */
const CONTOH = [
    { nama_produk: 'Kaos Dino Adventure', kode_produk: 'BL-KAO-031', warna: 'Abu-abu', ukuran: 'M', harga_beli: 48000, harga_jual: 89000, stok_awal: 24 },
    { nama_produk: 'Dress Lily Pastel', kode_produk: 'BL-DRS-024', warna: 'Kuning pastel', ukuran: 'S', harga_beli: 88000, harga_jual: 159000, stok_awal: 18 },
    { nama_produk: 'Celana Chino Kids', kode_produk: 'BL-CLN-040', warna: 'Krem', ukuran: 'L', harga_beli: 62000, harga_jual: 115000, stok_awal: 20 },
];
let idxContoh = 0;
$$('[data-sample]').forEach((b) => b.addEventListener('click', () => {
    const f = b.closest('form');
    const c = CONTOH[idxContoh++ % CONTOH.length];
    Object.entries(c).forEach(([k, v]) => { const el = $(`[name="${k}"]`, f); if (el) el.value = v; });
    const kat = $('[name=id_kategori]', f);
    if (kat && kat.options.length > 1 && kat.selectedIndex < 1) kat.selectedIndex = 1;
    const cab = $('[name=id_cabang]', f);
    if (cab && cab.selectedIndex < 1) cab.selectedIndex = 1;
}));

/* ---------- Kategori baru ---------- */
$$('select[name=id_kategori][data-baru]').forEach((s) => {
    const box = $('[data-kategori-baru]', s.form);
    const sync = () => { box.hidden = s.value !== '__baru'; };
    s.addEventListener('change', sync); sync();
});

/* ---------- Sumber stok (supplier / pusat) ---------- */
$$('form [name=sumber]').forEach((r) => {
    const f = r.form;
    const sync = () => {
        const v = ($('[name=sumber]:checked', f) || {}).value || 'supplier';
        $$('[data-supplier-only]', f).forEach((x) => (x.hidden = v !== 'supplier'));
    };
    $$('[name=sumber]', f).forEach((x) => x.addEventListener('change', sync)); sync();
});

/* ---------- Form kasir: Catat Penjualan ---------- */
const kasir = $('#form-penjualan');
if (kasir && window.BELS_KATALOG) {
    const K = window.BELS_KATALOG;
    const fProduk = $('[name=id_produk]', kasir), fUkuran = $('[name=ukuran]', kasir), fCabang = $('[name=id_cabang]', kasir);
    const fJumlah = $('[name=jumlah]', kasir), fHarga = $('#harga-satuan'), fTotal = $('#total-harga'), info = $('#info-stok');
    const produk = () => K.find((p) => String(p.id) === fProduk.value);
    const sinkron = () => {
        const p = produk();
        const sebelum = fUkuran.value;
        const stokCab = (p && p.stok[fCabang.value]) || {};
        fUkuran.innerHTML = Object.keys(stokCab).map((u) => `<option value="${u}">${u}</option>`).join('') || '<option value="">—</option>';
        if (stokCab[sebelum] !== undefined) fUkuran.value = sebelum;
        const tersedia = stokCab[fUkuran.value] ?? 0;
        fHarga.value = p ? rupiah(p.harga) : '';
        const qty = Math.max(parseInt(fJumlah.value || '0', 10), 0);
        fTotal.value = p ? rupiah(p.harga * qty) : '';
        info.textContent = p ? `Stok tersedia: ${tersedia} pcs` : '';
        info.style.color = p && qty > tersedia ? '#bc575d' : '';
    };
    [fProduk, fUkuran, fCabang, fJumlah].forEach((el) => el.addEventListener('change', sinkron));
    fJumlah.addEventListener('input', sinkron);
    fProduk.addEventListener('change', () => { fUkuran.value = ''; sinkron(); });
    document.querySelectorAll('[data-open=modal-penjualan]').forEach((b) => b.addEventListener('click', () => setTimeout(sinkron, 0)));
    sinkron();
}

/* ---------- Toast & buka ulang modal bila validasi gagal ---------- */
$$('.toast').forEach((t) => setTimeout(() => t.remove(), 6000));
if (window.BELS_OPEN) bukaModal(window.BELS_OPEN, { noFocus: true });
if (document.body.dataset.cetak) setTimeout(() => window.print(), 400);
