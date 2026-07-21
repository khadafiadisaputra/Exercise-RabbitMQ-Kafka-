@extends('layouts.app')
@section('title', 'Device Simulator')

@section('content')
    <!-- 🔑 LANGKAH SAST: Menyisipkan token secara dinamis dari file .env -->
    <meta name="api-token" content="{{ env('SIMULATOR_API_TOKEN') }}">

    <div class="max-w-md mx-auto mt-4 md:mt-12 w-full bg-slate-800 rounded-2xl shadow-2xl border border-slate-700 overflow-hidden">
        
        <div class="bg-slate-900 p-6 text-center border-b border-slate-700">
            <h1 class="text-2xl font-bold text-cyan-400 flex items-center justify-center gap-2">
                🌱 HydroIoT Simulator
            </h1>
            <p class="text-slate-400 text-sm mt-1">Device: Handphone Dapi</p>
        </div>

        <div class="p-6">
            
            <div class="flex justify-between items-center mb-6 bg-slate-900 px-4 py-3 rounded-lg border border-slate-700 shadow-inner">
                <span class="text-sm font-medium text-slate-400">Status Jaringan:</span>
                <span id="status-badge" class="px-3 py-1 text-xs font-semibold rounded-full bg-rose-500/10 text-rose-400 border border-rose-500/30 flex items-center gap-2 transition-all duration-300">
                    <span id="status-dot" class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span> 
                    <span id="status-text">OFFLINE</span>
                </span>
            </div>

            <button id="btnStream" class="w-full py-4 rounded-xl font-bold text-lg transition-all duration-300 bg-cyan-500 hover:bg-cyan-400 text-slate-900 shadow-[0_0_20px_rgba(6,182,212,0.3)]">
                ▶ MULAI STREAMING
            </button>

            <div class="mt-6">
                <h3 class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2">Live Activity Log</h3>
                <div id="log-container" class="h-56 overflow-y-auto bg-[#050b14] rounded-lg p-4 border border-slate-700 font-mono text-xs shadow-inner flex flex-col gap-1">
                    <div class="text-slate-500 italic">> Menunggu instruksi...</div>
                </div>
            </div>

        </div>
    </div>

    <script>
        let intervalId = null;
        let isStreaming = false;

        const btnStream = document.getElementById('btnStream');
        const statusBadge = document.getElementById('status-badge');
        const statusDot = document.getElementById('status-dot');
        const statusText = document.getElementById('status-text');
        const logContainer = document.getElementById('log-container');

        // 🔑 LANGKAH SAST: Mengambil token aman yang disisipkan di atas secara dinamis
        const secretToken = document.querySelector('meta[name="api-token"]').content;

        function addLog(message, isSuccess = true) {
            const time = new Date().toLocaleTimeString('id-ID', { hour12: false });
            const color = isSuccess ? 'text-emerald-400' : 'text-rose-400';
            const logEntry = `<div class="${color}">[${time}] ${message}</div>`;
            logContainer.insertAdjacentHTML('beforeend', logEntry);
            logContainer.scrollTop = logContainer.scrollHeight;
        }

        btnStream.addEventListener('click', function() {
            if (isStreaming) {
                // STOP STREAMING
                clearInterval(intervalId);
                isStreaming = false;
                
                this.innerHTML = "▶ MULAI STREAMING";
                this.className = "w-full py-4 rounded-xl font-bold text-lg transition-all duration-300 bg-cyan-500 hover:bg-cyan-400 text-slate-900 shadow-[0_0_20px_rgba(6,182,212,0.3)]";
                
                statusBadge.className = "px-3 py-1 text-xs font-semibold rounded-full bg-rose-500/10 text-rose-400 border border-rose-500/30 flex items-center gap-2 transition-all duration-300";
                statusDot.className = "w-2 h-2 rounded-full bg-rose-500 animate-pulse";
                statusText.innerText = "OFFLINE";
                
                addLog("> Streaming dihentikan.", false);
            } else {
                // MULAI STREAMING
                isStreaming = true;
                
                this.innerHTML = "⏸ STOP STREAMING";
                this.className = "w-full py-4 rounded-xl font-bold text-lg transition-all duration-300 bg-rose-500 hover:bg-rose-400 text-white shadow-[0_0_20px_rgba(244,63,94,0.3)]";
                
                statusBadge.className = "px-3 py-1 text-xs font-semibold rounded-full bg-emerald-500/10 text-emerald-400 border border-emerald-500/30 flex items-center gap-2 transition-all duration-300";
                statusDot.className = "w-2 h-2 rounded-full bg-emerald-500 animate-pulse";
                statusText.innerText = "LIVE STREAMING";

                addLog("> Memulai transmisi aman ke API Gateway...", true);

                intervalId = setInterval(() => {
                    const dataSensor = {
                        ph: (Math.random() * (7.5 - 6.0) + 6.0).toFixed(2),
                        suhu: (Math.random() * (30.0 - 25.0) + 25.0).toFixed(1),
                        timestamp: new Date().toISOString()
                    };

                    fetch('/api/sensor-stream', {
                        method: 'POST',
                        headers: { 
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            // 🔑 LANGKAH SAST: Memasukkan variabel token yang aman
                            'Authorization': `Bearer ${secretToken}`
                        },
                        body: JSON.stringify(dataSensor)
                    })
                    .then(res => {
                        if (res.status === 401) {
                            addLog("TX ERROR: Token KTP Salah / Unauthorized (401)!", false);
                            return null;
                        }
                        return res.json();
                    })
                    .then(result => {
                        if (result && result.status === 'success') {
                            addLog(`TX: pH ${dataSensor.ph} | Suhu ${dataSensor.suhu}°C | Secure`, true);
                        }
                    })
                    .catch(err => {
                        addLog("TX ERROR: Gagal terhubung ke jaringan server!", false);
                    });
                }, 2000);
            }
        });
    </script>
@endsection