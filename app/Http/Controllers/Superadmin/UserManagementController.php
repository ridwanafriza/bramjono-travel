<?php

namespace App\Http\Controllers\Superadmin;

use App\Http\Controllers\Controller;
use App\Models\CustomRequest;
use App\Models\User;
use App\Support\PasswordPolicy;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Kelola pengguna lain (customer / administrator / superadmin) —
 * khusus superadmin, dijaga middleware role:superadmin di routes/web.php.
 *
 * Aturan keamanan:
 * - hanya Administrator & Superadmin yang bisa diubah, tanpa mengubah role
 *   (superadmin ikut supaya akunnya bisa pulih kalau lupa password)
 * - saat membuat akun, role harus lolos validasi in:...
 * - superadmin tidak boleh hapus akun sendiri
 * - superadmin terakhir tidak boleh dihapus (biar tidak ada yang terkunci)
 */
class UserManagementController extends Controller
{
    /**
     * Daftar semua user + pencarian cepat (q) + filter detail lewat modal
     * (nama, email, no. WA, role, tanggal terdaftar).
     *
     * Semua param lewat GET supaya hasil filter bisa di-share / di-refresh
     * tanpa kehilangan state. Filter digabung (AND) dengan kolom pencarian.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string'],
            'name' => ['nullable', 'string'],
            'email' => ['nullable', 'string'],
            'phone' => ['nullable', 'string'],
            'role' => ['nullable', 'string', Rule::in(User::roleValues())],
            'registered_from' => ['nullable', 'date'],
            'registered_to' => ['nullable', 'date', 'after_or_equal:registered_from'],
        ], [
            'role.in' => 'Role tidak dikenal.',
            'registered_to.after_or_equal' => 'Tanggal "sampai" tidak boleh sebelum tanggal "dari".',
        ]);

        $search = trim((string) ($validated['q'] ?? ''));

        $filters = [
            'name' => trim((string) ($validated['name'] ?? '')),
            'email' => trim((string) ($validated['email'] ?? '')),
            'phone' => trim((string) ($validated['phone'] ?? '')),
            'role' => $validated['role'] ?? '',
            'registered_from' => $validated['registered_from'] ?? '',
            'registered_to' => $validated['registered_to'] ?? '',
        ];

        // jumlah filter aktif — dipakai badge di tombol filter pada view
        $activeFilterCount = count(array_filter($filters, fn ($value) => $value !== ''));

        // modal Edit: ?modal=edit&user={id} dari redirect gagal validasi
        $editing = null;
        $editId = $request->query('user');
        if ($request->query('modal') === 'edit' && is_string($editId) && ctype_digit($editId)) {
            $user = User::find($editId);
            $editing = $user?->isManageable() ? $user : null;
        }

        $users = User::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($filters['name'] !== '', fn ($query) => $query->where('name', 'like', "%{$filters['name']}%"))
            ->when($filters['email'] !== '', fn ($query) => $query->where('email', 'like', "%{$filters['email']}%"))
            ->when($filters['phone'] !== '', fn ($query) => $query->where('phone', 'like', "%{$filters['phone']}%"))
            ->when($filters['role'] !== '', fn ($query) => $query->where('role', $filters['role']))
            ->when($filters['registered_from'] !== '', fn ($query) => $query->whereDate('created_at', '>=', $filters['registered_from']))
            ->when($filters['registered_to'] !== '', fn ($query) => $query->whereDate('created_at', '<=', $filters['registered_to']))
            ->latest()
            ->paginate(self::PER_PAGE);

        return view('superadmin.users.index', [
            'users' => $users,
            'search' => $search,
            'filters' => $filters,
            'activeFilterCount' => $activeFilterCount,
            'roleOptions' => User::roleOptions(),
            'editing' => $editing,
        ]);
    }

    /**
     * Form tambah pengguna.
     */
    public function create(): View
    {
        return view('superadmin.users.create');
    }

    /**
     * Halaman detail pengguna (read) — ubah & hapus tetap dari halaman daftar.
     */
    public function show(User $user): View
    {
        return view('superadmin.users.show', [
            'user' => $user,
        ]);
    }

