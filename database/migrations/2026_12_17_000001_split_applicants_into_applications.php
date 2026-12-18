<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * applicants becomes one row per person (identity); each period's criteria move to applications.
 * Rows with the same email (case and spaces ignored) merge into one person.
 */
return new class extends Migration
{
    public function up(): void
    {
        $people = DB::table('applicants')->orderBy('id')->get()->groupBy(fn ($row) => strtolower(trim($row->email)));

        // Check before changing anything: one person may apply only once per period.
        foreach ($people as $rows) {
            foreach ($rows->groupBy('period_id') as $samePeriod) {
                if ($samePeriod->count() > 1) {
                    throw new RuntimeException('Email ganda di periode yang sama, perbaiki dulu: '.$samePeriod->pluck('code')->implode(', '));
                }
            }
        }

        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('applicant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('period_id')->constrained();
            $table->json('criteria_values');
            $table->timestamps();
            $table->unique(['applicant_id', 'period_id']);
        });

        foreach ($people as $email => $rows) {
            $keeper = $rows->first();
            $latest = $rows->last();
            foreach ($rows as $row) {
                DB::table('applications')->insert([
                    'applicant_id' => $keeper->id, 'period_id' => $row->period_id, 'criteria_values' => $row->criteria_values,
                    'created_at' => $row->created_at, 'updated_at' => $row->updated_at,
                ]);
            }
            DB::table('applicants')->whereIn('id', $rows->pluck('id')->slice(1))->delete();
            DB::table('applicants')->where('id', $keeper->id)->update(['email' => $email, 'name' => $latest->name, 'phone' => $latest->phone]);
        }

        Schema::table('applicants', function (Blueprint $table) {
            $table->dropConstrainedForeignId('period_id');
            $table->dropColumn('criteria_values');
            $table->unique('email');
        });
    }

    public function down(): void
    {
        Schema::table('applicants', function (Blueprint $table) {
            $table->dropUnique(['email']);
            $table->foreignId('period_id')->nullable()->after('id')->constrained();
            $table->json('criteria_values')->nullable()->after('phone');
        });

        $nextCode = 1 + (int) DB::table('applicants')->pluck('code')->map(fn ($code) => (int) substr($code, 1))->max();
        foreach (DB::table('applications')->orderBy('id')->get()->groupBy('applicant_id') as $applicantId => $applications) {
            $person = DB::table('applicants')->find($applicantId);
            foreach ($applications as $index => $application) {
                $row = ['period_id' => $application->period_id, 'criteria_values' => $application->criteria_values];
                if ($index === 0) {
                    DB::table('applicants')->where('id', $applicantId)->update($row);
                } else {
                    // The old shape has one row per application, so extra applications become extra rows with new codes.
                    DB::table('applicants')->insert($row + ['code' => 'A'.$nextCode++, 'name' => $person->name, 'email' => $person->email, 'phone' => $person->phone, 'created_at' => $application->created_at, 'updated_at' => $application->updated_at]);
                }
            }
        }

        Schema::dropIfExists('applications');
    }
};
