<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * CRUD akun pembeli dan penjual. Menonaktifkan akun memakai kolom blocked_at:
 * login ditolak (LoginController) dan sesi yang masih aktif diputus (middleware CheckRole).
 */
class UserController extends Controller
{
    private const MANAGED_ROLES = ['buyer', 'seller'];

    public function index(Request $request)
    {
        $role   = in_array($request->query('role'), self::MANAGED_ROLES, true) ? $request->query('role') : null;
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : null;
        $search = trim((string) $request->query('q'));

        $users = User::whereIn('role', self::MANAGED_ROLES)
            ->with('sellerProfile:id,user_id,is_verified')
            ->withCount(['services', 'buyerOrders'])
            ->when($role, fn ($q) => $q->where('role', $role))
            ->when($status === 'active', fn ($q) => $q->whereNull('blocked_at'))
            ->when($status === 'inactive', fn ($q) => $q->whereNotNull('blocked_at'))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . mb_strtolower($search) . '%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(email) LIKE ?', [$like]));
            })
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        $base   = User::whereIn('role', self::MANAGED_ROLES);
        $counts = [
            'all'      => (clone $base)->count(),
            'buyer'    => (clone $base)->where('role', 'buyer')->count(),
            'seller'   => (clone $base)->where('role', 'seller')->count(),
            'inactive' => (clone $base)->whereNotNull('blocked_at')->count(),
        ];

        return view('admin.users.index', compact('users', 'role', 'status', 'search', 'counts'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['role' => 'buyer'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'role'     => $data['role'],
                'password' => $data['password'], // di-hash oleh cast model User
            ]);
            $this->syncSellerProfile($user, $data);

            return $user;
        });

        return redirect()->route('admin.users.index')->with('success', "Akun {$user->name} berhasil ditambahkan.");
    }

    public function edit(User $user)
    {
        $this->ensureManaged($user);
        $user->load('sellerProfile');

        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $this->ensureManaged($user);
        $data = $this->validated($request, $user);

        if ($data['role'] !== $user->role && $this->hasActivity($user)) {
            return back()->withInput()->withErrors([
                'role' => 'Peran tidak bisa diubah karena akun ini sudah punya jasa atau pesanan.',
            ]);
        }

        DB::transaction(function () use ($user, $data) {
            $user->fill([
                'name'  => $data['name'],
                'email' => $data['email'],
                'role'  => $data['role'],
            ]);
            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            }
            $user->save();

            $this->syncSellerProfile($user, $data);
        });

        return redirect()->route('admin.users.index')->with('success', "Data akun {$user->name} berhasil diperbarui.");
    }

    public function destroy(User $user)
    {
        $this->ensureManaged($user);

        if ($this->hasActivity($user)) {
            return back()->with('error', "Akun {$user->name} punya riwayat jasa/pesanan sehingga tidak bisa dihapus. Nonaktifkan saja agar tidak bisa login.");
        }

        try {
            DB::transaction(function () use ($user) {
                $this->forgetSessions($user);
                $user->delete(); // seller_profiles ikut terhapus (cascade)
            });
        } catch (QueryException $e) {
            report($e);

            return back()->with('error', "Akun {$user->name} masih terhubung dengan data lain sehingga tidak bisa dihapus. Nonaktifkan saja.");
        }

        return back()->with('success', "Akun {$user->name} berhasil dihapus.");
    }

    public function deactivate(Request $request, User $user)
    {
        $this->ensureManaged($user);

        $data = $request->validate([
            'blocked_reason' => ['nullable', 'string', 'max:500'],
        ]);

        if (! $user->isBlocked()) {
            $user->forceFill([
                'blocked_at'     => now(),
                'blocked_reason' => $data['blocked_reason'] ?: 'Dinonaktifkan oleh admin.',
                'blocked_by'     => $request->user()->id,
            ])->save();

            $this->forgetSessions($user);
        }

        return back()->with('success', "Akun {$user->name} dinonaktifkan dan tidak bisa login.");
    }

    public function activate(User $user)
    {
        $this->ensureManaged($user);

        $user->forceFill(['blocked_at' => null, 'blocked_reason' => null, 'blocked_by' => null])->save();

        return back()->with('success', "Akun {$user->name} diaktifkan kembali.");
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $isSeller = $request->input('role') === 'seller';

        return $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'email'        => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'role'         => ['required', Rule::in(self::MANAGED_ROLES)],
            'password'     => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'ktp_number'   => [Rule::excludeIf(! $isSeller), 'nullable', 'digits:16'],
            'bank_name'    => [Rule::excludeIf(! $isSeller), 'nullable', 'string', 'max:50'],
            'bank_account' => [Rule::excludeIf(! $isSeller), 'nullable', 'string', 'max:30', 'regex:/^[0-9]+$/'],
            'is_verified'  => [Rule::excludeIf(! $isSeller), 'boolean'],
        ], [
            'name.required'      => 'Nama wajib diisi.',
            'email.required'     => 'Email wajib diisi.',
            'email.email'        => 'Format email tidak valid.',
            'email.unique'       => 'Email sudah dipakai akun lain.',
            'role.required'      => 'Peran wajib dipilih.',
            'role.in'            => 'Peran harus pembeli atau penjual.',
            'password.required'  => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
            'password.min'       => 'Password minimal 8 karakter.',
            'ktp_number.digits'  => 'Nomor KTP harus 16 digit angka.',
            'bank_account.regex' => 'Nomor rekening hanya boleh angka.',
        ]);
    }

    /** Penjual selalu punya profil (dipakai verifikasi, saldo, penarikan). */
    private function syncSellerProfile(User $user, array $data): void
    {
        if ($user->role !== 'seller') {
            return;
        }

        $profile = $user->sellerProfile()->firstOrNew([]);
        $profile->fill([
            'ktp_number'   => $data['ktp_number'] ?? $profile->ktp_number ?? '',
            'bank_name'    => $data['bank_name'] ?? $profile->bank_name ?? '',
            'bank_account' => $data['bank_account'] ?? $profile->bank_account ?? '',
            'is_verified'  => (bool) ($data['is_verified'] ?? false),
        ]);
        $profile->save();
    }

    /** Akun yang sudah bertransaksi tidak boleh dihapus / diganti perannya agar riwayat tetap utuh. */
    private function hasActivity(User $user): bool
    {
        return $user->services()->exists()
            || $user->buyerOrders()->exists()
            || $user->withdrawals()->exists()
            || Order::whereHas('servicePackage.service', fn ($q) => $q->where('seller_id', $user->id))->exists();
    }

    private function forgetSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    private function ensureManaged(User $user): void
    {
        abort_unless(in_array($user->role, self::MANAGED_ROLES, true), 404);
    }
}
