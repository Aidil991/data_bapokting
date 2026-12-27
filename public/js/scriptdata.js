const API = window.API;
const CSRF = document.querySelector('meta[name="csrf-token"]').content;

const SATUAN_AWAL = { "Sanco Botol 1Ltr": "Rp/Btl" };
const $ = (id) => document.getElementById(id);
const fmt = new Intl.NumberFormat("id-ID");
let state = { pengamatans: [], aktif: null, items: [] };
let editId = null;
let editPengId = null;

const toNum = (v) => {
    const n = parseInt(String(v).replace(/\D/g, ""), 10);
    return isNaN(n) ? null : n;
};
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
const setStatus = (t) => {
    $("status").textContent = t;
    const m = $("statusModal");
    if (m) m.textContent = t;
};
const bukaModal = (id) => ($(id).hidden = false);
const tutupModal = (id) => ($(id).hidden = true);

async function api(url, { method = "GET", body = null } = {}) {
    const headers = { Accept: "application/json", "X-CSRF-TOKEN": CSRF };
    if (body && !(body instanceof FormData)) {
        headers["Content-Type"] = "application/json";
        body = JSON.stringify(body);
    }
    const res = await fetch(url, {
        method,
        headers,
        body,
        credentials: "same-origin",
    });
    if (!res.ok) {
        let msg = "Terjadi kesalahan (" + res.status + ").";
        try {
            const j = await res.json();
            if (j.errors) msg = Object.values(j.errors)[0][0];
            else if (j.message) msg = j.message;
        } catch {}
        throw new Error(msg);
    }
    return res.json();
}

// ---------- Pengamatan ----------
const aktifObj = () =>
    state.pengamatans.find((p) => String(p.id) === String(state.aktif)) || null;

function isiPilihan() {
    const s = $("pilihPengamatan");
    if (!state.pengamatans.length) {
        s.innerHTML = '<option value="">(belum ada pengamatan)</option>';
    } else {
        s.innerHTML = state.pengamatans
            .map(
                (p) =>
                    `<option value="${p.id}">${esc(p.pasar)} (${esc(p.tanggal)})</option>`,
            )
            .join("");
        s.value = state.aktif ?? "";
    }
    const p = aktifObj();
    $("infoPengamatan").textContent = p
        ? `Tanggal: ${p.tanggal}${p.alamat ? " · Alamat: " + p.alamat : ""}`
        : "";
    isiFilter();
}

// ---------- Filter: Tahun > Bulan > Tanggal ----------
const BULAN_ID = [
    "Januari",
    "Februari",
    "Maret",
    "April",
    "Mei",
    "Juni",
    "Juli",
    "Agustus",
    "September",
    "Oktober",
    "November",
    "Desember",
];

function isiOpsi(sel, pasangan, pilih) {
    if (!pasangan.length) {
        sel.innerHTML = '<option value="">(belum ada data)</option>';
        return;
    }
    sel.innerHTML = pasangan
        .map(([v, t]) => `<option value="${esc(v)}">${esc(t)}</option>`)
        .join("");
    if (
        pilih !== undefined &&
        pasangan.some(([v]) => String(v) === String(pilih))
    )
        sel.value = pilih;
}

function isiBulanTanggal(pBulan, pId) {
    const tahun = $("fTahun").value;
    const bulan = [
        ...new Set(
            state.pengamatans
                .filter((x) => x.tanggal.startsWith(tahun))
                .map((x) => x.tanggal.slice(5, 7)),
        ),
    ].sort();
    isiOpsi(
        $("fBulan"),
        bulan.map((b) => [b, BULAN_ID[+b - 1]]),
        pBulan,
    );
    isiTanggal(pId);
}

function isiTanggal(pId) {
    const ym = $("fTahun").value + "-" + $("fBulan").value;
    const list = state.pengamatans
        .filter((x) => x.tanggal.startsWith(ym))
        .sort((a, b) => b.tanggal.localeCompare(a.tanggal));
    isiOpsi(
        $("fTanggal"),
        list.map((x) => [x.id, `${x.tanggal.slice(8, 10)} - ${x.pasar}`]),
        pId,
    );
}

