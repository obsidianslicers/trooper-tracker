@extends('layouts.base')

@section('page-title', __('wrapped::wrapped.:year Wrapped', ['year' => $year]))

@section('content')
    <x-slim-container class="mt-4">
        @if($preview_until !== null)
            <div class="alert alert-warning">
                <i class="fa fa-fw fa-eye"></i>
                {{ __('wrapped::wrapped.Command Staff preview: troopers can watch this from :date.', ['date' => $preview_until->localFormat('M j, Y')]) }}
            </div>
        @endif
        @if($player === null)
            <div class="alert alert-info">
                {{ __("wrapped::wrapped.There's no Wrapped for you in :year. It takes at least one troop that year.", ['year' => $year]) }}
            </div>
            <a href="{{ route('plugins.wrapped.index') }}"
               class="btn btn-link">{{ __('wrapped::wrapped.All your Wrapped years') }}</a>
        @else
            <div id="wrapped-story-root"
                 data-props="{{ json_encode($player) }}">
                <div class="text-center py-5">
                    <a href="{{ route('plugins.wrapped.index') }}"
                       class="btn btn-link">{{ __('wrapped::wrapped.All your Wrapped years') }}</a>
                </div>
            </div>
            @vite('plugins/wrapped/resources/svelte/wrapped.ts')
        @endif
    </x-slim-container>
@endsection
