@extends('layouts.app')
@section('title', 'Curhat Hub')
@section('page-title', 'Curhat & Mood')

@section('content')
<div class="space-y-10 animate-fade-in max-w-4xl mx-auto">
    <!-- 1. MOOD TIMELINE (Apple Style Wave) -->
    <section>
        <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4">Mood Timeline</h3>
        <div class="glass-card p-8 h-40 relative flex items-center justify-around overflow-hidden">
            <!-- Simulated Wave SVG -->
            <svg class="absolute inset-0 w-full h-full opacity-20" preserveAspectRatio="none" viewBox="0 0 400 100">
                <path d="M0,50 C100,20 150,80 200,50 C250,20 300,80 400,50" fill="none" stroke="url(#waveGradient)" stroke-width="3"/>
                <defs>
                    <linearGradient id="waveGradient" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" style="stop-color:#8B5CF6" />
                        <stop offset="100%" style="stop-color:#60A5FA" />
                    </linearGradient>
                </defs>
            </svg>
            
            @if(empty($timeline))
                <p class="text-slate-400 text-sm font-bold z-10">Belum ada data mood.</p>
            @else
                @foreach($timeline as $t)
                    <div class="relative z-10 flex flex-col items-center gap-1 group">
                        <div class="w-12 h-12 rounded-full bg-white/20 border border-white/40 flex items-center justify-center text-2xl shadow-sm hover:scale-125 transition-transform cursor-pointer" title="{{ $t['date'] }}">
                            {{ $t['emoji'] }}
                        </div>
                        <span class="text-[8px] font-bold text-slate-400 opacity-0 group-hover:opacity-100 transition-opacity absolute -bottom-4">{{ $t['date'] }}</span>
                    </div>
                @endforeach
            @endif
        </div>
    </section>

    <!-- 2. POST BUTTON (Replaces Form) -->
    <div class="glass-card p-5 flex items-center gap-5 hover:bg-white/60 transition-all border-l-4 border-purple-500 cursor-pointer" onclick="document.getElementById('curhatModal').classList.remove('hidden')">
        <div class="w-12 h-12 rounded-2xl bg-purple-100 flex items-center justify-center text-purple-600 text-xl flex-shrink-0">
            <i class="fas fa-auto-awesome"></i>
        </div>
        <input type="text" readonly placeholder="Apa yang ada dihatimu skrng?" 
            class="bg-transparent w-full outline-none text-slate-600 font-bold text-lg placeholder-slate-400 cursor-pointer">
        <button class="ml-auto text-purple-400 hover:text-purple-600 transition-colors">
            <i class="fas fa-paper-plane text-2xl"></i>
        </button>
    </div>

    <!-- 3. MOOD FILTER -->
    <div class="flex gap-3 overflow-x-auto pb-2 no-scrollbar">
        @foreach(['All', 'Happy', 'Sad', 'Jealous', 'Neutral'] as $filter)
            <button class="px-6 py-2 rounded-full text-xs font-black uppercase tracking-widest transition-all {{ $filter == 'All' ? 'bg-purple-500 text-white shadow-lg shadow-purple-200' : 'bg-white/50 text-slate-400 hover:bg-white' }}">
                {{ $filter }}
            </button>
        @endforeach
    </div>

    <!-- 4. FEED CURHAT -->
    <section class="space-y-6">
        @php
            $moodColors = [
                'happy' => 'amber',
                'sad' => 'pink',
                'angry' => 'red',
                'anxious' => 'purple',
                'calm' => 'teal',
                'excited' => 'orange',
                'neutral' => 'slate',
                'jealous' => 'green'
            ];
        @endphp

        @forelse($curhats as $curhat)
        @php
            $mood = strtolower($curhat['mood'] ?? 'neutral');
            $color = $moodColors[$mood] ?? 'slate';
            $support = $curhat['supports_count'] ?? ($curhat['likes_count'] ?? 0);
            $isAnon = $curhat['is_anonymous'] ?? false;
            $userName = $isAnon ? 'Anonim' : ($curhat['user_name'] ?? 'User');
        @endphp
        <div class="glass-card p-8 group cursor-pointer active:scale-[0.98] transition-all" onclick="window.location.href='{{ route('curhat.show', $curhat['id']) }}'">
            <div class="flex justify-between items-start mb-6">
                <span class="text-[10px] font-black px-3 py-1.5 bg-{{ $color }}-100 text-{{ $color }}-600 rounded-xl uppercase tracking-widest">
                    Mood: {{ ucfirst($mood) }}
                </span>
                <i class="fas fa-ellipsis-h text-slate-300"></i>
            </div>
            <h4 class="text-[11px] font-black text-slate-400 uppercase tracking-widest mb-2">Cerita dari {{ $userName }}</h4>
            
            <div class="mb-4 text-slate-700 font-medium line-clamp-3">
                <x-formatted-text :content="$curhat['content']" />
            </div>
            <span class="text-xs font-bold text-purple-500 mt-2 inline-block hover:underline">Baca selengkapnya &rarr;</span>

            <div class="mt-8 flex items-center gap-4">
                <div class="px-4 py-2 rounded-2xl bg-pink-50 text-pink-500 flex items-center gap-2 text-xs font-black uppercase">
                    <i class="far fa-heart"></i>
                    {{ $curhat['likes_count'] ?? 0 }} Likes
                </div>
                <div class="px-4 py-2 rounded-2xl bg-amber-50 text-amber-500 flex items-center gap-2 text-xs font-black uppercase">
                    <i class="fas fa-hand-holding-heart"></i>
                    {{ $support }} Support
                </div>
                <div class="px-4 py-2 rounded-2xl bg-blue-50 text-blue-500 flex items-center gap-2 text-xs font-black uppercase">
                    <i class="far fa-comment"></i>
                    {{ $curhat['comments_count'] ?? 0 }}
                </div>
                <span class="text-[10px] font-bold text-slate-300 ml-auto">{{ date('d M Y', strtotime($curhat['created_at'])) }}</span>
            </div>
        </div>
        @empty
        <div class="text-center py-10">
            <p class="text-slate-400 font-bold">Belum ada curhat. Jadilah yang pertama!</p>
        </div>
        @endforelse
    </section>
