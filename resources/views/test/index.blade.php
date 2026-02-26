<!-- filepath: resources/views/test/index.blade.php -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Firebase Connection Test</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
</head>
<body class="bg-gray-100 p-8">
    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-lg shadow-lg p-8 mb-6">
            <h1 class="text-4xl font-bold text-blue-600 mb-2">🔧 Firebase Connection Tester</h1>
            <p class="text-gray-600">Testing koneksi database Rotation App</p>
        </div>

        <!-- Connection Status -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <!-- Test Connection -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4 text-blue-600">📡 Test Connection</h2>
                <button onclick="testConnection()" class="w-full bg-blue-600 text-white py-2 rounded-lg hover:bg-blue-700 transition font-semibold">
                    Test Connection
                </button>
                <div id="connectionResult" class="mt-4 p-4 bg-gray-50 rounded hidden">
                    <pre id="connectionData" class="text-xs overflow-auto"></pre>
                </div>
            </div>

            <!-- Write Test -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4 text-green-600">✍️ Test Write</h2>
                <button onclick="testWrite()" class="w-full bg-green-600 text-white py-2 rounded-lg hover:bg-green-700 transition font-semibold">
                    Write Data
                </button>
                <div id="writeResult" class="mt-4 p-4 bg-gray-50 rounded hidden">
                    <pre id="writeData" class="text-xs overflow-auto"></pre>
                </div>
            </div>

            <!-- Read Test -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4 text-purple-600">📖 Test Read</h2>
                <button onclick="testRead()" class="w-full bg-purple-600 text-white py-2 rounded-lg hover:bg-purple-700 transition font-semibold">
                    Read Data
                </button>
                <div id="readResult" class="mt-4 p-4 bg-gray-50 rounded hidden">
                    <pre id="readData" class="text-xs overflow-auto max-h-64"></pre>
                </div>
            </div>

            <!-- Create Structure -->
            <div class="bg-white rounded-lg shadow p-6">
                <h2 class="text-xl font-bold mb-4 text-orange-600">🏗️ Create Structure</h2>
                <button onclick="testStructure()" class="w-full bg-orange-600 text-white py-2 rounded-lg hover:bg-orange-700 transition font-semibold">
                    Create Sample Data
                </button>
                <div id="structureResult" class="mt-4 p-4 bg-gray-50 rounded hidden">
                    <pre id="structureData" class="text-xs overflow-auto"></pre>
                </div>
            </div>
        </div>

        <!-- View Structure -->
        <div class="bg-white rounded-lg shadow p-6 mb-6">
            <h2 class="text-xl font-bold mb-4 text-indigo-600">🔍 View Full Structure</h2>
            <a href="{{ route('test.structure-view') }}" class="inline-block bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 transition font-semibold">
                View All Data
            </a>
        </div>

        <!-- Clear All Data -->
        <div class="bg-red-50 border border-red-200 rounded-lg shadow p-6">
            <h2 class="text-xl font-bold mb-4 text-red-600">⚠️ Danger Zone</h2>
            <button onclick="testDelete()" class="w-full bg-red-600 text-white py-2 rounded-lg hover:bg-red-700 transition font-semibold">
                Delete Test Data
            </button>
            <div id="deleteResult" class="mt-4 p-4 bg-gray-50 rounded hidden">
                <pre id="deleteData" class="text-xs overflow-auto"></pre>
            </div>
        </div>

        <!-- Status Indicator -->
        <div class="mt-8 p-4 bg-blue-50 border border-blue-200 rounded-lg">
            <p class="text-sm text-blue-800">
                <strong>💡 Tips:</strong> Gunakan halaman ini untuk testing koneksi database sebelum melakukan testing login. Pastikan semua test berjalan dengan status 'success'.
            </p>
        </div>
    </div>

    <script>
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';

        async function testConnection() {
            const result = document.getElementById('connectionResult');
            const data = document.getElementById('connectionData');
            result.classList.remove('hidden');
            data.textContent = 'Testing...';

            try {
                const response = await axios.post('{{ route('test.connection') }}', {}, {
                    headers: { 'X-CSRF-TOKEN': csrfToken }
                });
                data.textContent = JSON.stringify(response.data, null, 2);
                result.classList.remove('bg-red-50');
                result.classList.add('bg-green-50');
            } catch (error) {
                data.textContent = JSON.stringify(error.response?.data || error.message, null, 2);
                result.classList.remove('bg-green-50');
                result.classList.add('bg-red-50');
            }
        }

        async function testWrite() {
            const result = document.getElementById('writeResult');
            const data = document.getElementById('writeData');
            result.classList.remove('hidden');
            data.textContent = 'Writing...';

            try {
                const response = await axios.post('{{ route('test.write') }}', {}, {
                    headers: { 'X-CSRF-TOKEN': csrfToken }
                });
                data.textContent = JSON.stringify(response.data, null, 2);
                result.classList.remove('bg-red-50');
                result.classList.add('bg-green-50');
            } catch (error) {
                data.textContent = JSON.stringify(error.response?.data || error.message, null, 2);
                result.classList.remove('bg-green-50');
                result.classList.add('bg-red-50');
            }
        }

        async function testRead() {
            const result = document.getElementById('readResult');
            const data = document.getElementById('readData');
            result.classList.remove('hidden');
            data.textContent = 'Reading...';

            try {
                const response = await axios.get('{{ route('test.read') }}');
                data.textContent = JSON.stringify(response.data, null, 2);
                result.classList.remove('bg-red-50');
                result.classList.add('bg-green-50');
            } catch (error) {
                data.textContent = JSON.stringify(error.response?.data || error.message, null, 2);
                result.classList.remove('bg-green-50');
                result.classList.add('bg-red-50');
            }
        }

        async function testStructure() {
            const result = document.getElementById('structureResult');
            const data = document.getElementById('structureData');
            result.classList.remove('hidden');
            data.textContent = 'Creating...';

            try {
                const response = await axios.post('{{ route('test.structure') }}', {}, {
                    headers: { 'X-CSRF-TOKEN': csrfToken }
                });
                data.textContent = JSON.stringify(response.data, null, 2);
                result.classList.remove('bg-red-50');
                result.classList.add('bg-green-50');
            } catch (error) {
                data.textContent = JSON.stringify(error.response?.data || error.message, null, 2);
                result.classList.remove('bg-green-50');
                result.classList.add('bg-red-50');
            }
        }

        async function testDelete() {
            if (confirm('Are you sure? This will delete test data!')) {
                const result = document.getElementById('deleteResult');
                const data = document.getElementById('deleteData');
                result.classList.remove('hidden');
                data.textContent = 'Deleting...';

                try {
                    const response = await axios.post('{{ route('test.delete') }}', {}, {
                        headers: { 'X-CSRF-TOKEN': csrfToken }
                    });
                    data.textContent = JSON.stringify(response.data, null, 2);
                    result.classList.remove('bg-red-50');
                    result.classList.add('bg-green-50');
                } catch (error) {
                    data.textContent = JSON.stringify(error.response?.data || error.message, null, 2);
                    result.classList.remove('bg-green-50');
                    result.classList.add('bg-red-50');
                }
            }
        }
    </script>
</body>
</html>