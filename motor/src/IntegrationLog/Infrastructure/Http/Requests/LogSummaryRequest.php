<?php

namespace Src\IntegrationLog\Infrastructure\Http\Requests;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/**
 * GET /bitacora/resumen: an optional date range. Without it, the last 24 hours.
 */
class LogSummaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'desde' => ['sometimes', 'string', 'date'],
            'hasta' => ['sometimes', 'string', 'date', 'after_or_equal:desde'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'desde.date' => __('api.fields.iso_date'),
            'hasta.date' => __('api.fields.iso_date'),
        ];
    }

    // Dates are stored in the app's zone, so a date with another offset is converted first.
    public function from(): CarbonImmutable
    {
        $value = $this->query('desde');

        return $value
            ? CarbonImmutable::parse($value)->setTimezone(config('app.timezone'))
            : $this->to()->subDay();
    }

    public function to(): CarbonImmutable
    {
        $value = $this->query('hasta');

        return $value
            ? CarbonImmutable::parse($value)->setTimezone(config('app.timezone'))
            : CarbonImmutable::now(config('app.timezone'));
    }
}
