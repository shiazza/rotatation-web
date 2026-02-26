<!-- filepath: resources/views/notes/create.blade.php -->
@extends('layouts.app')

@section('title', 'Catatan Baru')
@section('page-title', 'Buat Catatan Baru')

@section('content')
<div class="max-w-4xl mx-auto">
    <form action="{{ route('notes.store') }}" method="POST" class="bg-white rounded-lg shadow p-8">
        @csrf

        <div class="mb-6">
            <label for="title" class="block text-sm font-semibold text-gray-700 mb-2">Judul Catatan</label>
            <input type="text" id="title" name="title" placeholder="Masukkan judul catatan..." 
                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('title') border-red-500 @enderror"
                value="{{ old('title') }}">
            @error('title') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="mb-6">
            <label for="content" class="block text-sm font-semibold text-gray-700 mb-2">Isi Catatan</label>
            <textarea id="content" name="content" rows="12" placeholder="Tulis catatan Anda di sini...&#10;- Gunakan '- ' untuk To-do list&#10;## untuk Judul Besar&#10;*Tebal*, _Miring_, +Garis Bawah+, #Tag" 
                class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 @error('content') border-red-500 @enderror font-mono">{{ old('content') }}</textarea>
            @error('content') <p class="text-red-500 text-sm mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div>
                <label for="tags" class="block text-sm font-semibold text-gray-700 mb-2">Tag (pisahkan dengan koma)</label>
                <input type="text" id="tags" name="tags" placeholder="Pelajaran, Ide, To-do..." 
                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
                    value="{{ old('tags') }}">
                <p class="text-xs text-gray-500 mt-1">Contoh: Matematika, Penting, Review</p>
            </div>

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Pilih Warna</label>
                <div class="flex gap-3">
                    @foreach(['blue', 'green', 'yellow', 'pink', 'purple'] as $col)
                        <input type="radio" id="color_{{ $col }}" name="color" value="{{ $col }}" 
                            class="hidden" {{ old('color', 'blue') == $col ? 'checked' : '' }}>
                        <label for="color_{{ $col }}" class="w-10 h-10 rounded cursor-pointer border-4 transition hover:scale-110"
                            style="background-color: {{ match($col) {
                                'blue' => '#3b82f6',
                                'green' => '#10b981',
                                'yellow' => '#fbbf24',
                                'pink' => '#ec4899',
                                'purple' => '#9333ea',
                            } }}; border-color: {{ old('color', 'blue') == $col ? '#000' : 'transparent' }}">
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Extra Features Section -->
        <div class="mb-6 border-t pt-6">
            <h3 class="text-sm font-black text-slate-400 uppercase tracking-widest mb-4">Fitur Tambahan</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Task Properties -->
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <h4 class="font-bold text-slate-700 mb-3 flex items-center gap-2">
                        <i class="fas fa-tasks text-blue-500"></i> Task Properties
                    </h4>
                    
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Due Date</label>
                            <input type="date" name="due_date" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" value="{{ old('due_date') }}">
                        </div>
                        
                        <div class="flex items-center gap-2 mt-4">
                            <input type="checkbox" id="is_urgent" name="is_urgent" value="1" class="w-4 h-4 text-red-600 rounded focus:ring-red-500" {{ old('is_urgent') ? 'checked' : '' }}>
                            <label for="is_urgent" class="text-sm font-bold text-red-500 cursor-pointer">Tandai sebagai Urgent!</label>
                        </div>
                    </div>
                </div>

                <!-- Finance Tracker -->
                <div class="bg-slate-50 p-4 rounded-xl border border-slate-200">
                    <h4 class="font-bold text-slate-700 mb-3 flex items-center gap-2">
                        <i class="fas fa-wallet text-emerald-500"></i> Finance
                    </h4>
                    
                    <div class="space-y-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Nominal (Rp)</label>
                            <input type="number" name="nominal" placeholder="0" class="w-full px-3 py-2 border border-slate-200 rounded-lg text-sm" value="{{ old('nominal') }}">
                        </div>
                        
                        <div>
                            <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Type</label>
                            <div class="flex gap-2">
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="finance_type" value="income" class="peer hidden" {{ old('finance_type') == 'income' ? 'checked' : '' }}>
                                    <div class="text-center py-2 rounded-lg border border-slate-200 text-slate-500 text-xs font-bold peer-checked:bg-emerald-100 peer-checked:text-emerald-600 peer-checked:border-emerald-200 transition-all">
                                        Income
                                    </div>
                                </label>
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="finance_type" value="expense" class="peer hidden" {{ old('finance_type') == 'expense' ? 'checked' : '' }}>
                                    <div class="text-center py-2 rounded-lg border border-slate-200 text-slate-500 text-xs font-bold peer-checked:bg-red-100 peer-checked:text-red-600 peer-checked:border-red-200 transition-all">
                                        Expense
                                    </div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


        </div>


        <div class="flex justify-end gap-3 border-t pt-6">
            <a href="{{ route('notes.index') }}" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50 transition">Batal</a>
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition flex items-center gap-2">
                <i class="fas fa-save"></i> Simpan Catatan
            </button>
        </div>
    </form>
</div>
@endsection