function isiFilter() {
    const p = aktifObj();
    const tahun = [
        ...new Set(state.pengamatans.map((x) => x.tanggal.slice(0, 4))),
    ]
        .sort()
        .reverse();
    isiOpsi(
        $("fTahun"),
        tahun.map((t) => [t, t]),
        p ? p.tanggal.slice(0, 4) : undefined,
    );
    isiBulanTanggal(
        p ? p.tanggal.slice(5, 7) : undefined,
        p ? p.id : undefined,
    );
}

function pilihDariFilter() {
    const id = $("fTanggal").value;
    if (id) muat(id).catch((err) => setStatus(err.message));
}
$("fTahun").addEventListener("change", () => {
    isiBulanTanggal();
    pilihDariFilter();
});
$("fBulan").addEventListener("change", () => {
    isiTanggal();
    pilihDariFilter();
});
$("fTanggal").addEventListener("change", pilihDariFilter);

// ---------- Filter kategori (terisi dari barang yang sudah dimasukkan) ----------
function isiKategoriFilter() {
    const sel = $("fKategoriFilter");
    const lama = sel.value;
    const kat = [...new Set(state.items.map((x) => x.kategori))].sort((a, b) =>
        a.localeCompare(b),
    );
    sel.innerHTML =
        '<option value="">Semua kategori</option>' +
        kat.map((k) => `<option value="${esc(k)}">${esc(k)}</option>`).join("");
    sel.value = kat.includes(lama) ? lama : "";
}

async function muat(id) {
    state = await api(API.list + (id ? `?pengamatan=${id}` : ""));
    if (!state.items) state.items = [];
    isiPilihan();
    resetForm();
    render();
}

function resetPengForm() {
    editPengId = null;
    $("judulPeng").textContent = "Isi Pengamatan";
    $("btnPengamatan").textContent = "Simpan pengamatan";
}

$("btnPengBaru").onclick = () => {
    resetPengForm();
    $("tanggal").value = new Date().toISOString().slice(0, 10);
    $("pasar").value = "";
    $("alamat").value = "";
    bukaModal("modalPeng");
    $("pasar").focus();
};

$("btnEditPeng").onclick = () => {
    const p = aktifObj();
    if (!p) {
        setStatus("Pilih pengamatan yang ingin diedit.");
        return;
    }
    editPengId = p.id;
    $("judulPeng").textContent = "Edit Pengamatan";
    $("btnPengamatan").textContent = "Simpan perubahan";
    $("tanggal").value = p.tanggal;
    $("pasar").value = p.pasar;
    $("alamat").value = p.alamat || "";
    bukaModal("modalPeng");
    $("pasar").focus();
};

$("btnPengBatal").onclick = () => {
    resetPengForm();
    tutupModal("modalPeng");
};

$("btnPengamatan").onclick = async () => {
    const tanggal = $("tanggal").value;
    const pasar = $("pasar").value.trim();
    const alamat = $("alamat").value.trim();
    if (!tanggal || !pasar) {
        setStatus("Tanggal dan nama pasar wajib diisi.");
        return;
    }
    const sedangEdit = editPengId;
    $("btnPengamatan").disabled = true;
    try {
        const hasil = await api(
            sedangEdit ? `${API.pbase}/${sedangEdit}` : API.pengamatan,
            {
                method: sedangEdit ? "PUT" : "POST",
                body: { tanggal, pasar, alamat: alamat || null },
            },
        );
        $("pasar").value = "";
        $("alamat").value = "";
        resetPengForm();
        tutupModal("modalPeng");
        await muat(hasil.id);
        setStatus(
            sedangEdit
                ? "Pengamatan diperbarui."
                : "Pengamatan ditambahkan. Klik Isi Tabel untuk mengisi barang.",
        );
    } catch (e) {
        setStatus(e.message);
    } finally {
        $("btnPengamatan").disabled = false;
    }
};

