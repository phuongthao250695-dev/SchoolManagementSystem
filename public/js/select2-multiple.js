/* =========================================================
   Select2 multiple - components/common/select2-multiple
   - Option render sẵn từ server, search ở client theo name hoặc code (data-search).
   - Chọn nhiều option: mỗi option được chọn là 1 hidden input name[] trong .js-select2m-values.
   - Bắn event jQuery select2m:change (ids) trên phần tử .js-select2m.
   Dùng event delegation nên không cần khởi tạo.
   ========================================================= */
(function ($) {
    'use strict';

    function isOpen($root) {
        return !$root.find('.js-select2m-dropdown').hasClass('d-none');
    }

    function open($root) {
        // Chỉ mở 1 select2 multiple tại 1 thời điểm
        $('.js-select2m').not($root).each(function () { close($(this)); });

        $root.find('.js-select2m-dropdown').removeClass('d-none');
        $root.find('.js-select2m-toggle').attr('aria-expanded', 'true');
        $root.find('.js-select2m-search').trigger('focus');
    }

    function close($root) {
        $root.find('.js-select2m-dropdown').addClass('d-none');
        $root.find('.js-select2m-toggle').attr('aria-expanded', 'false');
    }

    // Lọc option theo keyword (name hoặc code)
    function filter($root) {
        const keyword = String($root.find('.js-select2m-search').val() || '').trim().toLowerCase();
        let visible = 0;

        $root.find('.select2m-option').each(function () {
            const match = String($(this).attr('data-search')).indexOf(keyword) !== -1;
            $(this).toggleClass('d-none', !match).removeClass('highlighted');
            if (match) { visible++; }
        });

        $root.find('.js-select2m-empty').toggleClass('d-none', visible > 0);
    }

    function selectedIds($root) {
        return $root.find('.js-select2m-values input').map(function () { return String($(this).val()); }).get();
    }

    // Vẽ lại placeholder theo số option đang chọn
    function syncPlaceholder($root) {
        $root.find('.js-select2m-placeholder').toggleClass('d-none', selectedIds($root).length > 0);
    }

    function addValue($root, id, text) {
        $('<input type="hidden">').attr('name', $root.data('name')).val(id).appendTo($root.find('.js-select2m-values'));

        // text() để tránh chèn HTML (XSS)
        const $tag = $('<span class="select2m-tag"></span>').attr('data-id', id);
        $('<span class="select2m-tag-text"></span>').text(text).appendTo($tag);
        $('<button type="button" class="select2m-tag-remove js-select2m-remove" aria-label="Remove">&times;</button>').appendTo($tag);
        $tag.appendTo($root.find('.js-select2m-tags'));
    }

    function removeValue($root, id) {
        $root.find('.js-select2m-values input').filter(function () { return String($(this).val()) === String(id); }).remove();
        $root.find('.select2m-tag').filter(function () { return String($(this).attr('data-id')) === String(id); }).remove();
    }

    // Chọn / bỏ chọn 1 option (dropdown giữ nguyên để chọn tiếp)
    function toggleOption($root, $option) {
        const id = String($option.attr('data-id'));

        if ($option.hasClass('selected')) {
            removeValue($root, id);
            $option.removeClass('selected');
        } else {
            addValue($root, id, $option.attr('data-text'));
            $option.addClass('selected');
        }

        syncPlaceholder($root);
        $root.trigger('select2m:change', [selectedIds($root)]);
    }

    function moveHighlight($root, step) {
        const $options = $root.find('.select2m-option:not(.d-none)');

        if (!$options.length) {
            return;
        }

        let index = $options.index($options.filter('.highlighted')) + step;
        index = Math.max(0, Math.min($options.length - 1, index));

        $options.removeClass('highlighted');
        $options.eq(index).addClass('highlighted')[0].scrollIntoView({ block: 'nearest' });
    }

    // ---- Mở / đóng ----
    $(document).on('click', '.js-select2m-toggle', function (event) {
        // Click nút xóa tag thì không mở dropdown
        if ($(event.target).closest('.js-select2m-remove').length) {
            return;
        }

        const $root = $(this).closest('.js-select2m');
        isOpen($root) ? close($root) : open($root);
    });

    $(document).on('keydown', '.js-select2m-toggle', function (event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            $(this).trigger('click');
        }
    });

    // Click ra ngoài -> đóng
    $(document).on('click', function (event) {
        $('.js-select2m').each(function () {
            if (!this.contains(event.target)) {
                close($(this));
            }
        });
    });

    // ---- Xóa 1 tag ----
    $(document).on('click', '.js-select2m-remove', function () {
        const $root = $(this).closest('.js-select2m');
        const id = $(this).closest('.select2m-tag').attr('data-id');

        removeValue($root, id);
        $root.find('.select2m-option').filter(function () { return String($(this).attr('data-id')) === String(id); }).removeClass('selected');
        syncPlaceholder($root);
        $root.trigger('select2m:change', [selectedIds($root)]);
    });

    // ---- Chọn option ----
    $(document).on('click', '.js-select2m .select2m-option', function () {
        toggleOption($(this).closest('.js-select2m'), $(this));
    });

    $(document).on('mouseenter', '.js-select2m .select2m-option', function () {
        $(this).addClass('highlighted').siblings().removeClass('highlighted');
    });

    // ---- Search ----
    $(document).on('input', '.js-select2m-search', function () {
        filter($(this).closest('.js-select2m'));
    });

    // ---- Bàn phím: lên/xuống, Enter chọn (không submit form), Esc đóng ----
    $(document).on('keydown', '.js-select2m-search', function (event) {
        const $root = $(this).closest('.js-select2m');

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            moveHighlight($root, event.key === 'ArrowDown' ? 1 : -1);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            const $highlighted = $root.find('.select2m-option.highlighted');
            if ($highlighted.length) {
                toggleOption($root, $highlighted);
            }
        } else if (event.key === 'Escape') {
            close($root);
            $root.find('.js-select2m-toggle').trigger('focus');
        }
    });
})(jQuery);
