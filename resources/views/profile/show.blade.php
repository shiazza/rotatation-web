@extends('layouts.app')

@section('title', 'Profile')
@section('page-title', 'My Profile')

@section('content')
<div class="animate-fade-in max-w-4xl mx-auto">
    <!-- Header Profile -->
    <div class="glass-card overflow-hidden mb-8 relative">
        <div class="h-48 bg-gradient-to-r from-blue-400 to-purple-500 relative">
            <div class="absolute inset-0 bg-black/10"></div>
        </div>
        <div class="px-8 pb-8">
            <div class="flex flex-col md:flex-row items-start md:items-end -mt-16 gap-6">
                <div class="relative group">
                    <img src="{{ $user->photo ?? 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=0D8ABC&color=fff' }}" 
                         class="w-32 h-32 rounded-full border-4 border-white shadow-lg object-cover bg-white">
                    <div class="absolute inset-0 rounded-full bg-black/30 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity cursor-pointer" onclick="document.getElementById('photoInput').click()">
                        <i class="fas fa-camera text-white text-2xl"></i>
                    </div>
                </div>
                
                <div class="flex-1 mb-2">
                    <h2 class="text-3xl font-black text-slate-800">{{ $user->name }}</h2>
                    <p class="text-slate-500 font-medium">
                        {{ $user->email }} 
                        <span class="mx-2">•</span> 
                        <span class="text-blue-500 font-bold uppercase text-xs tracking-wider">{{ $user->role ?? 'Member' }}</span>
                    </p>
                    @if($user->bio)
                        <p class="mt-2 text-slate-600 italic">"{{ $user->bio }}"</p>
                    @else
                        <p class="mt-2 text-slate-400 text-sm italic">Belum ada bio.</p>
                    @endif
                </div>

                <div class="flex gap-3 mb-2">
                    <a href="{{ route('profile.edit') }}" class="px-6 py-2.5 rounded-xl bg-slate-100 text-slate-600 font-bold text-sm hover:bg-slate-200 transition-colors flex items-center gap-2">
                        <i class="fas fa-edit"></i> Edit Profile
                    </a>
                </div>
            </div>

            <!-- Stats -->
            <div class="grid grid-cols-3 gap-4 mt-8 pt-8 border-t border-slate-100">
                <div class="text-center">
                    <h3 class="text-2xl font-black text-slate-800">{{ count($posts) }}</h3>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Feed Posts</p>
                </div>
                <div class="text-center border-l border-slate-100">
                    <h3 class="text-2xl font-black text-purple-600">{{ count($curhats) }}</h3>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Curhats</p>
                </div>
                <div class="text-center border-l border-slate-100">
                    <h3 class="text-2xl font-black text-green-500">0</h3>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Supports</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tabs Content -->
    <div x-data="{ tab: 'posts' }">
        <div class="flex gap-4 mb-6 border-b border-slate-200/60 pb-1">
            <button @click="tab = 'posts'" 
                :class="tab === 'posts' ? 'text-blue-600 border-b-2 border-blue-600' : 'text-slate-400 hover:text-slate-600'"
                class="pb-3 px-4 font-bold text-sm transition-colors">
                Community Posts
            </button>
            <button @click="tab = 'curhats'" 
                :class="tab === 'curhats' ? 'text-purple-600 border-b-2 border-purple-600' : 'text-slate-400 hover:text-slate-600'"
                class="pb-3 px-4 font-bold text-sm transition-colors">
                Curhat History
            </button>
        </div>

        <!-- Feed Posts -->
        <div x-show="tab === 'posts'" class="grid gap-6 animate-fade-in">
            @forelse($posts as $post)
                <div class="glass-card p-6 flex gap-4 cursor-pointer hover:bg-white/60 transition-all" onclick="window.location.href='{{ route('community.show', $post['id']) }}'">
                    <div class="w-12 h-12 rounded-xl bg-blue-100 flex items-center justify-center text-blue-600 font-bold text-lg flex-shrink-0">
                        {{ substr($user->name, 0, 1) }}
                    </div>
                    <div class="flex-1">
                        <div class="flex justify-between items-start mb-2">
                            <div>
                                <h4 class="font-bold text-slate-800">{{ $user->name }}</h4>
                                <span class="text-xs text-slate-400">{{ \Carbon\Carbon::parse($post['created_at'])->format('d M Y, H:i') }}</span>
                            </div>
                        </div>
                        <div class="text-slate-600 mb-4 line-clamp-3">
                            <x-formatted-text :content="$post['content']" />
                        </div>
                        @if(isset($post['image_url']))
                            <img src="{{ asset('storage/'.$post['image_url']) }}" class="rounded-2xl w-full h-64 object-cover mb-4">
                        @endif
                        <div class="flex items-center gap-6 text-slate-400 text-sm font-bold">
                            <span class="flex items-center gap-2"><i class="far fa-heart text-pink-400"></i> {{ $post['likes_count'] ?? 0 }}</span>
                            <span class="flex items-center gap-2"><i class="fas fa-hand-holding-heart text-amber-500"></i> {{ $post['supports_count'] ?? 0 }}</span>
                            <span class="flex items-center gap-2"><i class="far fa-comment text-blue-400"></i> {{ $post['comments_count'] ?? 0 }}</span>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-12 opacity-50">
                    <i class="fas fa-wind text-4xl text-slate-300 mb-3"></i>
                    <p class="font-medium text-slate-400">Belum ada postingan feed.</p>
                </div>
            @endforelse
        </div>

        <!-- Curhats -->
        <div x-show="tab === 'curhats'" style="display: none;" class="grid gap-6 animate-fade-in">
            @forelse($curhats as $curhat)
                <div class="glass-card p-6 border-l-4 border-purple-400">
                    <div class="flex justify-between items-center mb-3">
                        <span class="px-3 py-1 rounded-full bg-purple-50 text-purple-600 text-xs font-bold uppercase tracking-wider">
                            {{ $curhat['mood'] ?? 'Neutral' }}
                        </span>
                        <span class="text-xs text-slate-400 font-bold">{{ \Carbon\Carbon::parse($curhat['created_at'])->format('d M Y') }}</span>
                    </div>
                    <div class="text-slate-700 font-medium mb-4 line-clamp-3">
                        <x-formatted-text :content="$curhat['content']" />
                    </div>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-4 text-xs font-bold text-slate-400 uppercase tracking-widest">
                            <span><i class="fas fa-heart text-pink-400 mr-1"></i> {{ $curhat['supports_count'] ?? ($curhat['likes_count'] ?? 0) }} Support</span>
                            <span><i class="far fa-comment text-slate-400 mr-1"></i> {{ $curhat['comments_count'] ?? 0 }}</span>
                        </div>
                        <a href="{{ route('curhat.show', $curhat['id']) }}" class="text-purple-600 hover:text-purple-700 text-xs font-black uppercase tracking-wider hover:underline">
                            Lihat Detail &rarr;
                        </a>
                    </div>
                </div>
            @empty
                <div class="text-center py-12 opacity-50">
                    <i class="fas fa-moon text-4xl text-slate-300 mb-3"></i>
                    <p class="font-medium text-slate-400">Belum ada curhat.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>

<!-- Simple Alpine for Tabs -->
<script src="//unpkg.com/alpinejs" defer></script>
@endsection
