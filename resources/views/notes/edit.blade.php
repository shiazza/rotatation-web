@extends('layouts.app')

@section('title', 'Edit Catatan')
@section('page-title', 'Edit Catatan')

@section('content')
<div class="max-w-4xl mx-auto animate-fade-in">
    <div class="mb-6">
        <a href="{{ route('notes.show', $note['id']) }}" class="inline-flex items-center gap-2 text-slate-500 hover:text-blue-600 transition-colors font-bold text-sm">
            <i class="fas fa-arrow-left"></i> Batal Edit
        </a>
    </div>

    <form action="{{ route('notes.update', $note['id']) }}" method="POST" class="bg-white rounded-3xl shadow-xl p-8 md:p-10">
        @csrf
        @method('PUT')

        @php
            $meta = is_string($note['metadata'] ?? []) ? json_decode($note['metadata'], true) : ($note['metadata'] ?? []);
            $currentTags = implode(', ', $meta['tags'] ?? []);
            $currentColor = $meta['color'] ?? 'blue';
        @endphp

        <div class="mb-8">
            <label for="title" class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Judul Catatan</label>
            <input type="text" id="title" name="title" placeholder="Masukkan judul catatan..." 
                class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-xl focus:outline-none focus:border-blue-500 focus:bg-white transition-all font-bold text-lg text-slate-700 placeholder-slate-400 @error('title') border-red-500 @enderror"
                value="{{ old('title', $note['title']) }}">
            @error('title') <p class="text-red-500 text-xs font-bold mt-2">{{ $message }}</p> @enderror
        </div>

        <div class="mb-8">
            <label for="content" class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Isi Catatan</label>
            <textarea id="content" name="content" rows="12" placeholder="Tulis catatan Anda di sini...&#10;- Gunakan '- ' untuk To-do list&#10;## untuk Judul Besar&#10;*Tebal*, _Miring_, +Garis Bawah+, #Tag" 
                class="w-full px-5 py-4 bg-slate-50 border-2 border-slate-100 rounded-xl focus:outline-none focus:border-blue-500 focus:bg-white transition-all text-slate-600 font-medium leading-relaxed resize-none @error('content') border-red-500 @enderror">{{ old('content', $note['content']) }}</textarea>
            @error('content') <p class="text-red-500 text-xs font-bold mt-2">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8 mb-8">
            <div>
                <label for="tags" class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Tags</label>
                <input type="text" id="tags" name="tags" placeholder="Pelajaran, Ide, To-do (pisahkan koma)" 
                    class="w-full px-5 py-3 bg-slate-50 border-2 border-slate-100 rounded-xl focus:outline-none focus:border-blue-500 focus:bg-white transition-all text-sm font-bold text-slate-700"
                    value="{{ old('tags', $currentTags) }}">
            </div>

            <div>
                <label class="block text-xs font-black text-slate-400 uppercase tracking-widest mb-3">Warna Label</label>
                <div class="flex gap-4">
                    @foreach(['blue', 'green', 'yellow', 'pink', 'purple'] as $col)
                        <label class="cursor-pointer group relative">
                            <input type="radio" name="color" value="{{ $col }}" class="peer hidden" {{ old('color', $currentColor) == $col ? 'checked' : '' }}>
                            <div class="w-10 h-10 rounded-xl bg-{{ $col }}-500 border-4 border-transparent peer-checked:border-slate-800 peer-checked:scale-110 transition-all shadow-sm hover:scale-105"></div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        @php
            $currentDueDate = $meta['due_date'] ?? '';
            $isUrgent = $meta['is_urgent'] ?? false;
            $currentNominal = $meta['nominal'] ?? '';
            $currentFinanceType = $meta['finance_type'] ?? '';
            
            $todoList = '';
            if (isset($meta['todos']) && is_array($meta['todos'])) {
                foreach ($meta['todos'] as $todo) {
                    $todoList .= $todo['text'] . "\n";
                }
            }
        @endphp

        <!-- Extra Features Section -->
        <div class="mb-8 border-t border-slate-100 pt-8">
            <h3 class="text-xs font-black text-slate-400 uppercase tracking-widest mb-6">Fitur Tambahan</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <!-- Task Properties -->
                <div class="bg-slate-50 p-6 rounded-2xl border-2 border-slate-100">
                    <h4 class="font-bold text-slate-700 mb-4 flex items-center gap-2">
                        <i class="fas fa-tasks text-blue-500"></i> Task Properties
                    </h4>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Due Date</label>
                            <input type="date" name="due_date" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm font-bold text-slate-700" value="{{ old('due_date', $currentDueDate) }}">
                        </div>
                        
                        <div class="flex items-center gap-3 mt-4">
                            <input type="checkbox" id="is_urgent" name="is_urgent" value="1" class="w-5 h-5 text-red-600 rounded-lg border-slate-300 focus:ring-red-500 transition-all" {{ old('is_urgent', $isUrgent) ? 'checked' : '' }}>
                            <label for="is_urgent" class="text-sm font-bold text-red-500 cursor-pointer">Tandai sebagai Urgent!</label>
                        </div>
                    </div>
                </div>

                <!-- Finance Tracker -->
                <div class="bg-slate-50 p-6 rounded-2xl border-2 border-slate-100">
                    <h4 class="font-bold text-slate-700 mb-4 flex items-center gap-2">
                        <i class="fas fa-wallet text-emerald-500"></i> Finance
                    </h4>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Nominal (Rp)</label>
                            <input type="number" name="nominal" placeholder="0" class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl text-sm font-bold text-slate-700" value="{{ old('nominal', $currentNominal) }}">
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold text-slate-400 uppercase mb-2">Type</label>
                            <div class="flex gap-3">
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="finance_type" value="income" class="peer hidden" {{ old('finance_type', $currentFinanceType) == 'income' ? 'checked' : '' }}>
                                    <div class="text-center py-3 rounded-xl border-2 border-slate-200 text-slate-400 text-xs font-black uppercase tracking-widest peer-checked:bg-emerald-50 peer-checked:text-emerald-500 peer-checked:border-emerald-200 transition-all">
                                        Income
                                    </div>
                                </label>
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="finance_type" value="expense" class="peer hidden" {{ old('finance_type', $currentFinanceType) == 'expense' ? 'checked' : '' }}>
                                    <div class="text-center py-3 rounded-xl border-2 border-slate-200 text-slate-400 text-xs font-black uppercase tracking-widest peer-checked:bg-red-50 peer-checked:text-red-500 peer-checked:border-red-200 transition-all">
                                        Expense
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


        </div>

        <div class="flex justify-end pt-8 border-t border-slate-100">
            <button type="submit" class="px-8 py-3 bg-blue-600 text-white rounded-xl font-bold hover:bg-blue-700 transition-all shadow-lg shadow-blue-200 flex items-center gap-3">
                <i class="fas fa-save"></i> Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection
