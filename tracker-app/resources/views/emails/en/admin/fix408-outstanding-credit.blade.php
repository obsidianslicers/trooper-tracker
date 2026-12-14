@extends('layouts.email')

@section('message')

    <h1 style="margin-top: 0;">
        <img src="{{ asset('img/emoji/warning.png') }}" alt="" width="32" height="32" style="vertical-align: middle;">
        Fix408: Outstanding Credit Records
    </h1>

    <p>Hi {{ $trooper->display_name }},</p>

    <p>
        The <code>Fix408</code> false-membership correction finished running. These
        <strong>{{ count($outstanding_rows) }}</strong> attended
        record{{ count($outstanding_rows) === 1 ? '' : 's' }} were credited only to a corrected
        false club membership, and the trooper's costume and memberships on the shift date didn't
        support any other club. The false credit was cleared; please review whether another club
        should be credited.
    </p>

    <table style="width:100%; border-collapse:collapse; margin-top:12px;">
        <thead>
            <tr>
                <th style="text-align:left; border-bottom:1px solid #ddd; padding:6px;">Trooper</th>
                <th style="text-align:left; border-bottom:1px solid #ddd; padding:6px;">Event</th>
                <th style="text-align:left; border-bottom:1px solid #ddd; padding:6px;">Costume</th>
                <th style="text-align:left; border-bottom:1px solid #ddd; padding:6px;">Reason</th>
                <th style="text-align:left; border-bottom:1px solid #ddd; padding:6px;">EventTrooper ID</th>
            </tr>
        </thead>
        <tbody>
            @foreach($outstanding_rows as $row)
                <tr>
                    <td style="border-bottom:1px solid #eee; padding:6px;">{{ $row['trooper_name'] }}</td>
                    <td style="border-bottom:1px solid #eee; padding:6px;">{{ $row['event_name'] }}</td>
                    <td style="border-bottom:1px solid #eee; padding:6px;">{{ $row['costume_name'] ?? '—' }}</td>
                    <td style="border-bottom:1px solid #eee; padding:6px;">{{ $row['reason'] ?? '—' }}</td>
                    <td style="border-bottom:1px solid #eee; padding:6px;">{{ $row['event_trooper_id'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
@endsection
