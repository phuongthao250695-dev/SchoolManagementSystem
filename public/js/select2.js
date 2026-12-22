/* =========================================================
   Select2 dùng chung - components/common/select2
   - Load option bằng AJAX (POST keyword + page, có CSRF), search có debounce,
     cuộn xuống cuối danh sách để load trang tiếp theo, hiển thị loading khi chờ.
   - Bắn event jQuery trên phần tử .js-select2: select2:select (item), select2:clear, select2:search (keyword).
   - Tham số phụ: data-extra-source="#selector" -> gửi thêm name=value của phần tử đó trong mỗi request.
   - window.CommonSelect2.clear(element), window.CommonSelect2.refresh(element)
   Dùng event delegation nên không cần khởi tạo, vẫn chạy với HTML nạp lại bằng AJAX.
   ========================================================= */
(function ($) {
    'use strict';

    // Trạng thái của từng select2 (lưu bằng jQuery data)
    function getState($root) {
        let state = $root.data('select2State');

        if (!state) {
            state = { keyword: null, page: 0, more: false, loading: false, xhr: null, timer: null, items: [], emittedKeyword: '' };
            $root.data('select2State', state);
        }

        return state;
    }

    function isOpen($root) {
        return !$root.find('.js-select2-dropdown').hasClass('d-none');
    }

    function open($root) {
        // Chỉ mở 1 select2 tại 1 thời điểm
        $('.js-select2').not($root).each(function () { close($(this)); });

        $root.find('.js-select2-dropdown').removeClass('d-none');
        $root.find('.js-select2-toggle').attr('aria-expanded', 'true');

        const $search = $root.find('.js-select2-search');
        const state = getState($root);

        // Lần đầu mở hoặc keyword đã đổi -> load lại trang 1
        if (state.keyword !== $search.val()) {
            fetch($root, 1);
        }

        $search.trigger('focus');
    }

    function close($root) {
        $root.find('.js-select2-dropdown').addClass('d-none');
        $root.find('.js-select2-toggle').attr('aria-expanded', 'false');
    }

    function setMessage($root, message, isError) {
        const $results = $root.find('.js-select2-results');
        $results.find('.select2-message').remove();

        if (message) {
            // text() để tránh chèn HTML (XSS)
            $('<li class="select2-message"></li>').toggleClass('text-danger', !!isError).text(message).appendTo($results);
        }
    }

    function renderItems($root, items, append) {
        const $results = $root.find('.js-select2-results');
        const currentValue = String($root.find('.js-select2-value').val());

        if (!append) {
            $results.empty();
        }

        items.forEach(function (item) {
            $('<li class="select2-option" role="option"></li>')
                .text(item.text)
                .attr('data-id', item.id)
                .toggleClass('selected', String(item.id) === currentValue)
                .appendTo($results);
        });
    }

    /**
     * Gọi AJAX lấy option. page = 1: load lại từ đầu; page > 1: load thêm (append).
     */
    function fetch($root, page) {
        const state = getState($root);
        const keyword = String($root.find('.js-select2-search').val() || '').trim();

        // Hủy request cũ (người dùng gõ tiếp) để kết quả không bị ghi đè sai thứ tự
        if (state.xhr) {
            state.xhr.abort();
        }

        state.keyword = $root.find('.js-select2-search').val();
        state.loading = true;
        $root.find('.js-select2-loading').removeClass('d-none');

        if (page === 1) {
            state.items = [];
            $root.find('.js-select2-results').empty();

            // Thông báo cho màn hình khi keyword search thay đổi
            if (keyword !== state.emittedKeyword) {
                state.emittedKeyword = keyword;
                $root.trigger('select2:search', [keyword]);
            }
        }

        const data = { keyword: keyword, page: page };

        // Tham số phụ lấy từ phần tử khác (vd select cấp độ cho select class)
        const $extra = $($root.data('extraSource') || []);
        if ($extra.length && $extra.attr('name')) {
            data[$extra.attr('name')] = $extra.val();
        }

        state.xhr = $.ajax({
            url: $root.data('url'),
            type: 'POST',
            data: data,
            dataType: 'json',
            headers: { 'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') },
            success: function (res) {
                if (!res || !res.success) {
                    setMessage($root, (res && res.message) || 'Unable to load data.', true);
                    return;
                }

                const items = res.results || [];
                state.items = state.items.concat(items);
                state.page = page;
                state.more = !!res.more;

                renderItems($root, items, page > 1);

                if (state.items.length === 0) {
                    setMessage($root, 'No results found.');
                }
            },
            error: function (xhr, status) {
                if (status === 'abort') {
                    return;
                }

                let message = 'Unable to load data. Please try again.';
                if (xhr.status === 419) {
                    message = 'Your session has expired. Please refresh the page.';
                } else if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                setMessage($root, message, true);
            },
            complete: function (xhr, status) {
                if (status === 'abort') {
                    return;
                }

                state.loading = false;
                state.xhr = null;
                $root.find('.js-select2-loading').addClass('d-none');
            }
        });
    }

    function select($root, $option) {
        const item = { id: $option.attr('data-id'), text: $option.text() };

        $root.find('.js-select2-value').val(item.id);
        $root.find('.js-select2-text').text(item.text).removeClass('select2-placeholder');
        $root.find('.js-select2-clear').removeClass('d-none');
        $root.find('.select2-option').removeClass('selected');
        $option.addClass('selected');

        close($root);
        $root.find('.js-select2-toggle').trigger('focus');
        $root.trigger('select2:select', [item]);
    }

    function clear($root) {
        $root.find('.js-select2-value').val('');
        $root.find('.js-select2-text').text($root.data('placeholder')).addClass('select2-placeholder');
        $root.find('.js-select2-clear').addClass('d-none');
        $root.find('.select2-option').removeClass('selected');
        $root.trigger('select2:clear');
    }

    // Di chuyển option đang highlight bằng phím lên/xuống
    function moveHighlight($root, step) {
        const $options = $root.find('.select2-option');

        if (!$options.length) {
            return;
        }

        let index = $options.index($options.filter('.highlighted')) + step;
        index = Math.max(0, Math.min($options.length - 1, index));

        $options.removeClass('highlighted');
        const $target = $options.eq(index).addClass('highlighted');
        $target[0].scrollIntoView({ block: 'nearest' });
    }

    // ---- Mở / đóng ----
    $(document).on('click', '.js-select2-toggle', function () {
        const $root = $(this).closest('.js-select2');
        isOpen($root) ? close($root) : open($root);
    });

    $(document).on('click', '.js-select2-clear', function () {
        clear($(this).closest('.js-select2'));
    });

    // Click ra ngoài -> đóng
    $(document).on('click', function (event) {
        $('.js-select2').each(function () {
            if (!this.contains(event.target)) {
                close($(this));
            }
        });
    });

    // ---- Chọn option ----
    $(document).on('click', '.js-select2 .select2-option', function () {
        select($(this).closest('.js-select2'), $(this));
    });

    $(document).on('mouseenter', '.js-select2 .select2-option', function () {
        $(this).addClass('highlighted').siblings().removeClass('highlighted');
    });

    // ---- Search (debounce) ----
    $(document).on('input', '.js-select2-search', function () {
        const $root = $(this).closest('.js-select2');
        const state = getState($root);

        clearTimeout(state.timer);
        state.timer = setTimeout(function () { fetch($root, 1); }, parseInt($root.data('delay'), 10) || 300);
    });

    // ---- Bàn phím: lên/xuống, Enter chọn (không submit form), Esc đóng ----
    $(document).on('keydown', '.js-select2-search', function (event) {
        const $root = $(this).closest('.js-select2');

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            moveHighlight($root, event.key === 'ArrowDown' ? 1 : -1);
        } else if (event.key === 'Enter') {
            event.preventDefault();
            const $highlighted = $root.find('.select2-option.highlighted');
            if ($highlighted.length) {
                select($root, $highlighted);
            }
        } else if (event.key === 'Escape') {
            close($root);
            $root.find('.js-select2-toggle').trigger('focus');
        }
    });

    // ---- Cuộn tới cuối danh sách -> load trang tiếp theo ----
    // Event scroll không bubble nên gắn trực tiếp khi dropdown được mở lần đầu
    $(document).on('focus', '.js-select2-search', function () {
        const $root = $(this).closest('.js-select2');
        const $results = $root.find('.js-select2-results');

        if ($results.data('select2ScrollBound')) {
            return;
        }

        $results.data('select2ScrollBound', true).on('scroll', function () {
            const state = getState($root);

            if (state.more && !state.loading && this.scrollTop + this.clientHeight >= this.scrollHeight - 20) {
                fetch($root, state.page + 1);
            }
        });
    });

    window.CommonSelect2 = {
        clear: function (element) {
            clear($(element).closest('.js-select2'));
        },
        // Bắt buộc load lại option ở lần mở tiếp theo (khi tham số phụ đã đổi)
        refresh: function (element) {
            const $root = $(element).closest('.js-select2');
            const state = getState($root);

            if (state.xhr) {
                state.xhr.abort();
            }

            state.keyword = null;
            state.loading = false;
            state.items = [];
            $root.find('.js-select2-loading').addClass('d-none');
            $root.find('.js-select2-results').empty();
        }
    };
})(jQuery);
