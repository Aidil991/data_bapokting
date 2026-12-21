const API = window.API;
const $ = (id) => document.getElementById(id);
const fmt = new Intl.NumberFormat("id-ID");
let state = { pengamatans: [], aktif: null, items: [] };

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

async function api(url) {
    const res = await fetch(url, {
        headers: { Accept: "application/json" },
        credentials: "same-origin",
    });
    if (!res.ok) throw new Error("Terjadi kesalahan (" + res.status + ").");
    return res.json();
}

// Rumus sama dengan halaman Data: kemarin - sekarang
function ubah(x) {
    if (x.kemarin === null || x.hari === null) return null;
    const d = x.kemarin - x.hari;
    const p = x.kemarin === 0 ? 0 : (d / x.kemarin) * 100;
    return { d, p };
}
const tampilD = (u) => (u ? (u.d > 0 ? "+" : "") + fmt.format(u.d) : "-");
const tampilP = (u) =>
    u ? (u.p > 0 ? "+" : "") + u.p.toFixed(2).replace(".", ",") + "%" : "-";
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
    const p = state.pengamatans.find(
        (p) => String(p.id) === String(state.aktif),
    );
    $("infoPengamatan").textContent = p
        ? `Tanggal: ${p.tanggal}${p.alamat ? " · Alamat: " + p.alamat : ""}`
        : "";
}

function render() {
    $("sNaik").textContent = state.items.filter(
        (x) => arah(x) === "naik",
    ).length;
    $("sStabil").textContent = state.items.filter(
        (x) => arah(x) === "stabil",
    ).length;
    $("sTurun").textContent = state.items.filter(
        (x) => arah(x) === "turun",
    ).length;

    const list = [...state.items].sort(
        (a, b) =>
            a.kategori.localeCompare(b.kategori) ||
            a.nama.localeCompare(b.nama),
    );
    const tb = $("isi");
    if (!list.length) {
        tb.innerHTML = `<tr><td colspan="10" class="empty">${
            state.aktif
                ? "Belum ada barang di pengamatan ini."
                : "Belum ada pengamatan."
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
      <td>${x.gambar ? `<img src="${esc(x.gambar)}" alt="">` : "-"}</td></tr>`;
        })
        .join("");
}

async function muat(id) {
    state = await api(API.list + (id ? `?pengamatan=${id}` : ""));
    if (!state.items) state.items = [];
    isiPilihan();
    render();
}

$("pilihPengamatan").addEventListener("change", (e) =>
    muat(e.target.value).catch(
        (err) => ($("infoPengamatan").textContent = err.message),
    ),
);

muat(null).catch((err) => ($("infoPengamatan").textContent = err.message));
