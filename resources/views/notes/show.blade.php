@extends('layouts.app')

@section('title', 'Detail Catatan')
@section('page-title', 'Lihat Catatan')

@section('content')
<div class="max-w-4xl mx-auto animate-fade-in">
    <div class="flex items-center justify-between mb-6">
        <a href="{{ route('notes.index') }}" class="inline-flex items-center gap-2 text-slate-500 hover:text-blue-600 transition-colors font-bold text-sm">
            <i class="fas fa-arrow-left"></i> Kembali ke Daftar
        </a>
        <div class="flex gap-3">
            <a href="{{ route('notes.edit', $note['id']) }}" class="px-4 py-2 bg-amber-100 text-amber-600 rounded-lg text-sm font-bold hover:bg-amber-200 transition-colors flex items-center gap-2">
                <i class="fas fa-edit"></i> Edit
            </a>
            <form action="{{ route('notes.destroy', $note['id']) }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus catatan ini?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="px-4 py-2 bg-red-100 text-red-600 rounded-lg text-sm font-bold hover:bg-red-200 transition-colors flex items-center gap-2">
                    <i class="fas fa-trash-alt"></i> Hapus
                </button>
            </form>
        </div>
    </div>

    <div class="glass-card p-8 md:p-12 relative overflow-hidden min-h-[500px]">
        @php
            $meta = is_string($note['metadata'] ?? []) ? json_decode($note['metadata'], true) : ($note['metadata'] ?? []);
            $tags = $meta['tags'] ?? [];
            $color = $meta['color'] ?? 'blue';
            $dueDate = $meta['due_date'] ?? null;
            $isUrgent = $meta['is_urgent'] ?? false;
            $nominal = $meta['nominal'] ?? null;
            $financeType = $meta['finance_type'] ?? null;
            $todos = $meta['todos'] ?? [];
        @endphp

        <!-- Decorative Top Border based on color -->
        <div class="absolute top-0 left-0 w-full h-2 bg-{{ $color }}-500"></div>

        <!-- Meta Header -->
        <div class="mb-6 flex justify-between items-start">
            <div class="flex-1">
                <h1 class="text-3xl font-black text-slate-800 mb-2">{{ $note['title'] }}</h1>
                <div class="flex flex-wrap items-center gap-4 text-xs font-bold text-slate-400 uppercase tracking-widest">
                    <span><i class="far fa-clock mr-1"></i> {{ date('d M Y, H:i', strtotime($note['created_at'])) }}</span>
                    <span><i class="far fa-folder mr-1"></i> {{ $note['folder_name'] ?? 'Inbox' }}</span>
                    
                    @if($dueDate)
                        <span class="text-{{ $isUrgent ? 'red' : 'blue' }}-500">
                            <i class="far fa-calendar-alt mr-1"></i> Due: {{ date('d M Y', strtotime($dueDate)) }}
                        </span>
                    @endif
                </div>
            </div>
            
            @if($isUrgent)
                <div class="bg-red-100 text-red-600 px-3 py-1 rounded-full text-xs font-black uppercase tracking-widest animate-pulse">
                    Urgent!
                </div>
            @endif
        </div>

        @if(!empty($tags))
        <div class="flex gap-2 mb-8 flex-wrap">
            @foreach($tags as $tag)
                <span class="text-[10px] font-black text-slate-500 bg-slate-100 px-3 py-1 rounded-lg">#{{ $tag }}</span>
            @endforeach
        </div>
        @endif

        <!-- Finance Info -->
        @if($nominal)
            <div class="mb-8 p-4 rounded-xl border-l-4 {{ $financeType == 'income' ? 'bg-emerald-50 border-emerald-500 text-emerald-700' : 'bg-red-50 border-red-500 text-red-700' }}">
                <div class="text-xs font-black uppercase tracking-widest opacity-70 mb-1">
                    {{ $financeType == 'income' ? 'Income Record' : 'Expense Record' }}
                </div>
                <div class="text-2xl font-black font-mono">
                    {{ $financeType == 'income' ? '+' : '-' }} Rp {{ number_format($nominal, 0, ',', '.') }}
                </div>
            </div>
        @endif

        <!-- Content -->
        <div class="prose prose-slate max-w-none prose-headings:font-black prose-a:text-blue-600 mb-8">
            <x-formatted-text :content="$note['content']" :todos="$todos" :noteId="$note['id']" />
        </div>
    </div>
</div>

<script>
    function toggleTodo(noteId, index, element) {
        const checkbox = element.querySelector('.checkbox-box');
        const text = element.querySelector('.todo-text');
        
        // Optimistic UI update
        const isDone = checkbox.classList.contains('bg-blue-500');
        const newState = !isDone;
        
        if (newState) {
            checkbox.classList.remove('bg-white');
            checkbox.classList.add('bg-blue-500', 'border-blue-500');
            checkbox.innerHTML = '<i class="fas fa-check text-xs"></i>';
            text.classList.add('line-through', 'text-slate-400');
        } else {
            checkbox.classList.add('bg-white');
            checkbox.classList.remove('bg-blue-500', 'border-blue-500');
            checkbox.innerHTML = '';
            text.classList.remove('line-through', 'text-slate-400');
        }
        
        // Send Request
        fetch(`/notes/${noteId}/todo/${index}`, {
            method: 'PUT',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ done: newState })
        })
        .then(response => response.json())
        .then(data => {
            if (!data.success) {
                // Revert if failed
                // alert('Failed to update todo');
                // location.reload();
                console.error('Failed to update todo');
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });
    }
</script>
@endsection
