{{--
    Select2 multiple (chọn nhiều option, search ở client). Component riêng, không dùng chung với components.common.select2.

    Cách dùng:
        @include('components.common.select2-multiple', [
            'id'          => 'subjectSelect',
            'name'        => 'subjects',
            'options'     => $subjectOptions,                 // [['id' => 1, 'code' => 'MATH', 'name' => 'Math'], ...]
            'selected'    => old('subjects', $selectedSubjects ?? []),
            'placeholder' => '-- Select subjects --',
        ])

    Tham số:
        id                (bắt buộc) id của select2
        name              (bắt buộc) name gốc, submit dạng name[] (mỗi option được chọn là 1 hidden input)
        options           (bắt buộc) danh sách option, mỗi phần tử gồm id, name và code (code dùng để search)
        selected          (tùy chọn) mảng id đang được chọn
        placeholder       (tùy chọn) mặc định '-- Select --'
        searchPlaceholder (tùy chọn) mặc định 'Search by name or code...'
        invalid           (tùy chọn) true -> viền đỏ (lỗi validate)

    Event (jQuery) bắn ra trên phần tử #id: select2m:change (event, ids)
--}}
@pushOnce('styles')
    <link rel="stylesheet" href="{{ asset('css/select2-multiple.css') }}">
@endPushOnce
@pushOnce('scripts')
    <script src="{{ asset('js/select2-multiple.js') }}" defer></script>
@endPushOnce

@php
    $s2mSelected = array_map('strval', (array) ($selected ?? []));
    $s2mPlaceholder = $placeholder ?? '-- Select --';
@endphp

<div id="{{ $id }}" class="select2m-box js-select2m" data-name="{{ $name }}[]" data-placeholder="{{ $s2mPlaceholder }}">
    {{-- Giá trị gửi lên server: mỗi option được chọn là 1 hidden input name[] --}}
    <div class="js-select2m-values">
        @foreach ($s2mSelected as $s2mValue)
            <input type="hidden" name="{{ $name }}[]" value="{{ $s2mValue }}">
        @endforeach
    </div>

    <div class="form-select select2m-selection js-select2m-toggle {{ ! empty($invalid) ? 'is-invalid' : '' }}"
         role="button" tabindex="0" aria-haspopup="listbox" aria-expanded="false">
        <span class="select2m-placeholder js-select2m-placeholder {{ count($s2mSelected) ? 'd-none' : '' }}">{{ $s2mPlaceholder }}</span>
        <span class="js-select2m-tags">
            @foreach ($options as $option)
                @if (in_array((string) $option['id'], $s2mSelected, true))
                    <span class="select2m-tag" data-id="{{ $option['id'] }}">
                        <span class="select2m-tag-text">{{ $option['name'] }}</span>
                        <button type="button" class="select2m-tag-remove js-select2m-remove" aria-label="Remove">&times;</button>
                    </span>
                @endif
            @endforeach
        </span>
    </div>

    <div class="select2m-dropdown js-select2m-dropdown d-none">
        <div class="select2m-search">
            <input type="text" class="form-control form-control-sm js-select2m-search"
                   placeholder="{{ $searchPlaceholder ?? 'Search by name or code...' }}" autocomplete="off" aria-label="Search">
        </div>
        <ul class="select2m-results js-select2m-results" role="listbox" aria-multiselectable="true">
            @foreach ($options as $option)
                <li class="select2m-option {{ in_array((string) $option['id'], $s2mSelected, true) ? 'selected' : '' }}"
                    role="option"
                    data-id="{{ $option['id'] }}"
                    data-text="{{ $option['name'] }}"
                    data-search="{{ mb_strtolower($option['name'] . ' ' . ($option['code'] ?? '')) }}">{{ $option['name'] }}@if (! empty($option['code'])) <span class="select2m-option-code">({{ $option['code'] }})</span>@endif</li>
            @endforeach
            <li class="select2m-message js-select2m-empty {{ count($options) ? 'd-none' : '' }}">No results found.</li>
        </ul>
    </div>
</div>
