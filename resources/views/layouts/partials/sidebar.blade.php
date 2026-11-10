@php
    $menuSidebar = \App\Support\MenuSidebar::untuk(auth()->user());
@endphp

<aside class="fl-sidebar" id="sidebar" aria-label="Menu utama">
    <a href="{{ route('dashboard') }}" class="fl-merek">
        <img src="{{ asset('img/logo.png') }}" alt="FoodLoop" width="156" height="52">
    </a>

    <ul class="fl-menu">
        @foreach ($menuSidebar as $item)
            <li>
                @if ($item['url'])
                    <a href="{{ $item['url'] }}" @class(['aktif' => $item['aktif']])
                        @if ($item['aktif']) aria-current="page" @endif>{{ $item['label'] }}</a>
                @else
                    <span aria-disabled="true">{{ $item['label'] }} <small class="fl-segera">Segera</small></span>
                @endif
            </li>
        @endforeach
    </ul>
</aside>
<button type="button" class="fl-tirai" id="tiraiSidebar" aria-label="Tutup menu" tabindex="-1"></button>
