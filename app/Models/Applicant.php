<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** One person. Their criteria per period live in applications. */
class Applicant extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'email',
        'phone',
    ];

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** 081210000001 -> 0812****0001: lets the owner recognise the number without exposing it to someone who only knows the email. */
    public function maskedPhone(): string
    {
        $keep = strlen($this->phone) >= 10 ? 4 : 2;

        return substr($this->phone, 0, $keep).str_repeat('*', max(0, strlen($this->phone) - 2 * $keep)).substr($this->phone, -$keep);
    }

    /** Email is the key that recognises a returning applicant, so case and spaces must not matter. */
    public static function normalizeEmail(string $email): string
    {
        return strtolower(trim($email));
    }

    /** Create with the next code inside a transaction, so two submits at once never get the same code. */
    public static function createWithNextCode(array $data): self
    {
        return DB::transaction(fn () => static::create($data + ['code' => static::generateNextCode()]));
    }

    /**
     * Generate the next sequential applicant code (A1, A2, ..., A21)
     * based on the highest existing numeric suffix to avoid collisions after deletions.
     */
    public static function generateNextCode(): string
    {
        // lockForUpdate makes a second transaction wait here until the first one has inserted its code.
        $maxNumber = static::query()
            ->lockForUpdate()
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
