<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class MailSetting extends Model
{
    protected static function booted(): void
    {
        $forget = fn () => Cache::forget('app.active_mail_setting');

        static::saved($forget);
        static::deleted($forget);
    }

    protected $fillable = [
        'mail_host',
        'mail_port',
        'mail_username',
        'mail_password',
        'mail_encryption',
        'mail_from_address',
        'mail_from_name',
        'mail_group',
        'accounting_cc',
        'auto_send_handovers_to_accounting',
        'auto_send_types',
        'is_active',
    ];

    protected $casts = [
        'auto_send_handovers_to_accounting' => 'boolean',
        'auto_send_types' => 'array',
        'is_active' => 'boolean',
    ];
}
