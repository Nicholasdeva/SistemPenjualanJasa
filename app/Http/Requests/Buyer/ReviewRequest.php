<?php

namespace App\Http\Requests\Buyer;

use App\Models\Order;
use Illuminate\Foundation\Http\FormRequest;

class ReviewRequest extends FormRequest
{
    /** Hanya pembeli dari pesanan ini. */
    public function authorize(): bool
    {
        $order = Order::find($this->route('order'));

        return $order !== null && (int) $order->buyer_id === (int) $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'rating'  => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required'  => 'Silakan pilih bintang rating antara 1 sampai 5.',
            'rating.min'       => 'Rating minimal 1 bintang.',
            'rating.max'       => 'Rating maksimal 5 bintang.',
            'comment.required' => 'Komentar ulasan wajib diisi.',
            'comment.min'      => 'Komentar ulasan minimal 10 karakter.',
            'comment.max'      => 'Komentar ulasan maksimal 1000 karakter.',
        ];
    }
}