{{-- $trips = collection of Schedule (with vessels, fromGhat, toGhat) --}}
<div class="overflow-x-auto">
    <table class="lf-table lf-stack">
        <thead>
            <tr>
                <th class="w-12">ক্র.</th>
                <th>ছাড়ার সময়</th>
                <th>লঞ্চের নাম</th>
                <th>যাত্রাপথ</th>
                <th>যোগাযোগের মোবাইল নম্বর</th>
                <th>মন্তব্য</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($trips as $trip)
                <tr>
                    <td class="tabular-nums text-deep-500">{{ bn(str_pad($loop->iteration, 2, '0', STR_PAD_LEFT)) }}</td>
                    <td class="whitespace-nowrap font-semibold text-deep-900">{{ $trip->display_time }}</td>
                    <td>
                        <div class="flex flex-col gap-1.5">
                            @forelse ($trip->vessels as $v)
                                <a href="{{ route('vessels.show', $v) }}" class="flex items-center gap-2 hover:text-buoy-600">
                                    @if ($v->cover_url)
                                        <img src="{{ $v->cover_url }}" alt="" class="h-8 w-12 rounded object-cover">
                                    @else
                                        <span class="flex h-8 w-12 items-center justify-center rounded bg-deep-50 text-deep-300"><x-logo :mono="true" class="h-5 w-5" /></span>
                                    @endif
                                    <span class="font-medium">{{ $v->name_bn }}</span>
                                </a>
                            @empty
                                <span class="text-deep-400">—</span>
                            @endforelse
                        </div>
                    </td>
                    <td class="whitespace-nowrap text-deep-700">{{ $trip->fromGhat?->name_bn }} → {{ $trip->toGhat?->name_bn }}</td>
                    <td>
                        @php
                            $phones = $trip->vessels->flatMap(fn ($v) => $v->contacts);
                        @endphp
                        @forelse ($phones->take(4) as $c)
                            <a href="{{ $c->tel }}" class="block whitespace-nowrap text-deep-800 hover:text-buoy-600">{{ $c->phone }}@if ($c->label && $c->label !== 'কেবিন বুকিং/যোগাযোগ')<span class="text-xs text-deep-400"> ({{ $c->label }})</span>@endif</a>
                        @empty
                            <span class="text-xs text-deep-400">নম্বর সংগ্রহ বাকি</span>
                        @endforelse
                    </td>
                    <td class="text-xs">
                        <span @class(['lf-badge-warn' => $trip->frequency !== 'daily', 'lf-badge-ok' => $trip->frequency === 'daily'])>{{ $trip->frequency_label }}</span>
                        @if ($trip->remarks)<div class="mt-1 text-deep-500">{{ $trip->remarks }}</div>@endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
