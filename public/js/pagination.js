/* =========================================================
   Pagination dùng chung - components/common/pagination
   Tự submit form "Items per page" khi người dùng đổi giá trị.
   Dùng event delegation nên vẫn hoạt động khi danh sách được nạp lại bằng AJAX.
   ========================================================= */
(function () {
    'use strict';

    document.addEventListener('change', function (event) {
        const select = event.target.closest('.js-pagination-per-page');

        if (select && select.form) {
            select.form.submit();
        }
    });
})();
