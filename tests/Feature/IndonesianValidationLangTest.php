<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class IndonesianValidationLangTest extends TestCase
{
    use RefreshDatabase;

    public function test_between_and_core_validation_messages_are_in_indonesian(): void
    {
        app()->setLocale('id');

        $validator = Validator::make(
            ['score' => 9, 'email' => 'bukan-email', 'name' => ''],
            ['score' => ['integer', 'between:1,5'], 'email' => ['email'], 'name' => ['required']],
            [],
            ['score' => 'skor']
        );

        $this->assertTrue($validator->fails());
        $this->assertSame('Skor harus antara 1 sampai 5.', $validator->errors()->first('score'));
        $this->assertSame('Email harus berupa alamat email yang valid.', $validator->errors()->first('email'));
        $this->assertSame('Nama wajib diisi.', $validator->errors()->first('name'));
    }

    public function test_period_controller_validation_uses_indonesian_messages_and_attributes(): void
    {
        app()->setLocale('id');
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/periods', ['name' => 'Periode Uji', 'source_period_id' => 99999])
            ->assertSessionHasErrors([
                'source_period_id' => 'Periode sumber yang dipilih tidak valid.',
            ]);

        $source = Period::query()->firstOrFail();
        $unlocked = Period::create([
            'name' => 'Periode Kosong',
            'is_active' => false,
            'criteria' => $source->criteria,
            'threshold_high' => 0.8,
            'threshold_mid' => 0.6,
        ]);

        $response = $this->actingAs($admin)->put("/admin/periods/{$unlocked->id}/rules", [
            'threshold_high' => 0.8,
            'threshold_mid' => 0.6,
            'criteria' => [[
                'code' => '',
                'name' => 'Pengalaman',
                'type' => 'invalid',
                'weight' => 10,
                'input' => 'invalid',
                'scales' => [['min' => 0, 'score' => 9]],
            ]],
        ]);

        $response->assertSessionHasErrors([
            'criteria.0.code' => 'Kode kriteria wajib diisi.',
            'criteria.0.type' => 'Tipe kriteria yang dipilih tidak valid.',
            'criteria.0.input' => 'Jenis input yang dipilih tidak valid.',
            'criteria.0.scales.0.score' => 'Skor harus antara 1 sampai 5.',
        ]);
    }
}
