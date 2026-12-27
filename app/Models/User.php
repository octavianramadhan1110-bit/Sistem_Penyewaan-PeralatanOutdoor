<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\HasApiTokens;

// Model akun pengguna sistem dengan pemisahan role (owner, admin, kasir, pelanggan).
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    // Kolom yang boleh diisi secara mass assignment saat registrasi atau CRUD Admin.
    protected $fillable = [
        'name',
        'email',
        'no_hp',
        'role',
        'password',
    ];

    // Kolom sensitif yang disembunyikan saat serialisasi data.
    protected $hidden = [
        'password',
        'remember_token',
    ];

    // Konversi tipe atribut otomatis oleh Eloquent.
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * Menghitung label reputasi pelanggan berwarna (Opsi A + jendela evaluasi 90 hari terakhir).
     * Pembatalan & denda dievaluasi 90 hari terakhir agar setiap status dapat pulih saat perilaku membaik.
     *
     * @param  array<int, int|string>  $userIds
     * @return array<int, array{label: string, badge_class: string, title: string, completed: int, cancelled_90d: int, penalties_90d: int}>
     */
    public static function customerReputationMap(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($ids)) {
            return [];
        }

        $windowStart = now()->subDays(90);

        $completedMap = DB::table('bookings')
            ->whereIn('user_id', $ids)
            ->whereIn('status', ['completed', 'selesai'])
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $cancelled90dMap = DB::table('bookings')
            ->whereIn('user_id', $ids)
            ->whereIn('status', ['cancelled', 'dibatalkan'])
            ->where('updated_at', '>=', $windowStart)
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $penalties90dMap = DB::table('penalties')
            ->join('bookings', 'penalties.booking_id', '=', 'bookings.id')
            ->whereIn('bookings.user_id', $ids)
            ->where('penalties.created_at', '>=', $windowStart)
            ->selectRaw('bookings.user_id, COUNT(*) as total')
            ->groupBy('bookings.user_id')
            ->pluck('total', 'user_id');

        $result = [];
        foreach ($ids as $id) {
            $completed    = (int) ($completedMap[$id] ?? 0);
            $cancelled90d = (int) ($cancelled90dMap[$id] ?? 0);
            $penalties90d = (int) ($penalties90dMap[$id] ?? 0);

            if ($cancelled90d >= 3) {
                $label      = "Sering Batal ({$cancelled90d}x)";
                $badgeClass = 'bg-danger-subtle text-danger-emphasis border border-danger-subtle';
            } elseif ($penalties90d >= 2) {
                $label      = "Sering Denda ({$penalties90d}x)";
                $badgeClass = 'bg-danger-subtle text-danger-emphasis border border-danger-subtle';
            } elseif ($penalties90d === 1) {
                $label      = 'Pernah Denda';
                $badgeClass = 'bg-warning-subtle text-warning-emphasis border border-warning-subtle';
            } elseif ($completed >= 3) {
                $label      = 'Langganan';
                $badgeClass = 'bg-success-subtle text-success-emphasis border border-success-subtle';
            } elseif ($completed === 0) {
                $label      = 'Baru';
                $badgeClass = 'bg-info-subtle text-info-emphasis border border-info-subtle';
            } else {
                $label      = 'Reguler';
                $badgeClass = 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle';
            }

            $result[$id] = [
                'label'         => $label,
                'badge_class'   => $badgeClass,
                'title'         => "Selesai: {$completed}x | Batal (90h): {$cancelled90d}x | Denda (90h): {$penalties90d}x",
                'completed'     => $completed,
                'cancelled_90d' => $cancelled90d,
                'penalties_90d' => $penalties90d,
            ];
        }

        return $result;
    }
}