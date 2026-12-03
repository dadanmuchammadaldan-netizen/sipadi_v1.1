<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class ProfilController extends Controller
{
    public function editFotoProfil()
    {
        return view('profile.foto-profil');
    }

    public function updateFotoProfil(Request $request)
    {
        $request->validate([
            'foto_profil' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = Auth::user();
        $oldFoto = $user->foto_profil;

        $file = $request->file('foto_profil');
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = $user->id_karyawan . '_' . preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) $user->nik) . '.' . $extension;
        $storedPath = $file->storeAs('data-karyawan/foto-profil', $filename, 'public');

        if ($storedPath === false) {
            return back()->withErrors([
                'foto_profil' => 'Upload foto profil gagal disimpan. Silakan coba lagi.',
            ])->withInput();
        }

        $user->foto_profil = $storedPath;
        $user->save();
        $user->refresh();
        Auth::setUser($user);

        if (
            $oldFoto &&
            $oldFoto !== 'foto_profil/foto_profil.png' &&
            $oldFoto !== $storedPath &&
            Storage::disk('public')->exists($oldFoto)
        ) {
            Storage::disk('public')->delete($oldFoto);
        }

        return redirect()->route('profil.foto.edit')
            ->with('success', 'Foto profil berhasil diperbarui.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'password_lama' => ['required', 'string'],
            'password_baru' => ['required', 'string', 'min:6', 'confirmed'],
        ]);

        $user = Auth::user();

        if (! Hash::check($request->password_lama, $user->password)) {
            return back()->with('error_password', 'Password lama tidak sesuai.');
        }

        $user->password = Hash::make($request->password_baru);
        $user->save();

        return back()->with('success_password', 'Password berhasil diubah.');
    }

    public function updateNoHp(Request $request)
    {
        $validated = $request->validate([
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:100'],
        ]);

        /** @var \App\Models\Karyawan $user */
        $user = Auth::user();

        // Bersihkan format nomor HP (hapus spasi, strip, tanda kurung, newline, carriage return)
        $cleanNoHp = preg_replace('/[^\d+]/', '', (string) $validated['no_hp']);

        $user->no_hp = $cleanNoHp;
        if ($request->has('email')) {
            $user->email = trim((string) $validated['email']);
        }
        $user->updateindb = now();
        $user->save();

        session(['kontak_verified' => true]);

        // Catat id_karyawan ke setting file pengkinian_data.json agar konfirmasi tersimpan permanen
        try {
            $settingDir = storage_path('app/settings');
            if (! is_dir($settingDir)) {
                mkdir($settingDir, 0755, true);
            }
            $settingFile = $settingDir . '/pengkinian_data.json';
            $settingData = [];
            if (file_exists($settingFile)) {
                $settingData = json_decode((string) file_get_contents($settingFile), true) ?? [];
            }
            $confirmedIds = $settingData['confirmed_user_ids'] ?? [];
            if (! in_array($user->id_karyawan, $confirmedIds)) {
                $confirmedIds[] = $user->id_karyawan;
                $settingData['confirmed_user_ids'] = array_values(array_unique($confirmedIds));
                file_put_contents($settingFile, json_encode($settingData, JSON_PRETTY_PRINT));
            }
        } catch (\Throwable $e) {
            // Fail-safe jika filesystem bermasalah
        }

        $message = 'Nomor WhatsApp dan kontak Anda berhasil diperbarui dan dikonfirmasi.';

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'no_hp' => $user->no_hp,
                'email' => $user->email,
            ]);
        }

        return back()->with('success_hp', $message);
    }

    /**
     * Update preferensi suara notifikasi pengguna
     */
    public function updateSuaraNotifikasi(Request $request)
    {
        $validSounds = [
            'mute',
            'arpeggio_harmoni',
            'chime_elegan',
            'glass_ping',
            'marimba_pop',
            'crystal_bell',
            'gentle_harp',
            'radar_pulse',
            'digital_blip',
            'warm_calypso',
            'classic_desk_bell',
        ];

        $soundKey = $request->input('suara_notifikasi') ?? $request->input('suara_key');

        if (! $soundKey || ! in_array($soundKey, $validSounds, true)) {
            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Pilihan suara notifikasi tidak valid.',
            ], 422);
        }

        $user = Auth::user();
        if (! $user) {
            return response()->json(['status' => 'error', 'success' => false, 'message' => 'Unauthorized'], 401);
        }

        $userId = (string) ($user->id_karyawan ?? $user->id);

        $dir = public_path('notifikasi');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $filePath = $dir . '/suara_setting.json';
        $settingData = [
            'default_suara' => 'arpeggio_harmoni',
            'user_preferences' => [],
        ];

        if (file_exists($filePath)) {
            $existing = json_decode((string) file_get_contents($filePath), true);
            if (is_array($existing)) {
                $settingData = array_merge($settingData, $existing);
            }
        }

        $settingData['user_preferences'][$userId] = $soundKey;

        // Jika user adalah SuperAdmin dan menandai set_as_default
        $isSuperadmin = (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin())
            || (method_exists($user, 'hasRole') && $user->hasRole('superadmin'))
            || ($user->role ?? '') === 'superadmin'
            || ($user->is_superadmin ?? false);

        if ($isSuperadmin && $request->filled('set_as_default')) {
            $settingData['default_suara'] = $soundKey;
        }

        file_put_contents($filePath, json_encode($settingData, JSON_PRETTY_PRINT));

        $labels = [
            'mute' => 'Tanpa Suara (Mute)',
            'arpeggio_harmoni' => 'Arpeggio Resmi (Harmoni)',
            'chime_elegan' => 'Chime Elegan (Duo-Tone)',
            'glass_ping' => 'Glass Ping (Denting Bening)',
            'marimba_pop' => 'Marimba Pop (Kayu Hangat)',
            'crystal_bell' => 'Crystal Bell (Bel Kristal)',
            'gentle_harp' => 'Gentle Harp (Petikan Harpa)',
            'radar_pulse' => 'Radar Pulse (Pulsa Modern)',
            'digital_blip' => 'Digital Blip (Futuristik)',
            'warm_calypso' => 'Warm Calypso (Melodi Ceria)',
            'classic_desk_bell' => 'Classic Desk Bell (Bel Meja Resik)',
        ];

        $chosenLabel = $labels[$soundKey] ?? $soundKey;
        $message = "Nada suara notifikasi berhasil diperbarui ke: {$chosenLabel}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'success' => true,
                'message' => $message,
                'suara_key' => $soundKey,
                'suara_label' => $chosenLabel,
            ]);
        }

        return back()->with('success_suara', $message);
    }
}
