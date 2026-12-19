(function () {
    'use strict';

    // Toggle sidebar: collapse di desktop, drawer di mobile
    const hamburger = document.getElementById('hamburgerBtn');
    const overlay = document.getElementById('sidebarOverlay');

    if (hamburger) {
        hamburger.addEventListener('click', function () {
            if (window.innerWidth <= 900) {
                document.body.classList.toggle('sidebar-open');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
            }
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            document.body.classList.remove('sidebar-open');
        });
    }

    // Dropdown profil di topbar
    const profileTrigger = document.getElementById('profileTrigger');
    const profileDropdown = document.getElementById('profileDropdown');

    if (profileTrigger && profileDropdown) {
        profileTrigger.addEventListener('click', function (event) {
            event.stopPropagation();
            profileDropdown.classList.toggle('open');
        });

        document.addEventListener('click', function (event) {
            if (!profileDropdown.contains(event.target) && !profileTrigger.contains(event.target)) {
                profileDropdown.classList.remove('open');
            }
        });
    }

    // Tombol tampil/sembunyikan password di halaman login
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            const target = document.querySelector(button.getAttribute('data-toggle-password'));
            if (!target) return;

            const show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            button.classList.toggle('showing', show);
            button.setAttribute('aria-pressed', show ? 'true' : 'false');
            button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });

    // Form dengan konfirmasi: gunakan modal kustom, bukan confirm() bawaan browser
    const confirmModal = document.getElementById('confirmModal');
    const confirmMessage = document.getElementById('confirmMessage');
    const confirmOk = document.getElementById('confirmOk');
    const confirmCancel = document.getElementById('confirmCancel');
    let pendingForm = null;

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.confirmed === '1') return;

            event.preventDefault();
            pendingForm = form;
            if (confirmMessage) confirmMessage.textContent = form.getAttribute('data-confirm');
            if (confirmModal) confirmModal.classList.add('open');
        });
    });

    if (confirmOk) {
        confirmOk.addEventListener('click', function () {
            if (!pendingForm) return;
            pendingForm.dataset.confirmed = '1';
            if (confirmModal) confirmModal.classList.remove('open');
            pendingForm.submit();
        });
    }

    function closeConfirm() {
        pendingForm = null;
        if (confirmModal) confirmModal.classList.remove('open');
    }

    if (confirmCancel) confirmCancel.addEventListener('click', closeConfirm);
    if (confirmModal) {
        confirmModal.addEventListener('click', function (event) {
            if (event.target === confirmModal) closeConfirm();
        });
    }

    // Filter select yang langsung mengirim form saat berubah
    document.querySelectorAll('[data-auto-submit]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) select.form.submit();
        });
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') {
            closeConfirm();
            if (profileDropdown) profileDropdown.classList.remove('open');
            document.body.classList.remove('sidebar-open');
        }
    });
})();
