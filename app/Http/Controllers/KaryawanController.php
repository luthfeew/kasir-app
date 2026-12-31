<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KaryawanController extends Controller
{
    public function index(): Response
    {
        $data = User::orderBy('role')->orderBy('nama')->get(['id', 'nama', 'alamat', 'telepon', 'username', 'role']);

        return Inertia::render('Karyawan/Index', [
            'data' => $data,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Karyawan/Form', [
            'karyawan' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'telepon' => 'required|string|max:50',
            'username' => ['required', 'string', 'max:255', Rule::unique('users', 'username')->whereNull('deleted_at')],
            'password' => 'required|string|min:6',
            'role' => ['nullable', Rule::in(['admin', 'manager', 'kasir'])],
        ]);

        $user = User::create([
            'nama' => $request->nama,
            'alamat' => $request->alamat,
            'telepon' => $request->telepon,
            'username' => $request->username,
            'password' => Hash::make($request->password),
            'role' => $request->input('role', 'kasir'),
        ]);

        Audit::log('user.tambah', "Menambah user {$user->username} ({$user->role})", $user, [
            'role' => $user->role,
        ]);

        return redirect()->route('karyawan.index')->with('success', 'Data berhasil ditambahkan');
    }

    public function edit(int $id): Response
    {
        $karyawan = User::findOrFail($id);

        return Inertia::render('Karyawan/Form', [
            'karyawan' => $karyawan->only(['id', 'nama', 'alamat', 'telepon', 'username', 'role']),
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $uniqueUsername = Rule::unique('users', 'username')->whereNull('deleted_at');
        if ($ignoreId) {
            $uniqueUsername->ignore($ignoreId);
        }

        $request->validate([
            'nama' => 'required|string|max:255',
            'alamat' => 'required|string|max:255',
            'telepon' => 'required|string|max:50',
            'username' => ['required', 'string', 'max:255', $uniqueUsername],
            'password' => 'nullable|string|min:6',
            'role' => ['nullable', Rule::in(['admin', 'manager', 'kasir'])],
        ]);

        $user = User::findOrFail($id);
        $payload = $request->only('nama', 'alamat', 'telepon', 'username');

        if ($request->filled('password')) {
            $payload['password'] = Hash::make($request->password);
        }

        if ($request->filled('role')) {
            if ($id === $request->user()->id && $request->role !== 'admin') {
                return redirect()->route('karyawan.index')->with('error', 'Tidak dapat menurunkan role akun sendiri.');
            }
            if ($request->role !== 'admin' && $user->role === 'admin' && User::where('role', 'admin')->where('id', '!=', $id)->count() === 0) {
                return redirect()->route('karyawan.index')->with('error', 'Minimal harus ada satu akun admin.');
            }
            $payload['role'] = $request->role;
        }

        $user->update($payload);

        Audit::log('user.update', "Mengubah user {$user->username}", $user, [
            'perubahan' => $request->only('nama', 'username', 'role'),
        ]);

        return redirect()->route('karyawan.index')->with('success', 'Data berhasil diupdate');
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        if ((int) $request->user()->id === $id) {
            return redirect()->route('karyawan.index')->with('error', 'Tidak dapat menghapus akun sendiri.');
        }

        $target = User::findOrFail($id);
        if ($target->role === 'admin' && User::where('role', 'admin')->where('id', '!=', $id)->count() === 0) {
            return redirect()->route('karyawan.index')->with('error', 'Minimal harus ada satu akun admin.');
        }

        $target->delete();
        Audit::log('user.hapus', "Menghapus user {$target->username}", $target);

        return redirect()->route('karyawan.index')->with('success', 'Data berhasil dihapus');
    }
}
