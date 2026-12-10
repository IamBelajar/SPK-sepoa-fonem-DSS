<?php

namespace App\Http\Requests;

use App\Services\Smart\SmartParameters;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicantRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return [
        'name' => ['required', 'string', 'max:120'], 'email' => ['required', 'email', 'max:120'], 'phone' => ['required', 'string', 'max:30'],
        'teaching_experience_years' => ['required', 'numeric', 'min:0', 'max:50'],
        'education_level' => ['required', Rule::in(array_keys(SmartParameters::EDUCATION_SCORES))],
        'age' => ['required', 'integer', 'min:17', 'max:65'], 'certificate_count' => ['required', 'integer', 'min:0', 'max:50'],
        'schedule_days_per_week' => ['required', 'integer', 'min:1', 'max:7'],
    ]; }
    public function attributes(): array { return ['teaching_experience_years' => 'pengalaman mengajar', 'education_level' => 'pendidikan', 'certificate_count' => 'jumlah sertifikat', 'schedule_days_per_week' => 'ketersediaan jadwal']; }
}
