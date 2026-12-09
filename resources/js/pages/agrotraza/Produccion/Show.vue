<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Pencil, Plus, Sprout } from '@lucide/vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type {
    CicloCultivo,
    ComparacionProduccion,
    EstimacionProduccion,
    ProduccionReal,
} from '@/types';
import { esGestor } from '@/lib/agrotraza';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Producción', href: '/produccion' },
            { title: 'Comparación', href: '#' },
        ],
    },
});

const props = defineProps<{
    ciclo: CicloCultivo;
    comparacion: ComparacionProduccion;
    estimaciones: EstimacionProduccion[];
    reales: ProduccionReal[];
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);
const numero = new Intl.NumberFormat('es-CO', { maximumFractionDigits: 2 });

function formato(valor: number | null): string {
    return valor === null ? '—' : numero.format(valor);
}
</script>

<template>
    <Head :title="`Producción · ${props.ciclo.cultivo_nombre}`" />

    <div class="p-4 md:p-6">
        <PageHeader
            :title="`Producción de ${props.ciclo.cultivo_nombre}`"
            :description="props.ciclo.ruta_lote"
        >
            <template #actions>
                <Link href="/produccion">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
                <Link
                    v-if="puedeGestionar"
                    :href="`/produccion/estimaciones/create?ciclo_id=${props.ciclo.id}`"
                >
                    <Button size="sm"><Plus /> Nueva estimación</Button>
                </Link>
                <Link
                    v-if="puedeGestionar"
                    :href="`/produccion/reales/create?ciclo_id=${props.ciclo.id}`"
                >
                    <Button size="sm" variant="outline"
                        ><Sprout /> Registrar cosecha</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-5 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader>
                    <CardTitle class="text-base"
                        >Comparación proyectada vs. real</CardTitle
                    >
                </CardHeader>
                <CardContent>
                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="rounded-md border border-border/70 p-4">
                            <p class="text-xs text-muted-foreground">
                                Producción proyectada
                            </p>
                            <p class="mt-1 text-2xl font-semibold tabular-nums">
                                {{ formato(props.comparacion.estimada_base) }}
                                <span class="text-sm text-muted-foreground">{{
                                    props.comparacion.unidad_base
                                }}</span>
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{
                                    props.comparacion.estimacion
                                        ? `${props.comparacion.estimacion.superficie_ha} ha × ${props.comparacion.estimacion.rendimiento} ${props.comparacion.estimacion.unidad_simbolo}/ha`
                                        : 'Sin estimación registrada'
                                }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border/70 p-4">
                            <p class="text-xs text-muted-foreground">
                                Producción real acumulada
                            </p>
                            <p class="mt-1 text-2xl font-semibold tabular-nums">
                                {{ formato(props.comparacion.real_base) }}
                                <span class="text-sm text-muted-foreground">{{
                                    props.comparacion.unidad_base
                                }}</span>
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ props.reales.length }} cosecha(s)
                                registrada(s)
                            </p>
                        </div>
                        <div class="rounded-md border border-border/70 p-4">
                            <p class="text-xs text-muted-foreground">
                                Diferencia
                            </p>
                            <p class="mt-1 text-2xl font-semibold tabular-nums">
                                {{ formato(props.comparacion.diferencia) }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{
                                    props.comparacion.porcentaje === null
                                        ? '—'
                                        : `${formato(props.comparacion.porcentaje)} %`
                                }}
                                respecto a la proyectada
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="!props.comparacion.comparable"
                        class="mt-4 rounded-md border border-amber-500/40 bg-amber-500/10 p-3 text-xs text-amber-700 dark:text-amber-300"
                    >
                        Las unidades de la estimación y de las cosechas son de
                        tipos distintos. No se calcula una diferencia para
                        evitar comparaciones inválidas.
                    </div>
                    <p class="mt-4 text-xs text-muted-foreground">
                        La producción proyectada es una estimación con los datos
                        introducidos, no una recomendación agronómica
                        certificada.
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Datos del ciclo</CardTitle
                    ></CardHeader
                >
                <CardContent class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-muted-foreground">Superficie</span>
                        <span class="font-medium tabular-nums"
                            >{{ props.ciclo.superficie }} ha</span
                        >
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted-foreground">Estado</span>
                        <StatusBadge
                            :value="props.ciclo.estado"
                            :label="props.ciclo.estado_label"
                        />
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted-foreground">Estimaciones</span>
                        <span class="font-medium tabular-nums">{{
                            props.comparacion.estimaciones_count
                        }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted-foreground">Cosechas</span>
                        <span class="font-medium tabular-nums">{{
                            props.reales.length
                        }}</span>
                    </div>
                    <Link
                        :href="`/ciclos/${props.ciclo.id}`"
                        class="text-sm text-primary hover:underline"
                    >
                        Ver detalle del ciclo →
                    </Link>
                </CardContent>
            </Card>
        </div>

        <Card class="mt-5">
            <CardHeader
                ><CardTitle class="text-base"
                    >Historial de estimaciones</CardTitle
                ></CardHeader
            >
            <CardContent>
                <div v-if="props.estimaciones.length" class="overflow-x-auto">
                    <table class="agro-table">
                        <thead class="bg-muted/40">
                            <tr>
                                <th class="agro-th">Fecha</th>
                                <th class="agro-th text-right">Superficie</th>
                                <th class="agro-th text-right">Rendimiento</th>
                                <th class="agro-th text-right">Proyectada</th>
                                <th class="agro-th">Unidad</th>
                                <th class="agro-th">Registrado por</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="estimacion in props.estimaciones"
                                :key="estimacion.id"
                                class="border-t border-border/60"
                            >
                                <td class="agro-td tabular-nums">
                                    {{ estimacion.fecha }}
                                </td>
                                <td class="agro-td text-right tabular-nums">
                                    {{ estimacion.superficie_ha }} ha
                                </td>
                                <td class="agro-td text-right tabular-nums">
                                    {{ estimacion.rendimiento }}
                                    {{ estimacion.unidad_simbolo }}/ha
                                </td>
                                <td
                                    class="agro-td text-right font-medium tabular-nums"
                                >
                                    {{ estimacion.produccion_estimada }}
                                    {{ estimacion.unidad_simbolo }}
                                </td>
                                <td class="agro-td">
                                    {{ estimacion.unidad_base }}
                                </td>
                                <td class="agro-td text-muted-foreground">
                                    {{ estimacion.usuario }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="Sin estimaciones"
                    description="Registra la primera estimación de producción para este ciclo."
                />
            </CardContent>
        </Card>

        <Card class="mt-5">
            <CardHeader
                ><CardTitle class="text-base"
                    >Historial de producción real</CardTitle
                ></CardHeader
            >
            <CardContent>
                <div v-if="props.reales.length" class="overflow-x-auto">
                    <table class="agro-table">
                        <thead class="bg-muted/40">
                            <tr>
                                <th class="agro-th">Fecha</th>
                                <th class="agro-th text-right">Cantidad</th>
                                <th class="agro-th">Unidad</th>
                                <th class="agro-th">Registrado por</th>
                                <th class="agro-th">Observaciones</th>
                                <th class="agro-th text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="real in props.reales"
                                :key="real.id"
                                class="border-t border-border/60"
                            >
                                <td class="agro-td tabular-nums">
                                    {{ real.fecha_formato }}
                                </td>
                                <td
                                    class="agro-td text-right font-medium tabular-nums"
                                >
                                    {{ real.cantidad }}
                                    {{ real.unidad_simbolo }}
                                </td>
                                <td class="agro-td">{{ real.unidad_base }}</td>
                                <td class="agro-td text-muted-foreground">
                                    {{ real.usuario }}
                                </td>
                                <td class="agro-td text-muted-foreground">
                                    {{ real.observaciones ?? '—' }}
                                </td>
                                <td class="agro-td text-right">
                                    <Link
                                        v-if="puedeGestionar"
                                        :href="`/produccion/reales/${real.id}/edit`"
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
                    title="Sin cosechas"
                    description="Las cosechas registradas para este ciclo aparecerán aquí."
                />
            </CardContent>
        </Card>
    </div>
</template>
