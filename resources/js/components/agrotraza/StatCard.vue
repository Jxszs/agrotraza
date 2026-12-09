<script setup lang="ts">
import type { LucideIcon } from '@lucide/vue';
import { Card, CardContent } from '@/components/ui/card';

defineProps<{
    title: string;
    value: string | number;
    detail?: string;
    icon?: LucideIcon;
}>();
</script>

<template>
    <Card class="gap-2 py-5">
        <CardContent class="flex items-start justify-between gap-4">
            <div>
                <p class="text-sm text-muted-foreground">{{ title }}</p>
                <p class="mt-1 text-3xl font-semibold tracking-tight">
                    {{ value }}
                </p>
                <p v-if="detail" class="mt-1 text-xs text-muted-foreground">
                    {{ detail }}
                </p>
            </div>
            <component
                :is="icon"
                v-if="icon"
                class="size-5 shrink-0 text-muted-foreground"
            />
        </CardContent>
    </Card>
</template>
