<script setup lang="ts">
import { MapPinned, PenLine, Slash } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import type {
    ModalidadGuardada,
    ModalidadTrazado,
} from '@/lib/agrotraza/trazado';

const props = withDefaults(
    defineProps<{
        modelValue: ModalidadTrazado;
        bloqueada: boolean;
        modalidadGuardada?: ModalidadGuardada | null;
    }>(),
    {
        modalidadGuardada: null,
    },
);

const emit = defineEmits<{
    'update:modelValue': [valor: ModalidadTrazado];
    reiniciar: [valor: ModalidadGuardada];
}>();

const opciones = [
    {
        valor: 'ninguno' as const,
        titulo: 'Sin trazado',
        detalle: 'Solo datos generales',
        icono: Slash,
    },
    {
        valor: 'geografico' as const,
        titulo: 'Mapa geográfico',
        detalle: 'Perímetro sobre mapa y teselas',
        icono: MapPinned,
    },
    {
        valor: 'plano' as const,
        titulo: 'Plano 2D',
        detalle: 'Metros, cuadrícula y escala real',
        icono: PenLine,
    },
];

function elegir(valor: ModalidadTrazado): void {
    if (props.bloqueada && valor !== props.modelValue && valor !== 'ninguno') {
        emit('reiniciar', valor);

        return;
    }

    emit('update:modelValue', valor);
}
</script>

<template>
    <div class="mb-4 space-y-2">
        <div class="grid gap-2 sm:grid-cols-3">
            <button
                v-for="opcion in opciones"
                :key="opcion.valor"
                type="button"
                class="flex items-start gap-2 rounded-md border p-3 text-left text-sm transition-colors"
                :class="
                    modelValue === opcion.valor
                        ? 'border-primary bg-primary/5 text-foreground'
                        : 'border-border/70 bg-background text-muted-foreground hover:border-primary/50'
                "
                @click="elegir(opcion.valor)"
            >
                <component :is="opcion.icono" class="mt-0.5 size-4 shrink-0" />
                <span class="min-w-0">
                    <span class="block font-medium text-foreground">{{
                        opcion.titulo
                    }}</span>
                    <span class="block text-xs">{{ opcion.detalle }}</span>
                </span>
            </button>
        </div>
        <p
            v-if="
                bloqueada &&
                modalidadGuardada !== null &&
                modelValue !== modalidadGuardada
            "
            class="text-xs text-muted-foreground"
        >
            El trazado guardado usa otra modalidad. Cambiar requiere reiniciar
            las geometrías; sectores, lotes y su historial se conservan.
            <Button
                type="button"
                variant="link"
                size="sm"
                class="h-auto p-0"
                @click="
                    emit(
                        'reiniciar',
                        modelValue === 'plano' ? 'plano' : 'geografico',
                    )
                "
            >
                Reiniciar trazado
            </Button>
        </p>
    </div>
</template>
