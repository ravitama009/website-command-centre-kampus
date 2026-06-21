<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GunaMap | Command Center Gunadarma</title>
    
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;900&family=Share+Tech+Mono&display=swap" rel="stylesheet">
    
    <style>
        * { box-sizing: border-box; }
        body, html { margin: 0; padding: 0; width: 100%; height: 100%; font-family: 'Inter', sans-serif; background-color: #010409; color: #f8fafc; overflow: hidden; }
        #dashboard { display: flex; width: 100vw; height: 100vh; }
        #map { flex: 3; height: 100%; background: #0d1117 !important; }
        
        .leaflet-tile-container img { filter: invert(100%) hue-rotate(180deg) brightness(85%) contrast(100%) sepia(10%) !important; }
        
        .radar-marker { position: relative; width: 16px; height: 16px; background-color: var(--marker-color); border-radius: 50%; border: 2px solid #ffffff; box-shadow: 0 0 15px var(--marker-color); cursor: pointer; transition: all 0.25s ease; }
        .radar-marker::after { content: ''; position: absolute; top: -10px; left: -10px; right: -10px; bottom: -10px; border-radius: 50%; border: 2px solid var(--marker-color); animation: pulseWave 2s infinite cubic-bezier(0.4, 0, 0.2, 1); opacity: 0; }
        @keyframes pulseWave { 0% { transform: scale(0.5); opacity: 1; } 100% { transform: scale(2.5); opacity: 0; } }
        .radar-marker:hover { transform: scale(1.5) !important; z-index: 1000 !important; }
        .leaflet-control-attribution { display: none !important; }
        
        #sidebar { flex: 1; min-width: 420px; max-width: 460px; height: 100%; background-color: rgba(1, 4, 9, 0.95); border-left: 1px solid #1f2937; padding: 30px; display: flex; flex-direction: column; overflow-y: auto; backdrop-filter: blur(12px); }
        #detail-panel { display: none; opacity: 0; transform: translateX(30px); }
        .chart-container { margin-top: 15px; position: relative; height: 150px; width: 100%; }
        
        .leaflet-tooltip-pane .leaflet-tooltip { background-color: #0d1117; color: #f8fafc; border: 1px solid #30363d; border-radius: 4px; font-family: 'Inter', sans-serif; font-size: 12px; padding: 6px 10px; font-weight: 600; }
        .filter-btn { background: #161b22; border: 1px solid #30363d; color: #8b949e; transition: all 0.2s; }
        .filter-btn.active { background: #38bdf8; color: #010409; border-color: #38bdf8; font-weight: bold; }
        
        .digital-clock { font-family: 'Share Tech Mono', monospace; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #0d1117; border-radius: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #30363d; border-radius: 4px; }
        a { text-decoration: none; }

        /* --- STYLING ALUR BERJALAN YANG LEBIH JELAS --- */
        .route-walk { animation: routeFlow 8s linear infinite; stroke-dasharray: 6, 8; stroke: #10b981; } /* Hijau u/ Jalan Kaki */
        .route-ride { animation: routeFlow 3s linear infinite; stroke-dasharray: 12, 10; stroke: #f59e0b; } /* Oranye u/ Kendaraan, lebih cepat */
        @keyframes routeFlow { to { stroke-dashoffset: -100; } }
        
        .drop-node-icon { font-size: 14px; background: #161b22; border: 2px solid #ffffff; border-radius: 50%; width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 10px rgba(0,0,0,0.5); }
    </style>
</head>
<body class="overflow-hidden">

    <div id="transport-modal" class="hidden fixed inset-0 z-[9999] flex items-center justify-center bg-black/80 backdrop-blur-sm transition-opacity">
        <div class="bg-[#0d1117] border border-[#1f2937] rounded-2xl w-full max-w-xl shadow-[0_0_40px_rgba(56,189,248,0.15)] overflow-hidden transform scale-95 transition-transform" id="tm-box">
            <div class="bg-[#161b22] px-6 py-4 border-b border-[#1f2937] flex justify-between items-center">
                <h2 class="text-lg font-black text-white tracking-wide flex items-center gap-2">
                    <span class="text-sky-400">🗺️</span> PANDUAN RUTE TRANSIT
                </h2>
                <button onclick="tutupTransportasi()" class="text-slate-400 hover:text-white text-2xl leading-none">&times;</button>
            </div>
            <div class="p-6">
                <h3 id="tm-kampus" class="text-2xl font-bold text-sky-400 mb-4">Nama Kampus</h3>
                <div id="tm-content" class="space-y-3 max-h-[50vh] overflow-y-auto custom-scrollbar pr-2">
                    </div>
                <button onclick="tutupTransportasi()" class="mt-6 w-full bg-sky-600 hover:bg-sky-500 text-white font-bold py-3 rounded-lg text-sm transition-all shadow-lg">
                    Tutup & Lihat Animasi Rute Presisi
                </button>
            </div>
        </div>
    </div>

    <div id="dashboard">
        <div class="relative flex-1">
            <div id="map"></div>
            
            <div class="absolute top-6 left-6 z-[1000] p-4 rounded-2xl shadow-lg bg-[#0d1117]/90 backdrop-blur-md border border-[#1f2937]">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-lg bg-gradient-to-br from-sky-500 to-indigo-600 flex items-center justify-center text-xl font-black text-white shadow-[0_0_15px_rgba(56,189,248,0.5)]">UG</div>
                    <div>
                        <h1 class="text-2xl font-black tracking-tighter text-white">GunaMap<span class="text-sky-400">.Net</span></h1>
                        <p class="text-xs text-slate-400 mt-0.5 font-medium tracking-wide">COMMAND CENTER DEPOK</p>
                    </div>
                </div>
            </div>

            <div class="absolute top-6 right-6 z-[1000] p-4 rounded-xl shadow-lg bg-[#0d1117]/90 backdrop-blur-md border border-[#1f2937] flex flex-col items-end">
                <div id="live-time" class="digital-clock text-3xl font-bold text-sky-400 tracking-wider">00:00:00</div>
                <div id="live-date" class="text-xs text-slate-400 font-bold tracking-widest uppercase mt-1">MEMUAT WAKTU...</div>
                <div class="flex items-center gap-2 mt-3 pt-3 border-t border-[#1f2937] w-full justify-end">
                    <span id="weather-icon" class="text-xl">⏳</span>
                    <div class="text-right">
                        <div id="weather-temp" class="text-lg font-black text-white">--°C</div>
                        <div id="weather-desc" class="text-[10px] text-slate-500 uppercase tracking-widest">Memuat Cuaca...</div>
                    </div>
                </div>
            </div>
            
            <div class="absolute bottom-8 left-8 z-[1000] flex flex-wrap gap-2 items-end max-w-[70%]">
                <button onclick="filterMap('ALL')" id="btn-ALL" class="filter-btn active px-4 py-2 text-xs rounded-full shadow-lg">Semua Jaringan</button>
                <button onclick="filterMap('KAMPUS-D')" id="btn-KAMPUS-D" class="filter-btn px-4 py-2 text-xs rounded-full shadow-lg">Kampus D</button>
                <button onclick="filterMap('KAMPUS-E')" id="btn-KAMPUS-E" class="filter-btn px-4 py-2 text-xs rounded-full shadow-lg">Kampus E</button>
                <button onclick="filterMap('KAMPUS-G')" id="btn-KAMPUS-G" class="filter-btn px-4 py-2 text-xs rounded-full shadow-lg">Kampus G</button>
                <button onclick="filterMap('KAMPUS-H')" id="btn-KAMPUS-H" class="filter-btn px-4 py-2 text-xs rounded-full shadow-lg">Kampus H</button>
                
                <div class="relative inline-block">
                    <div id="dropup-F" class="hidden absolute bottom-full mb-2 left-0 w-48 bg-[#161b22] border border-[#30363d] rounded-xl shadow-2xl overflow-hidden z-50">
                        <div class="max-h-48 overflow-y-auto custom-scrollbar">
                            <ul class="text-xs text-slate-300">
                                <li><button onclick="filterMap('Rumpun Kampus F')" class="w-full text-left px-4 py-2.5 hover:bg-[#1f2937] hover:text-white border-b border-[#30363d] font-bold text-sky-400">Tampilkan Semua F</button></li>
                                <li><button onclick="filterMap('KAMPUS-F1')" class="w-full text-left px-4 py-2 hover:bg-[#1f2937] hover:text-white">Kampus F1 (Hankam)</button></li>
                                <li><button onclick="filterMap('KAMPUS-F2')" class="w-full text-left px-4 py-2 hover:bg-[#1f2937] hover:text-white">Kampus F2 (Tugu Raya)</button></li>
                                <li><button onclick="filterMap('KAMPUS-F3')" class="w-full text-left px-4 py-2 hover:bg-[#1f2937] hover:text-white">Kampus F3 (RTM)</button></li>
                                <li><button onclick="filterMap('KAMPUS-F4')" class="w-full text-left px-4 py-2 hover:bg-[#1f2937] hover:text-white">Kampus F4 (Jl. Bogor)</button></li>
                                <li><button onclick="filterMap('KAMPUS-F5')" class="w-full text-left px-4 py-2 hover:bg-[#1f2937] hover:text-white">Kampus F5 (Margonda)</button></li>
                                <li><button onclick="filterMap('KAMPUS-F6')" class="w-full text-left px-4 py-2 hover:bg-[#1f2937] hover:text-white">Kampus F6 (Tugu Raya)</button></li>
                                <li><button onclick="filterMap('KAMPUS-F7')" class="w-full text-left px-4 py-2 hover:bg-[#1f2937] hover:text-white">Kampus F7 (Tapos)</button></li>
                                <li><button onclick="filterMap('KAMPUS-F8')" class="w-full text-left px-4 py-2 hover:bg-[#1f2937] hover:text-white">Kampus F8 (Margonda)</button></li>
                            </ul>
                        </div>
                    </div>
                    <button onclick="toggleDropup()" id="btn-F" class="filter-btn px-4 py-2 text-xs rounded-full shadow-lg flex items-center gap-2">
                        Rumpun F <span class="text-[8px] transform transition-transform" id="dropup-icon">▲</span>
                    </button>
                </div>
            </div>
        </div>

        <div id="sidebar" class="z-[1001]">
            <h2 class="text-[10px] font-black text-slate-500 uppercase mb-5 tracking-[0.2em] flex items-center gap-3">
                <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse shadow-[0_0_8px_rgba(239,68,68,0.8)]"></span> LIVE DATA STREAM
            </h2>
            
            <div id="placeholder-text" class="flex-1 flex flex-col items-center justify-center py-20 text-center bg-[#0d1117] rounded-xl border border-[#1f2937] shadow-inner">
                <div class="text-5xl mb-6 animate-bounce">📡</div>
                <h3 class="text-lg font-bold text-white mb-2">Pilih Node Geografis</h3>
                <p class="text-slate-400 text-sm px-8 leading-relaxed">Pilih salah satu radar titik kampus atau area jangkauan untuk menganalisis data spasial.</p>
            </div>
            
            <div id="detail-panel" class="space-y-5 pb-10">
                <div class="border-b border-[#1f2937] pb-5">
                    <span id="b-kat" class="text-slate-900 text-[10px] font-black px-2.5 py-1 rounded-sm uppercase tracking-widest shadow-md">KATEGORI</span>
                    <h3 id="b-nama" class="text-3xl font-black mt-3 text-white tracking-tight">Nama Kampus</h3>
                    <p id="b-alamat" class="text-slate-400 text-xs mt-2 flex items-start gap-2 bg-[#0d1117] p-3 rounded-lg border border-[#1f2937]">
                        <span class="text-sky-400">⟟</span> <span id="alamat-teks" class="leading-relaxed">Alamat Lengkap</span>
                    </p>
                </div>
                
                <p id="b-desc" class="text-slate-300 text-sm leading-relaxed"></p>

                <div class="p-4 rounded-xl bg-gradient-to-b from-[#0d1117] to-[#010409] border border-[#1f2937] shadow-lg">
                    <h4 class="text-[10px] font-bold text-slate-500 uppercase mb-2 tracking-widest">Kapasitas Daya Tampung (Real-time Simulasi)</h4>
                    <div class="chart-container">
                        <canvas id="infoChart"></canvas>
                    </div>
                </div>

                <div class="pt-2">
                    <h4 class="text-[10px] font-bold text-slate-500 uppercase mb-3 tracking-widest">Layanan Terpadu & Rute</h4>
                    <div class="flex flex-col gap-2">
                        <a href="https://www.gunadarma.ac.id/" target="_blank" class="w-full bg-sky-600 hover:bg-sky-500 text-white font-bold py-3 rounded-lg text-sm transition-all shadow-lg flex justify-center items-center gap-2 text-center">
                            <span>🌐</span> Portal Resmi Gunadarma
                        </a>
                        <button onclick="bukaTransportasi()" class="w-full bg-[#161b22] hover:bg-[#1f2937] text-slate-300 border border-[#30363d] font-bold py-3 px-2 rounded-lg text-sm transition-all shadow-lg flex justify-center items-center gap-2">
                            <span>🚆</span> Panduan Transportasi Umum (Non-Ojol)
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.2/gsap.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <script>
        // =====================================================================
        // DATABASE RUTE KOORDINAT PRESISI (MENDUKUNG TRANSIT POINT)
        // =====================================================================
        // Data ini menggunakan format Start (Awal) ke End (Tujuan) untuk TIAP SEGMEN
        const transportGuide = {
            "KAMPUS-D": [
                { mode: "Jalan Kaki dr Stasiun", icon: "🚶", name: "Stasiun Pocin -> Kampus D", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.368352401242057, endLng: 106.8331876335958, type: "walk", desc: "Turun di Stasiun Pondok Cina lalu jalan kaki menuju kampus D gunadarma." },
                { mode: "Jalan Kaki dr Halte", icon: "🚶", name: "Halte Pocin -> Kampus D", startLat: -6.370349416685579, startLng: 106.83409964963897, endLat: -6.368352401242057, endLng: 106.8331876335958, type: "walk", desc: "Turun di halte pondok china jalan kaki ke kampus D gunadarma." }
            ],
            "KAMPUS-E": [
                { mode: "Angkot D11/KWK112", icon: "🚐", name: "Stasiun Pocin/UI -> Kampus E", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.354339335228256, endLng: 106.84192098826036, type: "ride", desc: "Turun distasiun Pocin atau UI, melanjutkan dengan angkutan umum hingga ke kampus E." }
            ],
            "KAMPUS-G": [
                { mode: "Angkot D11/KWK112", icon: "🚐", name: "Stasiun Pocin/UI -> Kampus G", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.353805535775918, endLng: 106.84524469093965, type: "ride", desc: "Turun distasiun Pocin atau UI, melanjutkan dengan angkutan umum hingga ke kampus G." }
            ],
            "KAMPUS-H": [
                { mode: "Angkot D11/KWK112", icon: "🚐", name: "Stasiun Pocin/UI -> Kampus H", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.3529177249080995, endLng: 106.83790050051901, type: "ride", desc: "Turun distasiun Pocin atau UI, melanjutkan dengan angkutan umum hingga ke kampus H." }
            ],
            // SEGMEN TRANSIT KAMPUS F (Angkot -> RS Brimob -> Jalan Kaki)
            "KAMPUS-F1": [
                { mode: "Angkot D11/KWK112", icon: "🚐", name: "Stasiun -> RS Brimob", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.354165328267178, endLng: 106.85082901524693, type: "ride", desc: "Turun Stasiun, naik angkot hingga RS BHAYANGKARA BRIMOB." },
                { mode: "Jalan Kaki", icon: "🚶", name: "RS Brimob -> Kampus F1", startLat: -6.354165328267178, startLng: 106.85082901524693, endLat: -6.3446478671342055, endLng: 106.85042210198577, type: "walk", desc: "Melanjutkan perjalanan dengan jalan kaki ke kampus F1." }
            ],
            "KAMPUS-F2": [
                { mode: "Angkot D11/KWK112", icon: "🚐", name: "Stasiun -> RS Brimob", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.354165328267178, endLng: 106.85082901524693, type: "ride", desc: "Turun Stasiun, naik angkot hingga RS BHAYANGKARA BRIMOB." },
                { mode: "Jalan Kaki", icon: "🚶", name: "RS Brimob -> Kampus F2", startLat: -6.354165328267178, startLng: 106.85082901524693, endLat: -6.345572653011231, endLng: 106.85153734326747, type: "walk", desc: "Melanjutkan perjalanan dengan jalan kaki ke kampus F2." }
            ],
            "KAMPUS-F3": [
                { mode: "Angkot D11/KWK112", icon: "🚐", name: "Stasiun -> RS Brimob", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.354165328267178, endLng: 106.85082901524693, type: "ride", desc: "Turun Stasiun, naik angkot hingga RS BHAYANGKARA BRIMOB." },
                { mode: "Jalan Kaki", icon: "🚶", name: "RS Brimob -> Kampus F3", startLat: -6.354165328267178, startLng: 106.85082901524693, endLat: -6.353884531914134, endLng: 106.8511708747059, type: "walk", desc: "Melanjutkan perjalanan dengan jalan kaki ke kampus F3." }
            ],
            "KAMPUS-F4": [
                { mode: "Angkot D11/KWK112", icon: "🚐", name: "Stasiun -> Citimall", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.357064861604559, endLng: 106.85981742821501, type: "ride", desc: "Turun Stasiun, naik angkot D11/KWK112 hingga Citimall Cimanggis." },
                { mode: "Angkot Miniarta/34", icon: "🚌", name: "Citimall -> Kampus F4", startLat: -6.357064861604559, startLng: 106.85981742821501, endLat: -6.373105892672223, endLng: 106.86475998588713, type: "ride", desc: "Melanjutkan angkutan umum arah bogor hingga ke kampus F4." }
            ],
            "KAMPUS-F5": [
                { mode: "Jalan dr Stasiun", icon: "🚶", name: "Stasiun Pocin -> Kampus F5", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.36912574134979, endLng: 106.83773954541243, type: "walk", desc: "Turun distasiun pondok china lalu jalan ke kampus F5." },
                { mode: "Jalan dr JPO Margonda", icon: "🚶", name: "JPO Margonda -> Kampus F5", startLat: -6.368224921415226, startLng: 106.8343502255314, endLat: -6.36912574134979, endLng: 106.83773954541243, type: "walk", desc: "Turun di bawah JPO Margonda jalan kaki ke kampus F5." }
            ],
            "KAMPUS-F6": [
                { mode: "Angkot D11/KWK112", icon: "🚐", name: "Stasiun -> RS Brimob", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.354165328267178, endLng: 106.85082901524693, type: "ride", desc: "Turun Stasiun, naik angkot hingga RS BHAYANGKARA BRIMOB." },
                { mode: "Jalan Kaki", icon: "🚶", name: "RS Brimob -> Kampus F6", startLat: -6.354165328267178, startLng: 106.85082901524693, endLat: -6.345791579317016, endLng: 106.85383068826037, type: "walk", desc: "Melanjutkan perjalanan dengan jalan kaki ke kampus F6." }
            ],
            "KAMPUS-F7": [
                { mode: "Ojol Saja", icon: "🏍️", name: "Tidak ada akses Angkot", startLat: null, startLng: null, endLat: null, endLng: null, type: "none", desc: "Tidak ada angkutan umum terdekat, silahkan gunakan ojek online." }
            ],
            "KAMPUS-F8": [
                { mode: "Jalan dr Stasiun", icon: "🚶", name: "Stasiun Pocin -> Kampus F8", startLat: -6.368899654339047, startLng: 106.832592378475, endLat: -6.369815953845822, endLng: 106.84073499329918, type: "walk", desc: "Turun distasiun pondok china lalu jalan ke kampus F8." },
                { mode: "Jalan dr JPO Margonda", icon: "🚶", name: "JPO Margonda -> Kampus F8", startLat: -6.368224921415226, startLng: 106.8343502255314, endLat: -6.369815953845822, endLng: 106.84073499329918, type: "walk", desc: "Turun di bawah JPO Margonda jalan kaki ke kampus F8." }
            ]
        };

        function updateClock() {
            const now = new Date();
            document.getElementById('live-time').innerText = now.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
            document.getElementById('live-date').innerText = now.toLocaleDateString('id-ID', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' });
        }
        setInterval(updateClock, 1000); updateClock();

        fetch('https://api.open-meteo.com/v1/forecast?latitude=-6.3923&longitude=106.8286&current_weather=true').then(res => res.json()).then(data => {
            document.getElementById('weather-temp').innerText = `${data.current_weather.temperature}°C`;
            let code = data.current_weather.weathercode, icon = '☁️', desc = 'Berawan';
            if(code === 0) { icon = '☀️'; desc = 'Cerah'; } else if(code > 0 && code <= 3) { icon = '⛅'; desc = 'Cerah Berawan'; } else if(code >= 61 && code <= 67) { icon = '🌧️'; desc = 'Hujan Ringan/Sedang'; } else if(code >= 80) { icon = '⛈️'; desc = 'Hujan Deras'; }
            document.getElementById('weather-icon').innerText = icon; document.getElementById('weather-desc').innerText = desc;
        });

        const map = L.map('map', { zoomControl: false }).setView([-6.3580, 106.8480], 13);
        L.control.zoom({ position: 'bottomright' }).addTo(map);
        L.tileLayer('https://mt1.google.com/vt/lyrs=m&x={x}&y={y}&z={z}', { maxZoom: 20 }).addTo(map);

        let myChart = null; 
        let allLayers = [];
        let currentKampusName = ""; let currentKampusKode = "";
        let routeLayerGroup = L.layerGroup().addTo(map); 
        let activeIntervals = [];

        function renderChart() {
            const ctx = document.getElementById('infoChart').getContext('2d');
            if (myChart) myChart.destroy();
            myChart = new Chart(ctx, { type: 'bar', data: { labels: ['Sesi 1', 'Sesi 2', 'Sesi 3', 'Malam'], datasets: [{ data: [Math.floor(Math.random() * 80) + 20, Math.floor(Math.random() * 60) + 40, Math.floor(Math.random() * 50) + 10, Math.floor(Math.random() * 30) + 5], backgroundColor: '#38bdf8', borderRadius: 2 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { display: false }, x: { grid: { display: false }, ticks: { color: '#64748b', font: { size: 11, weight: 'bold' } } } } } });
        }

        fetch('/data/kampus_gunadarma.json')
            .then(res => res.json())
            .then(data => {
                L.geoJSON(data, {
                    pointToLayer: function (feature, latlng) {
                        const markerGroup = L.layerGroup();
                        L.circle(latlng, { radius: 200, color: feature.properties.warna, weight: 1, fillColor: feature.properties.warna, fillOpacity: 0.05, dashArray: '4, 6' }).addTo(markerGroup);
                        
                        const markerHtml = `<div class="radar-marker" style="--marker-color: ${feature.properties.warna};"></div>`;
                        const marker = L.marker(latlng, { icon: L.divIcon({ html: markerHtml, className: '', iconSize: [16, 16], iconAnchor: [8, 8] }) }).addTo(markerGroup);
                        
                        markerGroup.feature = feature;
                        allLayers.push(markerGroup);

                        marker.on('click', function() {
                            activeIntervals.forEach(clearInterval); activeIntervals = []; routeLayerGroup.clearLayers();

                            map.flyTo(latlng, 15, { duration: 1.2 });
                            currentKampusName = feature.properties.nama;
                            currentKampusKode = feature.properties.kode;

                            document.getElementById('placeholder-text').style.display = 'none';
                            document.getElementById('detail-panel').style.display = 'block';

                            document.getElementById('b-kat').innerText = feature.properties.kategori;
                            document.getElementById('b-kat').style.backgroundColor = feature.properties.warna;
                            document.getElementById('b-nama').innerText = feature.properties.nama;
                            document.getElementById('alamat-teks').innerText = feature.properties.alamat;
                            document.getElementById('b-desc').innerText = feature.properties.desc;

                            gsap.fromTo("#detail-panel", { opacity: 0, x: 50 }, { opacity: 1, x: 0, duration: 0.6, ease: "back.out(1.2)" });
                            renderChart();
                        });

                        marker.bindTooltip(feature.properties.nama, { direction: 'top', offset: [0, -10] });
                        return markerGroup;
                    }
                }).addTo(map);
            });

        function toggleDropup() {
            const dropup = document.getElementById('dropup-F'), icon = document.getElementById('dropup-icon');
            dropup.classList.toggle('hidden');
            icon.style.transform = dropup.classList.contains('hidden') ? "rotate(0deg)" : "rotate(180deg)";
        }
        document.addEventListener('click', function(e) { if (!document.getElementById('btn-F').contains(e.target) && !document.getElementById('dropup-F').contains(e.target)) { document.getElementById('dropup-F').classList.add('hidden'); document.getElementById('dropup-icon').style.transform = "rotate(0deg)"; } });

        function filterMap(category) {
            document.getElementById('dropup-F').classList.add('hidden'); document.getElementById('dropup-icon').style.transform = "rotate(0deg)";
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            if(category === 'ALL') document.getElementById('btn-ALL').classList.add('active'); else if(category.includes('KAMPUS-F') || category === 'Rumpun Kampus F') document.getElementById('btn-F').classList.add('active'); else document.getElementById('btn-'+category).classList.add('active');

            activeIntervals.forEach(clearInterval); activeIntervals = []; routeLayerGroup.clearLayers();

            allLayers.forEach(layer => {
                map.removeLayer(layer);
                if (category === 'ALL' || (category === 'Rumpun Kampus F' && layer.feature.properties.kategori === 'Rumpun Kampus F') || category === layer.feature.properties.kode) { layer.addTo(map); }
            });
            if(category === 'ALL') map.flyTo([-6.3580, 106.8480], 13);
        }

        // ======================================================================
        // FIXED LOGIC: SIMULASI PRESISI MULTI-LEG JOURNEY (ANGKOT + JALAN KAKI)
        // ======================================================================
        function bukaTransportasi() {
            if(!currentKampusKode) { alert("Pilih kampus terlebih dahulu!"); return; }
            
            const ruteData = transportGuide[currentKampusKode];
            const contentBox = document.getElementById('tm-content');
            contentBox.innerHTML = '';
            document.getElementById('tm-kampus').innerText = currentKampusName;

            activeIntervals.forEach(clearInterval);
            activeIntervals = [];
            routeLayerGroup.clearLayers(); 

            if(!ruteData) {
                contentBox.innerHTML = `<div class="p-4 bg-red-500/20 border border-red-500 text-red-300 rounded-lg text-sm">Data rute angkutan belum terverifikasi.</div>`;
            } else {
                let bounds = L.latLngBounds([]);

                ruteData.forEach(rute => {
                    contentBox.innerHTML += `
                        <div class="bg-[#161b22] border border-[#30363d] p-4 rounded-xl flex items-start gap-4 hover:border-sky-500 transition-colors">
                            <div class="text-3xl">${rute.icon}</div>
                            <div>
                                <h4 class="text-white font-bold text-sm mb-1">${rute.mode}</h4>
                                <p class="text-sky-300 text-[10px] font-bold uppercase tracking-wider mb-1">${rute.name}</p>
                                <p class="text-slate-400 text-xs leading-relaxed">${rute.desc}</p>
                            </div>
                        </div>
                    `;

                    if(rute.startLat && rute.startLng && rute.endLat && rute.endLng) {
                        bounds.extend([rute.startLat, rute.startLng]);
                        bounds.extend([rute.endLat, rute.endLng]);
                        
                        // 1. Marker Asal (Stasiun/Halte/RS)
                        L.marker([rute.startLat, rute.startLng], {
                            icon: L.divIcon({ html: `<div class="drop-node-icon">${rute.icon}</div>`, className: '', iconSize: [24,24], iconAnchor: [12,12] })
                        }).addTo(routeLayerGroup);

                        // 2. Garis Polyline (Walk = Hijau, Ride = Oranye)
                        const routeClass = rute.type === 'walk' ? 'route-walk' : 'route-ride';
                        L.polyline([[rute.startLat, rute.startLng], [rute.endLat, rute.endLng]], {
                            weight: 4, className: routeClass
                        }).addTo(routeLayerGroup);

                        // 3. LOGO BERJALAN DARI START KE END SPECIFIC
                        const movingIcon = L.divIcon({
                            html: `<div class="animate-bounce text-xl filter drop-shadow-[0_0_8px_rgba(255,255,255,0.8)]">${rute.icon}</div>`,
                            className: '', iconSize: [24, 24], iconAnchor: [12, 12]
                        });
                        const movingMarker = L.marker([rute.startLat, rute.startLng], { icon: movingIcon }).addTo(routeLayerGroup);

                        // Rumus Interpolasi (Akurat dari startLat -> endLat)
                        let stepCount = 0;
                        const totalSteps = rute.type === 'walk' ? 120 : 60; // Angkot lebih cepat dari jalan kaki
                        
                        const trackingInterval = setInterval(() => {
                            if (stepCount > totalSteps) stepCount = 0; // Looping
                            
                            const ratio = stepCount / totalSteps;
                            const nextLat = rute.startLat + (rute.endLat - rute.startLat) * ratio;
                            const nextLng = rute.startLng + (rute.endLng - rute.startLng) * ratio;
                            
                            movingMarker.setLatLng([nextLat, nextLng]);
                            stepCount++;
                        }, 40);

                        activeIntervals.push(trackingInterval);
                    }
                });

                if(ruteData[0].type !== 'none') {
                    map.fitBounds(bounds, { padding: [60, 60], maxZoom: 16 });
                }
            }

            const modal = document.getElementById('transport-modal');
            modal.classList.remove('hidden');
            setTimeout(() => { document.getElementById('tm-box').classList.remove('scale-95'); }, 10);
        }

        function tutupTransportasi() {
            document.getElementById('tm-box').classList.add('scale-95');
            setTimeout(() => { document.getElementById('transport-modal').classList.add('hidden'); }, 150);
        }
    </script>
</body>
</html>