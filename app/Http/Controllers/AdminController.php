<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AdminController extends Controller
{
    /**
     * Display the list of system accounts (superadmin only).
     */
    public function index(): Response
    {
        $users = User::withCount('billingSessions')
            ->orderByRaw("CASE WHEN role = 'superadmin' THEN 0 WHEN role = 'admin' THEN 1 ELSE 2 END")
            ->orderBy('created_at')
            ->get()
            ->map(function (User $user) {
                $deleteBlockReason = $this->getDeletionBlockReason($user);

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'role' => $user->role,
                    'billing_sessions_count' => $user->billing_sessions_count,
                    'created_at' => $user->created_at?->translatedFormat('d M Y'),
                    'can_delete' => $deleteBlockReason === null,
                    'delete_block_reason' => $deleteBlockReason,
                ];
            });

        return Inertia::render('Admins/Index', [
            'users' => $users,
            'stats' => [
                'total' => $users->count(),
                'superadmin' => $users->where('role', 'superadmin')->count(),
                'admin' => $users->where('role', 'admin')->count(),
                'guru' => $users->where('role', 'guru')->count(),
            ],
        ]);
    }

    /**
     * Store a newly created admin/guru account.
     * Superadmin role cannot be created here to keep exactly 1 superadmin account.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:255', 'unique:users,username'],
            'role' => ['required', Rule::in(['admin', 'guru'])],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'username.required' => 'Username wajib diisi.',
            'username.min' => 'Username minimal 3 karakter.',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'role.required' => 'Role akun wajib dipilih.',
            'role.in' => 'Role hanya boleh Admin (Bendahara) atau Guru.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'role' => $validated['role'],
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()->route('admins.index')
            ->with('success', "Akun {$validated['username']} berhasil ditambahkan.");
    }

    /**
     * Update an existing admin/guru account.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if ($user->isSuperAdmin()) {
            return redirect()->route('admins.index')
                ->with('error', 'Akun Superadmin utama dikelola melalui Profil Saya atau SuperAdminSeeder.');
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'username' => ['required', 'string', 'min:3', 'max:255', Rule::unique(User::class)->ignore($user->id)],
            'role' => ['required', Rule::in(['admin', 'guru'])],
            'password' => ['nullable', 'string', 'min:6', 'confirmed'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'username.required' => 'Username wajib diisi.',
            'username.unique' => 'Username sudah digunakan oleh akun lain.',
            'role.in' => 'Role hanya boleh Admin (Bendahara) atau Guru.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user->name = $validated['name'];
        $user->username = $validated['username'];
        $user->role = $validated['role'];

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        return redirect()->route('admins.index')
            ->with('success', "Akun {$user->username} berhasil diperbarui.");
    }

    /**
     * Remove an admin/guru account if safety preconditions are met.
     */
    public function destroy(User $user): RedirectResponse
    {
        $blockReason = $this->getDeletionBlockReason($user);

        if ($blockReason !== null) {
            return redirect()->route('admins.index')
                ->with('error', $blockReason);
        }

        $username = $user->username;
        $user->delete();

        return redirect()->route('admins.index')
            ->with('success', "Akun {$username} berhasil dihapus.");
    }

    private function getDeletionBlockReason(User $user): ?string
    {
        if ($user->isSuperAdmin()) {
            return 'Akun Superadmin utama tidak dapat dihapus.';
        }

        if ($user->id === auth()->id()) {
            return 'Anda tidak dapat menghapus akun yang sedang digunakan.';
        }

        if ($user->billingSessions()->exists()) {
            return 'Akun yang memiliki riwayat sesi penagihan tidak dapat dihapus.';
        }

        return null;
    }
}
