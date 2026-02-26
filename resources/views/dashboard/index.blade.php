@extends('layouts.app')

@section('title', 'Home')
@section('page-title', 'Command Center')

@section('content')
<div class="space-y-8 animate-fade-in">
    
    <!-- 1. GREETING -->
    <div class="mb-4">
        <h2 class="text-3xl font-black text-slate-800 tracking-tight">Rotation</h2>
        <p class="text-slate-500 font-medium mt-1">Your Daily Hub</p>
    </div>

    <!-- 2. DAILY RECORDS SUMMARY (Grid) -->
    <section>
        <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4">Daily Records</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Tasks Card -->
            <div class="glass-card p-6 border-l-4 border-emerald-400 flex flex-col justify-between h-36">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-emerald-100 rounded-full text-emerald-600">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <span class="text-sm font-bold text-slate-700">Tasks</span>
                </div>
                <div>
                    <h4 class="text-2xl font-black text-slate-800">{{ $todayTasks }} Pending</h4>
                    <p class="text-xs font-bold text-emerald-500">Keep going!</p>
                </div>
            </div>

            <!-- Finance Card -->
            <div class="glass-card p-6 border-l-4 border-blue-400 flex flex-col justify-between h-36">
                <div class="flex items-center gap-3">
                    <div class="p-2 bg-blue-100 rounded-full text-blue-600">
                        <i class="fas fa-wallet"></i>
                    </div>
                    <span class="text-sm font-bold text-slate-700">Finance</span>
                </div>
                <div>
                    <h4 class="text-2xl font-black text-slate-800">Rp {{ $balance }}</h4>
                    <p class="text-xs font-bold text-blue-500">Safe Budget</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 3. URGENT TASKS -->
    <section>
        <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4">Urgent Priorities</h3>
        <div class="space-y-3">
            @foreach($urgentTasks as $task)
            <div class="glass-card p-4 flex items-center gap-4 hover:bg-white/80">
                <div class="w-1 h-10 bg-{{ $task['color'] }}-500 rounded-full"></div>
                <div class="flex-1">
                    <h5 class="font-bold text-slate-800 text-sm">{{ $task['title'] }}</h5>
                    <p class="text-[10px] text-{{ $task['color'] }}-500 font-black">{{ $task['deadline'] }}</p>
                </div>
                <i class="fas fa-chevron-right text-slate-300 text-xs"></i>
            </div>
            @endforeach
        </div>
    </section>

    <!-- 4. MOOD TODAY -->
    <section>
        <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4">Mood Today</h3>
        <div class="glass-card p-6">
            <div class="flex justify-around items-center">
                @foreach(['😊' => 'Happy', '😐' => 'Neutral', '😒' => 'Jealous', '😔' => 'Sad'] as $emoji => $label)
                <div class="text-center group cursor-pointer">
                    <div class="text-3xl filter grayscale group-hover:grayscale-0 transition-all transform group-hover:scale-125">{{ $emoji }}</div>
                    <p class="text-[10px] mt-2 font-bold text-slate-400">{{ $label }}</p>
                </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- 5. RECENT ACTIVITY (Activity Feed) -->
    <section>
        <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4">Recent Activity</h3>
        <div class="space-y-3">
            @foreach($recentActivities as $act)
            <div class="flex items-center gap-3 p-2">
                <div class="w-8 h-8 rounded-full bg-slate-200 flex items-center justify-center text-xs border border-white shadow-sm">
                    {{ substr($act['user'], 0, 1) }}
                </div>
                <p class="text-xs text-slate-600">
                    <span class="font-black text-slate-800">{{ $act['user'] }}</span> {{ $act['action'] }}
                </p>
                <span class="text-[9px] text-slate-400 ml-auto">{{ \Carbon\Carbon::parse($act['time'])->diffForHumans() }}</span>
            </div>
            @endforeach
        </div>
    </section>

    <div class="h-10"></div> <!-- Spacer Bawah -->
</div>
@endsection