@extends('layouts.base')

@section('page-title', 'XenForo Account')

@section('content')
    <x-slim-container class="mt-4">
        <x-card>
            <h2 class="h4 mb-3">{{ __('xenforo::account.XenForo Account') }}</h2>

            @if($xenforo_login)
                <p class="mb-3">
                    {!! __('xenforo::account.Your TroopTracker account is linked to XenForo provider ID: :id.', ['id' => '<code>'.e($xenforo_login->provider_id).'</code>']) !!}
                </p>
            @else
                <p class="mb-3">
                    {{ __('xenforo::account.Your TroopTracker account is not yet linked to a XenForo account.') }}
                </p>
            @endif

            <a href="{{ route('auth.oauth-redirect', 'xenforo') }}"
               class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                <img src="https://xenforo.com/community/styles/default/xenforo/xenforo-favicon.png"
                     alt="{{ __('xenforo::account.XenForo Logo') }}"
                     style="width: 18px; height: 18px;"
                     class="me-2">
                <span>{{ $xenforo_login ? 'Relink XenForo Account' : 'Link XenForo Account' }}</span>
            </a>

            @if($offers_card)
                <form method="POST" action="{{ route('account.xenforo.card.update') }}" class="mt-4">
                    @csrf
                    <div class="form-check mb-2">
                        <input type="hidden" name="show_card" value="0">
                        <input class="form-check-input" type="checkbox" name="show_card" value="1"
                               id="show_card" @checked($shows_card)>
                        <label class="form-check-label" for="show_card">
                            {{ __('xenforo::account.Show my trooper card under my forum posts') }}
                        </label>
                    </div>
                    <p class="form-text mb-3">
                        {{ __('xenforo::account.The card shows your troop count and links to your service record.') }}
                    </p>
                    <button type="submit" class="btn btn-primary btn-sm">{{ __('xenforo::account.Save') }}</button>
                </form>
            @endif
        </x-card>
    </x-slim-container>
@endsection
