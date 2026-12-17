/* =========================================================
   Popup confirm dùng chung - components/common/confirm-popup
   - window.ConfirmPopup.open({ title, message, confirmText, cancelText, onConfirm })
   - Nút .js-confirm-popup (data-confirm-title / data-confirm-message / data-confirm-text)
     đặt trong form: đồng ý -> submit form.
   Dùng event delegation nên vẫn hoạt động khi danh sách được nạp lại bằng AJAX.
   ========================================================= */
(function () {
    'use strict';

    const popup = document.getElementById('confirmPopup');

    if (!popup) {
        return;
    }

    const titleEl = popup.querySelector('.confirm-popup-title');
    const messageEl = popup.querySelector('.confirm-popup-message');
    const okButton = popup.querySelector('.js-confirm-popup-ok');
    const cancelButton = popup.querySelector('.confirm-popup-footer .js-confirm-popup-cancel');
    const defaultConfirmText = popup.dataset.defaultConfirmText || 'OK';
    const defaultCancelText = popup.dataset.defaultCancelText || 'Cancel';

    let confirmCallback = null;
    let lastFocused = null;

    function isOpen() {
        return !popup.classList.contains('d-none');
    }

    function open(options) {
        const opts = options || {};

        // Dùng textContent để tránh chèn HTML (XSS) từ dữ liệu truyền vào
        titleEl.textContent = opts.title || 'Confirm';
        messageEl.textContent = opts.message || '';
        okButton.textContent = opts.confirmText || defaultConfirmText;
        cancelButton.textContent = opts.cancelText || defaultCancelText;
        okButton.disabled = false;
        confirmCallback = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;

        lastFocused = document.activeElement;
        popup.classList.remove('d-none');
        document.body.classList.add('confirm-popup-open');
        // Focus nút Cancel trước để tránh vô tình xác nhận khi nhấn Enter
        cancelButton.focus();
    }

    function close() {
        popup.classList.add('d-none');
        document.body.classList.remove('confirm-popup-open');
        confirmCallback = null;

        // Trả focus về nút đã mở popup (nếu nút vẫn còn trên trang)
        if (lastFocused && document.body.contains(lastFocused)) {
            lastFocused.focus();
        }
        lastFocused = null;
    }

    function confirm() {
        const callback = confirmCallback;

        // Chặn bấm OK nhiều lần (gửi request trùng)
        okButton.disabled = true;
        close();

        if (callback) {
            callback();
        }
    }

    document.addEventListener('click', function (event) {
        // Mở popup từ nút có data attribute
        const trigger = event.target.closest('.js-confirm-popup');

        if (trigger) {
            event.preventDefault();
            const form = trigger.form || trigger.closest('form');

            open({
                title: trigger.dataset.confirmTitle,
                message: trigger.dataset.confirmMessage,
                confirmText: trigger.dataset.confirmText,
                cancelText: trigger.dataset.cancelText,
                onConfirm: form ? function () { form.submit(); } : null
            });
            return;
        }

        if (!isOpen()) {
            return;
        }

        if (event.target.closest('.js-confirm-popup-ok')) {
            confirm();
        } else if (event.target.closest('.js-confirm-popup-cancel')) {
            close();
        }
    });

    // Esc: đóng popup
    document.addEventListener('keydown', function (event) {
        if (isOpen() && event.key === 'Escape') {
            close();
        }
    });

    window.ConfirmPopup = { open: open, close: close };
})();
