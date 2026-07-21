<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HydroIoT - @yield('title', 'Control Center')</title>
    
    <!-- Konfigurasi CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* Modifikasi Scrollbar biar ala terminal */
        #log-container::-webkit-scrollbar { width: 6px; }
        #log-container::-webkit-scrollbar-track { background: #0f172a; }
        #log-container::-webkit-scrollbar-thumb { background: #3b82f6; border-radius: 4px; }
    </style>
</head>
<body class="bg-gradient-to-br from-slate-900 to-slate-800 min-h-screen font-sans text-slate-200">

    <!-- 🌐 NAVBAR TERINTEGRASI -->
    <nav class="bg-slate-900 border-b border-slate-700 px-6 py-4 sticky top-0 z-50 shadow-lg">
        <div class="max-w-6xl mx-auto flex justify-between items-center">
            
            <!-- Logo Project -->
            <div class="text-xl font-bold text-cyan-400 flex items-center gap-2">
                🌱 HydroIoT <span class="text-slate-500 text-sm font-normal hidden md:inline">| Control Center</span>
            </div>
            
            <!-- Menu Navigasi -->
            <div class="flex gap-2 md:gap-4">
                <a href="/dashboard" class="px-3 py-2 md:px-4 rounded-lg text-sm font-semibold transition-colors duration-200 hover:bg-slate-800 border border-transparent hover:border-slate-600 {{ request()->is('dashboard') ? 'bg-slate-800 border-slate-600 text-cyan-400' : 'text-slate-300' }}">
                    📊 Dashboard
                </a>
                <a href="/simulator" class="px-3 py-2 md:px-4 rounded-lg text-sm font-semibold transition-colors duration-200 hover:bg-slate-800 border border-transparent hover:border-slate-600 {{ request()->is('simulator') ? 'bg-slate-800 border-slate-600 text-cyan-400' : 'text-slate-300' }}">
                    📱 Simulator
                </a>
            </div>

        </div>
    </nav>

    <!-- 📦 AREA KONTEN DINAMIS -->
    <main class="p-4 md:p-8">
        @yield('content')
    </main>

</body>
</html>