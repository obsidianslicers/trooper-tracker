@extends('layouts.base')

@section('page-title', $title ?? __('of-our-own::novel.Novel'))

@section('content')
    <div class="novel-console">
        <div class="novel-label">{{ __('of-our-own::novel.Contents') }}</div>
        <h2 class="novel-cursor mt-2">{{ $title ?? __('of-our-own::novel.Novel') }}</h2>
        @if($byline)
            <p class="novel-label">{{ $byline }}</p>
        @endif

        @if($groups->isEmpty())
            <p>{{ __('of-our-own::novel.The book has no chapters yet.') }}</p>
        @else
            @if($bookmarked_chapter)
                <p class="my-4">
                    <a href="{{ route('plugins.of-our-own.chapters.show', $bookmarked_chapter->slug) }}">
                        {!! __('of-our-own::novel.Continue reading: :title', [
                            'title' => '<span class="novel-title">'.e($bookmarked_chapter->title).'</span>',
                        ]) !!}
                    </a>
                </p>
            @endif

            @if($synopsis_html)
                <section class="novel-text novel-synopsis mt-4">
                    {!! $synopsis_html !!}
                </section>
            @endif

            @foreach($groups as $chapters)
                @php($section = $chapters->first()->section)
                @if($section)
                    <h3 class="h5 mt-4 mb-1">
                        {{ $section->label }}@if($section->title) &middot; {{ $section->title }}@endif
                    </h3>
                    @if($section->subtitle)
                        <div class="novel-label">{{ $section->subtitle }}</div>
                    @endif
                @endif
                <ol class="novel-toc">
                    @foreach($chapters as $chapter)
                        @php($is_bookmark = $bookmarked_chapter?->slug === $chapter->slug)
                        <li @if($is_bookmark) id="novel-bookmark" @endif>
                            <span class="novel-bookmark">
                                @if($is_bookmark)
                                    <i class="fa-regular fa-bookmark" aria-hidden="true"></i>
                                    <span class="visually-hidden">{{ __('of-our-own::novel.Your bookmark') }}</span>
                                @endif
                            </span>
                            <span class="novel-number">{{ sprintf('%02d', $chapter->position) }}</span>
                            <a class="novel-title" href="{{ route('plugins.of-our-own.chapters.show', $chapter->slug) }}">{{ $chapter->title }}</a>
                        </li>
                    @endforeach
                </ol>
            @endforeach
        @endif
    </div>
@endsection

@if($bookmarked_chapter)
    @push('scripts')
        <script>
            document.getElementById('novel-bookmark')?.scrollIntoView({ block: 'center' });
        </script>
    @endpush
@endif
