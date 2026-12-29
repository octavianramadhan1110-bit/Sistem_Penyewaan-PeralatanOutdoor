/* ==========================================================================
   WB Adventure - Helper Input Nominal Rupiah dengan Separator Ribuan
   Memformat angka secara real-time (150000 -> 150.000) dan membersihkan titik
   kembali menjadi angka murni saat form dikirim ke backend.
   ========================================================================== */

(function () {
    window.parseRupiahValue = function (val) {
        const digits = String(val ?? '').replace(/[^0-9]/g, '');
        return digits === '' ? 0 : parseInt(digits, 10);
    };

    window.formatRupiahDigits = function (val) {
        const digits = String(val ?? '').replace(/[^0-9]/g, '');
        if (digits === '') return '';
        const normalized = String(parseInt(digits, 10));
        return normalized.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    };

    window.formatRupiahInput = function (input) {
        if (!input) return;
        input.value = window.formatRupiahDigits(input.value);
    };

    document.addEventListener('DOMContentLoaded', function () {
        const inputs = document.querySelectorAll('.js-rupiah-input');
        if (!inputs.length) return;

        inputs.forEach((input) => {
            window.formatRupiahInput(input);

            input.addEventListener('input', function () {
                window.formatRupiahInput(this);
            });

            input.addEventListener('change', function () {
                window.formatRupiahInput(this);
            });

            const form = input.closest('form');
            if (form && !form.dataset.rupiahSubmitBound) {
                form.dataset.rupiahSubmitBound = '1';
                form.addEventListener('submit', function () {
                    form.querySelectorAll('.js-rupiah-input').forEach((el) => {
                        const raw = String(el.value ?? '').replace(/[^0-9]/g, '');
                        el.value = raw === '' ? '' : String(parseInt(raw, 10));
                    });
                });
            }
        });
    });
})();
