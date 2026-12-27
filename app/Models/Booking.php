<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

// Model transaksi penyewaan dan pembelian perlengkapan outdoor.
class Booking extends Model
{
    public const MENUNGGU_PEMBAYARAN = 'menunggu_pembayaran';
    public const MENUNGGU_VERIFIKASI = 'menunggu_verifikasi';
    public const DIKONFIRMASI        = 'dikonfirmasi';
    public const DIAMBIL             = 'diambil';
    public const SELESAI             = 'selesai';
    public const DIBATALKAN          = 'dibatalkan';

    protected $fillable = [
        'code', 'user_id', 'start_date', 'end_date',
        'total_days', 'total_price', 'status', 'notes',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    // Relasi ke akun pelanggan pemilik booking.
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Relasi ke daftar rincian item alat yang dipesan.
    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    // Relasi ke riwayat bukti & catatan pembayaran booking.
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    // Relasi ke catatan denda keterlambatan atau kerusakan alat.
    public function penalties(): HasMany
    {
        return $this->hasMany(Penalty::class);
    }

    /**
     * Membuat kode booking berurutan per hari: WB-YYYYMMDD-0001, 0002, dst.
     * Dipanggil di dalam DB::transaction agar aman dari duplikasi saat request bersamaan.
     */
    public static function generateSequentialCode(): string
    {
        $prefix = 'WB-' . now()->format('Ymd') . '-';

        $existingCodes = DB::table('bookings')
            ->where('code', 'like', $prefix . '%')
            ->lockForUpdate()
            ->pluck('code');

        $maxSequence = 0;
        foreach ($existingCodes as $existingCode) {
            $suffix = substr((string) $existingCode, strlen($prefix));
            if ($suffix !== '' && ctype_digit($suffix)) {
                $maxSequence = max($maxSequence, (int) $suffix);
            }
        }

        $nextSequence = $maxSequence + 1;

        return $prefix . str_pad((string) $nextSequence, 4, '0', STR_PAD_LEFT);
    }
}
