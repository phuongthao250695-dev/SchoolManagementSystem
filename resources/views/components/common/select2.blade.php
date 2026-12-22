{{--
    Select2 dùng chung cho mọi module (tự viết bằng jQuery, không dùng thư viện select2 / CDN).

    Cách dùng:
        @include('components.common.select2', [
            'id'          => 'teacherSelect',
            'url'         => route('classes/teacher-options'),
            'placeholder' => '-- Select teacher --',
        ])

    Tham số:
        id                (bắt buộc) id của select2
        url               (bắt buộc) URL trả option, nhận POST keyword + page,
                          trả JSON { success: true, results: [{ id, text }], more: bool }
        name              (tùy chọn) name của hidden input chứa giá trị đã chọn (bỏ trống thì không submit)
        value, text       (tùy chọn) giá trị + text đang chọn ban đầu
        placeholder       (tùy chọn) mặc định '-- Select --'
        searchPlaceholder (tùy chọn) mặc định 'Search...'
        delay             (tùy chọn) thời gian chờ (ms) sau khi gõ mới search, mặc định 300
        invalid           (tùy chọn) true -> viền đỏ (lỗi validate)
        extraSource       (tùy chọn) selector của input/select có name: giá trị của nó được gửi kèm mỗi request

    Event (jQuery) bắn ra trên phần tử #id:
        select2:select  (event, item)     chọn 1 option, item = { id, text }
        select2:clear   (event)           xóa giá trị đang chọn
        select2:search  (event, keyword)  keyword search thay đổi

    Gọi bằng JS:
        window.CommonSelect2.clear('#teacherSelect');   // xóa giá trị (có bắn select2:clear)
        window.CommonSelect2.refresh('#teacherSelect'); // load lại option ở lần mở sau (khi extraSource đổi)
--}}
@pushOnce('styles')
    <link rel="stylesheet" href="{{ asset('css/select2.css') }}">
@endPushOnce
@pushOnce('scripts')
    <script src="{{ asset('js/select2.js') }}" defer></script>
@endPushOnce

@php
    $select2Value = (string) ($value ?? '');
    $select2Placeholder = $placeholder ?? '-- Select --';
@endphp

<div id="{{ $id }}" class="select2-box js-select2"
     data-url="{{ $url }}"
     data-placeholder="{{ $select2Placeholder }}"
     data-delay="{{ $delay ?? 300 }}"
     @if (! empty($extraSource)) data-extra-source="{{ $extraSource }}" @endif>
    <input type="hidden" class="js-select2-value" value="{{ $select2Value }}" @if (! empty($name)) name="{{ $name }}" @endif>

    <button type="button" class="form-select select2-selection js-select2-toggle {{ ! empty($invalid) ? 'is-invalid' : '' }}"
            aria-haspopup="listbox" aria-expanded="false">
        <span class="select2-selection-text js-select2-text {{ $select2Value === '' ? 'select2-placeholder' : '' }}">{{ $select2Value !== '' ? ($text ?? $select2Value) : $select2Placeholder }}</span>
    </button>
    <button type="button" class="select2-clear js-select2-clear {{ $select2Value === '' ? 'd-none' : '' }}" aria-label="Clear selection">
        <i class="bi bi-x-lg"></i>
    </button>

    <div class="select2-dropdown js-select2-dropdown d-none">
        <div class="select2-search">
            <input type="text" class="form-control form-control-sm js-select2-search"
                   placeholder="{{ $searchPlaceholder ?? 'Search...' }}" autocomplete="off" aria-label="Search">
        </div>
        <ul class="select2-results js-select2-results" role="listbox"></ul>
        <div class="select2-loading js-select2-loading d-none">
            <span class="spinner-border spinner-border-sm text-primary" role="status" aria-hidden="true"></span>
            <span>Loading...</span>
        </div>
    </div>
</div>
