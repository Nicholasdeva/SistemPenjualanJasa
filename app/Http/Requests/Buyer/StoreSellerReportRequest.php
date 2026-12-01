<?php

namespace App\Http\Requests\Buyer;

use App\Models\SellerReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSellerReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // role:buyer sudah dijaga di route
    }

    public function rules(): array
    {
        return [
            'reason'      => ['required', Rule::in(array_keys(SellerReport::REASONS))],
            'description' => ['required', 'string', 'min:20', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required'      => 'Pilih alasan laporan.',
            'reason.in'            => 'Alasan laporan tidak valid.',
            'description.required' => 'Jelaskan masalahnya.',
            'description.min'      => 'Penjelasan minimal 20 karakter agar admin bisa menindaklanjuti.',
            'description.max'      => 'Penjelasan maksimal 1000 karakter.',
        ];
    }
}