$("pilihPengamatan").addEventListener("change", (e) => {
    muat(e.target.value).catch((err) => setStatus(err.message));
});

$("btnHapusPengamatan").onclick = async () => {
    const p = aktifObj();
    if (!p) return;
    if (
        !confirm(
            `Hapus pengamatan "${p.pasar}" (${p.tanggal}) beserta semua barangnya?`,
        )
    )
        return;
    try {
        await api(`${API.pbase}/${p.id}`, { method: "DELETE" });
        await muat(null);
        setStatus("Pengamatan dihapus.");
    } catch (e) {
        setStatus(e.message);
    }
};

// ---------- Form barang (popup) ----------
$("btnIsi").onclick = () => {
    if (!state.aktif) {
        setStatus("Isi pengamatan dulu (klik Isi Pengamatan).");
        return;
    }
    resetForm();
    bukaModal("modalBarang");
    $("fKat").focus();
};
$("btnBatal").onclick = () => {
    resetForm();
    tutupModal("modalBarang");
};
document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
        resetForm();
        resetPengForm();
        tutupModal("modalBarang");
        tutupModal("modalPeng");
    }
});

// Tombol X
document.querySelectorAll("[data-tutup]").forEach((b) =>
    b.addEventListener("click", () => {
        if (b.dataset.tutup === "modalBarang") resetForm();
        if (b.dataset.tutup === "modalPeng") resetPengForm();
        tutupModal(b.dataset.tutup);
    }),
);

// Klik area gelap di luar kotak untuk menutup
["modalBarang", "modalPeng"].forEach((id) =>
    $(id).addEventListener("mousedown", (e) => {
        if (e.target === $(id)) {
            if (id === "modalBarang") resetForm();
            if (id === "modalPeng") resetPengForm();
            tutupModal(id);
        }
    }),
);

$("fNama").addEventListener("change", () => {
    const s = SATUAN_AWAL[$("fNama").value.trim()];
    if (s && !$("fSat").value.trim()) $("fSat").value = s;
});
["fKem", "fHari"].forEach((id) =>
    $(id).addEventListener("input", (e) => {
        const n = toNum(e.target.value);
        e.target.value = n === null ? "" : fmt.format(n);
    }),
);

function resetForm() {
    editId = null;
    ["fNama", "fKem", "fHari", "fKet", "fStatus", "fGambar"].forEach(
        (id) => ($(id).value = ""),
    );
    $("btnTambah").textContent = "Tambah barang";
    $("judulBarang").textContent = "Isi Tabel";
}

$("btnTambah").onclick = async () => {
    if (!state.aktif) {
        setStatus("Isi pengamatan dulu.");
        return;
    }
    const kategori = $("fKat").value.trim();
    const nama = $("fNama").value.trim();
    const satuan = $("fSat").value.trim();
    if (!kategori || !nama || !satuan) {
        setStatus("Kategori, nama barang, dan satuan wajib diisi.");
        (!kategori ? $("fKat") : !nama ? $("fNama") : $("fSat")).focus();
        return;
    }

    const kem = toNum($("fKem").value);
    const hari = toNum($("fHari").value);
    const fd = new FormData();
    fd.append("pengamatan_id", state.aktif);
    fd.append("kategori", kategori);
    fd.append("nama", nama);
    fd.append("satuan", satuan);
    fd.append("kemarin", kem === null ? "" : kem);
    fd.append("hari", hari === null ? "" : hari);
    fd.append("ket", $("fKet").value.trim());
    fd.append("status", $("fStatus").value);
    const file = $("fGambar").files[0];
    if (file) fd.append("gambar", file);

    const sedangEdit = editId;
    if (sedangEdit) fd.append("_method", "PUT");

    $("btnTambah").disabled = true;
    try {
        const saved = await api(
            sedangEdit ? `${API.base}/${sedangEdit}` : API.store,
            {
                method: "POST",
                body: fd,
            },
        );
        if (sedangEdit)
            state.items = state.items.map((x) =>
                String(x.id) === String(sedangEdit) ? saved : x,
            );
        else state.items.push(saved);
        resetForm();
        render();
        if (sedangEdit) {
            tutupModal("modalBarang");
            setStatus("Perubahan disimpan.");
        } else {
            setStatus("Barang ditambahkan. Isi lagi, atau klik Tutup.");
            $("fNama").focus();
        }
    } catch (e) {
        setStatus(e.message);
    } finally {
        $("btnTambah").disabled = false;
    }
};
["fKat", "fNama", "fSat", "fKem", "fHari", "fKet"].forEach((id) =>
    $(id).addEventListener("keydown", (e) => {
        if (e.key === "Enter") $("btnTambah").click();
    }),
);

