const $ = (id) => document.getElementById(id);
const awal = { nama: $("pfNama").value, email: $("pfEmail").value };
const kolom = ["pfNama", "pfEmail", "pfPass", "pfPass2"];

function mode(edit) {
    kolom.forEach((id) => ($(id).disabled = !edit));
    $("blokPass2").hidden = !edit;
    $("btnEdit").hidden = edit;
    $("btnLogoutKartu").hidden = edit;
    $("btnSimpan").hidden = !edit;
    $("btnBatal").hidden = !edit;
    if (edit) $("pfNama").focus();
}

$("btnEdit").onclick = () => mode(true);
$("btnBatal").onclick = () => {
    $("pfNama").value = awal.nama;
    $("pfEmail").value = awal.email;
    $("pfPass").value = "";
    $("pfPass2").value = "";
    $("pfPass").type = "password";
    mode(false);
};

$("btnMata").onclick = () => {
    const p = $("pfPass");
    p.type = p.type === "password" ? "text" : "password";
};

$("btnLogoutKartu").onclick = () => $("formLogout").submit();

// Foto langsung dikirim setelah dipilih
$("inputFoto").addEventListener("change", (e) => {
    const f = e.target.files[0];
    if (!f) return;
    if (f.size > 2 * 1024 * 1024) {
        alert("Ukuran foto maksimal 2 MB.");
        e.target.value = "";
        return;
    }
    $("formFoto").submit();
});

// Bila ada error validasi, buka mode edit
if (document.querySelector(".pf-alert.err")) mode(true);
