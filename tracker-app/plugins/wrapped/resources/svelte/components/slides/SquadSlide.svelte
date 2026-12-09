<script lang="ts">
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const story = $derived(vm.story);
</script>

<p class="kicker rise">{vm.t('Your squad')}</p>
<p class="line rise d1">{vm.t('The troopers you stood beside most')}</p>

<div class="holograms">
    {#each story.squad as member, index (member.name)}
        <div class="hologram rise"
             style:--i={index * 2 + 2}>
            {#if member.photo}
                <img class="photo"
                     src={member.photo}
                     alt=""
                     loading="lazy"
                     referrerpolicy="no-referrer" />
            {:else}
                <i class="fa fa-user-astronaut"
                   aria-hidden="true"></i>
            {/if}
            <div>
                <div class="name">{member.name}</div>
                <div class="together">{vm.t(':count troop together|:count troops together', { count: vm.number(member.troops) }, member.troops)}</div>
            </div>
        </div>
    {/each}
</div>

{#if story.biggest_troop && story.biggest_troop.troopers > 1 && story.event_types.length <= 1}
    <p class="line rise d9">{vm.t('Your biggest troop: :event, with :count troopers.', { event: story.biggest_troop.event, count: vm.number(story.biggest_troop.troopers) })}</p>
{/if}

<style>
    .holograms {
        display: flex;
        flex-direction: column;
        gap: 1rem;
        margin: 1.5rem 0;
    }

    .hologram {
        position: relative;
        display: flex;
        align-items: center;
        gap: 1rem;
        padding: 0.9rem 1.1rem;
        text-align: left;
        color: #9fe8ff;
        border: 1px solid rgba(110, 210, 255, 0.55);
        border-radius: 0.5rem;
        background:
            repeating-linear-gradient(0deg, rgba(120, 220, 255, 0.12) 0 2px, transparent 2px 4px),
            rgba(40, 140, 220, 0.12);
        box-shadow: 0 0 18px rgba(80, 190, 255, 0.35), inset 0 0 18px rgba(80, 190, 255, 0.2);
        animation: flicker 4s steps(1) 1.2s infinite;
    }

    .hologram i {
        font-size: 2.2rem;
        text-shadow: 0 0 12px #4bd5ee;
    }

    .photo {
        flex: none;
        width: 3.5rem;
        height: 3.5rem;
        object-fit: cover;
        object-position: top;
        border-radius: 50%;
        border: 2px solid rgba(110, 210, 255, 0.8);
        box-shadow: 0 0 14px rgba(75, 213, 238, 0.7);
        filter: sepia(0.35) hue-rotate(160deg) saturate(1.4) brightness(1.1);
    }

    .name {
        font-weight: 700;
        font-size: 1.2rem;
        overflow-wrap: anywhere;
    }

    .together {
        font-size: 0.9rem;
        opacity: 0.85;
    }

    @keyframes flicker {
        0%, 100% { opacity: 1; }
        47% { opacity: 0.55; }
        48% { opacity: 1; }
        72% { opacity: 0.8; }
        73% { opacity: 1; }
    }

    @media (prefers-reduced-motion: reduce) {
        .hologram { animation: none; }
    }
</style>