// ---------- Hitung ----------
// Perubahan (Rp) = kemarin - sekarang
// Perubahan (%)  = (kemarin - sekarang) / kemarin x 100
function ubah(x) {
    if (x.kemarin === null || x.hari === null) return null;
    const d = x.kemarin - x.hari;
    const p = x.kemarin === 0 ? 0 : (d / x.kemarin) * 100;
    return { d, p };
}
const tampilD = (u) => (u ? (u.d > 0 ? "+" : "") + fmt.format(u.d) : "-");
const tampilP = (u) =>
    u ? (u.p > 0 ? "+" : "") + u.p.toFixed(2).replace(".", ",") + "%" : "-";
// Selisih negatif = harga naik, positif = harga turun
const arah = (x) => {
    if (x.status) return x.status;
    const u = ubah(x);
    return !u ? null : u.d < 0 ? "naik" : u.d > 0 ? "turun" : "stabil";
};
const klsX = (x) => ({ naik: "up", turun: "down" })[arah(x)] || "";
const badge = (x) => {
    const a = arah(x);
    const t = { naik: "▲ Naik", turun: "▼ Turun", stabil: "► Stabil" }[a];
    return t ? `<span class="badge ${a}">${t}</span>` : "-";
};

function render() {
    const q = $("cari").value.trim().toLowerCase();
    isiKategoriFilter();
    const kat = $("fKategoriFilter").value;
    let list = state.items.filter(
        (x) =>
            (!kat || x.kategori === kat) &&
            (!q ||
                [x.nama, x.kategori, x.ket]
                    .join(" ")
                    .toLowerCase()
                    .includes(q)),
    );
    const mode = $("urut").value;
    list.sort((a, b) => {
        if (mode === "nama") return a.nama.localeCompare(b.nama);
        if (mode === "hari") return (b.hari ?? -1) - (a.hari ?? -1);
        if (mode === "persen")
            return Math.abs(ubah(b)?.p ?? 0) - Math.abs(ubah(a)?.p ?? 0);
        return (
            a.kategori.localeCompare(b.kategori) || a.nama.localeCompare(b.nama)
        );
    });

    $("sJenis").textContent = state.items.length;
    $("sNaik").textContent = state.items.filter(
        (x) => arah(x) === "naik",
    ).length;
    $("sStabil").textContent = state.items.filter(
        (x) => arah(x) === "stabil",
    ).length;
    $("sTurun").textContent = state.items.filter(
        (x) => arah(x) === "turun",
    ).length;

    const tb = $("isi");
    if (!list.length) {
        tb.innerHTML = `<tr><td colspan="11" class="empty">${
            state.items.length
                ? "Tidak ada barang yang cocok dengan pencarian atau filter."
                : state.aktif
                  ? "Belum ada barang. Klik Isi Tabel untuk menambah."
                  : "Belum ada pengamatan. Klik Isi Pengamatan."
        }</td></tr>`;
        return;
    }
    tb.innerHTML = list
        .map((x, i) => {
            const u = ubah(x);
            return `<tr>
      <td>${i + 1}</td>
      <td class="kiri">${esc(x.nama)}<br><small style="color:#64748b">${esc(x.satuan)}</small></td>
      <td>${esc(x.kategori)}</td>
      <td>${x.kemarin === null ? "-" : fmt.format(x.kemarin)}</td>
      <td>${x.hari === null ? "-" : fmt.format(x.hari)}</td>
      <td class="${klsX(x)}">${tampilD(u)}</td>
      <td class="${klsX(x)}">${tampilP(u)}</td>
      <td>${badge(x)}</td>
      <td>${esc(x.ket)}</td>
      <td>${x.gambar ? `<img src="${esc(x.gambar)}" alt="">` : "-"}</td>
      <td class="noprint"><button type="button" class="op edit" data-ubah="${x.id}">Edit</button>
        <button type="button" class="op hapus" data-hapus="${x.id}">Hapus</button></td></tr>`;
        })
        .join("");
}

