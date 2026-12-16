<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesPagination;

abstract class Controller
{
    use HandlesPagination;
}
