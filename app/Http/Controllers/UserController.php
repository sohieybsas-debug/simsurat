<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $users = User::with('lembaga')
            ->where('lembaga_id', Auth::user()->lembaga_id)
            ->orderBy('name')
            ->get();

        return view('Pengguna.User', compact('users'));
    }



    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('Pengguna.tambahUser');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    { // validasi input
        $validated = $request->validate([
            'name'       => 'required|string|max:100',
            'username'      => ['required', 'string', 'max:50', 'unique:users,username'],
            'password'   => 'required|string|min:8|confirmed',
            'role'       => 'required|string|in:Admin,Pimpinan 1,Pimpinan 2,User',
            'gambar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'

        ]);

        $lembagaId = Auth::user()->lembaga_id;

        // Upload gambar jika ada
        if ($request->hasFile('gambar')) {
            $fileName = time() . '_' . $request->file('gambar')->getClientOriginalName();
            $request->file('gambar')->move(public_path('profile_images'), $fileName);
            $validated['gambar'] = $fileName;
        }

        // simpan ke database
        User::create([
            'name'       => $validated['name'],
            'username'      => $validated['username'],
            'password'   => $validated['password'],
            'role'       => $validated['role'],
            'lembaga_id' => $lembagaId,
            'is_active'  => true,
            'gambar'     => $validated['gambar'] ?? null,
            
        ]);

        // redirect
        return redirect()
            ->route('User.index')
            ->with('success', 'Pengguna berhasil ditambahkan.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'username' => ['required', 'string', 'max:50', Rule::unique('users', 'username')->ignore($user->id)],
            'role' => 'required|string|in:Admin,Pimpinan 1,Pimpinan 2,User',
        ]);

        $lembagaId = $user->lembaga_id ?: Auth::user()->lembaga_id;

        $user->update([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'role' => $validated['role'],
            'lembaga_id' => $lembagaId,
        ]);

        return redirect()->route('User.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $users = User::findOrFail($id);
        $users->delete();
        return redirect()->route('User.index')->with('success', 'Pengguna berhasil dihapus.');
    }

    public function nonaktif($id)
    {
        User::findOrFail($id)->update(['is_active' => false]);
        return back()->with('success', 'Pengguna dinonaktifkan');
    }

    public function aktif($id)
    {
        User::findOrFail($id)->update(['is_active' => true]);
        return back()->with('success', 'Pengguna diaktifkan');
    }

    public function resetPassword($id)
    {
        $user = User::findOrFail($id);

        $newPassword = '12345678'; // atau bisa random

        $user->update([
            'password' => Hash::make($newPassword)
        ]);

        return back()->with('success', 'Password berhasil direset');
    }
}
