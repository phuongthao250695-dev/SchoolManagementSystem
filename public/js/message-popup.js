/* =========================================================
   Popup message dùng chung - components/common/message-popup
   - window.MessagePopup.open({ title, message, closeText, onClose })
   ========================================================= */
(function () {
    'use strict';

    const popup = document.getElementById('messagePopup');

    if (!popup) {
        return;
    }

    const titleEl = popup.querySelector('.message-popup-title');
    const messageEl = popup.querySelector('.message-popup-message');
    const closeButton = popup.querySelector('.message-popup-button');

    let closeCallback = null;
    let lastFocused = null;

    function isOpen() {
        return !popup.classList.contains('d-none');
    }

    function open(options) {
        const opts = options || {};

        // Dùng textContent để tránh chèn HTML (XSS) từ dữ liệu truyền vào
        titleEl.textContent = opts.title || 'Notice';
        messageEl.textContent = opts.message || '';
        closeButton.textContent = opts.closeText || 'Close';
        closeCallback = typeof opts.onClose === 'function' ? opts.onClose : null;

        lastFocused = document.activeElement;
        popup.classList.remove('d-none');
        document.body.classList.add('message-popup-open');
        closeButton.focus();
    }

    function close() {
        const callback = closeCallback;

        popup.classList.add('d-none');
        document.body.classList.remove('message-popup-open');
        closeCallback = null;

        // Trả focus về phần tử đã mở popup (nếu vẫn còn trên trang)
        if (lastFocused && document.body.contains(lastFocused)) {
            lastFocused.focus();
        }
        lastFocused = null;

        if (callback) {
            callback();
        }
    }

    popup.addEventListener('click', function (event) {
        if (event.target.closest('.js-message-popup-close')) {
            close();
        }
    });

    // Esc: đóng popup
    document.addEventListener('keydown', function (event) {
        if (isOpen() && event.key === 'Escape') {
            close();
        }
    });

    window.MessagePopup = { open: open, close: close };
})();