</div>

<!-- CURHAT MODAL -->
<div id="curhatModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="document.getElementById('curhatModal').classList.add('hidden')"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <form action="{{ route('curhat.store') }}" method="POST" class="bg-white rounded-3xl shadow-2xl w-full max-w-lg overflow-hidden transform transition-all animate-fade-in-up">
            @csrf
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h3 class="font-black text-slate-800 text-lg">Curahkan Isi Hatimu</h3>
                <button type="button" onclick="document.getElementById('curhatModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="p-6 space-y-4">
                <textarea name="content" rows="6" placeholder="Apa yang kamu rasakan?&#10;- Gunakan '- ' untuk list&#10;## Judul, *Tebal*, _Miring_, +Garis Bawah+, #Tag" required
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-4 text-slate-700 placeholder-slate-400 outline-none focus:border-purple-500 focus:ring-2 focus:ring-purple-200 transition-all font-medium resize-none"></textarea>
                
                <div class="flex items-center justify-between">
                    <label class="flex items-center gap-2 cursor-pointer group">
                        <input type="checkbox" name="is_anonymous" value="1" checked class="w-5 h-5 rounded-lg border-slate-300 text-purple-600 focus:ring-purple-200 transition-all">
                        <span class="text-sm font-bold text-slate-500 group-hover:text-purple-600 transition-colors">Kirim sebagai Anonim</span>
                    </label>

                    <select name="mood" class="bg-slate-50 border border-slate-200 rounded-xl px-3 py-2 text-sm font-bold text-slate-600 outline-none focus:border-purple-500">
                        <option value="neutral">Neutral</option>
                        <option value="happy">Happy</option>
                        <option value="sad">Sad</option>
                        <option value="anxious">Anxious</option>
                        <option value="excited">Excited</option>
                        <option value="angry">Angry</option>
                    </select>
                </div>

                <div class="bg-purple-50/50 rounded-xl p-4">
                    <p class="text-xs font-bold text-purple-400 uppercase tracking-widest mb-2">Formatting Guide</p>
                    <div class="grid grid-cols-2 gap-2 text-xs text-slate-600 font-medium">
                        <span><code>## Heading</code> &rarr; Judul Besar</span>
                        <span><code>- List</code> &rarr; Todo List</span>
                        <span><code>*Bold*</code> &rarr; <b>Tebal</b></span>
                        <span><code>_Italic_</code> &rarr; <i>Miring</i></span>
                        <span><code>+Underline+</code> &rarr; <u>Garis Bawah</u></span>
                        <span><code>#Tag</code> &rarr; <span class="bg-purple-100 text-purple-600 px-1 rounded">Tag</span></span>
                    </div>
                </div>
            </div>

            <div class="p-6 border-t border-slate-100 flex justify-end gap-3 bg-slate-50/50">
                <button type="button" onclick="document.getElementById('curhatModal').classList.add('hidden')" class="px-6 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">
                    Batal
                </button>
                <button type="submit" class="bg-purple-600 text-white px-8 py-2.5 rounded-xl font-bold hover:bg-purple-700 transition-colors shadow-lg shadow-purple-200">
                    Kirim Curhat
                </button>
            </div>
        </form>
    </div>
</div>
</div>
@endsection