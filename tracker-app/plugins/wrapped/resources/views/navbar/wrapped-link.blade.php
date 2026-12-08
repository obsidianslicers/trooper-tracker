<x-nav-link :url="route('plugins.wrapped.show', ['year' => $year])">
    <i class="fa fa-fw fa-star"></i>
    {{ __('wrapped::wrapped.:year Wrapped', ['year' => $year]) }}
</x-nav-link>
