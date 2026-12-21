const API = window.API;
const $ = (id) => document.getElementById(id);
const fmt = new Intl.NumberFormat("id-ID");
let data = [];

const esc = (s) =>
    String(s ?? "").replace(
        /[&<>"']/g,
        (c) =>
            ({
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#39;",
            })[c],
    );
const tglIndo = (s) => s.split("-").reverse().join("/");
const satuanPendek = (s) => {
    s = String(s || "");
    return s.toLowerCase().startsWith("rp/") ? s.slice(3) : s;
};

// kemarin - sekarang: negatif = naik, positif = turun
function arahDari(x) {
    if (x.status) return x.status;
    if (x.kemarin === null || x.hari === null) return null;
    const d = x.kemarin - x.hari;
    return d < 0 ? "naik" : d > 0 ? "turun" : "stabil";
}

// Gabungkan beberapa pasar menjadi rata-rata per barang
function rataRata(daftar) {
    const peta = new Map();
    daftar.forEach((p) =>
        p.items.forEach((x) => {
            const k = [x.kategori, x.nama].join("|").toLowerCase();
            if (!peta.has(k)) peta.set(k, { ...x, _h: [], _k: [] });
            const o = peta.get(k);
            if (x.hari !== null) o._h.push(x.hari);
            if (x.kemarin !== null) o._k.push(x.kemarin);
            if (x.gambar && !o.gambar) o.gambar = x.gambar;
        }),
    );
    const avg = (a) =>
        a.length ? Math.round(a.reduce((s, v) => s + v, 0) / a.length) : null;
    return [...peta.values()].map((o) => ({
        kategori: o.kategori,
        nama: o.nama,
        satuan: o.satuan,
        gambar: o.gambar,
        hari: avg(o._h),
        kemarin: avg(o._k),
        status: null,
    }));
}

function pil(x) {
    const a = arahDari(x);
    if (!a) return '<span class="pil kosong">-</span>';
    if (a === "stabil") return '<span class="pil stabil">&#8212; Stabil</span>';
    const d =
        x.kemarin !== null && x.hari !== null
            ? Math.abs(x.kemarin - x.hari)
            : null;
    const teks =
        d === null
            ? a === "naik"
                ? "Naik"
                : "Turun"
            : (a === "naik" ? "+Rp " : "-Rp ") + fmt.format(d);
    return `<span class="pil ${a}">${a === "naik" ? "&#8599;" : "&#8600;"} ${teks}</span>`;
}

function kartu(x) {
    const img = x.gambar
        ? `<img src="${esc(x.gambar)}" alt="${esc(x.nama)}" loading="lazy">`
        : '<span class="ph">&#128247;</span>';
    const harga = x.hari === null ? "-" : "Rp " + fmt.format(x.hari);
    return `<article class="kartu">
      <div class="gb">${img}</div>
      <h3>${esc(x.kategori)} ${esc(x.nama)}</h3>
      <p class="hg">${harga}${x.hari === null ? "" : ` <small>/${esc(satuanPendek(x.satuan))}</small>`}</p>
      ${pil(x)}
    </article>`;
}

// ---------- Slide antar pasar ----------
let slides = []; // [{ id, sub, items }]
let idx = 0;
let timer = null;
let tahan = false;

function bangunSlides() {
    const tgl = $("pilihTgl").value;
    const daftar = data.filter((p) => p.tanggal === tgl);
    slides = [];

    if (daftar.length > 1) {
        slides.push({
            id: "semua",
            sub: `Hasil rata-rata dari ${daftar.length} pasar pantauan di Kabupaten Karawang`,
            items: rataRata(daftar),
        });
    }
    daftar.forEach((p) =>
        slides.push({
            id: String(p.id),
            sub: `${p.pasar}${p.alamat ? " · " + p.alamat : ""}`,
            items: p.items,
        }),
    );

    $("pilihPasar").innerHTML =
        (daftar.length > 1
            ? '<option value="semua">Semua pasar (rata-rata)</option>'
            : "") +
        daftar
            .map((p) => `<option value="${p.id}">${esc(p.pasar)}</option>`)
            .join("");

    $("track").innerHTML = slides.length
        ? slides
              .map((s) => {
                  const items = [...s.items].sort(
                      (a, b) =>
                          a.kategori.localeCompare(b.kategori) ||
                          a.nama.localeCompare(b.nama),
                  );
                  return `<div class="pb-slide"><div class="pb-grid">${
                      items.length
                          ? items.map(kartu).join("")
                          : '<p class="kosong">Belum ada data harga.</p>'
                  }</div></div>`;
              })
              .join("")
        : '<div class="pb-slide"><p class="kosong">Belum ada data pada tanggal ini.</p></div>';

    $("dots").innerHTML = slides
        .map(
            (_, i) =>
                `<button type="button" class="dot" data-i="${i}" aria-label="Slide ${i + 1}"></button>`,
        )
        .join("");

    idx = 0;
    tampil();
    mulaiAuto();
}

function tampil() {
    $("track").style.transform = `translateX(-${idx * 100}%)`;
    if (!slides.length) return;
    $("subJudul").textContent = slides[idx].sub;
    $("pilihPasar").value = slides[idx].id;
    document
        .querySelectorAll("#dots .dot")
        .forEach((d, i) => d.classList.toggle("on", i === idx));
}

function pergi(i, manual = false) {
    if (!slides.length) return;
    idx = (i + slides.length) % slides.length;
    tampil();
    if (manual) mulaiAuto();
}

function mulaiAuto() {
    clearInterval(timer);
    if (slides.length > 1) {
        timer = setInterval(() => {
            if (!tahan) pergi(idx + 1);
        }, 20000);
    }
}

$("gPrev").onclick = () => pergi(idx - 1, true);
$("gNext").onclick = () => pergi(idx + 1, true);
$("dots").addEventListener("click", (e) => {
    if (e.target.dataset.i !== undefined) pergi(+e.target.dataset.i, true);
});
$("pilihPasar").addEventListener("change", (e) => {
    const i = slides.findIndex((s) => s.id === e.target.value);
    if (i >= 0) pergi(i, true);
});
$("pilihTgl").addEventListener("change", bangunSlides);

const vw = $("gView");
vw.addEventListener("mouseenter", () => (tahan = true));
vw.addEventListener("mouseleave", () => (tahan = false));
let x0 = null;
vw.addEventListener("pointerdown", (e) => (x0 = e.clientX));
vw.addEventListener("pointerup", (e) => {
    if (x0 === null) return;
    const dx = e.clientX - x0;
    x0 = null;
    if (Math.abs(dx) > 50) pergi(idx + (dx < 0 ? 1 : -1), true);
});
document.addEventListener("visibilitychange", () => (tahan = document.hidden));

// ---------- Mulai ----------
fetch(API.semua, {
    headers: { Accept: "application/json" },
    credentials: "same-origin",
})
    .then((r) => {
        if (!r.ok) throw new Error(r.status);
        return r.json();
    })
    .then((d) => {
        data = d;
        if (!data.length) {
            $("track").innerHTML =
                '<div class="pb-slide"><p class="kosong">Belum ada data pengamatan.</p></div>';
            return;
        }
        const tanggal = [...new Set(data.map((p) => p.tanggal))]
            .sort()
            .reverse();
        $("pilihTgl").innerHTML = tanggal
            .map((t) => `<option value="${t}">${tglIndo(t)}</option>`)
            .join("");
        bangunSlides();
    })
    .catch((e) => {
        $("track").innerHTML =
            `<div class="pb-slide"><p class="kosong">Gagal memuat data (${esc(e.message)}).</p></div>`;
    });
