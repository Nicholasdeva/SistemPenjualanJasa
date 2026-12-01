<?php

namespace App\Http\Requests\Workspace;

use Illuminate\Foundation\Http\FormRequest;

class DisputeRequest extends FormRequest
{
    /** Hanya pembeli atau penjual pesanan ini. */
    public function authorize(): bool
    {
        $order = $this->route('order');
        $userId = (int) $this->user()->id;

        return $userId === (int) $order->buyer_id
            || $userId === (int) $order->servicePackage?->service?->seller_id;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:15', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pengajuan sengketa wajib diisi.',
            'reason.min'      => 'Alasan sengketa minimal 15 karakter.',
            'reason.max'      => 'Alasan sengketa maksimal 1000 karakter.',
        ];
    }
}