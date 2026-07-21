<?php

use Illuminate\Support\Facades\Route;
use App\Models\SensorData;

// 1. Rute Halaman Utama Bawaan Laravel
Route::get('/', function () {
    return view('welcome');
});

// 2. Rute Halaman Simulator Kontrol untuk HP
Route::get('/simulator', function () {
    return view('simulator');
});

// 3. Rute untuk masuk ke halaman Dashboard UI
Route::get('/dashboard', function () {
    return view('dashboard');
});

// 4. Rute API internal untuk menyuplai data ke Chart.js
Route::get('/api/sensor-history', function () {
    // Ambil 20 data telemetry terbaru dari database
    $data = SensorData::latest()
        ->take(20)
        ->get()
        ->reverse() // Dibalik agar urutan waktunya pas dari kiri ke kanan
        ->values();

    return response()->json($data);
});