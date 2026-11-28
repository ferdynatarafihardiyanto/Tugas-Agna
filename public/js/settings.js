document.addEventListener('DOMContentLoaded', function () {
    // ===== PINDAH ANTAR PANEL =====
    const menuItems = document.querySelectorAll('[data-settings]');
    const panels = document.querySelectorAll('[data-settings-panel]');

    function showSettingsPanel(name) {
        panels.forEach(function (panel) {
            panel.hidden = panel.dataset.settingsPanel !== name;
        });

        menuItems.forEach(function (item) {
            const active = item.dataset.settings === name;
            item.classList.toggle('active', active);
            item.setAttribute('aria-pressed', String(active));
        });
    }

    menuItems.forEach(function (item) {
        item.addEventListener('click', function () {
            showSettingsPanel(item.dataset.settings);
        });
    });

    if (menuItems.length > 0 && panels.length > 0) {
        showSettingsPanel('profil');
    }

    // ===== TAMPILKAN / SEMBUNYIKAN PASSWORD =====
    document.querySelectorAll('.toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.target);
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            button.innerHTML = isPassword
                ? '<i class="bi bi-eye-slash"></i>'
                : '<i class="bi bi-eye"></i>';

            button.setAttribute(
                'aria-label',
                isPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'
            );
        });
    });

    // ===== INDIKATOR KECOCOKAN & KEKUATAN PASSWORD =====
    const newPassword = document.getElementById('newPassword');
    const confirmPassword = document.getElementById('confirmPassword');
    const strengthBar = document.getElementById('passwordStrengthBar');
    const strengthText = document.getElementById('passwordStrengthText');
    const matchText = document.getElementById('passwordMatchText');

    function updateStrength() {
        if (!newPassword || !strengthBar || !strengthText) return;

        const value = newPassword.value;
        if (!value) {
            strengthBar.style.width = '0%';
            strengthText.textContent = 'Kekuatan kata sandi';
            strengthText.style.color = '';
            return;
        }

        let score = 0;
        if (value.length >= 8) score++;
        if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
        if (/\d/.test(value)) score++;
        if (/[^a-zA-Z0-9]/.test(value)) score++;

        const levels = [
            { width: '25%', text: 'Lemah', color: '#e05252' },
            { width: '50%', text: 'Cukup', color: '#e6a23c' },
            { width: '75%', text: 'Baik', color: '#4c9ad4' },
            { width: '100%', text: 'Kuat', color: '#269c68' }
        ];

        const level = levels[score - 1] || levels[0];
        strengthBar.style.width = level.width;
        strengthBar.style.background = level.color;
        strengthText.textContent = level.text;
        strengthText.style.color = level.color;
    }

    function updateMatch() {
        if (!newPassword || !confirmPassword || !matchText) return;

        if (!confirmPassword.value) {
            matchText.textContent = '';
            return;
        }

        const matches = newPassword.value === confirmPassword.value;
        matchText.textContent = matches
            ? '✓ Kata sandi cocok.'
            : 'Kata sandi belum cocok.';
        matchText.style.color = matches ? '#218653' : '#c33b3b';
    }

    if (newPassword) {
        newPassword.addEventListener('input', function () {
            updateStrength();
            updateMatch();
        });
    }

    if (confirmPassword) {
        confirmPassword.addEventListener('input', updateMatch);
    }
});
