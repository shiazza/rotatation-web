<!-- resources/views/layouts/sidebar.blade.php -->
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    /* 1. TIPOGRAFI */
    .sidebar-text {
        font-family: 'Plus Jakarta Sans', sans-serif;
        text-shadow: 0 0 1px rgba(255, 255, 255, 0.5);
        color: #1e293b;
    }

    /* 2. MASTER CONTAINER & GLASS */
    .sidebar-master {
        position: fixed;
        z-index: 50;
        display: flex;
        user-select: none;
        /* TRANSISI LAYOUT MATI (Agar tidak sliding/lari-lari) */
        transition: none; 
        transform: translate3d(0, 0, 0);
        will-change: opacity;
    }

    /* Logic Vanish: PURE FADE untuk transisi antar device biar enteng */
    .vanish-content {
        width: 100%; height: 100%;
        display: flex; flex-direction: column;
        opacity: 1;
        animation: pureFadeEffect 0.6s ease-in-out;
    }

    @keyframes pureFadeEffect {
        0% { opacity: 1; }
        40% { opacity: 0; }
        60% { opacity: 0; }
        100% { opacity: 1; }
    }

    .nav-pill, .profile-pill { display: flex; overflow: hidden; }

    /* --- MODE 1 & 2: DESKTOP & COMPACT ( >= 800px ) --- */
    @media (min-width: 800px) {
        .sidebar-master {
            top: 1rem; left: 1rem;
            width: 16rem; height: calc(100vh - 2rem);
            flex-direction: column; border-radius: 2.2rem;
            backdrop-filter: blur(15px) saturate(180%); -webkit-backdrop-filter: blur(15px) saturate(180%);
            background: rgba(255, 255, 255, 0.45); border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: inset 0 10px 20px rgba(0, 0, 0, 0.03), inset 0 -10px 20px rgba(255, 255, 255, 0.3);
        }

        .nav-pill { flex: 1; flex-direction: column; border-radius: 2.2rem 2.2rem 0.5rem 0.5rem; }
        .profile-pill { 
            height: 6rem; width: 100%; align-items: center; padding: 0 1.5rem;
            background: rgba(255,255,255,0.05); border-radius: 0.5rem 0.5rem 2.2rem 2.2rem;
        }

        .nav-wrapper { flex-direction: column !important; gap: 0.5rem; padding: 1.5rem 1rem; }
        .menu-item-flutter { flex-direction: row !important; padding: 12px 18px; gap: 15px; justify-content: flex-start; }
        .menu-icon-box { width: 24px; height: 24px; flex-shrink: 0; }
        .sidebar-text { font-size: 0.9rem; font-weight: 700; }

        /* --- LOGO SIZE DESKTOP (SEDANG) --- */
        .logo-section h2 { 
            font-size: 1.8rem !important; /* UKURAN SEDANG MANTAP */
            font-weight: 800;
            line-height: 1.2;
            letter-spacing: -1px;
        }

        /* Compact Mode (800px - 1089px) */
        @media (max-width: 1089px) {
            .sidebar-master { width: 5.5rem; }
            .sidebar-text, .profile-name-text, .menu-arrow { display: none !important; }
            .nav-wrapper { align-items: center; padding: 1.5rem 0; }
            .menu-item-flutter { justify-content: center !important; width: 45px; }
            .profile-pill { justify-content: center !important; padding: 0 !important; }
            .profile-pill .relative { left: 0 !important; }
            .profile-pill img { width: 3.5rem !important; height: 3.5rem !important; }
            .logo-section h2 { font-size: 1.1rem !important; letter-spacing: -0.5px; }
        }
    }

    /* --- MODE 3: MOBILE (< 800px) --- */
    @media (max-width: 799px) {
        .sidebar-master {
            top: calc(100vh - 6.5rem); left: 50%;
            transform: translateX(-50%); width: 420px; max-width: 95vw; height: 5.2rem;
            flex-direction: row; gap: 12px;
            background: transparent; border: none; backdrop-filter: none; box-shadow: none;
        }
        .nav-pill, .profile-pill { 
            backdrop-filter: blur(15px) saturate(180%); background: rgba(255, 255, 255, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.5);
            box-shadow: inset 0 10px 20px rgba(0, 0, 0, 0.03), inset 0 -10px 20px rgba(255, 255, 255, 0.3);
        }
        .nav-pill { width: 320px; height: 100%; border-radius: 2.5rem; }
        .profile-pill { width: 5.2rem; height: 5.2rem; border-radius: 50%; justify-content: center; padding: 0; }
        .logo-section, .profile-name-text { display: none !important; }
        .nav-wrapper { flex-direction: row !important; height: 100%; width: 100%; justify-content: space-evenly; align-items: center; padding: 0 !important; }
        .menu-item-flutter { flex-direction: column !important; width: 50px; gap: 2px; }
        .menu-icon-box { width: 22px; height: 22px; }
        .sidebar-text { font-size: 9px !important; font-weight: 800; text-align: center; }
        .profile-pill img { width: 3.8rem; height: 3.8rem; border: 2px solid white; border-radius: 50%; object-fit: cover; aspect-ratio: 1/1; flex-shrink: 0; }
    }

    /* interactions */
    .menu-icon-box svg { width: 100%; height: 100%; display: block; }
    .menu-item-flutter {
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        cursor: pointer; display: flex; align-items: center; text-decoration: none;
    }
    .menu-item-flutter:hover { background: rgba(255, 255, 255, 0.3); border-radius: 12px; }
    .sidebar-master:active { transform: scale(0.98); transition: transform 0.1s; } 
    @media (max-width: 799px) { .sidebar-master:active { transform: translateX(-50%) scale(0.96); } }
