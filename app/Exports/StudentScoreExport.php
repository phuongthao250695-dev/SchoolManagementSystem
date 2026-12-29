<?php

namespace App\Exports;

use App\Enums\StudentGender;
use App\Models\MClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentScores;
use App\Models\TeachingAssignment;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Export Excel students và điểm theo môn của 1 class trong 1 semester.
 * 2 dòng tiêu đề (cột thông tin gộp dọc, tên môn gộp ngang), dữ liệu từ dòng 3.
 *
 * Chỉ nhận class id và semester id, không phụ thuộc user đăng nhập: quyền xem class do Controller kiểm tra.
 */
class StudentScoreExport extends DefaultValueBinder implements FromArray, WithColumnWidths, WithCustomValueBinder, WithStrictNullComparison, WithStyles, WithTitle
{
    use Exportable;

    /** Các cột thông tin cố định: tiêu đề => độ rộng cột. */
    private const array INFO_COLUMNS = [
        'Student Code' => 21,
        'Full Name' => 24,
        'Gender' => 16,
        'Class Code' => 19,
        'School Year' => 19,
        'Semester' => 16,
    ];

    private const int SUBJECT_COLUMN_WIDTH = 16;

    /**
     * @param  array<string, mixed>  $class
     * @param  array<string, mixed>  $semester
     * @param  array<int, array<string, mixed>>  $subjects
     * @param  array<int, array<string, mixed>>  $students
     * @param  array<int, array<int, array<string, mixed>>>  $scores
     */
    private function __construct(
        private readonly array $class,
        private readonly array $semester,
        private readonly array $subjects,
        private readonly array $students,
        private readonly array $scores,
    ) {
        $this->fileName = Str::slug('scores '.$class['class_code'].' '.$semester['name'].' '.$semester['school_year']).'.xlsx';
    }

    /**
     * Trả về null nếu không tìm thấy class/semester hoặc semester không thuộc năm học của class.
     */
    public static function make(int $classId, int $semesterId): ?self
    {
        $class = (new MClass)->getClassDetail($classId);
        $semester = (new Semester)->getSemesterDetail($semesterId);

        if ($class === [] || $semester === [] || $semester['school_year'] !== $class['school_year']) {
            return null;
        }

        return new self(
            $class,
            $semester,
            (new TeachingAssignment)->getSubjectsByClassAndSemester($classId, $semesterId),
            (new Student)->getStudentsByClassForScores($classId),
            (new StudentScores)->getScoresByClass($classId, $semesterId),
        );
    }

    #[\Override]
    public function array(): array
    {
        $infoTitles = array_keys(self::INFO_COLUMNS);
        // count($infoTitles) : 6
        // array_fill(0, 6, null): Tạo mảng gồm 6 phần tử, bắt đầu từ index 0, tất cả đều có giá trị null.
        // Các ô null có thể được sử dụng để tạo khoảng trống hoặc kết hợp với logic merge cell
        $header = [$infoTitles, array_fill(0, count($infoTitles), null)];

        // ... dùng để unpack (trải) các phần tử của một mảng vào mảng mới.
        // $scoreTitles = ['Regular', 'Fifteen Minute', 'Midterm', 'Final', 'Total'];
        $scoreTitles = [...array_values(__('custom.score_type')), 'Total'];

        foreach ($this->subjects as $subject) {
            array_push($header[0], $subject['name'], ...array_fill(0, count($scoreTitles) - 1, null));
            array_push($header[1], ...$scoreTitles);
        }

        $scoreTypes = array_keys(__('custom.score_type'));

        $rows = [];

        foreach ($this->students as $student) {
            $row = [
                $student['student_code'],
                $student['full_name'],
                StudentGender::tryFrom((string) $student['gender'])?->label(),
                $this->class['class_code'],
                $this->class['school_year'],
                $this->semester['name'],
            ];

            foreach ($this->subjects as $subject) {
                $score = $this->scores[$student['id']][$subject['id']] ?? null;

                foreach ($scoreTypes as $type) {
                    $row[] = $this->scoreValue($score['details'][$type] ?? []);
                }

                $row[] = $score['total_score'] ?? null;
            }

            $rows[] = $row;
        }

        return [...$header, ...$rows];
    }

    #[\Override]
    public function title(): string
    {
        return 'Scores';
    }

    #[\Override]
    public function columnWidths(): array
    {
        $widths = [...array_values(self::INFO_COLUMNS), ...array_fill(0, count($this->subjects) * $this->columnsPerSubject(), self::SUBJECT_COLUMN_WIDTH)];
        $columns = [];

        foreach ($widths as $index => $width) {
            $columns[$this->columnLetter($index + 1)] = $width;
        }

        return $columns;
    }

    /**
     * Gộp ô tiêu đề và tô màu theo template: cột thông tin xanh nhạt, tên môn cam, loại điểm cam nhạt,
     * mọi ô có viền mảnh. Cột Total: tiêu đề in đậm, điểm chữ đỏ.
     */
    #[\Override]
    public function styles(Worksheet $sheet): ?array
    {
        $infoCount = count(self::INFO_COLUMNS);
        $columnsPerSubject = $this->columnsPerSubject();
        $columnCount = $infoCount + count($this->subjects) * $columnsPerSubject;
        $lastColumn = $this->columnLetter($columnCount);
        $lastRow = count($this->students) + 2;

        $sheet->getStyle('A1:'.$lastColumn.$lastRow)->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle('A1:'.$lastColumn.'2')->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER)
            ->setVertical(Alignment::VERTICAL_CENTER);

        for ($column = 1; $column <= $infoCount; $column++) {
            $letter = $this->columnLetter($column);
            $sheet->mergeCells($letter.'1:'.$letter.'2');
        }

        $this->fill($sheet, 'A1:'.$this->columnLetter($infoCount).'2', 'BDD7EE');

        for ($first = $infoCount + 1; $first <= $columnCount; $first += $columnsPerSubject) {
            $from = $this->columnLetter($first);
            $total = $this->columnLetter($first + $columnsPerSubject - 1);

            $sheet->mergeCells($from.'1:'.$total.'1');
            $this->fill($sheet, $from.'1:'.$total.'1', 'F4B084');
            $this->fill($sheet, $from.'2:'.$total.'2', 'F8CBAD');
            $sheet->getStyle($total.'2')->getFont()->setBold(true);

            if ($this->students !== []) {
                $sheet->getStyle($total.'3:'.$total.$lastRow)->getFont()->getColor()->setRGB('FF0000');
            }
        }

        return null;
    }

    /**
     * Chuỗi luôn ghi dạng text để giá trị bắt đầu bằng "=" không bị Excel chạy như công thức.
     */
    #[\Override]
    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    /**
     * 1 điểm thì giữ kiểu số để tính toán được trong Excel, nhiều điểm cùng loại thì nối bằng ", ".
     *
     * @param  array<int, float>  $scores
     */
    private function scoreValue(array $scores): float|string|null
    {
        return match (count($scores)) {
            0 => null,
            1 => $scores[0],
            default => implode(', ', $scores),
        };
    }

    /**
     * Mỗi môn có các cột loại điểm (custom.score_type) và 1 cột Total ở cuối.
     */
    private function columnsPerSubject(): int
    {
        return count(__('custom.score_type')) + 1;
    }

    private function fill(Worksheet $sheet, string $range, string $color): void
    {
        $sheet->getStyle($range)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($color);
    }

    private function columnLetter(int $column): string
    {
        return Coordinate::stringFromColumnIndex($column);
    }
}
