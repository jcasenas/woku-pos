<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query-string filters for the reports page and the exports. Cashiers are
 * limited to their own end-of-shift report, whatever they type in the URL.
 */
class ReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Route middleware (role:cashier,admin,super_admin) already handled access.
        return true;
    }

    public function rules(): array
    {
        return [
            'report' => ['nullable', 'in:sales,best_sellers,inventory_cost,shift'],
            'period' => ['nullable', 'in:week,month'],
            'date' => ['nullable', 'date'],
            'cashier_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    /**
     * @return array{report: string, period: string, date: Carbon, cashier_id: ?int}
     */
    public function filters(): array
    {
        $user = $this->user();

        return [
            'report' => $user->isCashier() ? 'shift' : $this->input('report', 'sales'),
            'period' => $this->input('period', 'week'),
            'date' => $this->filled('date') ? Carbon::parse($this->input('date')) : today(),
            'cashier_id' => $user->isCashier()
                ? $user->id
                : ($this->filled('cashier_id') ? (int) $this->input('cashier_id') : null),
        ];
    }
}
