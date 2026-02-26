@extends('layouts.app')

@section('title', 'Home')
@section('page-title', 'Command Center')

@section('content')
<div class="space-y-8 animate-fade-in">
    
    <!-- 1. GREETING SECTION -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h2 class="text-3xl font-black text-slate-800 tracking-tight">Hello, Freeman! 👋</h2>
            <p class="text-slate-500 font-medium mt-1">Manage your vibe, track your life today.</p>
        </div>
        <!-- Tombol Quick Action -->
        <button class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2.5 rounded-2xl font-bold text-sm shadow-lg shadow-blue-200 active:scale-95 transition-all">
            + New Record
        </button>
    </div>

    <!-- 2. DAILY RECORDS SUMMARY (Grid) -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <!-- Tasks Card -->
        <div class="glass-card p-6 border-l-4 border-emerald-400">
            <div class="flex items-center gap-4 mb-4">
                <div class="p-3 bg-emerald-100 rounded-2xl text-emerald-600">
                    <i class="fas fa-check-circle text-xl"></i>
                </div>
                <span class="text-xs font-black text-slate-400 uppercase tracking-widest">Tasks</span>
            </div>
            <h4 class="text-2xl font-black text-slate-800">2 Urgent</h4>
            <p class="text-xs font-bold text-emerald-500 mt-1">3 Completed</p>
        </div>

        <!-- Balance Card -->
        <div class="glass-card p-6 border-l-4 border-blue-400">
            <div class="flex items-center gap-4 mb-4">
                <div class="p-3 bg-blue-100 rounded-2xl text-blue-600">
                    <i class="fas fa-wallet text-xl"></i>
                </div>
                <span class="text-xs font-black text-slate-400 uppercase tracking-widest">Balance</span>
            </div>
            <h4 class="text-2xl font-black text-slate-800">Rp 120k</h4>
            <p class="text-xs font-bold text-blue-500 mt-1">Safe Budget</p>
        </div>

        <!-- Mood Stats -->
        <div class="glass-card p-6 border-l-4 border-amber-400 lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <span class="text-xs font-black text-slate-400 uppercase tracking-widest">Mood Analytics</span>
                <span class="text-[10px] font-bold text-slate-400">Past 7 Days</span>
            </div>
            <div class="flex items-center gap-4">
                <div class="flex-1 h-3 bg-slate-100 rounded-full overflow-hidden flex">
                    <div class="h-full bg-amber-400" style="width: 60%"></div>
                    <div class="h-full bg-blue-400" style="width: 25%"></div>
                    <div class="h-full bg-pink-400" style="width: 15%"></div>
                </div>
                <span class="text-sm font-black text-slate-700">Happy</span>
            </div>
        </div>
    </div>

    <!-- 3. MAIN HUB GRID (TASKS & FINANCE CHART) -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        
        <!-- Urgent Tasks List (Left/Main) -->
        <div class="lg:col-span-2 space-y-4">
            <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest px-1">Urgent Priorities</h3>
            
            <!-- Task 1 -->
            <div class="glass-card p-5 flex items-center gap-5 hover:bg-white/80">
                <div class="w-1.5 h-12 bg-red-500 rounded-full"></div>
                <div class="flex-1">
                    <h5 class="font-bold text-slate-800">PR Matematika (Logaritma)</h5>
                    <p class="text-xs text-red-500 font-bold">Today, 23:59</p>
                </div>
                <button class="p-2 text-slate-300 hover:text-emerald-500 transition-colors">
                    <i class="far fa-circle-check text-2xl"></i>
                </button>
            </div>

            <!-- Task 2 -->
            <div class="glass-card p-5 flex items-center gap-5 hover:bg-white/80">
                <div class="w-1.5 h-12 bg-orange-400 rounded-full"></div>
                <div class="flex-1">
                    <h5 class="font-bold text-slate-800">Laporan Praktikum Fisika</h5>
                    <p class="text-xs text-orange-400 font-bold">Tomorrow, 08:00</p>
                </div>
                <button class="p-2 text-slate-300 hover:text-emerald-500 transition-colors">
                    <i class="far fa-circle-check text-2xl"></i>
                </button>
            </div>
        </div>

        <!-- Monthly Report / Activity (Right Side) -->
        <div class="space-y-6">
            <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest px-1">Quick Report</h3>
            
            <div class="glass-card p-6 text-center">
                <!-- Mock Donut Chart menggunakan CSS -->
                <div class="relative w-32 h-32 mx-auto mb-6">
                    <svg viewBox="0 0 36 36" class="w-full h-full rotate-[-90deg]">
                        <path class="text-slate-100" stroke-width="3" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                        <path class="text-blue-500" stroke-dasharray="70, 100" stroke-width="3" stroke-linecap="round" stroke="currentColor" fill="none" d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831" />
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-xl font-black text-slate-800">70%</span>
                        <span class="text-[8px] font-bold text-slate-400 uppercase">Saving</span>
                    </div>
                </div>
                <div class="space-y-3">
                    <div class="flex justify-between text-xs">
                        <span class="font-bold text-slate-500">Incomes</span>
                        <span class="font-black text-emerald-500">Rp 500k</span>
                    </div>
                    <div class="flex justify-between text-xs">
                        <span class="font-bold text-slate-500">Expenses</span>
                        <span class="font-black text-red-500">Rp 320k</span>
                    </div>
                </div>
            </div>

            <!-- Recent Social Activity -->
            <div class="glass-card p-5 space-y-4">
                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Recent Activity</span>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-pink-100 flex items-center justify-center text-pink-500 text-xs">
                        <i class="fas fa-heart"></i>
                    </div>
                    <p class="text-xs text-slate-600"><span class="font-bold text-slate-800">Nadia</span> liked your confide.</p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-full bg-blue-100 flex items-center justify-center text-blue-500 text-xs">
                        <i class="fas fa-comment"></i>
                    </div>
                    <p class="text-xs text-slate-600"><span class="font-bold text-slate-800">Rizky</span> replied your thread.</p>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection