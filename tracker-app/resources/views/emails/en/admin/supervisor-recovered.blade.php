@extends('layouts.email')

@section('message')

    <h1 style="margin-top: 0;">
        <img src="{{ asset('img/emoji/success.png') }}" alt="" width="32" height="32" style="vertical-align: middle;">
        Queue Worker Recovered
    </h1>

    <p>Hi {{ $trooper->first_name }},</p>

    <p>
        The queue worker heartbeat is fresh again - Supervisor appears to be keeping
        <code>queue:work</code> running normally. No further action is needed.
    </p>
@endsection
