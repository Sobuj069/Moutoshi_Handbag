@extends('admin.layouts.admin')

@section('title', 'IP & Phone Blocklist')
@section('header_title', 'IP & Phone Blocklist')

@section('content')
    <div x-data="blocklistManager()" @keydown.escape.window="createOpen = false" class="space-y-5">

        <!-- Compact Stats Summary -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="bg-white border border-neutral-200/90 rounded-lg px-4 py-3.5">
                <p class="text-xs text-neutral-500 font-medium">Blocked Phone Numbers</p>
                <p class="text-xl font-semibold text-red-700 tabular-nums mt-0.5">{{ $stats['phones'] }}</p>
            </div>
            <div class="bg-white border border-neutral-200/90 rounded-lg px-4 py-3.5">
                <p class="text-xs text-neutral-500 font-medium">Blocked IP Addresses</p>
                <p class="text-xl font-semibold text-neutral-900 tabular-nums mt-0.5">{{ $stats['ips'] }}</p>
            </div>
            <div class="bg-white border border-neutral-200/90 rounded-lg px-4 py-3.5">
                <p class="text-xs text-neutral-500 font-medium">Fake Orders Stopped</p>
                <p class="text-xl font-semibold text-emerald-700 tabular-nums mt-0.5">{{ $stats['total_hits'] }}</p>
            </div>
        </div>

        <!-- Full-Width Blocklist Table Card -->
        <div class="bg-white border border-neutral-200/90 rounded-lg shadow-2xs overflow-hidden">
            <div class="px-5 py-4 border-b border-neutral-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <form method="GET" class="flex items-center gap-2.5 flex-wrap">
                    <div class="relative w-56">
                        <svg class="w-4 h-4 text-neutral-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                        </svg>
                        <input type="text" name="q" value="{{ request('q') }}" placeholder="Search phone or IP..."
                               class="w-full pl-9 pr-3 py-2 text-xs bg-neutral-50 border border-neutral-200 rounded-md focus:bg-white focus:outline-none focus:border-neutral-900">
                    </div>

                    <select name="type" onchange="this.form.submit()"
                            class="px-3 py-2 text-xs border border-neutral-200 rounded-md bg-white text-neutral-700 focus:outline-none focus:border-neutral-900">
                        <option value="">All Types</option>
                        <option value="phone" {{ request('type') === 'phone' ? 'selected' : '' }}>Phone Only</option>
                        <option value="ip" {{ request('type') === 'ip' ? 'selected' : '' }}>IP Only</option>
                    </select>

                    @if(request()->filled('q') || request()->filled('type'))
                        <a href="{{ route('admin.blocklist.index') }}" class="text-xs text-neutral-500 hover:text-neutral-900 underline">Reset</a>
                    @endif
                </form>

                <button type="button"
                        @click="createOpen = true"
                        class="inline-flex items-center justify-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-red-700 hover:bg-red-800 rounded-md transition cursor-pointer whitespace-nowrap">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Block Phone / IP
                </button>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-neutral-50/80 border-b border-neutral-200 text-[11px] font-semibold uppercase tracking-wider text-neutral-500">
                            <th class="py-3 px-5">Type</th>
                            <th class="py-3 px-4">Phone / IP</th>
                            <th class="py-3 px-4">Reason</th>
                            <th class="py-3 px-4 text-right">Attempts Blocked</th>
                            <th class="py-3 px-4">Added On</th>
                            <th class="py-3 px-5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 text-[13px] text-neutral-700">
                        @forelse($entries as $entry)
                            <tr class="hover:bg-neutral-50/70 transition">
                                <td class="py-3.5 px-5 whitespace-nowrap">
                                    @if($entry->type === 'phone')
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-red-50 text-red-700 border border-red-200 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                            Phone
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-medium bg-neutral-100 text-neutral-700 border border-neutral-200 whitespace-nowrap">
                                            <span class="w-1.5 h-1.5 rounded-full bg-neutral-500"></span>
                                            IP Address
                                        </span>
                                    @endif
                                </td>
                                <td class="py-3.5 px-4 font-mono font-semibold text-neutral-900 whitespace-nowrap">{{ $entry->value }}</td>
                                <td class="py-3.5 px-4 text-neutral-600 max-w-md truncate">{{ $entry->reason ?: '—' }}</td>
                                <td class="py-3.5 px-4 text-right font-mono font-semibold text-emerald-700 tabular-nums whitespace-nowrap">{{ $entry->hits_count }}</td>
                                <td class="py-3.5 px-4 text-xs text-neutral-500 whitespace-nowrap">{{ $entry->created_at?->format('M d, Y') }}</td>
                                <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                    <form action="{{ route('admin.blocklist.destroy', $entry->id) }}" method="POST" onsubmit="return confirm('Unblock {{ $entry->value }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 text-xs font-medium text-neutral-700 bg-white border border-neutral-200 rounded-md hover:border-neutral-900 hover:text-neutral-900 transition cursor-pointer">
                                            Unblock
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 text-center text-sm text-neutral-400">
                                    No blocked phones or IPs yet. You can block a number here or directly from <strong>Web Orders</strong>.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($entries->hasPages())
                <div class="px-5 py-3.5 border-t border-neutral-200">
                    {{ $entries->links() }}
                </div>
            @endif
        </div>

        <!-- Block Modal -->
        <div x-show="createOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div @click.away="createOpen = false" class="bg-white w-full max-w-md rounded-lg shadow-2xl border border-neutral-200 overflow-hidden">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-sm font-semibold text-neutral-900">Add to Blocklist</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Prevent fake COD orders from a phone number or IP address.</p>
                    </div>
                    <button type="button" @click="createOpen = false" class="text-neutral-400 hover:text-neutral-900 p-1 cursor-pointer" aria-label="Close">✕</button>
                </div>

                <form action="{{ route('admin.blocklist.store') }}" method="POST" class="p-6 space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Block Type <span class="text-red-500">*</span></label>
                        <select name="type" class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md bg-white focus:outline-none focus:border-neutral-900">
                            <option value="phone">Phone Number (01XXXXXXXXX)</option>
                            <option value="ip">IP Address (e.g. 103.x.x.x)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Phone / IP Value <span class="text-red-500">*</span></label>
                        <input type="text" name="value" required value="{{ old('value') }}" placeholder="017XXXXXXXX or 103.191.x.x"
                               class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md font-mono focus:outline-none focus:border-neutral-900">
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-neutral-700 mb-1.5">Reason <span class="text-neutral-400 font-normal">(optional)</span></label>
                        <input type="text" name="reason" value="{{ old('reason') }}" placeholder="e.g. Repeated fake COD / parcel refused"
                               class="w-full text-xs px-3 py-2.5 border border-neutral-300 rounded-md focus:outline-none focus:border-neutral-900">
                    </div>

                    <div class="pt-4 border-t border-neutral-200 flex items-center justify-end gap-2">
                        <button type="button" @click="createOpen = false" class="px-4 py-2 text-xs font-medium text-neutral-700 border border-neutral-300 rounded-md hover:bg-neutral-50 cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 text-xs font-semibold text-white bg-red-700 hover:bg-red-800 rounded-md cursor-pointer">Block Now</button>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
<script>
function blocklistManager() {
    return {
        createOpen: {{ $errors->any() ? 'true' : 'false' }}
    };
}
</script>
@endpush
