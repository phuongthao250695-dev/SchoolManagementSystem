{{--
    Popup hiển thị message dùng chung cho cả hệ thống (không cần Bootstrap JS).
    Đã include sẵn trong layouts/admin cùng CSS/JS, view không cần include lại.

    Cách gọi:
        window.MessagePopup.open({
            title: 'Notice',        // tùy chọn
            message: '...',
            closeText: 'Close',     // tùy chọn
            onClose: function () { ... }   // tùy chọn
        });
--}}
<div id="messagePopup" class="message-popup d-none"
     role="alertdialog" aria-modal="true" aria-labelledby="messagePopupTitle" aria-describedby="messagePopupMessage">
    <div class="message-popup-backdrop js-message-popup-close"></div>
    <div class="message-popup-dialog">
        <div class="message-popup-body">
            <span class="message-popup-icon"><i class="bi bi-exclamation-circle"></i></span>
            <h4 id="messagePopupTitle" class="message-popup-title"></h4>
            <p id="messagePopupMessage" class="message-popup-message mb-0"></p>
        </div>
        <div class="message-popup-footer">
            <button type="button" class="btn btn-primary message-popup-button js-message-popup-close">Close</button>
        </div>
    </div>
</div>
