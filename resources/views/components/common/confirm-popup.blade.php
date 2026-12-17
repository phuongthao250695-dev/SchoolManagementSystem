{{--
    Popup confirm dùng chung cho mọi module (không cần Bootstrap JS).
    Include 1 lần trong page, đặt NGOÀI vùng nội dung được nạp lại bằng AJAX.

    Cách dùng:
        @include('components.common.confirm-popup')

    Tham số (tùy chọn):
        confirmText  text nút đồng ý mặc định, mặc định 'OK'
        cancelText   text nút hủy mặc định, mặc định 'Cancel'

    Cách gọi popup:
    1) Khai báo bằng data attribute: nút type="button" class "js-confirm-popup" đặt trong form.
       Bấm đồng ý -> submit form chứa nút. Bấm hủy / Esc / click nền -> đóng popup, không làm gì.
        <form method="POST" action="...">
            @csrf
            <input type="hidden" name="id" value="1">
            <button type="button" class="btn btn-sm btn-outline-danger js-confirm-popup"
                    data-confirm-title="Delete User"
                    data-confirm-message="Are you sure you want to delete this user?"
                    data-confirm-text="Delete">...</button>
        </form>

    2) Gọi bằng JS:
        window.ConfirmPopup.open({
            title: 'Delete User',
            message: 'Are you sure?',
            confirmText: 'Delete',      // tùy chọn
            cancelText: 'Cancel',       // tùy chọn
            onConfirm: function () { ... }
        });
--}}
@pushOnce('styles')
    <link rel="stylesheet" href="{{ asset('css/popup.css') }}">
@endPushOnce
@pushOnce('scripts')
    <script src="{{ asset('js/popup.js') }}" defer></script>
@endPushOnce

<div id="confirmPopup" class="confirm-popup d-none"
     role="dialog" aria-modal="true" aria-labelledby="confirmPopupTitle" aria-describedby="confirmPopupMessage"
     data-default-confirm-text="{{ $confirmText ?? 'OK' }}"
     data-default-cancel-text="{{ $cancelText ?? 'Cancel' }}">
    <div class="confirm-popup-backdrop js-confirm-popup-cancel"></div>
    <div class="confirm-popup-dialog">
        <div class="confirm-popup-body">
            <!-- <div class="confirm-popup-icon">
                <i class="bi bi-exclamation-triangle-fill"></i>
            </div> -->
            <h4 id="confirmPopupTitle" class="confirm-popup-title"></h4>
            <p id="confirmPopupMessage" class="confirm-popup-message mb-0"></p>
        </div>
        <div class="confirm-popup-footer">
            <button type="button" class="btn btn-outline-secondary js-confirm-popup-cancel">{{ $cancelText ?? 'Cancel' }}</button>
            <button type="button" class="btn btn-danger js-confirm-popup-ok">{{ $confirmText ?? 'OK' }}</button>
        </div>
    </div>
</div>
