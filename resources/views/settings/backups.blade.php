<x-app-layout>
    <div class="max-w-5xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between mb-6">
            <div>
                <h1 class="text-2xl font-bold text-gray-900">Database Backups</h1>
                <p class="text-sm text-gray-500">Generate, download, and manage full database snapshots.</p>
            </div>

            <form action="{{ route('backups.store') }}" method="POST">
                @csrf
                <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-700 hover:bg-blue-800 text-white text-sm font-medium rounded-lg shadow-sm transition">
                    + Create Backup Now
                </button>
            </form>
        </div>

        @if(session('success'))
            <div class="mb-4 p-4 rounded-lg bg-green-50 text-green-800 border border-green-200 text-sm">
                {{ session('success') }}
            </div>
        @endif

        <div class="bg-white shadow-sm rounded-xl border border-gray-200 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-gray-50 text-gray-600 uppercase text-xs font-semibold">
                <tr>
                    <th class="px-6 py-3 text-left">Backup File</th>
                    <th class="px-6 py-3 text-left">Created At</th>
                    <th class="px-6 py-3 text-left">Size</th>
                    <th class="px-6 py-3 text-right">Actions</th>
                </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                @forelse($backups as $backup)
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 font-mono text-gray-900">{{ $backup['name'] }}</td>
                        <td class="px-6 py-4 text-gray-600">{{ $backup['created_at'] }}</td>
                        <td class="px-6 py-4 text-gray-600">{{ $backup['size_mb'] }} MB</td>
                        <td class="px-6 py-4 text-right space-x-3">
                            <a href="{{ route('backups.download', $backup['name']) }}" class="text-blue-700 hover:text-blue-900 font-medium">
                                Download
                            </a>
                            <form action="{{ route('backups.destroy', $backup['name']) }}" method="POST" class="inline" onsubmit="return confirm('Delete this backup permanently?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-red-600 hover:text-red-800 font-medium">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="px-6 py-8 text-center text-gray-500">
                            No database backups found yet. Click "Create Backup Now" to generate your first snapshot.
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>