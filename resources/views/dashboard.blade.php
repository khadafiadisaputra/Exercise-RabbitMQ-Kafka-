@extends('layouts.app')
@section('title', 'Realtime Dashboard')

@section('content')
    <div class="max-w-6xl mx-auto">
        <!-- Header Dashboard -->
        <div class="flex flex-col md:flex-row justify-between items-center mb-8 bg-slate-800 p-6 rounded-2xl border border-slate-700 shadow-xl gap-4">
            <div>
                <h1 class="text-3xl font-bold text-cyan-400 flex items-center gap-2">
                    📊 HydroIoT Real-Time Monitor
                </h1>
                <p class="text-slate-400 text-sm mt-1">Memantau ekosistem tanaman secara live dari Database MySQL</p>
            </div>
            <div class="px-4 py-2 bg-slate-900 border border-slate-700 rounded-xl text-xs font-mono">
                Status Sistem: <span class="text-emerald-400 font-bold animate-pulse">● LIVE POLLING</span>
            </div>
        </div>

        <!-- Grid Grafik -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Card Grafik pH -->
            <div class="bg-slate-800 p-6 rounded-2xl border border-slate-700 shadow-lg">
                <h2 class="text-lg font-semibold text-emerald-400 mb-4 flex items-center gap-2">
                    🧪 Grafik Tingkat Keasaman (pH)
                </h2>
                <div class="relative h-72 w-full">
                    <canvas id="phChart"></canvas>
                </div>
            </div>

            <!-- Card Grafik Suhu -->
            <div class="bg-slate-800 p-6 rounded-2xl border border-slate-700 shadow-lg">
                <h2 class="text-lg font-semibold text-rose-400 mb-4 flex items-center gap-2">
                    🌡️ Grafik Suhu Air (°C)
                </h2>
                <div class="relative h-72 w-full">
                    <canvas id="suhuChart"></canvas>
                </div>
            </div>

        </div>
    </div>

    <!-- Script Grafik -->
    <script>
        const ctxPh = document.getElementById('phChart').getContext('2d');
        const phChart = new Chart(ctxPh, {
            type: 'line',
            data: { labels: [], datasets: [{ label: 'Tingkat pH', data: [], borderColor: '#10b981', backgroundColor: 'rgba(16, 185, 129, 0.1)', borderWidth: 3, tension: 0.3, fill: true }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { grid: { color: '#334155' }, ticks: { color: '#94a3b8' }, min: 0, max: 14 }, x: { grid: { display: false }, ticks: { color: '#94a3b8', display: false } } }, plugins: { legend: { display: false } } }
        });

        const ctxSuhu = document.getElementById('suhuChart').getContext('2d');
        const suhuChart = new Chart(ctxSuhu, {
            type: 'line',
            data: { labels: [], datasets: [{ label: 'Suhu Air (°C)', data: [], borderColor: '#f43f5e', backgroundColor: 'rgba(244, 63, 94, 0.1)', borderWidth: 3, tension: 0.3, fill: true }] },
            options: { responsive: true, maintainAspectRatio: false, scales: { y: { grid: { color: '#334155' }, ticks: { color: '#94a3b8' }, min: 0, max: 50 }, x: { grid: { display: false }, ticks: { color: '#94a3b8', display: false } } }, plugins: { legend: { display: false } } }
        });

        function updateCharts() {
            fetch('/api/sensor-history')
                .then(res => res.json())
                .then(data => {
                    const timestamps = data.map(item => new Date(item.timestamp).toLocaleTimeString('id-ID'));
                    const phValues = data.map(item => item.ph_level);
                    const suhuValues = data.map(item => item.suhu_air);

                    phChart.data.labels = timestamps;
                    phChart.data.datasets[0].data = phValues;
                    phChart.update('none'); 

                    suhuChart.data.labels = timestamps;
                    suhuChart.data.datasets[0].data = suhuValues;
                    suhuChart.update('none');
                })
                .catch(err => console.error("Gagal mengambil data:", err));
        }

        updateCharts();
        setInterval(updateCharts, 2000);
    </script>
@endsection