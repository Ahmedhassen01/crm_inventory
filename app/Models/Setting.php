<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = [
        'key',
        'value',
    ];

    public const INACTIVE_DAYS = 'inactive_days';

    public const LOW_STOCK_THRESHOLD = 'low_stock_threshold';

    public const DEFAULT_REORDER_LEVEL = 'default_reorder_level';

    public const SUPPORT_EMAIL = 'support_email';

    public const TICKET_NOTIFICATIONS = 'ticket_notifications';

    public const COMPANY_NAME = 'company_name';

    public const INVOICE_FOOTER = 'invoice_footer';

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = static::query()->where('key', $key)->value('value');

        return $value === null ? $default : $value;
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : $value],
        );
    }

    public static function inactiveDays(): int
    {
        return max(1, (int) static::get(self::INACTIVE_DAYS, 90));
    }

    public static function lowStockThreshold(): int
    {
        return max(0, (int) static::get(self::LOW_STOCK_THRESHOLD, 5));
    }

    public static function defaultReorderLevel(): int
    {
        return max(0, (int) static::get(self::DEFAULT_REORDER_LEVEL, 5));
    }

    public static function supportEmail(): ?string
    {
        $email = static::get(self::SUPPORT_EMAIL, config('mail.from.address'));

        return is_string($email) && $email !== '' ? $email : null;
    }

    public static function ticketNotificationsEnabled(): bool
    {
        return filter_var(static::get(self::TICKET_NOTIFICATIONS, '1'), FILTER_VALIDATE_BOOLEAN);
    }

    public static function companyName(): string
    {
        $name = static::get(self::COMPANY_NAME);

        return is_string($name) && $name !== '' ? $name : (string) config('app.name', 'CRM');
    }

    public static function invoiceFooter(): string
    {
        $footer = static::get(self::INVOICE_FOOTER);

        return is_string($footer) && $footer !== ''
            ? $footer
            : 'Thank you for your business. Keep this invoice for your records.';
    }
}
