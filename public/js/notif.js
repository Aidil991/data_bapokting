(function () {
    const cfg = window.NOTIF;
    const tombol = document.getElementById("ntBtn");
    if (!cfg || !tombol) return;

    const $ = (id) => document.getElementById(id);
    const fmt = new Intl.NumberFormat("id-ID");
    const meta = document.querySelector('meta[name="csrf-token"]');
    const esc = (s) =>
        String(s ?? "").replace(/[&<>"']/g, (c) =>
            ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c],
        );
    const rp = (v) => (v === null || v === undefined ? "-" : "Rp " + fmt.format(v));
    const waktu = (iso) =>
        new Date(iso).toLocaleString("id-ID", {
            day: "2-digit", month: "short", year: "numeric", hour: "2-digit", minute: "2-digit",
        });
    const tglIndo = (s) => (s ? s.split("-").reverse().join("/") : "");

    let terbuka = false;
    let daftar = [];

    function item(n) {
        const nama = esc(((n.kategori || "") + " " + (n.nama || "")).trim());
        const sat = n.satuan ? " /" + esc(String(n.satuan).replace(/^rp\//i, "")) : "";
        let label = "", kls = n.aksi, isi = "";

        if (n.aksi === "tambah") {
            label = "Barang baru";
            isi = `<b>${nama}</b><div class="nt-hg">${rp(n.baru)}${sat}</div>`;
        } else if (n.aksi === "ubah") {
            label = "Harga diubah";
            const naik = n.baru > n.lama;
            kls = n.baru === n.lama ? "ubah" : naik ? "naik" : "turun";
            isi = `<b>${nama}</b><div class="nt-hg ${kls}">${rp(n.lama)} &rarr; ${rp(n.baru)}${sat} ${
                n.lama !== null && n.baru !== null && n.baru !== n.lama
                    ? (naik ? "&#9650;" : "&#9660;")
                    : ""
            }</div>`;
        } else if (n.aksi === "hapus") {
            label = "Dihapus";
            isi = nama ? `<b>${nama}</b>` : "";
            isi += n.catatan ? `<div class="nt-ket">${esc(n.catatan)}</div>` : "";
        } else {
            label = "Impor data";
            isi = `<div class="nt-ket">${esc(n.catatan)}</div>`;
        }

        const lokasi = [n.pasar ? esc(n.pasar) : "", n.tanggal ? "tanggal " + tglIndo(n.tanggal) : ""]
            .filter(Boolean).join(" · ");

        return `<div class="nt-item ${n.baru_dibaca ? "baru" : ""}">
          <span class="nt-tag ${kls}">${label}</span>
          ${isi}
          ${lokasi ? `<div class="nt-lok">${lokasi}</div>` : ""}
          <div class="nt-waktu">Diubah ${waktu(n.waktu)}</div>
        </div>`;
    }

    function gambar() {
        $("ntIsi").innerHTML = daftar.length
            ? daftar.map(item).join("")
            : '<p class="nt-kosong">Belum ada perubahan harga.</p>';
    }

    function badge(n) {
        const b = $("ntBadge");
        b.textContent = n > 99 ? "99+" : n;
        b.hidden = n < 1;
    }

    async function muat() {
        try {
            const r = await fetch(cfg.list, { headers: { Accept: "application/json" }, credentials: "same-origin" });
            if (!r.ok) return;
            const d = await r.json();
            daftar = d.data;
            if (terbuka) gambar();
            else badge(d.belum);
        } catch (e) {}
    }

    async function tandaiBaca() {
        try {
            await fetch(cfg.baca, {
                method: "POST",
                headers: { Accept: "application/json", "X-CSRF-TOKEN": meta ? meta.content : "" },
                credentials: "same-origin",
            });
            badge(0);
        } catch (e) {}
    }

    function buka(ya) {
        terbuka = ya;
        $("ntPanel").hidden = !ya;
        tombol.setAttribute("aria-expanded", ya ? "true" : "false");
        if (ya) {
            gambar();
            muat().then(() => { gambar(); tandaiBaca(); });
        }
    }

    tombol.addEventListener("click", (e) => { e.stopPropagation(); buka(!terbuka); });
    document.addEventListener("click", (e) => { if (terbuka && !$("nt").contains(e.target)) buka(false); });
    document.addEventListener("keydown", (e) => { if (e.key === "Escape" && terbuka) buka(false); });

    muat();
    setInterval(() => { if (!document.hidden) muat(); }, 30000);
})();