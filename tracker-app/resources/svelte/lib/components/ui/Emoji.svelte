<script lang="ts">
    /** One of the drawn emoji in public/img/emoji, shown inline with text. */
    interface Props {
        name: string;
        alt?: string;
    }

    let { name, alt = "" }: Props = $props();
</script>

<img class="emoji" src="/img/emoji/{name}.svg" {alt} width="64" height="64" />

<style>
    .emoji {
        width: 1.3em;
        height: 1.3em;
        vertical-align: -0.3em;
    }
</style>
