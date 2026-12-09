@extends('layouts.email')

@section('message')

    <p>
        {{ __('wrapped::emails.Trooper,') }}
    </p>

    <p>
        {{ trans_choice('wrapped::emails.Your :year is in the archives: :count troop, and every hour, costume and comrade that came with it.|Your :year is in the archives: :count troops, and every hour, costume and comrade that came with them.', $troops, ['year' => $year, 'count' => format_number($troops)]) }}
    </p>

    <p>
        <a href="{{ $url }}">{{ __('wrapped::emails.Watch your :year Wrapped', ['year' => $year]) }}</a>
    </p>

    <p>
        {{ __('wrapped::emails.You can watch it again any time from your service record.') }}
    </p>

    @include(email_view('inc.signature'))

@endsection
