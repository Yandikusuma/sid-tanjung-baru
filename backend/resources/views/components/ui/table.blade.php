@props([
    'headers' => [],
])

<div {{ $attributes->merge(['class' => 'w-full overflow-x-auto rounded-[10px] border border-[#DED9CB] bg-[#FFFDF7]']) }}>
    <table class="sid-table w-full border-collapse">
        @if (isset($head))
            <thead>
                {{ $head }}
            </thead>
        @elseif (count($headers) > 0)
            <thead>
                <tr>
                    @foreach ($headers as $header)
                        <th>{{ $header }}</th>
                    @endforeach
                </tr>
            </thead>
        @endif

        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
