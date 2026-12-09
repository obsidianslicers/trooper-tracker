<script lang="ts">
    import SaberBar from './SaberBar.svelte';
    import type { NamedCount } from '../models/types';
    import type { WrappedStoryViewModel } from '../models/WrappedStoryViewModel.svelte';

    interface Props {
        vm: WrappedStoryViewModel;
        items: NamedCount[];
    }

    let { vm, items }: Props = $props();

    const colors = ['blue', 'green', 'purple', 'yellow', 'red'] as const;
    const most = $derived(Math.max(...items.map((item) => item.troops), 1));
</script>

<ol class="ranked">
    {#each items as item, index (item.name)}
        <li class="rise"
            style:--i={index + 2}>
            <div class="d-flex justify-content-between gap-2">
                <span class="name">
                    <span class="rank">{index + 1}</span>
                    {item.name}
                </span>
                <span class="troops">{vm.t(':count troop|:count troops', { count: vm.number(item.troops) }, item.troops)}</span>
            </div>
            <SaberBar length={item.troops / most}
                      color={colors[index % colors.length]}
                      delay={0.5 + index * 0.25} />
        </li>
    {/each}
</ol>

<style>
    .ranked {
        list-style: none;
        padding: 0;
        margin: 1.5rem 0 0;
        text-align: left;
    }

    li {
        margin-bottom: 1.1rem;
    }

    .name {
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .rank {
        display: inline-block;
        min-width: 1.5rem;
        color: #ffd23f;
    }

    .troops {
        flex: none;
        color: #9fc8ff;
    }
</style>
