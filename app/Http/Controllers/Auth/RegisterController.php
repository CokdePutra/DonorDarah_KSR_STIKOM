<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterController extends Controller
{
    public function show()
    {
        return view('auth.register');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30', 'regex:/^[0-9A-Za-z.\-]+$/', 'unique:users,nim'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'phone' => ['required', 'string', 'max:30'],
            'prodi' => ['required', Rule::in(config('donor.prodi'))],
            'angkatan' => ['nullable', 'integer', 'min:2000', 'max:'.(date('Y') + 1)],
            'blood_type' => ['required', Rule::in(config('donor.blood_types'))],
        ]);

        $user = User::create($data + ['role' => 'user']);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('user.dashboard')->with('success', 'Registrasi berhasil. Selamat datang, '.$user->name.'!');
    }
}
