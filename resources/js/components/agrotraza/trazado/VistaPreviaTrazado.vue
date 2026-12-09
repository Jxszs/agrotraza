<script setup lang="ts">
import { computed } from 'vue';
import { anilloDe } from '@/lib/agrotraza/trazado';
import type { FeatureTrazado } from '@/lib/agrotraza/trazado';

const props = defineProps<{
    features: FeatureTrazado[];
    invalidas: string[];
}>();

const ANCHO = 640;
const ALTO = 300;
const MARGEN = 18;

const limites = computed(() => {
    const puntos = props.features.flatMap((feature) => anilloDe(feature));

    if (puntos.length === 0) {
        return { minX: 0, maxX: 1, minY: 0, maxY: 1 };
    }

    const xs = puntos
        .map((punto) => punto[0])
        .filter((valor): valor is number => Number.isFinite(valor));
    const ys = puntos
        .map((punto) => punto[1])
        .filter((valor): valor is number => Number.isFinite(valor));

    if (xs.length === 0 || ys.length === 0) {
        return { minX: 0, maxX: 1, minY: 0, maxY: 1 };
    }

    const minX = Math.min(...xs);
    const maxX = Math.max(...xs);
    const minY = Math.min(...ys);
    const maxY = Math.max(...ys);

    return {
        minX,
        maxX: maxX === minX ? minX + 1 : maxX,
        minY,
        maxY: maxY === minY ? minY + 1 : maxY,
    };
});

function proyectar(punto: number[]): string {
    const { minX, maxX, minY, maxY } = limites.value;
    const x =
        ((punto[0] - minX) / (maxX - minX)) * (ANCHO - MARGEN * 2) + MARGEN;
    const y =
        (1 - (punto[1] - minY) / (maxY - minY)) * (ALTO - MARGEN * 2) + MARGEN;

    return `${x.toFixed(2)},${y.toFixed(2)}`;
}

function puntos(feature: FeatureTrazado): string {
    return anilloDe(feature).map(proyectar).join(' ');
}

function color(feature: FeatureTrazado): string {
    if (props.invalidas.includes(feature.properties.clave)) {
        return '#dc2626';
    }

    if (feature.properties.tipo === 'predio') {
        return '#2563eb';
    }

    return feature.properties.tipo === 'sector' ? '#16a34a' : '#f59e0b';
}
</script>

<template>
    <div class="overflow-hidden rounded-md border border-border/70 bg-muted/30">
        <svg
            :viewBox="`0 0 ${ANCHO} ${ALTO}`"
            class="h-48 w-full"
            role="img"
            aria-label="Vista previa del trazado"
        >
            <rect :width="ANCHO" :height="ALTO" fill="transparent" />
            <polygon
                v-for="feature in features"
                :key="feature.properties.clave"
                :points="puntos(feature)"
                :fill="color(feature)"
                fill-opacity="0.12"
                :stroke="color(feature)"
                stroke-width="2"
            />
            <text
                v-for="feature in features"
                :key="`${feature.properties.clave}-etiqueta`"
                :x="proyectar(anilloDe(feature)[0] ?? [0, 0]).split(',')[0]"
                :y="
                    Number(
                        proyectar(anilloDe(feature)[0] ?? [0, 0]).split(',')[1],
                    ) - 6
                "
                class="fill-foreground text-[10px]"
            >
                {{ feature.properties.tipo }}
            </text>
        </svg>
    </div>
</template>