$("isi").addEventListener("click", async (e) => {
    const u = e.target.dataset.ubah,
        h = e.target.dataset.hapus;
    if (u) {
        const x = state.items.find((i) => String(i.id) === u);
        if (!x) return;
        editId = u;
        $("fKat").value = x.kategori;
        $("fNama").value = x.nama;
        $("fSat").value = x.satuan;
        $("fKem").value = x.kemarin === null ? "" : fmt.format(x.kemarin);
        $("fHari").value = x.hari === null ? "" : fmt.format(x.hari);
        $("fKet").value = x.ket || "";
        $("fStatus").value = x.status || "";
        $("fGambar").value = "";
        $("btnTambah").textContent = "Simpan perubahan";
        $("judulBarang").textContent =
            "Edit barang (kosongkan foto = tetap pakai foto lama)";
        bukaModal("modalBarang");
        $("fHari").focus();
    }
    if (h && confirm("Hapus barang ini?")) {
        try {
            await api(`${API.base}/${h}`, { method: "DELETE" });
            state.items = state.items.filter((i) => String(i.id) !== h);
            render();
        } catch (err) {
            setStatus(err.message);
        }
    }
});

$("cari").addEventListener("input", render);
$("fKategoriFilter").addEventListener("change", render);
$("urut").addEventListener("change", render);
$("btnCetak").onclick = () => window.print();
$("btnHapusSemua").onclick = async () => {
    if (
        state.items.length &&
        confirm("Hapus semua barang di pengamatan ini?")
    ) {
        try {
            await api(`${API.base}?pengamatan_id=${state.aktif}`, {
                method: "DELETE",
            });
            state.items = [];
            render();
        } catch (e) {
            setStatus(e.message);
        }
    }
};

