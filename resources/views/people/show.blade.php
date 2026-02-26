@extends('layouts.app')

@section('title', 'Post Detail')
@section('page-title', 'Detail Postingan')

@section('content')
<div class="max-w-3xl mx-auto animate-fade-in">
    <!-- Back Button -->
    <a href="{{ route('community-feed') }}" class="inline-flex items-center gap-2 text-slate-500 hover:text-blue-600 transition-colors mb-6 font-bold text-sm">
        <i class="fas fa-arrow-left"></i> Back to Feed
    </a>

    @php
        $isLiked = $isLiked ?? false;
        $isSupported = $isSupported ?? false;
    @endphp

    <div class="glass-card p-8 md:p-10 relative overflow-hidden">
        <div class="flex items-center gap-4 mb-8">
            <div class="w-14 h-14 rounded-2xl bg-blue-100 flex items-center justify-center text-blue-600 font-black text-2xl shadow-sm">
                {{ substr($post['user'], 0, 1) }}
            </div>
            <div>
                <h4 class="font-black text-slate-800 text-xl tracking-tight">{{ $post['user'] }}</h4>
                <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest">{{ \Carbon\Carbon::parse($post['created_at'])->format('d M Y, H:i') }}</p>
            </div>
            <div class="ml-auto">
                @if(Auth::id() == ($post['user_id'] ?? ''))
                <form action="{{ route('community.destroy', $post['id']) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this post?');" class="inline-block">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="text-slate-300 hover:text-red-500 transition-colors" title="Delete Post">
                        <i class="fas fa-trash-alt text-xl"></i>
                    </button>
                </form>
                @else
                <button class="text-slate-300 hover:text-slate-600 transition-colors">
                    <i class="fas fa-ellipsis-h text-xl"></i>
                </button>
                @endif
            </div>
        </div>

        <div class="mb-8 text-lg leading-relaxed text-slate-700">
            <x-formatted-text :content="$post['content']" />
        </div>
        
        @if(isset($post['image_url']))
        <div class="mb-8 rounded-3xl overflow-hidden shadow-lg border border-slate-100">
            <img src="{{ $post['image_url'] }}" alt="Post Image" class="w-full h-auto object-cover">
        </div>
        @endif

        <div class="flex gap-2 mb-8 flex-wrap">
            @foreach($post['tags'] as $tag)
                <span class="text-[11px] font-black text-blue-500 uppercase tracking-widest bg-blue-50 px-3 py-1.5 rounded-lg hover:bg-blue-100 transition-colors cursor-pointer">
                    #{{ $tag }}
                </span>
            @endforeach
        </div>

        <div class="flex items-center gap-4 pt-8 border-t border-slate-100 flex-wrap">
            <!-- Like -->
            <form action="{{ route('interaction.like') }}" method="POST" class="ajax-interaction-form">
                @csrf
                <input type="hidden" name="target_type" value="community_post">
                <input type="hidden" name="target_id" value="{{ $post['id'] }}">
                <button type="submit" class="flex items-center gap-2 {{ $isLiked ? 'text-pink-500 bg-pink-50' : 'text-slate-500 bg-slate-50 hover:text-pink-500 hover:bg-pink-50' }} transition-colors font-bold text-sm px-4 py-2 rounded-xl">
                    <i class="{{ $isLiked ? 'fas' : 'far' }} fa-heart text-lg"></i> {{ $post['likes'] }} Likes
                </button>
            </form>

            <!-- Support -->
            <form action="{{ route('interaction.support') }}" method="POST" class="ajax-interaction-form">
                @csrf
                <input type="hidden" name="target_type" value="community_post">
                <input type="hidden" name="target_id" value="{{ $post['id'] }}">
                <button type="submit" class="flex items-center gap-2 {{ $isSupported ? 'text-amber-500 bg-amber-50' : 'text-slate-500 bg-slate-50 hover:text-amber-500 hover:bg-amber-50' }} transition-colors font-bold text-sm px-4 py-2 rounded-xl">
                    <i class="fas fa-hand-holding-heart text-lg"></i> {{ $post['supports'] ?? 0 }} Support
                </button>
            </form>

            <button class="flex items-center gap-2 text-slate-500 hover:text-blue-500 transition-colors font-bold text-sm bg-slate-50 px-4 py-2 rounded-xl hover:bg-blue-50">
                <i class="far fa-comment-dots text-lg"></i> {{ $post['comments'] }} Comments
            </button>
        </div>
    </div>

    <!-- Comments Section -->
    <div class="mt-8">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em]">Comments</h3>
            <div class="flex items-center gap-1 bg-slate-100 rounded-lg p-1">
                <a href="?sort=newest" class="px-3 py-1.5 rounded-md text-[10px] font-bold uppercase tracking-wider transition-all {{ ($currentSort ?? 'newest') == 'newest' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-400 hover:text-slate-600' }}">Newest</a>
                <a href="?sort=popular" class="px-3 py-1.5 rounded-md text-[10px] font-bold uppercase tracking-wider transition-all {{ ($currentSort ?? 'newest') == 'popular' ? 'bg-white text-blue-600 shadow-sm' : 'text-slate-400 hover:text-slate-600' }}">Popular</a>
            </div>
        </div>
        
        <!-- Comment Form -->
        <form action="{{ route('interaction.comment') }}" method="POST" class="glass-card p-6 mb-6 flex gap-4 ajax-comment-form">
            @csrf
            <input type="hidden" name="target_type" value="community_post">
            <input type="hidden" name="target_id" value="{{ $post['id'] }}">
            <div class="w-10 h-10 rounded-xl bg-slate-100 flex-shrink-0 overflow-hidden">
                <img src="{{ Auth::user()->photo ?? 'https://ui-avatars.com/api/?name='.urlencode(Auth::user()->name).'&background=random' }}" class="w-full h-full object-cover">
            </div>
            <div class="flex-1">
                <textarea name="content" rows="2" placeholder="Write a comment..." required class="w-full bg-transparent border-none outline-none text-slate-600 placeholder-slate-400 font-medium resize-none focus:ring-0"></textarea>
                <div class="flex justify-end mt-2">
                    <button type="submit" class="bg-blue-600 text-white px-6 py-1.5 rounded-lg font-bold text-xs hover:bg-blue-700 transition-colors">
                        Post Comment
                    </button>
                </div>
            </div>
        </form>

        <!-- Comments List -->
        <div id="comments-list" class="space-y-4">
            @if(empty($comments))
                <div class="text-center py-10 opacity-50">
                    <i class="far fa-comments text-4xl text-slate-300 mb-3"></i>
                    <p class="text-slate-400 text-sm font-medium">No comments yet. Be the first!</p>
                </div>
            @else
                @foreach($comments as $comment)
                    <div class="glass-card p-6 {{ Auth::id() == ($comment['user_id'] ?? '') ? 'own-comment' : '' }}">
                        <div class="flex gap-4">
                            <div class="w-10 h-10 rounded-xl bg-slate-100 flex-shrink-0 overflow-hidden">
                                <img src="{{ $comment['user_photo'] ?? 'https://ui-avatars.com/api/?name='.urlencode($comment['user_name']).'&background=random' }}" class="w-full h-full object-cover">
                            </div>
                            <div class="flex-1">
                                <div class="flex justify-between items-start mb-2">
                                    <div class="flex items-center gap-2">
                                        <h5 class="font-bold text-slate-700 text-sm">{{ $comment['user_name'] }}</h5>
                                        @if(Auth::id() == ($comment['user_id'] ?? ''))
                                            <span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-bold border border-slate-200">You</span>
                                        @endif
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] font-bold text-slate-400">{{ \Carbon\Carbon::parse($comment['created_at'])->diffForHumans() }}</span>
                                        @if(Auth::id() == ($comment['user_id'] ?? ''))
                                        <form action="{{ route('interaction.comment.destroy', $comment['id']) }}" method="POST" onsubmit="return confirm('Delete this comment?');" class="inline-block">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-slate-300 hover:text-red-500 transition-colors text-xs" title="Delete">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                        @endif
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
                                
                                <!-- Action Buttons -->
                                <div class="flex items-center gap-4 mt-3">
                                    <!-- Like Comment -->
                                    <form action="{{ route('interaction.like') }}" method="POST" class="ajax-interaction-form inline-block">
                                        @csrf
                                        <input type="hidden" name="target_type" value="comment">
                                        <input type="hidden" name="target_id" value="{{ $comment['id'] }}">
                                        <button type="submit" class="text-xs font-bold text-slate-400 hover:text-pink-500 flex items-center gap-1 transition-colors">
                                            <i class="far fa-heart"></i> {{ $comment['likes_count'] ?? 0 }}
                                        </button>
                                    </form>

                                    <!-- Reply Button -->
                                    <button onclick="document.getElementById('reply-form-{{ $comment['id'] }}').classList.toggle('hidden')" class="text-xs font-bold text-slate-400 hover:text-blue-500 flex items-center gap-1 transition-colors">
                                        <i class="far fa-comment-dots"></i> Reply
                                    </button>
                                </div>

                                <!-- Reply Form -->
                                <form id="reply-form-{{ $comment['id'] }}" action="{{ route('interaction.comment') }}" method="POST" class="hidden mt-4 bg-slate-50 p-4 rounded-xl ajax-comment-form">
                                    @csrf
                                    <input type="hidden" name="target_type" value="community_post">
                                    <input type="hidden" name="target_id" value="{{ $post['id'] }}">
                                    <input type="hidden" name="parent_id" value="{{ $comment['id'] }}">
                                    <textarea name="content" rows="2" placeholder="Write a reply..." required class="w-full bg-white border border-slate-200 rounded-lg p-3 text-slate-600 placeholder-slate-400 text-sm focus:outline-none focus:border-blue-500 resize-none mb-2"></textarea>
                                    <div class="flex justify-end">
                                        <button type="submit" class="bg-blue-600 text-white px-4 py-1.5 rounded-lg font-bold text-xs hover:bg-blue-700 transition-colors">
                                            Reply
                                        </button>
                                    </div>
                                </form>

                                <!-- Nested Replies -->
                                @if(isset($comment['replies']) && count($comment['replies']) > 0)
                                <div class="mt-4 space-y-4 pl-4 border-l-2 border-slate-100">
                                    @foreach($comment['replies'] as $reply)
                                    <div class="flex gap-3">
                                        <div class="w-8 h-8 rounded-lg bg-slate-100 flex-shrink-0 overflow-hidden">
                                            <img src="{{ $reply['user_photo'] ?? 'https://ui-avatars.com/api/?name='.urlencode($reply['user_name']).'&background=random' }}" class="w-full h-full object-cover">
                                        </div>
                                        <div class="flex-1">
                                            <div class="flex justify-between items-start mb-1">
                                                <div class="flex items-center gap-2">
                                                    <h5 class="font-bold text-slate-700 text-xs">{{ $reply['user_name'] }}</h5>
                                                    @if(Auth::id() == ($reply['user_id'] ?? ''))
                                                        <span class="px-1.5 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-bold border border-slate-200">You</span>
                                                    @endif
                                                </div>
                                                <span class="text-[10px] font-bold text-slate-400">{{ \Carbon\Carbon::parse($reply['created_at'])->diffForHumans() }}</span>
                                            </div>
                                            <p class="text-slate-600 text-xs leading-relaxed mb-2">{{ $reply['content'] }}</p>
                                            
                                            <!-- Like Reply -->
                                            <form action="{{ route('interaction.like') }}" method="POST" class="ajax-interaction-form inline-block">
                                                @csrf
                                                <input type="hidden" name="target_type" value="comment">
                                                <input type="hidden" name="target_id" value="{{ $reply['id'] }}">
                                                <button type="submit" class="text-[10px] font-bold text-slate-400 hover:text-pink-500 flex items-center gap-1 transition-colors">
                                                    <i class="far fa-heart"></i> {{ $reply['likes_count'] ?? 0 }}
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </div>
</div>
@endsection

