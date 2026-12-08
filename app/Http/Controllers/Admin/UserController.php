<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::students()
            ->withCount('donations')
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%$v%")->orWhere('nim', 'like', "%$v%")->orWhere('email', 'like', "%$v%")))
            ->when($request->prodi, fn ($q, $v) => $q->where('prodi', $v))
            ->when($request->angkatan, fn ($q, $v) => $q->where('angkatan', $v))
            ->when($request->blood_type, fn ($q, $v) => $q->where('blood_type', $v))
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->active === '1'))
            ->orderBy('name')
            ->paginate(20)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $user = User::create($data + ['role' => 'user']);

        return redirect()->route('admin.users.show', $user)->with('success', 'User berhasil ditambahkan.');
    }

    public function show(User $user)
    {
        abort_if($user->isAdmin(), 404);
        $registrations = $user->registrations()->with(['event', 'certificate', 'verifier'])
            ->join('events', 'events.id', '=', 'registrations.event_id')
            ->orderByDesc('events.date')->select('registrations.*')->get();

        return view('admin.users.show', compact('user', 'registrations'));
    }

    public function edit(User $user)
    {
        abort_if($user->isAdmin(), 404);

        return view('admin.users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        abort_if($user->isAdmin(), 404);
        $data = $this->validated($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);

        return redirect()->route('admin.users.show', $user)->with('success', 'Data user diperbarui.');
    }

    public function toggle(User $user)
    {
        abort_if($user->isAdmin(), 404);
        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Akun '.$user->name.' '.($user->is_active ? 'diaktifkan' : 'dinonaktifkan').'.');
    }

    public function destroy(User $user)
    {
        abort_if($user->isAdmin(), 404);
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User dihapus.');
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nim' => ['required', 'string', 'max:30', Rule::unique('users')->ignore($user?->id)],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'prodi' => ['required', Rule::in(config('donor.prodi'))],
            'angkatan' => ['nullable', 'integer', 'min:2000', 'max:'.(date('Y') + 1)],
            'blood_type' => ['required', Rule::in(config('donor.blood_types'))],
            'is_active' => ['boolean'],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
        ]) + ['is_active' => $request->boolean('is_active')];
    }
}
