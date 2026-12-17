<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role', '');
        $statusFilter = (string) $request->query('status', '');

        $users = User::query()
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%");
                });
            })
            ->when($roleFilter !== '' && array_key_exists($roleFilter, User::ROLES), function ($query) use ($roleFilter): void {
                $query->where('role', $roleFilter);
            })
            ->when($statusFilter !== '', function ($query) use ($statusFilter): void {
                if ($statusFilter === 'active') {
                    $query->where('is_active', true);
                } elseif ($statusFilter === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', [
            'users' => $users,
            'roles' => User::ROLES,
            'filters' => [
                'q' => $search,
                'role' => $roleFilter,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function create(): View
    {
        return view('users.form', [
            'userRecord' => new User(['is_active' => true, 'role' => User::ROLE_PENGGUNA]),
            'roles' => User::ROLES,
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateUser($request);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'department' => $validated['department'] ?? null,
            'is_active' => (bool) $validated['is_active'],
            'email_verified_at' => now(),
            'password' => Hash::make($validated['password']),
        ]);

        AuditLogger::record(
            'created',
            $user,
            "Menambahkan pengguna baru: {$user->name} ({$user->roleLabel()})",
            null,
            $user->only(['id', 'name', 'email', 'role', 'department', 'is_active'])
        );

        return redirect()
            ->route('users.index')
            ->with('status', "Pengguna {$user->name} berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        return view('users.form', [
            'userRecord' => $user,
            'roles' => User::ROLES,
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $this->validateUser($request, $user);
        $oldValues = $user->only(['id', 'name', 'email', 'role', 'department', 'is_active']);

        if ($user->id === $request->user()->id && ! (bool) $validated['is_active']) {
            return back()
                ->withInput()
                ->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun Anda sendiri yang sedang aktif.']);
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'department' => $validated['department'] ?? null,
            'is_active' => (bool) $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        AuditLogger::record(
            'updated',
            $user,
            "Memperbarui data pengguna: {$user->name} ({$user->roleLabel()})",
            $oldValues,
            $user->fresh()->only(['id', 'name', 'email', 'role', 'department', 'is_active'])
        );

        return redirect()
            ->route('users.index')
            ->with('status', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Akun yang sedang Anda gunakan tidak dapat dihapus.');
        }

        $oldValues = $user->only(['id', 'name', 'email', 'role', 'department', 'is_active']);
        $name = $user->name;

        AuditLogger::record(
            'deleted',
            $user,
            "Menghapus pengguna: {$name} ({$user->email})",
            $oldValues,
            null
        );

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('status', "Pengguna {$name} berhasil dihapus.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUser(Request $request, ?User $user = null): array
    {
        $passwordRules = $user
            ? ['nullable', 'string', 'min:8', 'confirmed']
            : ['required', 'string', 'min:8', 'confirmed'];

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys(User::ROLES))],
            'department' => ['nullable', 'string', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'password' => $passwordRules,
        ], [
            'name.required' => 'Nama pengguna wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'role.required' => 'Role pengguna wajib dipilih.',
            'role.in' => 'Role yang dipilih tidak valid.',
            'is_active.required' => 'Status akun wajib dipilih.',
            'password.required' => 'Kata sandi wajib diisi untuk pengguna baru.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);
    }
}
