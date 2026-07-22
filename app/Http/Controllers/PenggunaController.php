<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PenggunaController extends Controller
{
    public function store(Request $request)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $data = $request->validate([
            'name'             => 'required|string|max:150',
            'email'            => 'required|email|max:150|unique:users,email',
            'password'         => ['required', Password::min(8)],
            'role'             => 'required|in:admin,kaprodi,validator',
            'program_studi_id' => 'nullable|exists:program_studi,id',
        ]);

        $data['password'] = Hash::make($data['password']);
        $data['program_studi_id'] = $data['program_studi_id'] ?: null;

        User::create($data);

        return back()->with('flash.success', 'Pengguna berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $user = User::findOrFail($id);

        $rules = [
            'name'             => 'required|string|max:150',
            'email'            => 'required|email|max:150|unique:users,email,' . $id,
            'role'             => 'required|in:admin,kaprodi,validator',
            'program_studi_id' => 'nullable|exists:program_studi,id',
            'password'         => ['nullable', Password::min(8)],
        ];

        $data = $request->validate($rules);

        if (empty($data['password'])) {
            unset($data['password']);
        } else {
            $data['password'] = Hash::make($data['password']);
        }

        $data['program_studi_id'] = $data['program_studi_id'] ?: null;

        $user->update($data);

        return back()->with('flash.success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy($id)
    {
        abort_unless(auth()->user()?->role === 'admin', 403);

        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('flash.error', 'Tidak dapat menghapus akun sendiri.');
        }

        $user->delete();

        return back()->with('flash.success', 'Pengguna berhasil dihapus.');
    }
}
