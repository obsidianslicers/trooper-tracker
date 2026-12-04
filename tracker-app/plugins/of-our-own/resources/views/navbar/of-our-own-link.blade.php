<x-nav-link :url="route('plugins.of-our-own.index')" :active="request()->routeIs('plugins.of-our-own.*')">
    <i class="fa-solid fa-book me-1" aria-hidden="true"></i>{{ $menu_title ?? __('of-our-own::novel.Novel') }}
</x-nav-link>
