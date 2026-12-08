@extends('layouts.base')

@section('page-title', $book_title ?? __('of-our-own::novel.Novel'))

@section('content')
    <article class="novel-console">
        @if($opens_section)
            <header class="novel-section-card text-center mb-5">
                <div class="novel-label">{{ $chapter->section->label }}</div>
                @if($chapter->section->title)
                    <h2 class="mt-2">{{ $chapter->section->title }}</h2>
                @endif
                @if($chapter->section->subtitle)
                    <div class="fst-italic">{{ $chapter->section->subtitle }}</div>
                @endif
            </header>
        @endif

        <div class="novel-label">
            {{ trans_choice('of-our-own::novel.:count min read|:count min read', $minutes, ['count' => format_number($minutes)]) }}
        </div>
        <h2 class="novel-cursor novel-title mt-2 mb-4">
            <span class="novel-number">{{ sprintf('%02d', $chapter->position) }}</span>{{ $chapter->title }}
        </h2>

        <div class="novel-text">
            {!! $html !!}
        </div>

        <nav class="novel-pager d-flex flex-wrap justify-content-between gap-3"
             aria-label="{{ __('of-our-own::novel.Chapters') }}">
            <div>
                @if($previous)
                    <a href="{{ route('plugins.of-our-own.chapters.show', $previous->slug) }}" rel="prev" class="novel-title">
                        &lt; {{ $previous->title }}
                    </a>
                @endif
            </div>
            <a href="{{ route('plugins.of-our-own.index') }}">{{ __('of-our-own::novel.Contents') }}</a>
            <div>
                @if($next)
                    <a href="{{ route('plugins.of-our-own.chapters.show', $next->slug) }}" rel="next" class="novel-title">
                        {{ $next->title }} &gt;
                    </a>
                @else
                    <span class="novel-label">{{ __('of-our-own::novel.End of transmission') }}</span>
                @endif
            </div>
        </nav>
    </article>
@endsection
