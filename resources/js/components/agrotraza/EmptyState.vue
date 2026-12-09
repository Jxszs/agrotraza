<script setup lang="ts">
defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center justify-center gap-1 px-4 py-12 text-center"
    >
        <p class="font-medium">{{ title ?? 'No hay registros' }}</p>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
        <slot />
    </div>
</template>
