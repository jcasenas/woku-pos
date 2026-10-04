<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReportRequest extends FormRequest
{
    /**
     * Route middleware gates the page to role:cashier,admin — this is
     * defense in depth in case the request is ever reused elsewhere.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // Cashiers are locked to their own end-of-shift report for TODAY.
        // They cannot navigate to previous dates — the date picker is
        // hidden in the view, and this override discards any date a
        // crafted request might try to send. Admins keep full range
        // across any date.
        if ($this->user()?->isCashier()) {
            $this->merge([
                'report' => 'shift',
                'period' => 'week',
                'cashier_id' => $this->user()->user_id,
                'date' => today()->toDateString(),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'report' => ['nullable', Rule::in(['sales', 'best_sellers', 'inventory_cost', 'stock_variance', 'shift'])],
            'period' => ['nullable', Rule::in(['week', 'month'])],
            'date' => ['nullable', 'date'],
            'cashier_id' => ['nullable', 'integer', 'exists:users,user_id'],
        ];
    }

    /**
     * Normalized filter set. The view, the export, and the service all read
     * this shape — never the raw query string.
     *
     * @return array{report: string, period: string, date: Carbon, cashier_id: ?int}
     */
    public function filters(): array
    {
        $report = $this->input('report', 'sales');
        $period = $this->input('period', 'week');
        $date = $this->filled('date') ? Carbon::parse($this->input('date')) : today();

        // Shift reports use `date` directly; other reports also accept it
        // as "any date inside the period we care about".
        $cashierId = $report === 'shift' && $this->filled('cashier_id')
            ? (int) $this->input('cashier_id')
            : null;

        return [
            'report' => $report,
            'period' => $period,
            'date' => $date,
            'cashier_id' => $cashierId,
        ];
    }
}