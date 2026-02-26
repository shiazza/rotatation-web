<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') | Rotation</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { --apple-curve: cubic-bezier(0.2, 1, 0.2, 1); }
        * { font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: radial-gradient(circle at top left, #f8fafc, #e2e8f0); background-attachment: fixed; min-height: 100vh; color: #1e293b; overflow-x: hidden; }

        .main-wrapper { transition: all 0.6s var(--apple-curve); display: flex; flex-direction: column; min-height: 100vh; }
        @media (min-width: 1090px) { .main-wrapper { padding-left: 18rem; } }
        @media (min-width: 800px) and (max-width: 1089px) { .main-wrapper { padding-left: 7.5rem; } }
        @media (max-width: 799px) { .main-wrapper { padding-left: 0; padding-bottom: 7.5rem; } }

        /* Branding Melayang Mobile */
        .mobile-branding-fixed { display: none; position: fixed; bottom: 6.5rem; right: 1.5rem; z-index: 45; pointer-events: none; }
        @media (max-width: 799px) { .mobile-branding-fixed { display: block; animation: fadeInBrand 0.8s var(--apple-curve); } }
        @keyframes fadeInBrand { from { opacity: 0; transform: translateX(20px); } to { opacity: 1; transform: translateX(0); } }

        .glass-card { background: rgba(255, 255, 255, 0.5); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.4); border-radius: 1.5rem; box-shadow: 0 10px 25px rgba(0, 0, 0, 0.03); transition: transform 0.3s var(--apple-curve); }
        .glass-card:hover { transform: translateY(-3px); background: rgba(255, 255, 255, 0.65); }
    </style>
</head>
<body>
    @include('layouts.sidebar')

    <div class="mobile-branding-fixed">
        <h1 class="text-xl font-black text-blue-600/40 tracking-tighter">Rotation</h1>
    </div>

    <div class="main-wrapper">
        <header class="sticky top-0 z-40 bg-transparent transition-all duration-300" id="mainHeader">
            <div class="flex justify-between items-center px-6 py-4">
                <div>
                    <h1 class="text-xl font-extrabold text-slate-800">@yield('page-title', 'Dashboard')</h1>
                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">{{ now()->format('D, d M Y') }}</p>
                </div>
                <div></div> <!-- Notif Hapus -->
            </div>
        </header>

        <main class="flex-1 p-6">
            <div class="max-w-6xl mx-auto">@yield('content')</div>
        </main>
    </div>

    <script>
        window.addEventListener('scroll', () => {
            const header = document.getElementById('mainHeader');
            if (window.scrollY > 20) {
                header.style.background = "rgba(255,255,255,0.4)";
                header.style.backdropFilter = "blur(15px)";
            } else {
                header.style.background = "transparent";
                header.style.backdropFilter = "blur(0px)";
            }
        });
    </script>
    
    @include('components.interaction-scripts')
</body>
</html>