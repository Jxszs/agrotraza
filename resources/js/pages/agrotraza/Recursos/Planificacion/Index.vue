<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ArrowRight, FileBarChart, Package, Sprout } from '@lucide/vue';
import { ref } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatCard from '@/components/agrotraza/StatCard.vue';
import { Button } from '@/components/ui/button';
import { esGestor } from '@/lib/agrotraza';
import type { ResumenRecursoCiclo, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Recursos', href: '/recursos' },
            { title: 'Planificación', href: '/recursos/planificacion' },
        ],
    },
});

const props = defineProps<{
    resumen: ResumenRecursoCiclo[];
    ciclos: SelectOption[];
    totales: { ciclos: number; recursos: number };
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);
const cicloSeleccionado = ref('');

function abrirCiclo(): void {
    if (cicloSeleccionado.value) {
        router.get(`/recursos/planificacion/${cicloSeleccionado.value}`);
    }
}
</script>

<template>
    <Head title="Planificación de recursos" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Planificación de recursos"
            description="Compara la cantidad estimada con el uso real por ciclo y recurso. Los cálculos se normalizan por tipo de unidad para no mezclar kilogramos con litros."
        >
            <template #actions>
                <Link href="/recursos">
                    <Button variant="outline" size="sm"
                        ><Package /> Catálogo</Button
                    >
                </Link>
                <Link
                    v-if="puedeGestionar"
                    href="/recursos/planificacion/estimaciones/create"
                >
                    <Button size="sm"><FileBarChart /> Nueva estimación</Button>
                </Link>
                <Link
                    v-if="puedeGestionar"
                    href="/recursos/planificacion/usos/create"
                >
                    <Button size="sm" variant="outline"
                        ><Sprout /> Registrar uso</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <div class="mb-5 grid gap-4 sm:grid-cols-3">
            <StatCard
                title="Ciclos con recursos"
                :value="props.totales.ciclos"
                detail="Estimación o uso registrado"
                :icon="Sprout"
            />
            <StatCard
                title="Recursos activos"
                :value="props.totales.recursos"
                detail="Disponibles para planificar"
                :icon="Package"
            />
            <StatCard
                title="Criterio"
                value="Estimado vs. usado"
                detail="Comparación por recurso y ciclo"
                :icon="FileBarChart"
            />
        </div>

        <div
            class="agro-panel mb-5 flex flex-col gap-2 p-4 sm:flex-row sm:items-end"
        >
            <div class="flex-1">
                <label
                    class="mb-1.5 block text-xs font-medium text-muted-foreground"
                    >Ir al detalle de un ciclo</label
                >
                <select
                    v-model="cicloSeleccionado"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                >
                    <option value="">Seleccione un ciclo</option>
                    <option
                        v-for="ciclo in props.ciclos"
                        :key="ciclo.value"
                        :value="ciclo.value"
                    >
                        {{ ciclo.label }}
                    </option>
                </select>
            </div>
            <Button size="sm" :disabled="!cicloSeleccionado" @click="abrirCiclo"
                >Abrir <ArrowRight
            /></Button>
        </div>

        <div class="agro-panel overflow-hidden">
            <div v-if="props.resumen.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Ciclo</th>
                            <th class="agro-th">Cultivo</th>
                            <th class="agro-th text-right">Recursos</th>
                            <th class="agro-th text-right">Estimaciones</th>
                            <th class="agro-th text-right">Usos</th>
                            <th class="agro-th text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="fila in props.resumen"
                            :key="fila.ciclo.id"
                            class="border-t border-border/60"
                        >
                            <td class="agro-td font-medium">
                                {{ fila.ciclo.etiqueta }}
                            </td>
                            <td class="agro-td">
                                {{ fila.ciclo.cultivo_nombre }}
                            </td>
                            <td class="agro-td text-right tabular-nums">
                                {{ fila.recursos }}
                            </td>
                            <td class="agro-td text-right tabular-nums">
                                {{ fila.estimaciones }}
                            </td>
                            <td class="agro-td text-right tabular-nums">
                                {{ fila.usos }}
                            </td>
                            <td class="agro-td text-right">
                                <Link
                                    :href="`/recursos/planificacion/${fila.ciclo.id}`"
                                    class="text-sm text-primary hover:underline"
                                >
                                    Ver comparación →
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="Sin recursos planificados"
                description="Registra una estimación o un uso real para comenzar la comparación por ciclo."
            />
        </div>
    </div>
</template>
