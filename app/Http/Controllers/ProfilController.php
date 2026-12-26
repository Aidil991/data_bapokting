<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProfilController extends Controller
{
    public function show()
    {
        return view('kontak');
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $aturanEmail = ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)];
        if ($user->role === 'admin') {
            $aturanEmail[] = 'regex:/admin/i';
        } elseif ($user->role === 'pedagang') {
            $aturanEmail[] = 'not_regex:/admin|disperindagkop/i';
        }

        $aturanEmail = ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)];
        if ($user->role === 'admin') {
            $aturanEmail[] = 'regex:/admin/i';
        } elseif ($user->role === 'pedagang') {
            $aturanEmail[] = 'not_regex:/admin|disperindagkop/i';
        }

        $data = $request->validate(
            [
                'name'     => 'required|string|max:100',
                'email'    => $aturanEmail,
                'password' => 'nullable|string|min:8|confirmed',
            ],
            [
                'email.regex'     => 'Email akun admin harus mengandung kata admin.',
                'email.not_regex' => 'Email pedagang tidak boleh mengandung kata admin atau disperindagkop.',
            ]
        );

        $user->name = $data['name'];
        $user->email = $data['email'];
        if (!empty($data['password'])) {
            $user->password = $data['password']; // di-hash otomatis oleh cast model
        }
        $user->save();

        return back()->with('status', 'Profil berhasil diperbarui.');
    }

    public function foto(Request $request)
    {
        $request->validate(['foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048']);

        $user = $request->user();
        if ($user->foto) {
            File::delete(public_path('uploads/profil/' . $user->foto));
        }

        $file = $request->file('foto');
        $nama = Str::random(20) . '.' . $file->extension();
        $file->move(public_path('uploads/profil'), $nama);

        $user->foto = $nama;
        $user->save();

        return back()->with('status', 'Foto profil diperbarui.');
    }
}