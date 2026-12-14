(function () {
    const sidebar = document.getElementById('ccSidebar');
    const backdrop = document.getElementById('ccSidebarBackdrop');
    const toggles = document.querySelectorAll('[data-sidebar-toggle]');

    function closeSidebar() {
        sidebar?.classList.remove('show');
        backdrop?.classList.remove('show');
    }

    toggles.forEach(function (button) {
        button.addEventListener('click', function () {
            sidebar?.classList.toggle('show');
            backdrop?.classList.toggle('show');
        });
    });

    backdrop?.addEventListener('click', closeSidebar);

    // Pratinjau nama file yang dipilih.
    document.querySelectorAll('[data-file-input]').forEach(function (input) {
        const target = document.querySelector(input.dataset.fileInput);
        input.addEventListener('change', function () {
            if (!target) return;
            const files = Array.from(input.files || []);
            target.textContent = files.length
                ? files.map(function (file) { return file.name; }).join(', ')
                : '';
        });
    });

    // Tampilkan/sembunyikan password.
    document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.querySelector(button.dataset.togglePassword);
            if (!input) return;
            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';
            button.innerHTML = isPassword ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
        });
    });
    // Rating bintang: isi bintang sesuai pilihan.
    document.querySelectorAll('[data-star-rating]').forEach(function (group) {
        const inputs = Array.from(group.querySelectorAll('input[type="radio"]'));
        const icons = Array.from(group.querySelectorAll('i'));

        function paint(value) {
            icons.forEach(function (icon, index) {
                icon.classList.toggle('bi-star-fill', index < value);
                icon.classList.toggle('bi-star', index >= value);
            });
        }

        inputs.forEach(function (input) {
            input.addEventListener('change', function () {
                paint(Number(input.value));
            });
        });

        icons.forEach(function (icon, index) {
            icon.parentElement.addEventListener('mouseenter', function () {
                paint(index + 1);
            });
        });

        group.addEventListener('mouseleave', function () {
            const checked = inputs.find(function (input) { return input.checked; });
            paint(checked ? Number(checked.value) : 0);
        });
    });
})();
