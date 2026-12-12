<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ticket extends Model
{
    public const STATUS_BARU = 'Baru';

    public const STATUS_DIPROSES = 'Diproses';

    public const STATUS_SELESAI = 'Selesai';

    public const STATUS_ORDER = [
        self::STATUS_BARU,
        self::STATUS_DIPROSES,
        self::STATUS_SELESAI,
    ];

    protected $fillable = ['opd_id', 'kode_tiket', 'judul', 'uraian', 'status'];

    public function opd(): BelongsTo
    {
        return $this->belongsTo(Opd::class);
    }

    public static function isValidStatus(string $status): bool
    {
        return in_array($status, self::STATUS_ORDER, true);
    }

    public function nextStatus(): ?string
    {
        $currentIndex = array_search($this->status, self::STATUS_ORDER, true);

        if ($currentIndex === false || ! isset(self::STATUS_ORDER[$currentIndex + 1])) {
            return null;
        }

        return self::STATUS_ORDER[$currentIndex + 1];
    }

    public function previousStatus(): ?string
    {
        $currentIndex = array_search($this->status, self::STATUS_ORDER, true);

        if ($currentIndex === false || ! isset(self::STATUS_ORDER[$currentIndex - 1])) {
            return null;
        }

        return self::STATUS_ORDER[$currentIndex - 1];
    }

    /** @return list<string> */
    public function availableStatusTransitions(): array
    {
        $transitions = [];

        if ($previousStatus = $this->previousStatus()) {
            $transitions[] = $previousStatus;
        }

        if ($nextStatus = $this->nextStatus()) {
            $transitions[] = $nextStatus;
        }

        return $transitions;
    }

    public function canTransitionTo(string $status): bool
    {
        return $this->nextStatus() === $status || $this->previousStatus() === $status;
    }
}
