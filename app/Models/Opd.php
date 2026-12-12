<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Opd extends Model
{
    protected $fillable = ['nama_opd'];

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return array{baru: int, diproses: int, selesai: int, total: int}
     */
    public function rekapTiket(): array
    {
        $rekap = $this->tickets()
            ->selectRaw(
                'COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS baru,
                 COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS diproses,
                 COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) AS selesai,
                 COUNT(*) AS total',
                [Ticket::STATUS_BARU, Ticket::STATUS_DIPROSES, Ticket::STATUS_SELESAI]
            )
            ->first();

        return [
            'baru' => (int) $rekap->baru,
            'diproses' => (int) $rekap->diproses,
            'selesai' => (int) $rekap->selesai,
            'total' => (int) $rekap->total,
        ];
    }
}
