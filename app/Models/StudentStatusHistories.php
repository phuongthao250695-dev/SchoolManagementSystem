<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentStatusHistories extends Model
{
    // Type duy nhất do người dùng nhập start_date và end_date, các type khác bắt đầu từ hôm nay
    public const TEMPORARILY_ABSENT = 'temporarily_absent';

    // Type kết thúc việc học: student chuyển inactive và đóng lịch sử class
    public const LEAVING_TYPES = ['withdrawn', 'transferred', 'graduated'];

    protected $fillable = [
        'student_id',
        'type',
        'start_date',
        'end_date',
        'reason',
        'note',
        'approved_by',
        'approved_at',
    ];

    /**
     * Thêm 1 dòng lịch sử trạng thái của student.
     * temporarily_absent: lấy start_date, end_date đã nhập. Type khác: start_date = hôm nay, end_date = NULL.
     * Người thêm (admin) cũng là người duyệt.
     *
     * @param  array<string, mixed>  $params
     */
    public function addStatus(array $params, int $approvedBy): StudentStatusHistories
    {
        $isTemporary = $params['type'] === self::TEMPORARILY_ABSENT;

        return StudentStatusHistories::create([
            'student_id' => $params['student_id'],
            'type' => $params['type'],
            'start_date' => $isTemporary ? $params['start_date'] : now()->toDateString(),
            'end_date' => $isTemporary ? $params['end_date'] : null,
            'reason' => $params['reason'] ?? null,
            'note' => $params['note'] ?? null,
            'approved_by' => $approvedBy,
            'approved_at' => now(),
        ]);
    }
}
