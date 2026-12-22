{{-- Xóa class (classes/index, classes/edit): confirm -> AJAX -> về danh sách hoặc hiện popup message --}}
@push('scripts')
<script>
    $(function () {
        // Event delegation: vẫn hoạt động khi danh sách được nạp lại bằng AJAX
        $(document).on('click', '.js-delete-class', function () {
            const $button = $(this);
            const form = this.form;

            window.ConfirmPopup.open({
                title: 'Delete Class',
                message: 'Are you sure you want to delete class "' + $button.attr('data-class-name') + '"?',
                confirmText: 'Delete',
                onConfirm: function () {
                    $button.prop('disabled', true);

                    $.ajax({
                        url: form.action,
                        type: 'POST',
                        data: $(form).serialize(), // gồm _token, id, per_page, sort
                        dataType: 'json',
                        success: function (res) {
                            if (res.success) {
                                window.location.href = res.redirect;
                                return;
                            }
                            $button.prop('disabled', false);
                            window.MessagePopup.open({ title: 'Cannot Delete Class', message: res.message });
                        },
                        error: function (xhr) {
                            let message = 'An error occurred while deleting the class. Please try again.';
                            if (xhr.status === 419) {
                                message = 'Your session has expired. Please refresh the page.';
                            } else if (xhr.responseJSON?.message) {
                                message = xhr.responseJSON.message;
                            }
                            $button.prop('disabled', false);
                            window.MessagePopup.open({ title: 'Error', message: message });
                        }
                    });
                }
            });
        });
    });
</script>
@endpush
