@php
    $topPages = $this->topPages();
    $showsHosts = $this->showsHosts();
@endphp

<x-filament::section :heading="__('traffic::traffic.top_pages')">
    @if ($topPages->isEmpty())
        <p class="text-gray-600">{{ __('traffic::traffic.empty') }}</p>
    @else
        <table class="w-full text-left text-sm">
            <thead>
                <tr class="text-gray-600">
                    @if ($showsHosts)
                        <th class="py-1 pr-4 font-medium">{{ __('traffic::traffic.host') }}</th>
                    @endif
                    <th class="py-1 pr-4 font-medium">{{ __('traffic::traffic.page') }}</th>
                    <th class="py-1 pr-4 text-right font-medium">{{ __('traffic::traffic.views') }}</th>
                    <th class="py-1 text-right font-medium">{{ __('traffic::traffic.visitors_daily_sum') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($topPages as $page)
                    <tr class="border-t border-gray-200">
                        @if ($showsHosts)
                            <td class="py-1 pr-4 break-all">{{ $page->host }}</td>
                        @endif
                        <td class="py-1 pr-4 break-all">{{ $page->path }}</td>
                        <td class="py-1 pr-4 text-right">{{ $page->views }}</td>
                        <td class="py-1 text-right">{{ $page->visitors }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-filament::section>
