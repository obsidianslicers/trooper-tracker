<script lang="ts">
    import type { EmojiName } from "$lib/domains/types.svelte";

    /** One of the drawn emoji (App\Enums\Emoji), shown inline with text. */
    interface Props {
        name: EmojiName;
        alt?: string;
    }

    let { name, alt = "" }: Props = $props();
</script>

<img class="emoji" src="/img/emoji/{name}.svg" {alt} width="64" height="64" />