// ---------- CSV laporan bulanan ----------
$("btnCsv").onclick = async () => {
    const p = aktifObj();
    if (!p) {
        setStatus("Pilih pengamatan dulu.");
        return;
    }
    const BULAN = [
        "Januari",
        "Februari",
        "Maret",
        "April",
        "Mei",
        "Juni",
        "Juli",
        "Agustus",
        "September",
        "Oktober",
        "November",
        "Desember",
    ];
    try {
        const semua = await api(API.semua);
        const ym = p.tanggal.slice(0, 7);
        const pasar = p.pasar.trim().toLowerCase();

        const sama = semua
            .filter(
                (x) =>
                    x.pasar.trim().toLowerCase() === pasar &&
                    x.tanggal.startsWith(ym),
            )
            .sort((a, b) => a.tanggal.localeCompare(b.tanggal) || a.id - b.id);

        const peta = new Map();
        sama.forEach((ps) => {
            const tgl = parseInt(ps.tanggal.slice(8, 10), 10);
            ps.items.forEach((x) => {
                const k = [x.kategori, x.nama, x.satuan]
                    .join("|")
                    .toLowerCase();
                if (!peta.has(k))
                    peta.set(k, {
                        kategori: x.kategori,
                        nama: x.nama,
                        satuan: x.satuan,
                        h: {},
                    });
                peta.get(k).h[tgl] = x.hari;
            });
        });
        const baris = [...peta.values()].sort(
            (a, b) =>
                a.kategori.localeCompare(b.kategori) ||
                a.nama.localeCompare(b.nama),
        );

        const tahun = p.tanggal.slice(0, 4);
        const bulan = BULAN[parseInt(p.tanggal.slice(5, 7), 10) - 1];
        const hari = Array.from({ length: 31 }, (_, i) => i + 1);

        const rows = [
            ["LAPORAN INPUTAN HARGA BAHAN POKOK"],
            [
                `Kab. Karawang, Jawa Barat, ${p.pasar}, BULAN ${bulan} TAHUN ${tahun}`,
            ],
            [],
            ["No.", "Barang", "Kuantitas", "Satuan", ...hari],
        ];
        baris.forEach((b, i) => {
            rows.push([
                i + 1,
                `${b.kategori} ${b.nama}`,
                1,
                b.satuan,
                ...hari.map((d) =>
                    b.h[d] === undefined || b.h[d] === null ? "" : b.h[d],
                ),
            ]);
        });

        const csv = rows
            .map((r) =>
                r.map((c) => `"${String(c).replace(/"/g, '""')}"`).join(";"),
            )
            .join("\r\n");
        const a = document.createElement("a");
        a.href = URL.createObjectURL(
            new Blob(["\ufeff" + csv], { type: "text/csv;charset=utf-8" }),
        );
        a.download = `laporan-harga-${p.pasar.replace(/\s+/g, "-")}-${ym}.csv`;
        a.click();
        setStatus(
            `CSV dibuat: ${baris.length} barang, ${sama.length} hari pengamatan.`,
        );
    } catch (e) {
        setStatus(e.message);
    }
};

// ---------- Impor Excel ----------
const NAMA_BULAN = [
    "januari",
    "februari",
    "maret",
    "april",
    "mei",
    "juni",
    "juli",
    "agustus",
    "september",
    "oktober",
    "november",
    "desember",
];
let impor = null; // { pasar, tahun, bulan, hari: [{tanggal, items}] }

$("btnImpor").onclick = () => $("fileImpor").click();
$("btnImporBatal").onclick = () => {
    impor = null;
    tutupModal("modalImpor");
};

$("fileImpor").addEventListener("change", async (e) => {
    const f = e.target.files[0];
    e.target.value = "";
    if (!f) return;
    try {
        const buf = await f.arrayBuffer();
        const wb = XLSX.read(buf, { type: "array" });
        const baris = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], {
            header: 1,
            raw: true,
            defval: "",
        });
        impor = bacaImpor(baris);
        $("imPasar").value = impor.pasar;
        $("imBulan").value = `${impor.bulanNama} ${impor.tahun}`;
        const cocok = state.pengamatans.find(
            (p) =>
                p.pasar.trim().toLowerCase() ===
                impor.pasar.trim().toLowerCase(),
        );
        $("imAlamat").value = cocok && cocok.alamat ? cocok.alamat : "";
        const total = impor.hari.reduce((s, h) => s + h.items.length, 0);
        $("imInfo").textContent =
            `${impor.hari.length} hari berisi harga, ${impor.jmlBarang} barang, ${total} data harga.` +
            (impor.peringatan.length
                ? " Catatan: " + impor.peringatan.join("; ")
                : "");
        bukaModal("modalImpor");
    } catch (err) {
        impor = null;
        setStatus("Gagal membaca file: " + err.message);
    }
});

