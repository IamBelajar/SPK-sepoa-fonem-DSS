<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** One applicant's criteria values for one recruitment period. */
class Application extends Model
{
    protected $fillable = ['applicant_id', 'period_id', 'criteria_values'];

    protected function casts(): array
    {
        return ['criteria_values' => 'array'];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(Period::class);
    }

    /**
     * Find the person by email (or create them with a new code), overwrite name and phone,
     * then add their application for this period. Criteria never come from an earlier period.
     */
    public static function submit(array $identity, Period $period, array $criteriaValues): self
    {
        $identity['email'] = Applicant::normalizeEmail($identity['email']);
        $duplicate = ValidationException::withMessages(['email' => 'Email ini sudah melamar di periode ini.']);

        try {
            return DB::transaction(function () use ($identity, $period, $criteriaValues, $duplicate) {
                $applicant = Applicant::query()->where('email', $identity['email'])->lockForUpdate()->first();
                if ($applicant?->applications()->where('period_id', $period->id)->exists()) {
                    throw $duplicate;
                }
                $applicant ? $applicant->update($identity) : $applicant = Applicant::createWithNextCode($identity);

                return $applicant->applications()->create(['period_id' => $period->id, 'criteria_values' => $criteriaValues]);
            });
        } catch (UniqueConstraintViolationException) {
            // Two submits with the same new email at the same moment: the second one lands here.
            throw $duplicate;
        }
    }
}