<!-- Script for grouping own comments -->
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const ownComments = document.querySelectorAll('.own-comment');
        if (ownComments.length > 1) {
            // Hide 2nd onwards
            for (let i = 1; i < ownComments.length; i++) {
                ownComments[i].classList.add('hidden');
            }
            
            // Create Toggle Button
            const container = document.createElement('div');
            container.className = 'text-center mt-2 mb-4';
            container.innerHTML = `
                <button id="btn-show-own" class="text-xs font-bold text-slate-500 bg-slate-100 px-4 py-2 rounded-full hover:bg-slate-200 transition-colors">
                    Show ${ownComments.length - 1} more comments from you
                </button>
            `;
            
            // Insert after the first own comment
            ownComments[0].insertAdjacentElement('afterend', container);
            
            const btn = container.querySelector('#btn-show-own');
            
            btn.addEventListener('click', () => {
                const isExpanded = btn.getAttribute('data-expanded') === 'true';
                
                if (isExpanded) {
                    for (let i = 1; i < ownComments.length; i++) {
                        ownComments[i].classList.add('hidden');
                    }
                    btn.textContent = `Show ${ownComments.length - 1} more comments from you`;
                    btn.setAttribute('data-expanded', 'false');
                    // Scroll back to first comment
                    ownComments[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else {
                    for (let i = 1; i < ownComments.length; i++) {
                        ownComments[i].classList.remove('hidden');
                    }
                    btn.textContent = `Show less`;
                    btn.setAttribute('data-expanded', 'true');
                }
            });
        }
    });
</script>
