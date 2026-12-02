<?php

namespace App\Http\Controllers;

use App\Models\Archive;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Folder;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $admin = $user->isSuperadmin();

        // Employee & Archive ter-scope otomatis ke divisi user (superadmin: semua divisi)
        $pegawaiTerbanyak = Employee::with('division')
            ->withCount('archives')
            ->whereHas('archives')
            ->orderByDesc('archives_count')
            ->orderBy('nama')
            ->limit(5)
            ->get();

        $kosong = Employee::doesntHave('archives');

        return view('dashboard', [
            'totalArsip' => Archive::count(),
            'terbaru' => Archive::with(['folder', 'division'])->withCount('files')->latest()->limit(5)->get(),
            'totalPegawai' => Employee::count(),
            'pegawaiTerbanyak' => $pegawaiTerbanyak,
            'jumlahKosong' => (clone $kosong)->count(),
            'pegawaiKosong' => (clone $kosong)->with('division')->orderBy('nama')->limit(5)->get(),
            'totalDivisi' => $admin ? Division::count() : null,
            'totalUser' => $admin ? User::count() : null,
            'totalFolder' => Folder::count(),
        ]);
    }
}
