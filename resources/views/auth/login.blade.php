 <!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Rotation</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --apple-curve: cubic-bezier(0.2, 1, 0.2, 1);
        }

        body {
            background-color: #070709;
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow: hidden;
            height: 100vh;
            width: 100vw;
        }

        /* 1. AMBIENT GLOWS MUTER */
        .ambient-container {
            position: fixed;
            inset: 0;
            z-index: 1;
        }

        .glow {
            position: absolute;
            width: 500px;
            height: 500px;
            border-radius: 50%;
            filter: blur(80px);
            opacity: 0.15;
            animation: rotateGlow 20s linear infinite;
        }

        .glow-blue { background: #6366F1; top: -10%; left: -10%; }
        .glow-tosca { background: #2DD4BF; bottom: -10%; right: 10%; animation-direction: reverse; animation-duration: 25s; }
        .glow-pink { background: #EC4899; top: 30%; right: -5%; animation-duration: 15s; }

        @keyframes rotateGlow {
            0% { transform: rotate(0deg) translate(50px) rotate(0deg); }
            100% { transform: rotate(360deg) translate(50px) rotate(-360deg); }
        }

        /* 2. LOGIN PANEL (OBSIDIAN GLASS) */
        .login-panel {
            position: relative;
            z-index: 10;
            width: 100%;
            max-width: 400px;
            backdrop-filter: blur(25px) saturate(160%);
            -webkit-backdrop-filter: blur(25px) saturate(160%);
            background: rgba(255, 255, 255, 0.03);
            border-radius: 2.5rem;
            border: 1px solid rgba(255, 255, 255, 0.1);
            padding: 3rem 2.5rem;
            /* Inner Shadow Mantap */
            box-shadow: 
                inset 0 10px 30px rgba(255, 255, 255, 0.05),
                inset 0 -10px 30px rgba(0, 0, 0, 0.3),
                0 30px 60px rgba(0, 0, 0, 0.4);
            transition: transform 0.6s var(--apple-curve);
        }

        /* 3. INPUT GLASS STYLE */
        .glass-input {
            background: rgba(0, 0, 0, 0.3);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 1.25rem;
            color: white;
            transition: all 0.3s var(--apple-curve);
            box-shadow: inset 0 2px 4px rgba(0,0,0,0.4);
        }

        .glass-input:focus {
            background: rgba(0, 0, 0, 0.5);
            border-color: rgba(99, 102, 241, 0.5);
            outline: none;
            box-shadow: 0 0 15px rgba(99, 102, 241, 0.1);
        }

        /* 4. APPLE TACTILE BUTTON */
        .btn-apple {
            background: #FFFFFF;
            color: #000000;
            font-weight: 800;
            border-radius: 1.25rem;
            transition: all 0.3s var(--apple-curve);
            cursor: pointer;
        }

        .btn-apple:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(255, 255, 255, 0.1);
        }

        .btn-apple:active {
            transform: scale(0.94); /* Menciut pas diklik */
        }

        /* Brand Title Gede Sedang */
        .brand-title {
            font-size: 2.5rem;
            font-weight: 900;
            letter-spacing: -1.5px;
            background: linear-gradient(to bottom, #fff, #94a3b8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }
    </style>
</head>
<body class="flex items-center justify-center">

    <!-- Efek Cahaya Belakang -->
    <div class="ambient-container">
        <div class="glow glow-blue"></div>
        <div class="glow glow-tosca"></div>
        <div class="glow glow-pink"></div>
    </div>

    <!-- Login Form -->
    <div class="login-panel">
        <div class="text-center mb-10">
            <h1 class="brand-title">Rotation</h1>
            <p class="text-slate-400 text-xs font-bold uppercase tracking-[0.3em] mt-2">Life Hub</p>
        </div>

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            
            @if($errors->any())
                <div class="text-red-400 text-xs font-bold bg-red-400/10 p-3 rounded-xl border border-red-400/20 mb-4">
                    Email atau password salah, Bre!
                </div>
            @endif

            <div>
                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2 mb-2 block">Email Address</label>
                <input type="email" name="email" value="{{ old('email') }}" required 
                       class="glass-input w-full px-5 py-4 text-sm" placeholder="username@email.com">
            </div>

            <div>
                <label class="text-[10px] font-black text-slate-400 uppercase tracking-widest ml-2 mb-2 block">Secret Key</label>
                <input type="password" name="password" required 
                       class="glass-input w-full px-5 py-4 text-sm" placeholder="••••••••">
            </div>

            <div class="flex items-center justify-between px-2 pt-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="remember" class="rounded bg-white/5 border-white/10 text-blue-500">
                    <span class="text-[11px] text-slate-400 font-bold">Tetap Masuk</span>
                </label>
                <a href="#" class="text-[11px] text-blue-400 font-bold hover:underline">Lupa Sandi?</a>
            </div>

            <div class="pt-4">
                <button type="submit" class="btn-apple w-full py-4 text-sm uppercase tracking-widest">
                    Sign In
                </button>
            </div>
        </form>

        <div class="mt-10 text-center">
            <p class="text-[11px] text-slate-500 font-medium">
                Belum punya akun? <a href="{{ route('register') }}" class="text-white font-bold hover:underline">Daftar Sekarang</a>
            </p>
        </div>
    </div>

    <!-- Liquid SVG Filters (Keep them hidden) -->
    <svg style="display:none;">
        <defs>
            <filter id="displacementFilter">
                <feTurbulence type="fractalNoise" baseFrequency="0.01" numOctaves="1" result="noise" />
                <feDisplacementMap in="SourceGraphic" in2="noise" scale="20" xChannelSelector="R" yChannelSelector="G" />
            </filter>
            <filter id="displacementFilterRev">
                <feTurbulence type="fractalNoise" baseFrequency="0.015" numOctaves="1" result="noise" />
                <feDisplacementMap in="SourceGraphic" in2="noise" scale="15" xChannelSelector="R" yChannelSelector="G" />
            </filter>
        </defs>
    </svg>

</body>
</html>