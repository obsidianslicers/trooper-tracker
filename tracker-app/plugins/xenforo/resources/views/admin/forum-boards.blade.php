@extends('layouts.base')

@section('page-title', __('xenforo::admin.Forum boards'))

@section('content')
    <x-slim-container class="mt-4">
        <p class="text-muted">
            {{ __('xenforo::admin.Threads in your event forums that belong in the archive: ones no event links to, and ones whose event is closed or cancelled. Sticky threads are left alone.') }}
        </p>

        @forelse($forums as $forum)
            <x-card :label="__('xenforo::admin.Forum #:id', ['id' => $forum['event_forum_id']])">
                <p class="small text-muted">
                    @if(!empty($forum['used_by']))
                        {{ __('xenforo::admin.Used by :names.', ['names' => implode(', ', $forum['used_by'])]) }}
                    @endif
                    @if(filled($forum_url))
                        <a href="{{ $forum_url }}/forums/{{ $forum['event_forum_id'] }}/"
                           target="_blank"
                           rel="noopener noreferrer">{{ __('xenforo::admin.Open on the forum') }}</a>
                    @endif
                </p>

                @if($forum['threads'] === null)
                    <p class="text-danger mb-0">{{ __('xenforo::admin.The forum could not be read. Check the forum URL and API key on the Plugins page.') }}</p>
                @elseif($forum['threads'] === [])
                    <p class="mb-0">{{ __('xenforo::admin.Nothing to move. This board is clear.') }}</p>
                @else
                    @if($forum['archive_forum_id'] === null)
                        <p class="text-warning">{{ __('xenforo::admin.This forum has no archive forum. Set one on the organization or event type to move threads.') }}</p>
                    @endif

                    <form method="POST"
                          action="{{ route('plugins.xenforo.admin.forum-boards.archive') }}">
                        @csrf
                        <input type="hidden"
                               name="event_forum_id"
                               value="{{ $forum['event_forum_id'] }}">
                        <div class="table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th><span class="visually-hidden">{{ __('xenforo::admin.Move') }}</span></th>
                                        <th>{{ __('xenforo::admin.Thread') }}</th>
                                        <th>{{ __('xenforo::admin.Why') }}</th>
                                        <th>{{ __('xenforo::admin.Last post') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($forum['threads'] as $thread)
                                        <tr>
                                            <td>
                                                <input class="form-check-input"
                                                       type="checkbox"
                                                       name="thread_ids[]"
                                                       value="{{ $thread['thread_id'] }}"
                                                       id="thread-{{ $thread['thread_id'] }}"
                                                       aria-label="{{ __('xenforo::admin.Move :title', ['title' => $thread['title']]) }}"
                                                       checked>
                                            </td>
                                            <td>
                                                <a href="{{ $thread['view_url'] }}"
                                                   target="_blank"
                                                   rel="noopener noreferrer">{{ $thread['title'] }}</a>
                                                @if($thread['event'] !== null)
                                                    <div class="small">
                                                        <a href="{{ route('events.display', ['event' => $thread['event']]) }}">{{ $thread['event']->name }}</a>
                                                    </div>
                                                @endif
                                            </td>
                                            <td>{{ $thread['reason']->label() }}</td>
                                            <td class="text-nowrap">
                                                {{ $thread['last_post_date'] > 0 ? \Carbon\Carbon::createFromTimestamp($thread['last_post_date'])->localFormat('M j, Y') : '' }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <button type="submit"
                                class="btn btn-primary"
                                @disabled($forum['archive_forum_id'] === null)>
                            {{ __('xenforo::admin.Move checked threads to the archive') }}
                        </button>
                    </form>
                @endif
            </x-card>
        @empty
            <x-card>
                <p class="mb-0">{{ __('xenforo::admin.No event forums are set. Add one on an organization or event type.') }}</p>
            </x-card>
        @endforelse
    </x-slim-container>
@endsection
