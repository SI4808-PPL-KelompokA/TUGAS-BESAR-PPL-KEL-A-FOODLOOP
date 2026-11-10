@php
    $menuSidebar = \App\Support\MenuSidebar::untuk(auth()->user());
@endphp

<aside class="fl-sidebar" id="sidebar">
    <a href="{{ route('dashboard') }}" class="fl-merek">
        <span class="fl-logo">Logo</span>
        FoodLoop
    </a>

    <ul class="fl-menu">
        @foreach ($menuSidebar as $item)
            <li>
                @if ($item['url'])
                    <a href="{{ $item['url'] }}" @class(['aktif' => $item['aktif']])
                        @if ($item['aktif']) aria-current="page" @endif>{{ $item['label'] }}</a>
                @else
                    <span title="Belum tersedia" aria-disabled="true">{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ul>
</aside>
