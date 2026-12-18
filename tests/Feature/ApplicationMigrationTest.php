<?php

namespace Tests\Feature;

use App\Services\Smart\SmartParameters;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ApplicationMigrationTest extends TestCase
{
    use DatabaseMigrations;

    private function oldRow(int $periodId, string $code, string $email, array $values): void
    {
        DB::table('applicants')->insert([
            'period_id' => $periodId, 'code' => $code, 'name' => "Nama $code", 'email' => $email, 'phone' => "08$code",
            'criteria_values' => json_encode($values), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function period(string $name): int
    {
        return DB::table('periods')->insertGetId(['name' => $name, 'criteria' => json_encode(SmartParameters::excelCriteria()), 'threshold_high' => 0.8, 'threshold_mid' => 0.6]);
    }

    public function test_old_rows_become_identities_and_applications_and_roll_back(): void
    {
        Artisan::call('migrate:rollback', ['--step' => 1]);
        $desember = $this->period('Desember');
        $januari = $this->period('Januari');
        $this->oldRow($desember, 'A1', 'Budi@Test.test', ['C1' => 1.5, 'C2' => 'S1 PGSD', 'C3' => 24, 'C4' => 2, 'C5' => 4]);
        $this->oldRow($januari, 'A2', ' budi@test.test', ['C1' => 2.5, 'C2' => 'S1 PGSD', 'C3' => 25, 'C4' => 3, 'C5' => 4]);
        $this->oldRow($desember, 'A3', 'sari@test.test', ['C1' => 0, 'C2' => 'SMA IPS', 'C3' => 19, 'C4' => 0, 'C5' => 3]);

        Artisan::call('migrate');

        $this->assertFalse(Schema::hasColumn('applicants', 'criteria_values'));
        $this->assertSame(['A1', 'A3'], DB::table('applicants')->orderBy('code')->pluck('code')->all());
        $budi = DB::table('applicants')->where('code', 'A1')->first();
        $this->assertSame('budi@test.test', $budi->email);
        $this->assertSame(
            [[$desember, ['C1' => 1.5, 'C2' => 'S1 PGSD', 'C3' => 24, 'C4' => 2, 'C5' => 4]], [$januari, ['C1' => 2.5, 'C2' => 'S1 PGSD', 'C3' => 25, 'C4' => 3, 'C5' => 4]]],
            DB::table('applications')->where('applicant_id', $budi->id)->orderBy('period_id')->get()->map(fn ($a) => [(int) $a->period_id, json_decode($a->criteria_values, true)])->all()
        );

        Artisan::call('migrate:rollback', ['--step' => 1]);

        $this->assertFalse(Schema::hasTable('applications'));
        $this->assertSame(3, DB::table('applicants')->count());
        $this->assertEquals(['C1' => 2.5, 'C2' => 'S1 PGSD', 'C3' => 25, 'C4' => 3, 'C5' => 4], json_decode(DB::table('applicants')->where('period_id', $januari)->value('criteria_values'), true));
    }

    public function test_duplicate_email_in_the_same_period_stops_the_migration(): void
    {
        Artisan::call('migrate:rollback', ['--step' => 1]);
        $desember = $this->period('Desember');
        $this->oldRow($desember, 'A1', 'budi@test.test', ['C1' => 1]);
        $this->oldRow($desember, 'A2', 'BUDI@test.test', ['C1' => 2]);

        $this->expectExceptionMessage('A1, A2');
        Artisan::call('migrate');
    }
}
