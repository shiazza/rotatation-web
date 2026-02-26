<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sedang Ada Gangguan | Rotation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: radial-gradient(circle at center, #fef2f2, #fee2e2); }
    </style>
</head>
<body class="h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full text-center">
        <div class="mb-8 relative">
            <div class="absolute inset-0 bg-red-400 blur-3xl opacity-20 rounded-full animate-pulse"></div>
            <h1 class="text-9xl font-black text-red-200 relative z-10">500</h1>
        </div>
        
        <h2 class="text-2xl font-black text-slate-800 mb-2">Mohon Maaf, Ada Sedikit Gangguan</h2>
        <p class="text-slate-500 font-medium mb-8">
            Sistem kami sedang mengalami masalah teknis sebentar. 
            Tim kami sedang berusaha memperbaikinya secepat mungkin. Silakan coba muat ulang beberapa saat lagi ya!
        </p>
        
        <div class="flex flex-col gap-3">
            <button onclick="window.location.reload()" class="bg-white text-slate-700 border border-slate-200 px-8 py-3 rounded-2xl font-bold hover:bg-slate-50 transition-all">
                Coba Muat Ulang
            </button>
            <a href="{{ url('/') }}" class="text-slate-400 font-bold text-sm hover:text-slate-600">
                Kembali ke Beranda
            </a>
        </div>
    </div>
</body>
</html>