@extends('layouts.app')

@section('title', 'Curhat Detail')
@section('page-title', 'Detail Curhat')

@section('content')
<div class="max-w-3xl mx-auto animate-fade-in">
    <!-- Back Button -->
    <a href="{{ route('curhat-mood') }}" class="inline-flex items-center gap-2 text-slate-500 hover:text-purple-600 transition-colors mb-6 font-bold text-sm">
        <i class="fas fa-arrow-left"></i> Kembali ke Timeline
    </a>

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
        $mood = strtolower($curhat['mood'] ?? 'neutral');
        $color = $moodColors[$mood] ?? 'slate';
        $support = $curhat['supports_count'] ?? ($curhat['likes_count'] ?? 0);
        $isAnon = $curhat['is_anonymous'] ?? false;
        $userName = $isAnon ? 'Anonim' : ($curhat['user_name'] ?? 'User');
        $isSupported = $isSupported ?? false;
    @endphp

    <div class="glass-card p-8 md:p-10 relative overflow-hidden">
        <!-- Mood Indicator Background -->
        <div class="absolute top-0 right-0 w-32 h-32 bg-{{ $color }}-100 rounded-bl-full opacity-50 -mr-10 -mt-10"></div>

        <div class="flex justify-between items-start mb-8 relative z-10">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-2xl bg-{{ $color }}-100 flex items-center justify-center text-{{ $color }}-600 font-black text-xl shadow-sm">
                    {{ substr($userName, 0, 1) }}
                </div>
                <div>
                    <h4 class="font-black text-slate-800 text-lg tracking-tight">{{ $userName }}</h4>
                    <span class="text-[10px] font-bold px-2 py-0.5 bg-{{ $color }}-50 text-{{ $color }}-600 rounded-lg uppercase tracking-widest border border-{{ $color }}-100">
                        Mood: {{ ucfirst($mood) }}
                    </span>
                </div>
            </div>
            <div class="text-right flex flex-col items-end gap-1">
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">{{ date('d M Y, H:i', strtotime($curhat['created_at'])) }}</p>
                @if(Auth::id() == ($curhat['user_id'] ?? ''))
                <form action="{{ route('curhat.destroy', $curhat['id']) }}" method="POST" onsubmit="return confirm('Hapus curhat ini?');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-slate-300 hover:text-red-500 transition-colors text-sm" title="Hapus">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </form>
                @endif
            </div>
        </div>

        <div class="mb-8 relative z-10 text-lg leading-relaxed text-slate-700">
            <x-formatted-text :content="$curhat['content']" />
        </div>

        <div class="flex items-center gap-4 pt-8 border-t border-slate-100 relative z-10 flex-wrap">
            <form action="{{ route('interaction.like') }}" method="POST" class="ajax-interaction-form">
                @csrf
                <input type="hidden" name="target_type" value="curhat">
                <input type="hidden" name="target_id" value="{{ $curhat['id'] }}">
                <button type="submit" class="px-6 py-3 rounded-2xl {{ ($isLiked ?? false) ? 'bg-pink-100 text-pink-600' : 'bg-pink-50 text-pink-500 hover:bg-pink-100' }} transition-colors flex items-center gap-3 font-black text-sm uppercase tracking-wide shadow-sm hover:shadow-md">
                    <i class="{{ ($isLiked ?? false) ? 'fas' : 'far' }} fa-heart text-lg"></i>
                    {{ $curhat['likes_count'] ?? 0 }} Likes
                </button>
            </form>

            <form action="{{ route('interaction.support') }}" method="POST" class="inline ajax-interaction-form">
                @csrf
                <input type="hidden" name="target_type" value="curhat">
                <input type="hidden" name="target_id" value="{{ $curhat['id'] }}">
                <button type="submit" class="px-6 py-3 rounded-2xl {{ $isSupported ? 'bg-amber-100 text-amber-600' : 'bg-amber-50 text-amber-500 hover:bg-amber-100' }} transition-colors flex items-center gap-3 font-black text-sm uppercase tracking-wide shadow-sm hover:shadow-md">
                    <i class="fas fa-hand-holding-heart text-lg"></i>
                    {{ $support }} Support
                </button>
            </form>
            
            <button class="px-6 py-3 rounded-2xl bg-slate-50 text-slate-500 hover:bg-slate-100 transition-colors flex items-center gap-3 font-black text-sm uppercase tracking-wide ml-auto">
                <i class="fas fa-share-alt"></i> Share
            </button>
        </div>
    </div>

    <!-- Comments Section -->
    <div class="mt-8">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em]">Tanggapan</h3>
            <div class="flex items-center gap-1 bg-slate-100 rounded-lg p-1">
                <a href="?sort=newest" class="px-3 py-1.5 rounded-md text-[10px] font-bold uppercase tracking-wider transition-all {{ ($currentSort ?? 'newest') == 'newest' ? 'bg-white text-purple-600 shadow-sm' : 'text-slate-400 hover:text-slate-600' }}">Terbaru</a>
                <a href="?sort=popular" class="px-3 py-1.5 rounded-md text-[10px] font-bold uppercase tracking-wider transition-all {{ ($currentSort ?? 'newest') == 'popular' ? 'bg-white text-purple-600 shadow-sm' : 'text-slate-400 hover:text-slate-600' }}">Populer</a>
            </div>
        </div>
        
        <!-- Comment Form -->
        <form action="{{ route('interaction.comment') }}" method="POST" class="glass-card p-6 mb-6 flex gap-4 ajax-comment-form">
            @csrf
            <input type="hidden" name="target_type" value="curhat">
            <input type="hidden" name="target_id" value="{{ $curhat['id'] }}">
            <div class="w-10 h-10 rounded-xl bg-slate-100 flex-shrink-0 overflow-hidden">
                <img src="{{ Auth::user()->photo ?? 'https://ui-avatars.com/api/?name='.urlencode(Auth::user()->name).'&background=random' }}" class="w-full h-full object-cover">
            </div>
            <div class="flex-1">
                <textarea name="content" rows="2" placeholder="Berikan dukungan atau tanggapan..." required class="w-full bg-transparent border-none outline-none text-slate-600 placeholder-slate-400 font-medium resize-none focus:ring-0"></textarea>
                <div class="flex justify-end mt-2">
                    <button type="submit" class="bg-purple-600 text-white px-6 py-1.5 rounded-lg font-bold text-xs hover:bg-purple-700 transition-colors">
                        Kirim
                    </button>
                </div>
            </div>
        </form>

        <!-- Comments List -->
        <div id="comments-list" class="space-y-4">
        @if(empty($comments))
            <div class="text-center py-10 opacity-50">
                <i class="far fa-comments text-4xl text-slate-300 mb-3"></i>
                <p class="text-slate-400 text-sm font-medium">Belum ada tanggapan.</p>
            </div>
        @else
            @php
                $ownComments = [];
                $otherComments = [];
                foreach($comments as $c) {
                    if(($c['user_id'] ?? '') == Auth::id()) {
                        $ownComments[] = $c;
                    } else {
                        $otherComments[] = $c;
                    }
                }
            @endphp

            <!-- Own Comments Group -->
            @if(count($ownComments) > 0)
                <div x-data="{ showAllOwn: false }" class="mb-6 border-b border-slate-100 pb-6">
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-xs font-black text-slate-400 uppercase tracking-widest">Tanggapan Anda ({{ count($ownComments) }})</h4>
                        <span class="text-[10px] font-bold text-purple-500 bg-purple-50 px-2 py-0.5 rounded-md">Pinned</span>
                    </div>

                    <!-- First Own Comment -->
                    @php $comment = $ownComments[0]; @endphp
                    <div class="glass-card p-6 border-l-4 border-purple-500">
                        <div class="flex gap-4">
                            <div class="w-10 h-10 rounded-xl bg-slate-100 flex-shrink-0 overflow-hidden">
                                <img src="{{ $comment['user_photo'] ?? 'https://ui-avatars.com/api/?name='.urlencode($comment['user_name']).'&background=random' }}" class="w-full h-full object-cover">
                            </div>
                            <div class="flex-1">
                                <div class="flex justify-between items-start mb-2">
                                    <div class="flex items-center gap-2">
                                        <h5 class="font-bold text-slate-700 text-sm">{{ $comment['user_name'] }}</h5>
                                        <span class="px-1.5 py-0.5 rounded-md bg-purple-100 text-purple-600 text-[10px] font-bold border border-purple-200">You</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-bold text-slate-400">{{ \Carbon\Carbon::parse($comment['created_at'])->diffForHumans() }}</span>
                                        <form action="{{ route('interaction.comment.destroy', $comment['id']) }}" method="POST" onsubmit="return confirm('Hapus komentar ini?');">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-slate-300 hover:text-red-500 transition-colors text-xs" title="Hapus"><i class="fas fa-trash-alt"></i></button>
                                        </form>
                                    </div>
                                </div>
                                <div x-data="{ expanded: false }">
                                    <div class="text-slate-600 text-sm leading-relaxed" :class="expanded ? '' : 'line-clamp-3'">{{ $comment['content'] }}</div>
                                    @if(strlen($comment['content']) > 150)
                                    <button @click="expanded = !expanded" class="text-xs font-bold text-blue-500 mt-1 hover:underline focus:outline-none">
                                        <span x-show="!expanded">Read more</span><span x-show="expanded">Show less</span>
                                    </button>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Hidden Remaining Own Comments -->
                    @if(count($ownComments) > 1)
                        <div x-show="showAllOwn" class="mt-4 space-y-4" style="display: none;">
                            @foreach(array_slice($ownComments, 1) as $comment)
                                <div class="glass-card p-6 border-l-4 border-purple-300 opacity-90">
                                    <div class="flex gap-4">
                                        <div class="w-10 h-10 rounded-xl bg-slate-100 flex-shrink-0 overflow-hidden">
                                            <img src="{{ $comment['user_photo'] ?? 'https://ui-avatars.com/api/?name='.urlencode($comment['user_name']).'&background=random' }}" class="w-full h-full object-cover">
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex justify-between items-start mb-2">
                                                <div class="flex items-center gap-2">
                                                    <h5 class="font-bold text-slate-700 text-sm">{{ $comment['user_name'] }}</h5>
                                                    <span class="px-1.5 py-0.5 rounded-md bg-purple-100 text-purple-600 text-[10px] font-bold border border-purple-200">You</span>
                                                </div>
                                                <div class="flex items-center gap-2">
                                                    <span class="text-[10px] font-bold text-slate-400">{{ \Carbon\Carbon::parse($comment['created_at'])->diffForHumans() }}</span>
                                                    <form action="{{ route('interaction.comment.destroy', $comment['id']) }}" method="POST" onsubmit="return confirm('Hapus komentar ini?');">
                                                        @csrf @method('DELETE')
                                                        <button type="submit" class="text-slate-300 hover:text-red-500 transition-colors text-xs" title="Hapus"><i class="fas fa-trash-alt"></i></button>
                                                    </form>
                                                </div>
                                            </div>
                                            <div x-data="{ expanded: false }">
                                                <div class="text-slate-600 text-sm leading-relaxed" :class="expanded ? '' : 'line-clamp-3'">{{ $comment['content'] }}</div>
                                                @if(strlen($comment['content']) > 150)
                                                <button @click="expanded = !expanded" class="text-xs font-bold text-blue-500 mt-1 hover:underline focus:outline-none">
                                                    <span x-show="!expanded">Read more</span><span x-show="expanded">Show less</span>
                                                </button>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <button @click="showAllOwn = !showAllOwn" class="mt-4 text-xs font-bold text-purple-500 hover:text-purple-700 flex items-center gap-2 transition-colors w-full justify-center py-2 bg-purple-50 rounded-xl">
                            <i class="fas" :class="showAllOwn ? 'fa-chevron-up' : 'fa-chevron-down'"></i>
                            <span x-text="showAllOwn ? 'Sembunyikan tanggapan lainnya' : 'Lihat {{ count($ownComments) - 1 }} tanggapan Anda lainnya'"></span>
                        </button>
                    @endif
                </div>
            @endif

            <!-- Other Comments -->
            @foreach($otherComments as $comment)
                <div class="glass-card p-6">
                    <div class="flex gap-4">
                        <div class="w-10 h-10 rounded-xl bg-slate-100 flex-shrink-0 overflow-hidden">
                            <img src="{{ $comment['user_photo'] ?? 'https://ui-avatars.com/api/?name='.urlencode($comment['user_name']).'&background=random' }}" class="w-full h-full object-cover">
                        </div>
                        <div class="flex-1">
                            <div class="flex justify-between items-start mb-2">
                                <div class="flex items-center gap-2">
                                    <h5 class="font-bold text-slate-700 text-sm">{{ $comment['user_name'] }}</h5>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] font-bold text-slate-400">{{ \Carbon\Carbon::parse($comment['created_at'])->diffForHumans() }}</span>
                                </div>
                            </div>
                            
                            <div x-data="{ expanded: false }">
                                <div class="text-slate-600 text-sm leading-relaxed" :class="expanded ? '' : 'line-clamp-3'">
                                    {{ $comment['content'] }}
                                </div>
                                @if(strlen($comment['content']) > 150)
                                <button @click="expanded = !expanded" class="text-xs font-bold text-blue-500 mt-1 hover:underline focus:outline-none">
                                    <span x-show="!expanded">Read more</span>
                                    <span x-show="expanded">Show less</span>
                                </button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        @endif
        </div>
    </div>
</div>
@endsection
