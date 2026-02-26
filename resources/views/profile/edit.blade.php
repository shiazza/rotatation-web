@extends('layouts.app')

@section('title', 'Edit Profile')
@section('page-title', 'Edit Profile')

@section('content')
<div class="max-w-2xl mx-auto animate-fade-in">
    <a href="{{ route('profile.show') }}" class="inline-flex items-center gap-2 text-slate-500 hover:text-blue-600 transition-colors mb-6 font-bold text-sm">
        <i class="fas fa-arrow-left"></i> Kembali ke Profile
    </a>

    <div class="glass-card p-8">
        <h2 class="text-2xl font-black text-slate-800 mb-6">Edit Profile</h2>

        <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PATCH')

            <!-- Photo Upload -->
            <div class="mb-8 flex items-center gap-6">
                <img id="preview" src="{{ $user->photo ?? 'https://ui-avatars.com/api/?name='.urlencode($user->name).'&background=0D8ABC&color=fff' }}" 
                     class="w-20 h-20 rounded-full object-cover border-2 border-slate-200">
                <div>
                    <label class="block text-sm font-bold text-slate-700 mb-2">Profile Photo</label>
                    <input type="file" name="photo" accept="image/*" class="text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100 transition-colors"
                           onchange="document.getElementById('preview').src = window.URL.createObjectURL(this.files[0])">
                </div>
            </div>

            <!-- Name -->
            <div class="mb-6">
                <label class="block text-sm font-bold text-slate-700 mb-2">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                       class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-0 font-bold text-slate-700 transition-all">
                @error('name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <!-- Email -->
            <div class="mb-6">
                <label class="block text-sm font-bold text-slate-700 mb-2">Email Address</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                       class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-0 font-bold text-slate-700 transition-all">
                @error('email') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <!-- Bio -->
            <div class="mb-8">
                <label class="block text-sm font-bold text-slate-700 mb-2">Bio</label>
                <textarea name="bio" rows="3" placeholder="Ceritakan sedikit tentang dirimu..."
                          class="w-full px-4 py-3 rounded-xl bg-slate-50 border border-slate-200 focus:border-blue-500 focus:ring-0 font-medium text-slate-700 transition-all resize-none">{{ old('bio', $user->bio) }}</textarea>
                @error('bio') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
            </div>

            <div class="flex justify-end gap-4">
                <a href="{{ route('profile.show') }}" class="px-6 py-3 rounded-xl text-slate-500 font-bold hover:bg-slate-100 transition-colors">Batal</a>
                <button type="submit" class="px-8 py-3 rounded-xl bg-blue-600 text-white font-bold hover:bg-blue-700 shadow-lg shadow-blue-200 transition-all transform hover:-translate-y-1">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
