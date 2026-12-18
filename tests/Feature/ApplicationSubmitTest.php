<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\Period;
use App\Services\Smart\SmartParameters;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ApplicationSubmitTest extends TestCase
{
    use RefreshDatabase;

    private const VALUES = ['C1' => 1.0, 'C2' => 'S1 PGSD', 'C3' => 25.0, 'C4' => 1.0, 'C5' => 3.0];

    private function period(string $name): Period
    {
        return Period::create(['name' => $name, 'criteria' => SmartParameters::excelCriteria(), 'threshold_high' => 0.8, 'threshold_mid' => 0.6]);
    }

    public function test_returning_applicant_keeps_code_and_phone_is_overwritten(): void
    {
        $desember = $this->period('Desember');
        $januari = $this->period('Januari');

        $first = Application::submit(['name' => 'Budi', 'email' => 'Budi@Test.test ', 'phone' => '0811'], $desember, self::VALUES);
        $second = Application::submit(['name' => 'Budi S', 'email' => ' budi@test.test', 'phone' => '0822'], $januari, ['C1' => 2.0] + self::VALUES);

        $this->assertSame(1, Applicant::count());
        $this->assertSame($first->applicant_id, $second->applicant_id);
        $applicant = Applicant::first();
        $this->assertSame(['A1', 'budi@test.test', 'Budi S', '0822'], [$applicant->code, $applicant->email, $applicant->name, $applicant->phone]);
        $this->assertEquals(self::VALUES, $first->fresh()->criteria_values);
        $this->assertEquals(2.0, $second->criteria_values['C1']);
    }

    public function test_new_email_gets_next_code(): void
    {
        $desember = $this->period('Desember');
        Application::submit(['name' => 'Budi', 'email' => 'budi@test.test', 'phone' => '0811'], $desember, self::VALUES);
        $sari = Application::submit(['name' => 'Sari', 'email' => 'sari@test.test', 'phone' => '0812'], $desember, self::VALUES);

        $this->assertSame('A2', $sari->applicant->code);
    }

    public function test_same_email_twice_in_one_period_is_rejected(): void
    {
        $desember = $this->period('Desember');
        Application::submit(['name' => 'Budi', 'email' => 'budi@test.test', 'phone' => '0811'], $desember, self::VALUES);

        try {
            Application::submit(['name' => 'Budi', 'email' => 'BUDI@test.test', 'phone' => '0899'], $desember, self::VALUES);
            $this->fail('Lamaran kedua di periode yang sama harus ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame(['Email ini sudah melamar di periode ini.'], $e->errors()['email']);
        }
        $this->assertSame(1, Application::count());
        $this->assertSame('0811', Applicant::first()->phone);
    }

    public function test_period_is_locked_by_applications(): void
    {
        $desember = $this->period('Desember');
        $this->assertFalse($desember->isLocked());
        Application::submit(['name' => 'Budi', 'email' => 'budi@test.test', 'phone' => '0811'], $desember, self::VALUES);
        $this->assertTrue($desember->isLocked());
    }

    public function test_phone_is_masked_for_hints(): void
    {
        $this->assertSame('0812****0001', (new Applicant(['phone' => '081210000001']))->maskedPhone());
        $this->assertSame('08****99', (new Applicant(['phone' => '08123499']))->maskedPhone());
    }
}
