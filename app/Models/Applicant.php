<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Applicant extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'email',
        'phone',
        'teaching_experience_years',
        'education_level',
        'age',
        'certificate_count',
        'schedule_days_per_week',
    ];

    protected function casts(): array
    {
        return [
            'teaching_experience_years' => 'float',
            'age' => 'integer',
            'certificate_count' => 'integer',
            'schedule_days_per_week' => 'integer',
        ];
    }

    /**
     * Generate the next sequential applicant code (A1, A2, ..., A21)
     * based on the highest existing numeric suffix to avoid collisions after deletions.
     */
    public static function generateNextCode(): string
    {
        $maxNumber = static::query()
            ->pluck('code')
            ->reduce(function (int $carry, string $code): int {
                if (preg_match('/^A(\d+)$/', $code, $matches) === 1) {
                    return max($carry, (int) $matches[1]);
                }

                return $carry;
            }, 0);

        return 'A'.($maxNumber + 1);
    }
}
