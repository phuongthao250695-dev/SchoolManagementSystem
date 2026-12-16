<?php

/*
|--------------------------------------------------------------------------
| Pagination dùng chung cho toàn hệ thống
| -View: @include('components.common.pagination', ['paginator' => $items])
|--------------------------------------------------------------------------
*/
return [
    // Số item mặc định trên mỗi trang
    'default_per_page' => 10,

    // Các giá trị per_page hợp lệ (whitelist) - hiển thị trong select "Items per page"
    'per_page_options' => [1, 2, 5, 10, 20, 50, 100],

    // Tên query parameter của per_page trên URL
    'per_page_param' => 'per_page',

    // Số trang hiển thị mỗi bên trang hiện tại (UrlWindow của Laravel)
    'on_each_side' => 1,
];
