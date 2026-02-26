@extends('layouts.app')
@section('title', 'Productivity')
@section('page-title', 'Productivity Hub')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 animate-fade-in">
    <!-- LEFT: FOLDERS & ACTIVITY -->
    <div class="lg:col-span-2 space-y-8">
        <!-- Folders List -->
        <section>
            <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4">Folders</h3>
            <div class="space-y-3">
                @foreach($folders as $folder)
                <div class="glass-card p-4 flex items-center justify-between cursor-pointer group">
                    <div class="flex items-center gap-4">
                        <i class="fas {{ $folder['icon'] }} {{ $folder['color'] }} text-lg"></i>
                        <span class="font-bold text-slate-700">{{ $folder['name'] }}</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-sm font-black text-slate-400">{{ $folder['count'] }}</span>
                        <i class="fas fa-chevron-right text-[10px] text-slate-300 group-hover:translate-x-1 transition-transform"></i>
                    </div>
                </div>
                @endforeach
            </div>
        </section>

        <!-- Recent Activity -->
        <section>
            <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4">Recent Activity</h3>
            <div class="space-y-3">
                @if(($summary['urgent_tasks'] ?? 0) > 0)
                <div class="glass-card p-5 border-l-4 border-red-500 flex items-center gap-4">
                    <i class="fas fa-bolt text-red-500"></i>
                    <div class="flex-1">
                        <p class="text-sm font-bold text-slate-800">You have {{ $summary['urgent_tasks'] }} urgent tasks!</p>
                        <p class="text-[10px] text-red-400 font-black">Urgent • Check them out</p>
                    </div>
                    <i class="far fa-circle text-slate-300"></i>
                </div>
                @else
                <div class="glass-card p-5 flex items-center gap-4">
                    <i class="fas fa-check-circle text-emerald-500"></i>
                    <div class="flex-1">
                        <p class="text-sm font-bold text-slate-800">All caught up!</p>
                        <p class="text-[10px] text-emerald-400 font-black">No urgent tasks</p>
                    </div>
                </div>
                @endif
            </div>
        </section>

        <!-- Notes List -->
        <section>
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em]">{{ $currentFolderName ?? 'Select Folder' }}</h3>
                <a href="{{ route('notes.create') }}" class="text-xs font-bold text-blue-500 hover:underline">+ New Note</a>
            </div>
            
            <div class="space-y-4">
                @forelse($notes as $note)
                    <div class="glass-card p-5 cursor-pointer transition-all group relative overflow-hidden" onclick="window.location.href='{{ route('notes.show', $note['id']) }}'">
                        @php 
                            $meta = is_string($note['metadata'] ?? []) ? json_decode($note['metadata'], true) : ($note['metadata'] ?? []);
                            $isUrgent = $meta['is_urgent'] ?? false;
                            $dueDate = $meta['due_date'] ?? null;
                            $financeType = $meta['finance_type'] ?? null;
                            $nominal = $meta['nominal'] ?? null;
                            $todos = $meta['todos'] ?? [];
                            $color = $meta['color'] ?? 'blue';
                            
                            $bgClasses = [
                                'blue' => 'bg-blue-50',
                                'green' => 'bg-emerald-50',
                                'yellow' => 'bg-amber-50',
                                'pink' => 'bg-pink-50',
                                'purple' => 'bg-purple-50',
                                'red' => 'bg-red-50',
                            ];
                            $borderClasses = [
                                'blue' => 'bg-blue-400',
                                'green' => 'bg-emerald-400',
                                'yellow' => 'bg-amber-400',
                                'pink' => 'bg-pink-400',
                                'purple' => 'bg-purple-400',
                                'red' => 'bg-red-400',
                            ];
                            $bgClass = $bgClasses[$color] ?? $bgClasses['blue'];
                            $borderClass = $borderClasses[$color] ?? $borderClasses['blue'];
                        @endphp
                        
                        <!-- Color Indicator -->
                        <div class="absolute inset-0 {{ $bgClass }} opacity-40 group-hover:opacity-60 transition-opacity"></div>
                        <div class="absolute left-0 top-0 bottom-0 w-1 {{ $borderClass }}"></div>

                        <div class="relative z-10">
                            <div class="flex gap-2 items-center mb-2">
                            @if($isUrgent)
                                <span class="bg-red-100 text-red-600 px-2 py-0.5 rounded text-[10px] font-black uppercase tracking-widest animate-pulse">Urgent</span>
                            @endif
                            @if($dueDate)
                                <span class="text-[10px] font-bold text-slate-400">
                                    <i class="far fa-calendar-alt mr-1"></i> {{ date('d M', strtotime($dueDate)) }}
                                </span>
                            @endif
                        </div>

                        <div class="flex justify-between items-start mb-2">
                            <h4 class="font-bold text-slate-800 group-hover:text-blue-600 transition-colors">{{ $note['title'] ?? 'Untitled' }}</h4>
                            <span class="text-[10px] font-bold text-slate-400">{{ date('d M', strtotime($note['created_at'] ?? 'now')) }}</span>
                        </div>
                        
                        <div class="text-sm text-slate-500 line-clamp-2">
                            <x-formatted-text :content="$note['content']" />
                        </div>

                        <!-- Extra Indicators -->
                        <div class="flex items-center gap-3 mt-3">
                            @if($nominal)
                                <span class="text-xs font-mono font-bold {{ $financeType == 'income' ? 'text-emerald-600' : 'text-red-600' }}">
                                    {{ $financeType == 'income' ? '+' : '-' }} Rp {{ number_format($nominal, 0, ',', '.') }}
                                </span>
                            @endif

                            @if(!empty($todos))
                                <span class="text-xs font-bold text-purple-500 flex items-center gap-1">
                                    <i class="fas fa-check-square"></i> {{ count($todos) }} items
                                </span>
                            @endif
                        </div>
                        
                        @if(isset($meta['tags']) && is_array($meta['tags']))
                        <div class="flex gap-2 mt-3">
                            @foreach($meta['tags'] as $tag)
                                @if(!empty($tag))
                                <span class="text-[9px] font-black text-slate-400 bg-slate-100 px-2 py-1 rounded">{{ $tag }}</span>
                                @endif
                            @endforeach
                        </div>
                        @endif
                    </div> <!-- End relative z-10 -->
                </div>
                @empty
                    <div class="glass-card p-8 text-center">
                        <p class="text-slate-400 font-medium">No notes in this folder yet.</p>
                        <a href="{{ route('notes.create') }}" class="text-blue-500 font-bold text-sm mt-2 inline-block">Create one now</a>
                    </div>
                @endforelse
            </div>
        </section>
    </div>

    <!-- RIGHT: MONTHLY REPORT CHART -->
    <div class="space-y-8">
        <section>
            <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4">Monthly Report</h3>
            <div class="glass-card p-8 text-center">
                <div class="relative w-40 h-40 mx-auto mb-6">
                    <!-- SVG Ring Chart -->
                    <svg viewBox="0 0 36 36" class="w-full h-full -rotate-90">
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="#f1f5f9" stroke-width="3"></circle>
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="#3b82f6" stroke-width="3" stroke-dasharray="75, 100" stroke-linecap="round"></circle>
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="#ef4444" stroke-width="3" stroke-dasharray="25, 100" stroke-dashoffset="-75" stroke-linecap="round"></circle>
                    </svg>
                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-2xl font-black text-slate-800">Rp {{ number_format($summary['total_finance'] ?? 0, 0, ',', '.') }}</span>
                        <span class="text-[8px] font-bold text-slate-400 uppercase">Savings</span>
                    </div>
                </div>
                <div class="space-y-3">
                    <div class="flex justify-between text-xs font-bold">
                        <span class="text-slate-500">Incomes</span>
                        <span class="text-emerald-500">+Rp {{ number_format($summary['total_finance'] ?? 0, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-xs font-bold">
                        <span class="text-slate-500">Expenses</span>
                        <span class="text-red-500">-Rp 0</span>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection