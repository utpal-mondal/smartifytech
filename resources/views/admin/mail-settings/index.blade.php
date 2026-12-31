@extends('layouts.auth')

@section('content')
<div class="flex min-h-screen bg-gradient-to-br from-gray-100 via-gray-50 to-gray-100">

    @include('layouts.navbar')

    <div class="flex-1 flex justify-center items-start py-10">
        <div class="max-w-7xl w-full space-y-8 px-4">

            @if (session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <div class="flex items-center justify-between bg-white rounded-xl shadow p-6">
                <div>
                    <h2 class="text-3xl font-extrabold text-gray-800">Mail Settings</h2>
                    <p class="text-gray-700 mt-2">
                        Mail sending is
                        <strong class="{{ $mailEnabled ? 'text-green-700' : 'text-red-700' }}">{{ $mailEnabled ? 'ON' : 'OFF' }}</strong>
                    </p>
                    <p class="text-sm text-gray-500 mt-1">When off, website forms still save as normal but no email is sent.</p>
                </div>

                <form action="{{ route('admin.mail-settings.update') }}" method="POST">
                    @csrf
                    <input type="hidden" name="enabled" value="{{ $mailEnabled ? 0 : 1 }}">
                    <button type="submit"
                        class="{{ $mailEnabled ? 'bg-red-500 hover:bg-red-700' : 'bg-blue-600 hover:bg-blue-700' }} text-white font-bold py-2 px-4 rounded">
                        {{ $mailEnabled ? 'Turn mail off' : 'Turn mail on' }}
                    </button>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="px-6 py-4 border-b">
                    <h3 class="text-xl font-bold text-gray-800">Mail Error Log</h3>
                    <p class="text-sm text-gray-500 mt-1">Emails that failed, or were skipped because mail was off.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-gray-500 uppercase text-xs">
                            <tr>
                                <th class="px-6 py-4 text-left">Date</th>
                                <th class="px-6 py-4 text-left">Mail</th>
                                <th class="px-6 py-4 text-left">To</th>
                                <th class="px-6 py-4 text-left">Status</th>
                                <th class="px-6 py-4 text-left">Error</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($logs as $log)
                                <tr class="hover:bg-gray-50 align-top">
                                    <td class="px-6 py-4 text-gray-500 whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                                    <td class="px-6 py-4 font-medium text-gray-800">{{ $log->type }}</td>
                                    <td class="px-6 py-4 text-gray-600">{{ $log->recipient }}</td>
                                    <td class="px-6 py-4 font-medium {{ $log->status === 'failed' ? 'text-red-700' : 'text-gray-600' }}">{{ ucfirst($log->status) }}</td>
                                    <td class="px-6 py-4 text-gray-600 break-words" style="max-width: 32rem">{{ $log->error }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-gray-500">No mail errors.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($logs->hasPages())
                    <div class="px-6 py-4 border-t">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</div>
@endsection
