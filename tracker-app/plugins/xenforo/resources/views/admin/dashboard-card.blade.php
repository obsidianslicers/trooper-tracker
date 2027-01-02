<x-dashboard-card :label="__('xenforo::admin.Forum boards')"
                  :url="route('plugins.xenforo.admin.forum-boards.index')"
                  icon="fa-broom">
    {{ __('xenforo::admin.Find event threads that are clogging the forum and move them to the archive.') }}
</x-dashboard-card>
