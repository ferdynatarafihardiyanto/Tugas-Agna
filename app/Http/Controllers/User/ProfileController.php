<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Services\MediaStorageService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function __construct(private readonly MediaStorageService $media)
    {
    }

    public function index()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }
        return view('user.profile', compact('user'));
    }

    public function update(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        // 1. Validasi
        $request->validate([
            'name'             => 'required|string|max:255',
            'email'            => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone'            => 'nullable|string|max:20',
            'gender'           => 'nullable|string',
            'birth_date'       => 'nullable|date',
            'occupation'       => 'nullable|string',
            'domicile_address' => 'nullable|string',
            'profile_photo'    => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        // 2. Ambil data
        $data = $request->only([
            'name',
            'email',
            'phone',
            'gender',
            'birth_date',
            'occupation',
            'domicile_address',
        ]);

        // 3. Handle Upload Foto (Cloudinary di Vercel/prod atau public disk lokal)
        if ($request->hasFile('profile_photo')) {
            try {
                $storedPath = $this->media->uploadImage($request->file('profile_photo'), 'profile', false);
            } catch (\Throwable $e) {
                report($e);

                return back()
                    ->withInput()
                    ->withErrors(['profile_photo' => 'Gagal mengunggah foto profil.']);
            }

            foreach (array_unique(array_filter([$user->profile_photo, $user->photo])) as $oldPhoto) {
                $this->media->deleteImage($oldPhoto);
            }

            $data['profile_photo'] = $storedPath;
            $data['photo'] = $storedPath;
        }

        // 4. Simpan ke database
        $user->update($data);

        // 5. Kembalikan ke halaman profil dengan pesan sukses
        return redirect()
            ->route($this->profileRouteName($user->role))
            ->with('success', 'Profil berhasil diperbarui!');
    }

    public function updatePhoto(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        try {
            $path = $this->media->uploadImage($request->file('photo'), 'profile', false);
        } catch (\Throwable $e) {
            report($e);

            return back()->withErrors(['photo' => 'Gagal mengunggah foto profil.']);
        }

        foreach (array_unique(array_filter([$user->profile_photo, $user->photo])) as $oldPhoto) {
            $this->media->deleteImage($oldPhoto);
        }

        $user->update([
            'profile_photo' => $path,
            'photo' => $path,
        ]);

        return redirect()
            ->route($this->profileRouteName($user->role))
            ->with('success', 'Foto profil berhasil diperbarui!');
    }

    public function updatePassword(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $request->validate([
            'current_password' => 'required',
            'password'         => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password lama salah.']);
        }

        $user->update([
            'password' => Hash::make($request->password),
        ]);

        return redirect()
            ->route($this->profileRouteName($user->role))
            ->with('success', 'Kata sandi berhasil diubah!');
    }

    private function profileRouteName(?string $role): string
    {
        return $role === 'pengunjung' ? 'visitor.profile' : 'user.profile';
    }
}
