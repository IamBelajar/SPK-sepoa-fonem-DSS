<?php

use App\Services\Smart\SmartParameters;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OLD_COLUMNS = [
        'C1' => 'teaching_experience_years',
        'C2' => 'education_level',
        'C3' => 'age',
        'C4' => 'certificate_count',
        'C5' => 'schedule_days_per_week',
    ];

    public function up(): void
    {
        Schema::create('periods', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->boolean('is_active')->default(false);
            $table->json('criteria');
            $table->decimal('threshold_high', 5, 4)->default(SmartParameters::THRESHOLD_HIGH);
            $table->decimal('threshold_mid', 5, 4)->default(SmartParameters::THRESHOLD_MID);
            $table->timestamps();
        });

        Schema::table('applicants', function (Blueprint $table) {
            // Nullable only so existing rows can be moved into the first period below.
            $table->foreignId('period_id')->nullable()->after('id')->constrained();
            $table->json('criteria_values')->nullable()->after('phone');
        });

        // Existing applicants keep their data: they move into a period that uses the Excel rules.
        if (DB::table('applicants')->exists()) {
            $periodId = DB::table('periods')->insertGetId([
                'name' => 'Rekrutmen Desember 2026',
                'is_active' => true,
                'criteria' => json_encode(SmartParameters::excelCriteria()),
                'threshold_high' => SmartParameters::THRESHOLD_HIGH,
                'threshold_mid' => SmartParameters::THRESHOLD_MID,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach (DB::table('applicants')->get() as $applicant) {
                $values = [];
                foreach (self::OLD_COLUMNS as $code => $column) {
                    $values[$code] = $code === 'C2' ? $applicant->$column : (float) $applicant->$column;
                }
                DB::table('applicants')->where('id', $applicant->id)->update(['period_id' => $periodId, 'criteria_values' => json_encode($values)]);
            }
        }

        Schema::table('applicants', function (Blueprint $table) {
            $table->dropColumn(array_values(self::OLD_COLUMNS));
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->decimal('teaching_experience_years', 4, 1)->unsigned()->nullable();
            $table->string('education_level', 100)->nullable();
            $table->unsignedTinyInteger('age')->nullable();
            $table->unsignedTinyInteger('certificate_count')->nullable();
            $table->unsignedTinyInteger('schedule_days_per_week')->nullable();
        });

        foreach (DB::table('applicants')->get() as $applicant) {
            $values = json_decode($applicant->criteria_values ?? '{}', true);
            $row = [];
            foreach (self::OLD_COLUMNS as $code => $column) {
                $row[$column] = $values[$code] ?? null;
            }
            DB::table('applicants')->where('id', $applicant->id)->update($row);
        }

        Schema::table('applicants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('period_id');
            $table->dropColumn('criteria_values');
        });
        Schema::dropIfExists('periods');
    }
};
