<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        $billingSessionsCount = $user->billingSessions()->count();
        $deletionBlockReason = $this->getDeletionBlockReason($user, $billingSessionsCount);

        return Inertia::render('Profile/Edit', [
            'accountStats' => [
                'billing_sessions_count' => $billingSessionsCount,
                'created_at' => $user->created_at?->translatedFormat('d M Y'),
                'can_delete' => $deletionBlockReason === null,
                'delete_block_reason' => $deletionBlockReason,
            ],
            'status' => session('status'),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->validated());

        if (! $user->isDirty()) {
            return Redirect::route('profile.edit')
                ->with('success', 'Tidak ada perubahan pada informasi profil.');
        }

        $user->save();

        return Redirect::route('profile.edit')
            ->with('success', 'Informasi profil berhasil diperbarui.');
    }

    /**
     * Delete the user's account if safety preconditions are met.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ], [
            'password.required' => 'Password konfirmasi wajib diisi.',
            'password.current_password' => 'Password yang dimasukkan tidak sesuai.',
        ]);

        $user = $request->user();
        $blockReason = $this->getDeletionBlockReason($user, $user->billingSessions()->count());

        if ($blockReason !== null) {
            return Redirect::route('profile.edit')
                ->withErrors(['password' => $blockReason])
                ->with('error', $blockReason);
        }

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    /**
     * Determine whether account deletion would lock out the app or cascade-delete class billing data.
     */
    private function getDeletionBlockReason(User $user, int $billingSessionsCount): ?string
    {
        if ($user->isSuperAdmin()) {
            return 'Akun Superadmin utama tidak dapat dihapus untuk menjaga akses penuh sistem.';
        }

        if (User::count() <= 1) {
            return 'Akun satu-satunya tidak dapat dihapus karena pendaftaran akun baru ditutup.';
        }

        if ($user->role === 'admin' && User::where('role', 'admin')->count() <= 1) {
            return 'Akun admin terakhir tidak dapat dihapus untuk mencegah terkuncinya sistem.';
        }

        if ($billingSessionsCount > 0) {
            return 'Akun yang memiliki riwayat sesi penagihan kas tidak dapat dihapus agar data pembayaran siswa tidak terhapus.';
        }

        return null;
    }
}
