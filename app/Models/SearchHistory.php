<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class SearchHistory extends Model
{
    protected $fillable = [
        'user_id',
        'page',
        'search'
    ];

    function getSearchConditions(string $page = '', string $userId = ''): array
    {
        if (!$userId) {
            $userId = Auth::id();
        }

        $searchHistory = SearchHistory::where('user_id', $userId)
            ->where('page', $page)
            ->first();

        return !empty($searchHistory) ? json_decode($searchHistory->search, true) : [];
    }

    function saveSearchConditions(string $page, array $searchConditions)
    {
        SearchHistory::updateOrCreate(
            [
                'user_id' => Auth::id(),
                'page' => $page,
            ],
            [
                'search' => json_encode($searchConditions, JSON_UNESCAPED_UNICODE)
            ]
        );
    }
}
