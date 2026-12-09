<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import type { PaginationLink } from '@/types';

defineProps<{
    links: PaginationLink[];
}>();
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="flex flex-wrap items-center justify-end gap-1 border-t border-border/70 pt-4"
    >
        <Link
            v-for="(link, index) in links"
            :key="index"
            :href="link.url ?? '#'"
            class="inline-flex h-8 min-w-8 items-center justify-center rounded-md px-2 text-xs font-medium transition-colors"
            :class="
                link.active
                    ? 'bg-primary text-primary-foreground'
                    : 'border border-border text-muted-foreground hover:bg-accent hover:text-foreground'
            "
            :aria-current="link.active ? 'page' : undefined"
            v-html="link.label"
        />
    </nav>
</template>