    /**
     * Simpan pengguna baru.
     */
    public function store(Request $request)
    {
        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150', 'unique:ms_users,email'],
                'phone' => ['required', 'string', 'regex:/^[0-9]{9,15}$/', 'unique:ms_users,phone'],
                'password' => ['required', 'string', 'confirmed', PasswordPolicy::rule()],
                // role divalidasi dari daftar User::roleValues()
                'role' => ['required', 'string', Rule::in(User::roleValues())],
            ], [
                'name.required' => 'Nama wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email sudah dipakai akun lain.',
                'phone.required' => 'No. WhatsApp wajib diisi.',
                'phone.regex' => 'No. WhatsApp hanya boleh angka (9-15 digit).',
                'phone.unique' => 'No. WhatsApp sudah dipakai akun lain.',
                'password.required' => 'Password wajib diisi.',
                'password.min' => 'Password minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
                'role.in' => 'Role tidak dikenal.',
            ] + PasswordPolicy::messages());
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'superadmin.users.index');
        }

        // cast hashed di model User otomatis hash password.
        // forceCreate: 'role' bukan fillable (anti mass-assignment privilege
        // escalation) — role di sini sudah divalidasi Rule::in(roleValues()).
        User::forceCreate($data);

        return redirect()
            ->route('superadmin.users.index')
            ->with('success', 'Pengguna "'.$data['name'].'" berhasil ditambahkan.');
    }

    /**
     * Form ubah administrator.
     */
    public function edit(User $user): View
    {
        abort_unless($user->isManageable(), 403);

        return view('superadmin.users.edit', [
            'user' => $user,
        ]);
    }

    /**
     * Simpan perubahan administrator. Password opsional (kosong = tidak diganti).
     */
    public function update(Request $request, User $user)
    {
        abort_unless($user->isManageable(), 403);

        try {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:150'],
                'email' => ['required', 'email', 'max:150', Rule::unique('ms_users', 'email')->ignore($user->id)],
                'phone' => ['required', 'string', 'regex:/^[0-9]{9,15}$/', Rule::unique('ms_users', 'phone')->ignore($user->id)],
                'password' => ['nullable', 'string', 'confirmed', PasswordPolicy::rule()],
            ], [
                'name.required' => 'Nama wajib diisi.',
                'email.required' => 'Email wajib diisi.',
                'email.email' => 'Format email tidak valid.',
                'email.unique' => 'Email sudah dipakai akun lain.',
                'phone.required' => 'No. WhatsApp wajib diisi.',
                'phone.regex' => 'No. WhatsApp hanya boleh angka (9-15 digit).',
                'phone.unique' => 'No. WhatsApp sudah dipakai akun lain.',
                'password.min' => 'Password baru minimal 8 karakter.',
                'password.confirmed' => 'Konfirmasi password tidak cocok.',
            ] + PasswordPolicy::messages());
        } catch (ValidationException $e) {
            return $this->redirectModalBack($request, $e, 'superadmin.users.index', ['user' => $user->id]);
        }

        // password kosong -> jangan di-update (biar hash lama tetap dipakai)
        if (($data['password'] ?? null) === null) {
            unset($data['password']);
        }

        $user->update($data);

        return redirect()
            ->route('superadmin.users.index')
            ->with('success', 'Data "'.$user->name.'" berhasil diperbarui.');
    }

    /**
     * Hapus pengguna. Ditolak kalau akun sendiri / superadmin terakhir.
     */
    public function destroy(Request $request, User $user)
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Kamu tidak bisa menghapus akun sendiri.');
        }

        $isLastSuperadmin = $user->isSuperadmin()
            && User::where('role', 'superadmin')->count() <= 1;

        if ($isLastSuperadmin) {
            return back()->with('error', 'Tidak bisa menghapus superadmin terakhir — nanti tidak ada yang bisa kelola panel.');
        }

        // FK memakai RESTRICT: user yang punya riwayat booking/permintaan
        // tidak boleh dihapus.
        if ($user->bookings()->exists() || CustomRequest::where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Pengguna tidak bisa dihapus karena memiliki riwayat pemesanan.');
        }

        $name = $user->name;
        $user->delete();

        return back()->with('success', 'Pengguna "'.$name.'" berhasil dihapus.');
    }
}
