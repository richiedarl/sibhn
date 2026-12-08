<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ContactInquiry extends Model
{
    use SoftDeletes;

    public const STATUS_UNREAD = 'unread';

    public const STATUS_READ = 'read';

    public const STATUS_RESOLVED = 'resolved';

    protected $fillable = [
        'full_name',
        'organisation',
        'phone',
        'reply_email',
        'subject',
        'message',
        'status',
        'read_at',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    public function markAsRead(): void
    {
        if ($this->status === self::STATUS_UNREAD) {
            $this->forceFill([
                'status' => self::STATUS_READ,
                'read_at' => $this->read_at ?? now(),
            ])->save();
        }
    }

    public function markAsUnread(): void
    {
        $this->forceFill([
            'status' => self::STATUS_UNREAD,
            'read_at' => null,
            'resolved_at' => null,
        ])->save();
    }

    public function markAsResolved(): void
    {
        $this->forceFill([
            'status' => self::STATUS_RESOLVED,
            'read_at' => $this->read_at ?? now(),
            'resolved_at' => now(),
        ])->save();
    }
}
