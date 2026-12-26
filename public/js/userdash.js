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
// Hindari nama ganda: "Ayam" + "Ayam Kampung Utuh" -> "Ayam Kampung Utuh"
const namaLengkap = (x) => {
    const k = String(x.kategori || "").trim();
    const n = String(x.nama || "").trim();
    return k && !n.toLowerCase().startsWith(k.toLowerCase()) ? `${k} ${n}` : n;
};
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
      <h3>${esc(namaLengkap(x))}</h3>
      <div class="baris-harga">
        <p class="hg">${harga}${x.hari === null ? "" : ` <small>/${esc(satuanPendek(x.satuan))}</small>`}</p>
        ${pil(x)}
      </div>
    </article>`;
}

// ---------- Slide: pasar > kategori > halaman (3 barang) ----------
const PER_HALAMAN = 3;
// Urutan tanggal: "awal" = mulai dari tanggal paling lama lalu maju,
// "terbaru" = mulai dari tanggal paling baru.
const MULAI_DARI = "awal";
let tanggalList = []; // urut dari lama ke baru
let tIdx = 0;
let slides = [];
let idx = 0;
let timer = null;
let tahan = false;

function pecahKategori(items) {
    const peta = new Map();
    [...items]
        .sort(
            (a, b) =>
                a.kategori.localeCompare(b.kategori) ||
                a.nama.localeCompare(b.nama),
        )
        .forEach((x) => {
            if (!peta.has(x.kategori)) peta.set(x.kategori, []);
            peta.get(x.kategori).push(x);
        });
    return peta;
}

function tambahSlides(pasarId, nama, alamat, items) {
    if (!items.length) {
        slides.push({
            pasarId,
            nama,
            alamat,
            kategori: "",
            hal: 1,
            totalHal: 1,
            items: [],
        });
        return;
    }
    pecahKategori(items).forEach((daftar, kategori) => {
        const total = Math.ceil(daftar.length / PER_HALAMAN);
        for (let h = 0; h < total; h++) {
            slides.push({
                pasarId,
                nama,
                alamat,
                kategori,
                hal: h + 1,
                totalHal: total,
                items: daftar.slice(h * PER_HALAMAN, (h + 1) * PER_HALAMAN),
            });
        }
    });
}

function bangunSlides(keAkhir = false) {
    const tgl = tanggalList[tIdx];
    const daftar = data.filter((p) => p.tanggal === tgl);

    const pakaiRata = daftar.length > 1;
    slides = [];
    if (pakaiRata) {
        tambahSlides(
            "semua",
            "Semua pasar (rata-rata)",
            `Hasil rata-rata dari ${daftar.length} pasar pantauan`,
            rataRata(daftar),
        );
    }
    daftar.forEach((p) =>
        tambahSlides(String(p.id), p.pasar, p.alamat || "", p.items),
    );

    $("pilihPasar").innerHTML =
        (pakaiRata
            ? '<option value="semua">Semua pasar (rata-rata)</option>'
            : "") +
        daftar
            .map((p) => `<option value="${p.id}">${esc(p.pasar)}</option>`)
            .join("");

    $("track").innerHTML = slides.length
        ? slides
              .map(
                  (s) =>
                      `<div class="pb-slide"><div class="pb-grid">${
                          s.items.length
                              ? s.items.map(kartu).join("")
                              : '<p class="kosong">Belum ada data harga.</p>'
                      }</div></div>`,
              )
              .join("")
        : '<div class="pb-slide"><p class="kosong">Belum ada data pada tanggal ini.</p></div>';

    $("dots").innerHTML = slides
        .map(
            (_, i) =>
                `<button type="button" class="dot" data-i="${i}" aria-label="Slide ${i + 1}"></button>`,
        )
        .join("");

    idx = keAkhir ? Math.max(0, slides.length - 1) : 0;
    // pindah tanpa animasi geser saat ganti tanggal
    const tr = $("track");
    tr.style.transition = "none";
    tampil();
    void tr.offsetWidth;
    tr.style.transition = "";
    mulaiAuto();
}

function tampil() {
    $("track").style.transform = `translateX(-${idx * 100}%)`;
    if (!slides.length) return;
    const s = slides[idx];
    $("tglAktif").textContent = tglIndo(tanggalList[tIdx]);
    $("namaPasar").textContent = s.nama;
    $("alamatPasar").textContent = s.alamat;
    $("infoKategori").textContent = s.kategori
        ? `${s.kategori}${s.totalHal > 1 ? ` (${s.hal}/${s.totalHal})` : ""}`
        : "";
    $("pilihPasar").value = s.pasarId;
    document
        .querySelectorAll("#dots .dot")
        .forEach((d, i) => d.classList.toggle("on", i === idx));
}

function pergi(i, manual = false) {
    if (!slides.length) return;
    // Lewat barang terakhir -> tanggal berikutnya
    if (i >= slides.length && tanggalList.length > 1) {
        tIdx = (tIdx + 1) % tanggalList.length;
        bangunSlides();
        return;
    }
    // Mundur dari slide pertama -> tanggal sebelumnya (slide terakhir)
    if (i < 0 && tanggalList.length > 1) {
        tIdx = (tIdx - 1 + tanggalList.length) % tanggalList.length;
        bangunSlides(true);
        return;
    }
    idx = (i + slides.length) % slides.length;
    tampil();
    if (manual) mulaiAuto();
}

function mulaiAuto() {
    clearInterval(timer);
    if (slides.length > 1) {
        timer = setInterval(() => {
            if (!tahan) pergi(idx + 1);
        }, 6000); // jeda antar slide (milidetik)
    }
}

$("gPrev").onclick = () => pergi(idx - 1, true);
$("gNext").onclick = () => pergi(idx + 1, true);
$("dots").addEventListener("click", (e) => {
    if (e.target.dataset.i !== undefined) pergi(+e.target.dataset.i, true);
});
$("pilihPasar").addEventListener("change", (e) => {
    const i = slides.findIndex((s) => s.pasarId === e.target.value);
    if (i >= 0) pergi(i, true);
});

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
        tanggalList = [...new Set(data.map((p) => p.tanggal))].sort();
        tIdx = MULAI_DARI === "terbaru" ? tanggalList.length - 1 : 0;
        bangunSlides();
    })
    .catch((e) => {
        $("track").innerHTML =
            `<div class="pb-slide"><p class="kosong">Gagal memuat data (${esc(e.message)}).</p></div>`;
    });
