@extends('layouts.base')

@section('page-title', __('shares.Share Event'))

@section('page-meta')
    @auth
        <meta http-equiv="refresh"
              content="0; url={{ route('events.display', $event) }}">
    @endauth
@endsection

@section('content')
    <x-slim-container>

        <x-message>
            {{ __('shares.This page is for members only. Please log in to view full details.') }}
        </x-message>

    </x-slim-container>

@endsection