</style>

@include('components.liquid')

<div class="sidebar-master select-none">
    <div class="nav-pill">
        <div class="vanish-content">
            <div class="p-8 border-b border-white/10 logo-section">
                <h2 class="text-blue-600 tracking-tighter sidebar-text">Rotation</h2>
            </div>
            <nav class="flex-1 mt-0 flex nav-wrapper">
                @php
                    $menus = [
                        ['route' => 'dashboard', 'icon' => 'home', 'label' => 'Home'],
                        ['route' => 'notes.index', 'icon' => 'notes', 'label' => 'Notes'],
                        ['route' => 'skill-hub', 'icon' => 'skill', 'label' => 'Skill'],
                        ['route' => 'curhat-mood', 'icon' => 'curhat', 'label' => 'Curhat'],
                        ['route' => 'community-feed', 'icon' => 'feed', 'label' => 'Feed'],
                    ];
                    $svgs = [
                        'home' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" /></svg>',
                        'notes' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" /></svg>',
                        'skill' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.823 1.508-2.316a7.5 7.5 0 10-7.517 0c.85.493 1.509 1.333 1.509 2.316V18" /></svg>',
                        'curhat' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15.182 15.182a4.5 4.5 0 01-6.364 0M21 12a9 9 0 11-18 0 9 9 0 0118 0zM9.75 9.75c0 .414-.168.75-.375.75S9 10.164 9 9.75 9.168 9 9.375 9s.375.336.375.75zm-.375 0h.008v.015h-.008V9.75zm5.625 0c0 .414-.168.75-.375.75s-.375-.336-.375-.75.168-.75.375-.75.375.336.375.75zm-.375 0h.008v.015h-.008V9.75z" /></svg>',
                        'feed' => '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" /></svg>'
                    ];
                @endphp
                @foreach($menus as $menu)
                    <a href="{{ route($menu['route'] ?? 'dashboard') }}" class="menu-item-flutter group {{ request()->routeIs($menu['route']) ? 'bg-white/60 shadow-sm rounded-xl' : '' }}">
                        <div class="menu-icon-box {{ request()->routeIs($menu['route']) ? 'text-blue-600' : 'text-slate-600' }}">
                            {!! $svgs[$menu['icon']] !!}
                        </div>
                        <span class="sidebar-text font-extrabold {{ request()->routeIs($menu['route']) ? 'text-blue-600' : 'text-slate-600' }}">
                            {{ $menu['label'] }}
                        </span>
                        <span class="sidebar-text font-black opacity-0 group-hover:opacity-100 menu-arrow lg:block hidden">›</span>
                    </a>
                @endforeach
            </nav>
        </div>
    </div>

    <!-- Bagian Profil -->
    <div class="profile-pill">
        <div class="vanish-content">
            <div class="relative flex items-center gap-3 w-full h-full px-4">
                <a href="{{ route('profile.show') }}" class="flex items-center gap-3 w-full h-full">
                    <img src="{{ Auth::user()->photo ?? 'https://ui-avatars.com/api/?name='.urlencode(Auth::user()->name ?? 'User').'&background=0D8ABC&color=fff' }}" alt="Profile" class="rounded-full object-cover border-2 border-white shadow-sm w-10 h-10 lg:w-11 lg:h-11 aspect-square">
                    <div class="absolute bottom-1 left-8 lg:left-9 w-3 h-3 bg-green-500 border-2 border-white rounded-full profile-name-text"></div>
                    <div class="flex flex-col profile-name-text text-left">
                        <span class="sidebar-text font-black text-sm truncate max-w-[10rem]">{{ Auth::user()->name ?? 'Guest' }}</span>
                        <span class="text-[9px] font-bold text-blue-600 uppercase tracking-tighter">{{ ucfirst(Auth::user()->role ?? 'User') }}</span>
                    </div>
                </a>
            </div>
        </div>
    </div>
</div>