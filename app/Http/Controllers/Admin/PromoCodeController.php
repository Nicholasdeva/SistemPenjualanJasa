<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PromoCodeController extends Controller
{
    public function index()
    {
        $promos = PromoCode::withCount(['orders as used_count' => fn ($q) => $q->where('status', '!=', 'cancelled')])
            ->orderByDesc('created_at')
            ->paginate(15);

        $today  = now(PromoCode::TIMEZONE)->toDateString();
        $counts = [
            'all'     => PromoCode::count(),
            'running' => PromoCode::where('is_active', true)->whereDate('starts_at', '<=', $today)->whereDate('ends_at', '>=', $today)->count(),
            'used'    => \App\Models\Order::whereNotNull('promo_code_id')->where('status', '!=', 'cancelled')->count(),
        ];

        return view('admin.promos.index', compact('promos', 'counts'));
    }

    public function create()
    {
        return view('admin.promos.form', [
            'promo' => new PromoCode([
                'discount_type' => PromoCode::TYPE_PERCENT,
                'starts_at'     => now(PromoCode::TIMEZONE)->toDateString(),
                'is_active'     => true,
            ]),
            'usedCount' => 0,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        PromoCode::create($data + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.promos.index')->with('success', "Kode promo {$data['code']} berhasil dibuat.");
    }

    public function edit(PromoCode $promo)
    {
        return view('admin.promos.form', ['promo' => $promo, 'usedCount' => $promo->usedCount()]);
    }

    public function update(Request $request, PromoCode $promo)
    {
        $data = $this->validated($request, $promo);

        if ($data['usage_limit'] !== null && $data['usage_limit'] < $promo->usedCount()) {
            return back()->withInput()->withErrors([
                'usage_limit' => 'Kuota tidak boleh lebih kecil dari jumlah pemakaian saat ini (' . $promo->usedCount() . ').',
            ]);
        }

        $promo->update($data);

        return redirect()->route('admin.promos.index')->with('success', "Kode promo {$promo->code} berhasil diperbarui.");
    }

    public function toggle(PromoCode $promo)
    {
        $promo->update(['is_active' => ! $promo->is_active]);

        return back()->with('success', $promo->is_active
            ? "Kode promo {$promo->code} diaktifkan."
            : "Kode promo {$promo->code} dinonaktifkan.");
    }

    public function destroy(PromoCode $promo)
    {
        if ($promo->orders()->exists()) {
            return back()->with('error', 'Kode promo sudah dipakai di pesanan, tidak bisa dihapus. Nonaktifkan saja.');
        }

        $promo->delete();

        return back()->with('success', "Kode promo {$promo->code} dihapus.");
    }

    private function validated(Request $request, ?PromoCode $promo = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code'           => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('promo_codes', 'code')->ignore($promo?->id)],
            'description'    => ['nullable', 'string', 'max:255'],
            'discount_type'  => ['required', Rule::in([PromoCode::TYPE_PERCENT, PromoCode::TYPE_FIXED])],
            'discount_value' => ['required', 'numeric', 'min:1', Rule::when($request->input('discount_type') === PromoCode::TYPE_PERCENT, ['max:100'])],
            'max_discount'   => ['nullable', 'numeric', 'min:1'],
            'starts_at'      => ['required', 'date'],
            'ends_at'        => ['required', 'date', 'after_or_equal:starts_at'],
            'usage_limit'    => ['nullable', 'integer', 'min:1'],
            'is_active'      => ['boolean'],
        ], [
            'code.required'           => 'Kode promo wajib diisi.',
            'code.regex'              => 'Kode promo hanya boleh huruf, angka, tanda - dan _ (tanpa spasi).',
            'code.unique'             => 'Kode promo sudah dipakai.',
            'discount_type.required'  => 'Jenis diskon wajib dipilih.',
            'discount_value.required' => 'Besar diskon wajib diisi.',
            'discount_value.min'      => 'Besar diskon minimal 1.',
            'discount_value.max'      => 'Diskon persen maksimal 100%.',
            'starts_at.required'      => 'Tanggal mulai wajib diisi.',
            'ends_at.required'        => 'Tanggal berakhir wajib diisi.',
            'ends_at.after_or_equal'  => 'Tanggal berakhir tidak boleh sebelum tanggal mulai.',
            'usage_limit.min'         => 'Kuota minimal 1 kali pemakaian.',
        ]);

        if ($data['discount_type'] === PromoCode::TYPE_FIXED) {
            $data['max_discount'] = null; // batas maksimal hanya untuk diskon persen
        }

        $data['max_discount'] ??= null;
        $data['usage_limit'] ??= null;
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
