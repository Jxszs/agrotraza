<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';

const props = defineProps<{
    value: string;
    label?: string;
}>();

const clases = computed(() => {
    if (
        [
            'finalizada',
            'completado',
            'activo',
            'en_produccion',
            'verificado',
        ].includes(props.value)
    ) {
        return 'border-transparent bg-emerald-600 text-white';
    }

    if (['anulada', 'fallido', 'inactivo'].includes(props.value)) {
        return 'border-transparent bg-red-600 text-white';
    }

    if (
        ['registrada', 'en_proceso', 'mantenimiento', 'pendiente'].includes(
            props.value,
        )
    ) {
        return 'border-transparent bg-amber-500 text-white';
    }

    return 'border-border text-muted-foreground';
});
</script>

<template>
    <Badge :class="clases">{{ label ?? value }}</Badge>
</template>
