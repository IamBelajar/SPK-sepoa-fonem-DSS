<?php

namespace App\Http\Requests;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\Period;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** One application: identity + this period's criteria. Editing an application changes criteria only. */
class StoreApplicationRequest extends FormRequest
{
    /** Edit (admin): that application's period. Public: only the active period. */
    public function period(): ?Period
    {
        $application = $this->route('application');
        if ($application instanceof Application) {
            return $application->period;
        }

        return Period::active();
    }

    public function authorize(): bool
    {
        return $this->period() !== null;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('email')) {
            $this->merge(['email' => Applicant::normalizeEmail((string) $this->input('email'))]);
        }
    }

    public function rules(): array
    {
        $rules = $this->route('application') ? [] : [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
        ];
        foreach ($this->period()->criteria as $criterion) {
            $rules['criteria_values.'.$criterion['code']] = $criterion['input'] === 'option'
                ? ['required', Rule::in(array_column($criterion['scales'], 'label'))]
                : array_values(array_filter([
                    'required', 'numeric',
                    ! empty($criterion['integer']) ? 'integer' : 'decimal:0,1',
                    isset($criterion['min']) ? 'min:'.$criterion['min'] : null,
                    isset($criterion['max']) ? 'max:'.$criterion['max'] : null,
                ]));
        }

        return $rules;
    }

    public function attributes(): array
    {
        $attributes = ['name' => 'nama', 'phone' => 'no. WhatsApp'];
        foreach ($this->period()?->criteria ?? [] as $criterion) {
            $attributes['criteria_values.'.$criterion['code']] = strtolower($criterion['name']);
        }

        return $attributes;
    }

    /** @return array{name: string, email: string, phone: string} */
    public function identity(): array
    {
        return $this->safe()->only(['name', 'email', 'phone']);
    }

    /** Only this period's criteria, numbers as numbers. */
    public function criteriaValues(): array
    {
        $values = [];
        foreach ($this->period()->criteria as $criterion) {
            $value = $this->validated('criteria_values.'.$criterion['code']);
            $values[$criterion['code']] = $criterion['input'] === 'option' ? $value : (float) $value;
        }

        return $values;
    }
}
