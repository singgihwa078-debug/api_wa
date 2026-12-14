document.addEventListener('DOMContentLoaded', function () {
    // Validasi Form Client-Side Bootstrap 5
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function (event) {
            const pass = document.getElementById('password');
            const confirmPass = document.getElementById('confirm_password');

            if (pass && confirmPass) {
                if (pass.value !== confirmPass.value) {
                    confirmPass.setCustomValidity('Konfirmasi password tidak cocok.');
                } else {
                    confirmPass.setCustomValidity('');
                }
            }

            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Reset customValidity saat user mengetik ulang konfirmasi password
    const confirmInput = document.getElementById('confirm_password');
    const passInput = document.getElementById('password');
    if (confirmInput && passInput) {
        confirmInput.addEventListener('input', () => {
            confirmInput.setCustomValidity(passInput.value !== confirmInput.value ? 'Tidak cocok' : '');
        });
        passInput.addEventListener('input', () => {
            confirmInput.setCustomValidity(passInput.value !== confirmInput.value ? 'Tidak cocok' : '');
        });
    }
});
