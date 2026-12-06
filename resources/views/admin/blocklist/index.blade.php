@extends('admin.layouts.admin')

@section('title', 'IP & Phone Blocklist')
@section('header_title', 'Fake Order Blocklist (IP & Phone)')

@section('content')
    <!-- Stats Summary -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <div class="bg-white border border-neutral-200 rounded-xs p-5 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Blocked Phone Numbers</span>
            <div class="text-2xl font-extrabold text-red-700 mt-1">{{ $stats['phones'] }}</div>
        </div>
        <div class="bg-white border border-neutral-200 rounded-xs p-5 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Blocked IP Addresses</span>
            <div class="text-2xl font-extrabold text-neutral-900 mt-1">{{ $stats['ips'] }}</div>
        </div>
        <div class="bg-white border border-neutral-200 rounded-xs p-5 shadow-2xs">
            <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">Fake Orders Stopped</span>
            <div class="text-2xl font-extrabold text-emerald-700 mt-1">{{ $stats['total_hits'] }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Add Block Entry Form -->
        <div class="bg-white border border-neutral-200 rounded-xs shadow-2xs p-6 h-fit">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-neutral-900 pb-3 border-b border-neutral-200 mb-4">
                🚫 Block Phone or IP Address
            </h2>
            <form action="{{ route('admin.blocklist.store') }}" method="POST" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold uppercase tracking-wider text-neutral-700 mb-1">Block Type *</label>
                    <select name="type" class="w-full px-3 py-2 border border-neutral-300 rounded-xs bg-white focus:outline-none focus:border-black">
                        <option value="phone">Phone Number (01XXXXXXXXX)</option>
                        <option value="ip">IP Address (e.g. 103.x.x.x)</option>
                    </select>
                </div>

                <div>
                    <label class="block font-bold uppercase tracking-wider text-neutral-700 mb-1">Phone / IP Value *</label>
                    <input type="text" name="value" required placeholder="017XXXXXXXX or 103.191.x.x"
                           class="w-full px-3 py-2 border border-neutral-300 rounded-xs font-mono focus:outline-none focus:border-black">
                </div>

                <div>
                    <label class="block font-bold uppercase tracking-wider text-neutral-700 mb-1">Reason (Optional)</label>
                    <input type="text" name="reason" placeholder="e.g. Repeated fake COD / parcel refused"
                           class="w-full px-3 py-2 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">
                </div>

                <button type="submit"
                        class="w-full py-2.5 bg-red-700 hover:bg-red-800 text-white font-bold uppercase tracking-wider rounded-xs transition cursor-pointer">
                    🚫 Add to Blocklist
                </button>
                <p class="text-[11px] text-neutral-500">
                    Tip: You can also block a fake customer in 1 click directly from <strong>Admin → Web Orders → Actions</strong> or Order Details.
                </p>
            </form>
        </div>

        <!-- Blocklist Table -->
        <div class="lg:col-span-2 bg-white border border-neutral-200 rounded-xs shadow-2xs overflow-hidden">
            <div class="p-4 border-b border-neutral-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-neutral-900">
                    Blocked Entries ({{ $entries->total() }})
                </h2>
                <form method="GET" class="flex items-center gap-2 text-xs">
                    <select name="type" onchange="this.form.submit()" class="px-2.5 py-1.5 border border-neutral-300 rounded-xs bg-white">
                        <option value="">All Types</option>
                        <option value="phone" {{ request('type') === 'phone' ? 'selected' : '' }}>Phone Only</option>
                        <option value="ip" {{ request('type') === 'ip' ? 'selected' : '' }}>IP Only</option>
                    </select>
                    <input type="text" name="q" value="{{ request('q') }}" placeholder="Search phone/IP..."
                           class="px-3 py-1.5 border border-neutral-300 rounded-xs focus:outline-none focus:border-black">
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-neutral-700">
                    <thead class="bg-neutral-50 border-b border-neutral-200 uppercase text-[10px] font-bold text-neutral-500">
                        <tr>
                            <th class="py-3 px-4">Type</th>
                            <th class="py-3 px-4">Value</th>
                            <th class="py-3 px-4">Reason</th>
                            <th class="py-3 px-4">Blocked Hits</th>
                            <th class="py-3 px-4">Added</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @forelse($entries as $entry)
                            <tr class="hover:bg-neutral-50">
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 text-[10px] font-bold uppercase rounded-xs border {{ $entry->type === 'phone' ? 'bg-red-50 text-red-700 border-red-200' : 'bg-neutral-100 text-neutral-800 border-neutral-300' }}">
                                        {{ $entry->type }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 font-mono font-bold text-neutral-900">{{ $entry->value }}</td>
                                <td class="py-3 px-4 text-neutral-600">{{ $entry->reason ?: '—' }}</td>
                                <td class="py-3 px-4 font-mono font-bold text-emerald-700">{{ $entry->hits_count }}</td>
                                <td class="py-3 px-4 text-[11px] text-neutral-500">{{ $entry->created_at?->format('M d, Y') }}</td>
                                <td class="py-3 px-4 text-right">
                                    <form action="{{ route('admin.blocklist.destroy', $entry->id) }}" method="POST" onsubmit="return confirm('Unblock {{ $entry->value }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 border border-neutral-300 hover:border-black rounded-xs text-[10px] font-bold uppercase cursor-pointer">
                                            Unblock
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-neutral-400">
                                    No blocked phones or IPs yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-neutral-200">
                {{ $entries->links() }}
            </div>
        </div>
    </div>
@endsection
