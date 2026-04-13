function konfirmasiHapus(pesan) {
    return confirm(pesan || 'Apakah yakin ingin menghapus data ini?');
}

document.addEventListener('DOMContentLoaded', function () {
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 500);
        }, 1000);
    });

    var platInput = document.getElementById('plat_nomor');
    if (platInput) {
        platInput.addEventListener('input', function () {
            this.value = this.value.toUpperCase();
        });
    }
});

function printStruk() {
    window.print();
}
