<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, FileBarChart, Pencil, Plus, Sprout } from '@lucide/vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { esGestor } from '@/lib/agrotraza';
import type {
    CicloCultivo,
    EstimacionRecurso,
    FilaRecurso,
    SelectOption,
    UsoRecurso,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Recursos', href: '/recursos' },
            { title: 'Planificación', href: '/recursos/planificacion' },
            { title: 'Comparación', href: '#' },
        ],
    },
});

const props = defineProps<{
    ciclo: CicloCultivo;
    comparacion: { ciclo_id: number; ciclo_etiqueta: string };
    filas: FilaRecurso[];
    estimaciones: EstimacionRecurso[];
    usos: UsoRecurso[];
    recursos: SelectOption[];
    unidades: SelectOption[];
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);
const numero = new Intl.NumberFormat('es-CO', { maximumFractionDigits: 2 });

function formato(valor: number | null): string {
    return valor === null ? '—' : numero.format(valor);
}
</script>

<template>
    <Head :title="`Recursos · ${props.ciclo.cultivo_nombre}`" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Planificación de recursos"
            :description="props.comparacion.ciclo_etiqueta"
        >
            <template #actions>
                <Link href="/recursos/planificacion">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
                <Link
                    v-if="puedeGestionar"
                    :href="`/recursos/planificacion/estimaciones/create?ciclo_id=${props.ciclo.id}`"
                >
                    <Button size="sm"><Plus /> Nueva estimación</Button>
                </Link>
                <Link
                    v-if="puedeGestionar"
                    :href="`/recursos/planificacion/usos/create?ciclo_id=${props.ciclo.id}`"
                >
                    <Button size="sm" variant="outline"
                        ><Sprout /> Registrar uso</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <div
            class="mb-5 flex flex-wrap items-center gap-3 rounded-md border border-border/70 bg-muted/40 p-4 text-sm"
        >
            <span class="text-muted-foreground">Ciclo:</span>
            <span class="font-medium">{{ props.ciclo.cultivo_nombre }}</span>
            <StatusBadge
                :value="props.ciclo.estado"
                :label="props.ciclo.estado_label"
            />
            <span class="text-muted-foreground"
                >Superficie: {{ props.ciclo.superficie }} ha</span
            >
            <Link
                :href="`/ciclos/${props.ciclo.id}`"
                class="text-primary hover:underline"
                >Ver detalle del ciclo →</Link
            >
        </div>

        <Card class="mb-5">
            <CardHeader
                ><CardTitle class="text-base"
                    >Estimado vs. uso real por recurso</CardTitle
                ></CardHeader
            >
            <CardContent>
                <div v-if="props.filas.length" class="overflow-x-auto">
                    <table class="agro-table">
                        <thead class="bg-muted/40">
                            <tr>
                                <th class="agro-th">Recurso</th>
                                <th class="agro-th">Categoría</th>
                                <th class="agro-th text-right">Estimado</th>
                                <th class="agro-th text-right">Usado</th>
                                <th class="agro-th text-right">Diferencia</th>
                                <th class="agro-th text-right">Desviación</th>
                                <th class="agro-th">Base</th>
                            </tr>
                        </thead>
                        <tbody>
                            <template
                                v-for="fila in props.filas"
                                :key="fila.recurso_id"
                            >
                                <tr class="border-t border-border/60">
                                    <td class="agro-td font-medium">
                                        {{ fila.recurso_nombre }}
                                        <p
                                            class="text-xs font-normal text-muted-foreground"
                                        >
                                            {{ fila.estimaciones_count }}
                                            estimación(es) ·
                                            {{ fila.usos_count }} uso(s)
                                        </p>
                                    </td>
                                    <td class="agro-td text-muted-foreground">
                                        {{ fila.recurso_tipo }}
                                    </td>
                                    <td class="agro-td text-right tabular-nums">
                                        {{ formato(fila.estimada_base) }}
                                    </td>
                                    <td
                                        class="agro-td text-right font-medium tabular-nums"
                                    >
                                        {{ formato(fila.usada_base) }}
                                    </td>
                                    <td class="agro-td text-right tabular-nums">
                                        {{ formato(fila.diferencia) }}
                                    </td>
                                    <td class="agro-td text-right tabular-nums">
                                        {{
                                            fila.porcentaje === null
                                                ? '—'
                                                : `${formato(fila.porcentaje)} %`
                                        }}
                                    </td>
                                    <td class="agro-td text-muted-foreground">
                                        {{ fila.unidad_base }}
                                    </td>
                                </tr>
                                <tr
                                    v-if="!fila.comparable"
                                    :key="`${fila.recurso_id}-alerta`"
                                    class="border-t border-border/60 bg-amber-500/10"
                                >
                                    <td
                                        colspan="7"
                                        class="agro-td text-xs text-amber-700 dark:text-amber-300"
                                    >
                                        La estimación y los usos registran
                                        unidades de tipos distintos; no se
                                        calcula diferencia para evitar
                                        comparaciones inválidas.
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="Sin estimaciones ni usos"
                    description="Registra una estimación de recurso o un consumo real para ver la comparación."
                />
                <p class="mt-4 text-xs text-muted-foreground">
                    Las dosis y cantidades son datos introducidos por el usuario
                    y no constituyen recomendaciones agronómicas certificadas.
                </p>
            </CardContent>
        </Card>

        <div class="grid gap-5 xl:grid-cols-2">
            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Historial de estimaciones</CardTitle
                    ></CardHeader
                >
                <CardContent>
                    <div
                        v-if="props.estimaciones.length"
                        class="overflow-x-auto"
                    >
                        <table class="agro-table">
                            <thead class="bg-muted/40">
                                <tr>
                                    <th class="agro-th">Recurso</th>
                                    <th class="agro-th text-right">
                                        Superficie
                                    </th>
                                    <th class="agro-th text-right">Dosis</th>
                                    <th class="agro-th text-right">Estimado</th>
                                    <th class="agro-th">Fecha</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="estimacion in props.estimaciones"
                                    :key="estimacion.id"
                                    class="border-t border-border/60"
                                >
                                    <td class="agro-td font-medium">
                                        {{ estimacion.recurso_nombre }}
                                    </td>
                                    <td class="agro-td text-right tabular-nums">
                                        {{ estimacion.superficie_ha }} ha
                                    </td>
                                    <td class="agro-td text-right tabular-nums">
                                        {{ estimacion.dosis }}
                                        {{ estimacion.unidad_simbolo }}/ha
                                    </td>
                                    <td
                                        class="agro-td text-right font-medium tabular-nums"
                                    >
                                        {{ estimacion.cantidad_estimada }}
                                        {{ estimacion.unidad_simbolo }}
                                    </td>
                                    <td class="agro-td text-muted-foreground">
                                        {{ estimacion.fecha }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState
                        v-else
                        title="Sin estimaciones"
                        description="Las estimaciones quedarán registradas aquí."
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Historial de uso real</CardTitle
                    ></CardHeader
                >
                <CardContent>
                    <div v-if="props.usos.length" class="overflow-x-auto">
                        <table class="agro-table">
                            <thead class="bg-muted/40">
                                <tr>
                                    <th class="agro-th">Recurso</th>
                                    <th class="agro-th text-right">Cantidad</th>
                                    <th class="agro-th">Fecha</th>
                                    <th class="agro-th">Registrado por</th>
                                    <th class="agro-th text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="uso in props.usos"
                                    :key="uso.id"
                                    class="border-t border-border/60"
                                >
                                    <td class="agro-td font-medium">
                                        {{ uso.recurso_nombre }}
                                    </td>
                                    <td
                                        class="agro-td text-right font-medium tabular-nums"
                                    >
                                        {{ uso.cantidad }}
                                        {{ uso.unidad_simbolo }}
                                    </td>
                                    <td class="agro-td tabular-nums">
                                        {{ uso.fecha_formato }}
                                    </td>
                                    <td class="agro-td text-muted-foreground">
                                        {{ uso.usuario }}
                                    </td>
                                    <td class="agro-td text-right">
                                        <Link
                                            v-if="puedeGestionar"
                                            :href="`/recursos/planificacion/usos/${uso.id}/edit`"
                                        >
                                            <Button
                                                variant="ghost"
                                                size="icon-sm"
                                                title="Corregir"
                                                ><Pencil
                                            /></Button>
                                        </Link>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState
                        v-else
                        title="Sin usos registrados"
                        description="Los consumos reales aparecerán aquí."
                    />
                </CardContent>
            </Card>
        </div>

        <p class="mt-5 flex items-center gap-2 text-xs text-muted-foreground">
            <FileBarChart class="size-4" />
            Los cambios de dosis y correcciones de uso quedan registrados en
            auditoría; las estimaciones anteriores se conservan.
        </p>
    </div>
</template>
