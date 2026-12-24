<?php

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

/**
 * Nơi đăng ký các Blade directive dùng chung cho toàn bộ view.
 * Sau khi thêm/sửa directive cần chạy: php artisan view:clear
 * (vì directive được biên dịch sẵn vào file cache của view).
 */
class BladeDirectiveServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        /**
         * @digitsOnly / @digitsOnly(11)
         * Gắn vào <input type="text"> để chỉ cho nhập chữ số 0-9.
         * Chặn e, -, +, ., khoảng trắng... khi gõ, paste hoặc kéo thả.
         * Tham số (tùy chọn): số ký tự tối đa.
         *
         * Ví dụ: <input type="text" name="phone" @digitsOnly(11)>
         */
        Blade::directive('digitsOnly', function (string $expression) {
            $expression = $expression === '' ? 'null' : $expression;

            return "<?php echo \\App\\Providers\\BladeDirectiveServiceProvider::digitsOnlyAttributes({$expression}); ?>";
        });

        /**
         * @floatOnly / @floatOnly(2)
         * Gắn vào <input type="text"> để chỉ cho nhập số thực không âm (chữ số và tối đa 1 dấu chấm).
         * Tham số (tùy chọn): số chữ số thập phân tối đa, mặc định 2.
         *
         * Ví dụ: <input type="text" name="score" @floatOnly(2)>
         */
        Blade::directive('floatOnly', function (string $expression) {
            $expression = $expression === '' ? '2' : $expression;

            return "<?php echo \\App\\Providers\\BladeDirectiveServiceProvider::floatOnlyAttributes({$expression}); ?>";
        });
    }

    /**
     * Sinh các attribute HTML cho directive @floatOnly.
     */
    public static function floatOnlyAttributes(int $decimals = 2): string
    {
        $decimals = max(0, $decimals);

        $attributes = [
            'inputmode="decimal"',  // bàn phím số trên mobile
            // Bỏ ký tự không phải số/dấu chấm, chỉ giữ dấu chấm đầu tiên và tối đa $decimals chữ số thập phân
            'oninput="this.value = (this.value.replace(/[^0-9.]/g, \'\').match(/^\d*(\.\d{0,' . $decimals . '})?/) || [\'\'])[0]"',
        ];

        return implode(' ', $attributes);
    }

    /**
     * Sinh các attribute HTML cho directive @digitsOnly.
     */
    public static function digitsOnlyAttributes(?int $maxLength = null): string
    {
        $attributes = [
            'inputmode="numeric"',  // bàn phím số trên mobile
            'pattern="[0-9]*"',
            // Loại bỏ mọi ký tự không phải số ngay khi giá trị thay đổi (gõ, paste, drop, autofill)
            'oninput="this.value = this.value.replace(/[^0-9]/g, \'\')"',
        ];

        if ($maxLength !== null && $maxLength > 0) {
            $attributes[] = 'maxlength="' . $maxLength . '"';
        }

        return implode(' ', $attributes);
    }
}
