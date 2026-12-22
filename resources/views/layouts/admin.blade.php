<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/css/bootstrap-datepicker3.standalone.min.css" crossorigin="anonymous">

    <link rel="stylesheet" href="/css/custom.css">
    <link rel="stylesheet" href="{{ asset('css/message-popup.css') }}">
    {{-- CSS riêng của từng component (vd: pagination) - push bằng @pushOnce nên không bị load lặp --}}
    @stack('styles')

</head>
<body class="admin-body">
    <div class="admin-wrapper">
        @include('components.navbar')

        <main class="admin-main">
            @include('components.sidebar')
            @if (session('status'))
                <div class="alert alert-success">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
                    <i class="bi bi-exclamation-triangle-fill"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    {{-- Popup thông báo dùng chung cho mọi page: window.MessagePopup.open({ message }) --}}
    @include('components.common.message-popup')

    <script src="https://code.jquery.com/jquery-3.7.1.min.js" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap-datepicker@1.10.0/dist/js/bootstrap-datepicker.min.js" crossorigin="anonymous"></script>
    <script>
        /**
         * Datepicker dùng chung cho mọi page.
         * Cách dùng: <input type="text" name="xxx" class="form-control js-datepicker" value="Y-m-d">
         * - Ô hiển thị cho người dùng: dd/mm/yyyy (tiếng Anh, locale "en" mặc định của thư viện).
         * - Giá trị gửi lên server: yyyy-mm-dd, nằm trong 1 hidden input cùng name (tự tạo),
         *   nên backend/validate hiện tại không cần thay đổi.
         * - Muốn xóa giá trị bằng JS: $(input).datepicker('clearDates').
         */
        window.initDatepicker = function (context) {
            $(context || document).find('input.js-datepicker').each(function () {
                const $input = $(this);
                if ($input.data('datepicker')) return; // đã khởi tạo

                // Chuyển name sang hidden input để submit theo định dạng yyyy-mm-dd
                const $hidden = $('<input type="hidden">').attr('name', $input.attr('name'));
                $input.removeAttr('name').attr({ autocomplete: 'off', placeholder: $input.attr('placeholder') || 'dd/mm/yyyy' })
                    .after($hidden);

                // Giá trị ban đầu (từ server, dạng yyyy-mm-dd) -> hiển thị dd/mm/yyyy
                const initial = ($input.val() || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
                $input.val(initial ? initial[3] + '/' + initial[2] + '/' + initial[1] : '');

                $input.datepicker({
                    language: 'en',
                    format: 'dd/mm/yyyy',
                    weekStart: 1,
                    autoclose: true,
                    todayHighlight: true,
                    todayBtn: 'linked',
                    clearBtn: true,
                    orientation: 'bottom auto'
                });

                // Đồng bộ ô hiển thị -> hidden input (chọn, gõ tay, xóa)
                const sync = function () {
                    const m = ($input.val() || '').match(/^(\d{2})\/(\d{2})\/(\d{4})$/);
                    $hidden.val(m ? m[3] + '-' + m[2] + '-' + m[1] : '');
                };
                $input.on('changeDate clearDate change input', sync);
                sync();
            });
        };

        $(function () { window.initDatepicker(); });
    </script>
    <script src="{{ asset('js/message-popup.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
