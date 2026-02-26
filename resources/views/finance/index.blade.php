@extends('layouts.app')

@section('title', 'Keuangan')
@section('page-title', 'Tracker Keuangan')

@section('content')
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
    <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-lg shadow p-6 text-white">
        <p class="text-sm opacity-90">Pemasukan Bulan Ini</p>
        <p class="text-3xl font-bold mt-2">Rp {{ number_format($totalIncome ?? 0, 0, ',', '.') }}</p>
    </div>
    <div class="bg-gradient-to-br from-red-500 to-red-600 rounded-lg shadow p-6 text-white">
        <p class="text-sm opacity-90">Pengeluaran Bulan Ini</p>
        <p class="text-3xl font-bold mt-2">Rp {{ number_format($totalExpense ?? 0, 0, ',', '.') }}</p>
    </div>
    <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg shadow p-6 text-white">
        <p class="text-sm opacity-90">Saldo</p>
        <p class="text-3xl font-bold mt-2">Rp {{ number_format($balance ?? 0, 0, ',', '.') }}</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Add Transaction -->
    <div class="lg:col-span-2">
        <form action="{{ route('finance.store') }}" method="POST" class="bg-white rounded-lg shadow p-6">
            @csrf
            <h2 class="text-lg font-bold mb-4">➕ Tambah Transaksi</h2>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-sm font-semibold mb-2">Tipe</label>
                    <select name="type" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        <option value="">Pilih...</option>
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-2">Kategori</label>
                    <select name="category" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
                        <option value="">Pilih...</option>
                        <option value="food">Makanan</option>
                        <option value="transport">Transportasi</option>
                        <option value="entertainment">Hiburan</option>
                        <option value="education">Pendidikan</option>
                        <option value="other">Lainnya</option>
                    </select>
                </div>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-semibold mb-2">Jumlah</label>
                <input type="number" name="amount" placeholder="0" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500" required>
            </div>

            <div class="mb-4">
                <label class="block text-sm font-semibold mb-2">Keterangan</label>
                <textarea name="description" placeholder="Deskripsi transaksi..." rows="3" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
            </div>

            <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition font-semibold">
                Simpan Transaksi
            </button>
        </form>

        <!-- Recent Transactions -->
        <div class="mt-6 bg-white rounded-lg shadow">
            <div class="p-6 border-b">
                <h2 class="text-lg font-bold">📊 Transaksi Terbaru</h2>
            </div>
            <div class="divide-y">
                @forelse($transactions ?? [] as $transaction)
                    <div class="p-4 flex items-center justify-between hover:bg-gray-50">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full flex items-center justify-center {{ $transaction->type == 'income' ? 'bg-green-100' : 'bg-red-100' }}">
                                <i class="fas {{ $transaction->type == 'income' ? 'fa-arrow-down' : 'fa-arrow-up' }} {{ $transaction->type == 'income' ? 'text-green-600' : 'text-red-600' }}"></i>
                            </div>
                            <div>
                                <p class="font-semibold capitalize">{{ $transaction->category }}</p>
                                <p class="text-sm text-gray-500">{{ $transaction->created_at->format('d M Y') }}</p>
                            </div>
                        </div>
                        <p class="font-bold {{ $transaction->type == 'income' ? 'text-green-600' : 'text-red-600' }}">
                            {{ $transaction->type == 'income' ? '+' : '-' }}Rp {{ number_format($transaction->amount, 0, ',', '.') }}
                        </p>
                    </div>
                @empty
                    <p class="text-center text-gray-500 py-8">Belum ada transaksi</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Chart & Summary -->
    <div class="space-y-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-bold mb-4">📈 Kategori Pengeluaran</h3>
            <canvas id="categoryChart"></canvas>
        </div>

        <div class="bg-white rounded-lg shadow p-6">
            <h3 class="font-bold mb-4">📅 Laporan Mingguan</h3>
            <a href="{{ route('finance.report') }}" class="text-blue-600 hover:underline flex items-center gap-2">
                Lihat Laporan Lengkap <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const ctx = document.getElementById('categoryChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($categoryLabels ?? []) !!},
            datasets: [{
                data: {!! json_encode($categoryData ?? []) !!},
                backgroundColor: ['#f59e0b', '#3b82f6', '#ec4899', '#10b981', '#8b5cf6']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: true
        }
    });
</script>
@endpush