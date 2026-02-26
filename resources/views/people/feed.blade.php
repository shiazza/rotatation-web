@extends('layouts.app')
@section('title', 'Community')
@section('page-title', 'Community Hub')

@section('content')
<div class="grid grid-cols-1 lg:grid-cols-3 gap-8 animate-fade-in">
    <!-- LEFT: FEED -->
    <div class="lg:col-span-2 space-y-6">
    <!-- CREATE POST BUTTON -->
    <div class="glass-card p-6 mb-8 flex items-center gap-4 cursor-pointer hover:bg-white/60 transition-all" onclick="document.getElementById('postModal').classList.remove('hidden')">
        <div class="w-12 h-12 rounded-2xl bg-blue-100 flex items-center justify-center text-blue-600 font-black text-xl shadow-sm flex-shrink-0">
            <i class="fas fa-pen-nib"></i>
        </div>
        <div class="flex-1">
            <input type="text" readonly placeholder="Share your project updates or ask for help..." 
                class="w-full bg-transparent border-none outline-none text-slate-700 placeholder-slate-400 font-medium cursor-pointer">
        </div>
        <button class="bg-blue-600 text-white px-6 py-2 rounded-xl font-bold text-sm shadow-lg shadow-blue-200">
            Post
        </button>
    </div>

    @foreach($posts as $post)
    <div class="glass-card p-8 hover:bg-white/70 transition-all cursor-pointer group" onclick="window.location.href='{{ route('community.show', $post['id']) }}'">
        <div class="flex items-center gap-4 mb-6">
            <div class="w-12 h-12 rounded-2xl bg-blue-100 flex items-center justify-center text-blue-600 font-black text-xl shadow-sm">
                {{ substr($post['user'], 0, 1) }}
            </div>
            <div>
                <h4 class="font-black text-slate-800 tracking-tight">{{ $post['user'] }}</h4>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">{{ \Carbon\Carbon::parse($post['created_at'])->diffForHumans() }}</p>
            </div>
            <i class="fas fa-share-nodes ml-auto text-slate-300 hover:text-blue-500 transition-colors z-10" onclick="event.stopPropagation()"></i>
        </div>

        <div class="mb-6 text-slate-700 font-medium line-clamp-3">
            <x-formatted-text :content="$post['content']" />
        </div>
        <span class="text-xs font-bold text-blue-500 mt-2 inline-block group-hover:underline">Read more &rarr;</span>
        
        @if(isset($post['image_url']))
        <div class="mb-6 rounded-2xl overflow-hidden shadow-sm">
            <img src="{{ $post['image_url'] }}" alt="Post Image" class="w-full h-auto object-cover">
        </div>
        @endif

        <div class="flex gap-2 mb-8 flex-wrap">
            @foreach($post['tags'] as $tag)
                <span class="text-[10px] font-black text-blue-500 uppercase tracking-widest bg-blue-50 px-3 py-1 rounded-lg">
                    #{{ $tag }}
                </span>
            @endforeach
        </div>

        <div class="flex items-center gap-6 pt-6 border-t border-slate-100">
            <!-- Like -->
            <form action="{{ route('interaction.like') }}" method="POST" onclick="event.stopPropagation()" class="ajax-interaction-form">
                @csrf
                <input type="hidden" name="target_type" value="community_post">
                <input type="hidden" name="target_id" value="{{ $post['id'] }}">
                <button type="submit" class="flex items-center gap-2 text-slate-400 hover:text-pink-500 transition-colors font-bold text-sm">
                    <i class="far fa-heart text-lg"></i> {{ $post['likes'] }}
                </button>
            </form>

            <!-- Comment -->
            <button class="flex items-center gap-2 text-slate-400 hover:text-blue-500 transition-colors font-bold text-sm" onclick="event.stopPropagation(); window.location.href='{{ route('community.show', $post['id']) }}'">
                <i class="far fa-comment-dots text-lg"></i> {{ $post['comments'] }}
            </button>

            <!-- Support -->
            <form action="{{ route('interaction.support') }}" method="POST" onclick="event.stopPropagation()" class="ml-auto ajax-interaction-form">
                @csrf
                <input type="hidden" name="target_type" value="community_post">
                <input type="hidden" name="target_id" value="{{ $post['id'] }}">
                <button type="submit" class="flex items-center gap-2 text-slate-400 hover:text-amber-500 transition-colors font-bold text-sm">
                    <i class="fas fa-hand-holding-heart text-lg"></i> {{ $post['supports'] ?? 0 }}
                </button>
            </form>
        </div>
    </div>
    @endforeach
