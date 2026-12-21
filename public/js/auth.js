// Tombol lihat/sembunyikan password
document.querySelectorAll(".toggle-pw").forEach((btn) => {
    btn.addEventListener("click", () => {
        const input = btn.previousElementSibling;
        const show = input.type === "password";
        input.type = show ? "text" : "password";
        btn.textContent = show ? "Sembunyi" : "Lihat";
    });
});

// Cegah double submit
document.querySelectorAll("form").forEach((form) => {
    form.addEventListener("submit", () => {
        const btn = form.querySelector("button[type=submit]");
        if (btn) {
            btn.disabled = true;
            btn.textContent = "Memproses...";
        }
    });
});
