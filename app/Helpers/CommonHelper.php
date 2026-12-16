<?php

use App\Enums\UserRole;
use Illuminate\Support\Carbon;

if (!function_exists('userRoleLabel')) {
    function userRoleLabel($role): string
    {
        return UserRole::tryFrom((string) $role)?->label() ?? (string) $role;
    }
}

if (!function_exists('formatDate')) {
    function formatDate($date, string $format = 'd/m/Y'): string
    {
        return $date
            ? Carbon::parse($date)->format($format)
            : '—';
    }
}