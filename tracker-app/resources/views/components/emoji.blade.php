{{-- One of the drawn emoji (App\Enums\Emoji). With a size it is the PNG at that size, for emails. --}}
@props(['name', 'size' => null])

@if($size)
    <img src="{{ $name->imageUrl() }}" alt="" width="{{ $size }}" height="{{ $size }}" style="vertical-align: middle;">
@else
    <img src="{{ $name->url() }}" alt="" width="64" height="64" class="emoji">
@endif