</div>

<!-- POST MODAL -->
<div id="postModal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="document.getElementById('postModal').classList.add('hidden')"></div>
    <div class="absolute inset-0 flex items-center justify-center p-4">
        <form action="{{ route('community.store') }}" method="POST" enctype="multipart/form-data" class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl overflow-hidden transform transition-all animate-fade-in-up">
            @csrf
            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                <h3 class="font-black text-slate-800 text-lg">Create New Post</h3>
                <button type="button" onclick="document.getElementById('postModal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600 transition-colors">
                    <i class="fas fa-times text-xl"></i>
                </button>
            </div>
            
            <div class="p-6 space-y-4">
                <textarea name="content" rows="6" placeholder="What's on your mind?&#10;- Use '- ' for list&#10;## Heading, *Bold*, _Italic_, +Underline+, #Tag" required
                    class="w-full bg-slate-50 border border-slate-200 rounded-2xl p-4 text-slate-700 placeholder-slate-400 outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-200 transition-all font-medium resize-none"></textarea>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-widest mb-2">Hashtags</label>
                        <input type="text" name="tags" placeholder="flutter, design, help (comma separated)"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl p-3 text-sm font-bold text-slate-700 outline-none focus:border-blue-500 transition-all">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-400 uppercase tracking-widest mb-2">Image</label>
                        <input type="file" name="image" accept="image/*"
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2 text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-600 hover:file:bg-blue-100 transition-all">
                    </div>
                </div>

                <div class="bg-blue-50/50 rounded-xl p-4">
                    <p class="text-xs font-bold text-blue-400 uppercase tracking-widest mb-2">Formatting Guide</p>
                    <div class="grid grid-cols-2 gap-2 text-xs text-slate-600 font-medium">
                        <span><code>## Heading</code> &rarr; Large Title</span>
                        <span><code>- List</code> &rarr; Todo List</span>
                        <span><code>*Bold*</code> &rarr; <b>Bold Text</b></span>
                        <span><code>_Italic_</code> &rarr; <i>Italic Text</i></span>
                        <span><code>+Underline+</code> &rarr; <u>Underline</u></span>
                        <span><code>#Tag</code> &rarr; <span class="bg-blue-100 text-blue-600 px-1 rounded">Tag</span></span>
                    </div>
                </div>
            </div>

            <div class="p-6 border-t border-slate-100 flex justify-end gap-3 bg-slate-50/50">
                <button type="button" onclick="document.getElementById('postModal').classList.add('hidden')" class="px-6 py-2.5 rounded-xl font-bold text-slate-500 hover:bg-slate-100 transition-colors">
                    Cancel
                </button>
                <button type="submit" class="bg-blue-600 text-white px-8 py-2.5 rounded-xl font-bold hover:bg-blue-700 transition-colors shadow-lg shadow-blue-200">
                    Publish Post
                </button>
            </div>
        </form>
    </div>
</div>

    <!-- RIGHT: DISCOVERY -->
    <div class="space-y-8">
        <section>
            <h3 class="text-[11px] font-black text-slate-400 uppercase tracking-[0.2em] mb-4">Trending Hashtags</h3>
            <div class="glass-card p-6 space-y-3">
                @if(isset($trendingTags) && count($trendingTags) > 0)
                    @foreach($trendingTags as $index => $tag)
                    <a href="{{ route('community-feed', ['tag' => $tag]) }}" class="flex items-center gap-4 group cursor-pointer hover:bg-slate-50 p-2 rounded-xl transition-colors">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 flex items-center justify-center text-blue-500 font-black text-xs transition-transform group-hover:scale-110">
                            #{{ $index + 1 }}
                        </div>
                        <div class="flex-1">
                            <p class="text-sm font-black text-slate-700 leading-tight">#{{ $tag }}</p>
                            <p class="text-[10px] font-bold text-slate-400 uppercase">View Posts</p>
                        </div>
                        <i class="fas fa-chevron-right text-slate-300 text-xs group-hover:text-blue-400 transition-colors"></i>
                    </a>
                    @endforeach
                @else
                    <div class="text-center py-4">
                        <p class="text-xs font-bold text-slate-400">No trending tags yet.</p>
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>
@endsection