<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Tidak Ditemukan | Rotation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: radial-gradient(circle at center, #f8fafc, #e2e8f0); }
    </style>
</head>
<body class="h-screen flex items-center justify-center p-6">
    <div class="max-w-md w-full text-center">
        <div class="mb-8 relative">
            <div class="absolute inset-0 bg-blue-400 blur-3xl opacity-20 rounded-full animate-pulse"></div>
            <h1 class="text-9xl font-black text-slate-300 relative z-10">404</h1>
        </div>
        
        <h2 class="text-2xl font-black text-slate-800 mb-2">Waduh, Halamannya Nyasar!</h2>
        <p class="text-slate-500 font-medium mb-8">
            Sepertinya halaman yang kamu cari sedang bermain petak umpet atau sudah pindah rumah. 
            Yuk, kita balik lagi ke tempat yang aman!
        </p>
        
        <a href="{{ url('/') }}" class="inline-block bg-blue-600 text-white px-8 py-3 rounded-2xl font-bold shadow-lg shadow-blue-200 hover:bg-blue-700 transition-all hover:-translate-y-1">
            Kembali ke Beranda
        </a>
    </div>
</body>
</html>