function bacaImpor(baris) {
    // Cari baris judul "BULAN ... TAHUN ..."
    let pasar = "",
        bulan = null,
        tahun = null,
        bulanNama = "";
    for (let i = 0; i < Math.min(baris.length, 6); i++) {
        const teks = baris[i].filter((c) => c !== "").join(" ");
        const m = teks.match(/bulan\s+([a-z]+)\s+tahun\s+(\d{4})/i);
        if (m) {
            const b = NAMA_BULAN.indexOf(m[1].toLowerCase());
            if (b < 0) throw new Error("Nama bulan tidak dikenali: " + m[1]);
            bulan = b + 1;
            tahun = +m[2];
            bulanNama =
                m[1].charAt(0).toUpperCase() + m[1].slice(1).toLowerCase();
            const bagian = teks
                .split(/bulan\s+/i)[0]
                .split(",")
                .map((s) => s.trim())
                .filter(Boolean);
            pasar =
                bagian.length >= 3
                    ? bagian[bagian.length - 1]
                    : bagian[bagian.length - 1] || "";
            break;
        }
    }
    if (!bulan) throw new Error('Baris "BULAN ... TAHUN ..." tidak ditemukan');

    // Cari baris header: kolom "No." dan angka 1..31
    const hi = baris.findIndex(
        (r) =>
            String(r[0]).trim().toLowerCase().startsWith("no") &&
            r.some((c, i) => {
                const n = Number(String(c).trim());
                return i >= 3 && Number.isInteger(n) && n >= 1 && n <= 31;
            }),
    );
    if (hi < 0)
        throw new Error(
            "Baris header (No., Barang, ..., 1, 2, ...) tidak ditemukan",
        );
    const head = baris[hi];
    const kolomHari = {};
    head.forEach((c, i) => {
        const n = parseInt(c, 10);
        if (i >= 3 && n >= 1 && n <= 31 && String(c).trim() === String(n))
            kolomHari[n] = i;
    });
    const iBarang = 1,
        iSatuan = 3;

    const peringatan = [];
    const perHari = {};
    let jmlBarang = 0;
    for (let r = hi + 1; r < baris.length; r++) {
        const row = baris[r];
        const nama = String(row[iBarang] ?? "").trim();
        if (!nama) continue;
        jmlBarang++;
        const kata = nama.split(/\s+/);
        const kategori = kata[0];
        const satuan = String(row[iSatuan] ?? "").trim() || "Rp/Kg";
        Object.entries(kolomHari).forEach(([hari, kol]) => {
            const harga = Math.round(
                Number(String(row[kol]).replace(",", ".")),
            );
            if (!harga || isNaN(harga) || harga <= 0) return; // kosong atau 0 = tidak ada data
            (perHari[hari] ||= []).push({ kategori, nama, satuan, harga });
        });
    }

    const lastDay = new Date(tahun, bulan, 0).getDate();
    const hari = Object.keys(perHari)
        .map(Number)
        .sort((a, b) => a - b)
        .filter((h) => {
            if (h > lastDay) {
                peringatan.push(
                    `tanggal ${h} tidak ada di bulan ini, dilewati`,
                );
                return false;
            }
            return true;
        })
        .map((h) => ({
            tanggal: `${tahun}-${String(bulan).padStart(2, "0")}-${String(h).padStart(2, "0")}`,
            items: perHari[h],
        }));
    if (!hari.length) throw new Error("Tidak ada harga yang terbaca");
    return { pasar, bulan, bulanNama, tahun, hari, jmlBarang, peringatan };
}

$("btnImporSimpan").onclick = async () => {
    if (!impor) return;
    const pasar = $("imPasar").value.trim();
    if (!pasar) {
        setStatus("Nama pasar wajib diisi.");
        return;
    }
    $("btnImporSimpan").disabled = true;
    $("btnImporSimpan").textContent = "Menyimpan...";
    try {
        const r = await api(API.impor, {
            method: "POST",
            body: {
                pasar,
                alamat: $("imAlamat").value.trim() || null,
                hari: impor.hari,
            },
        });
        tutupModal("modalImpor");
        impor = null;
        await muat(r.id);
        setStatus(
            `Impor selesai: ${r.dibuat} pengamatan baru, ${r.diperbarui} diperbarui, ${r.barang} data harga (${r.disalin} memakai harga terakhir).`,
        );
    } catch (e) {
        setStatus(e.message);
    } finally {
        $("btnImporSimpan").disabled = false;
        $("btnImporSimpan").textContent = "Simpan ke tabel";
    }
};

// ---------- Mulai ----------
muat(null).catch((e) => setStatus(e.message));
