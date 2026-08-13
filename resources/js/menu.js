(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : null;

    document.querySelectorAll('.js-move-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();

            const body = new URLSearchParams(new FormData(form));

            fetch(form.action, {
                method: 'POST',
                headers: csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {},
                body,
                credentials: 'same-origin',
            }).then((response) => {
                if (response.ok) {
                    window.location.reload();
                } else {
                    form.submit();
                }
            }).catch(() => {
                form.submit();
            });
        });
    });

    document.querySelectorAll('.js-image-input').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            const preview = document.getElementById(input.dataset.preview);

            if (!file || !preview) return;

            preview.src = URL.createObjectURL(file);
            preview.classList.remove('d-none');
        });
    });

    document.querySelectorAll('.branch-override-toggle').forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
            const target = document.querySelector(checkbox.dataset.target);

            if (!target) return;

            target.querySelectorAll('.js-branch-input').forEach((field) => {
                field.disabled = !checkbox.checked;
            });
        });
    });
})();
