<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ClipboardList,
    Pencil,
    Plus,
    ShieldCheck,
} from '@lucide/vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { esGestor } from '@/lib/agrotraza';
import type { Actividad, CicloCultivo, ReglaPlantacionAplicada } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Ciclos de cultivo', href: '/ciclos' },
            { title: 'Detalle', href: '#' },
        ],
    },
});

const props = defineProps<{
    ciclo: CicloCultivo;
    actividades: Actividad[];
    reglas_aplicadas: ReglaPlantacionAplicada[];
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);

function fechaOGuion(valor: string | null): string {
    return valor ?? '—';
}
</script>

<template>
    <Head :title="`Ciclo de ${props.ciclo.cultivo_nombre}`" />

    <div class="mx-auto max-w-6xl p-4 md:p-6">
        <PageHeader
            :title="`${props.ciclo.cultivo_nombre} — ${props.ciclo.lote_nombre}`"
            :description="props.ciclo.ruta_lote"
        >
            <template #actions>
                <Link href="/ciclos"
                    ><Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    ></Link
                >
                <Link
                    v-if="puedeGestionar"
                    :href="`/ciclos/${props.ciclo.id}/edit`"
                >
                    <Button variant="outline" size="sm"
                        ><Pencil /> Editar</Button
                    >
                </Link>
                <Link
                    v-if="puedeGestionar"
                    :href="`/actividades/create?lote_id=${props.ciclo.lote_id}&ciclo_id=${props.ciclo.id}`"
                >
                    <Button size="sm"><Plus /> Registrar actividad</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-5 lg:grid-cols-3">
            <Card class="lg:col-span-2">
                <CardHeader
                    ><CardTitle class="text-base"
                        >Información del ciclo</CardTitle
                    ></CardHeader
                >
                <CardContent>
                    <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Cultivo
                            </dt>
                            <dd class="mt-1 text-sm font-medium">
                                {{ props.ciclo.cultivo_nombre }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Variedad
                            </dt>
                            <dd class="mt-1 text-sm">
                                {{ props.ciclo.variedad ?? '—' }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Lote
                            </dt>
                            <dd class="mt-1 text-sm">
                                {{ props.ciclo.ruta_lote }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Área de cultivo
                            </dt>
                            <dd class="mt-1 text-sm">
                                {{ props.ciclo.area_nombre ?? 'Todo el lote' }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Fecha de inicio
                            </dt>
                            <dd class="mt-1 text-sm tabular-nums">
                                {{ props.ciclo.fecha_inicio_formato }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Fecha de plantación
                            </dt>
                            <dd class="mt-1 text-sm tabular-nums">
                                {{
                                    fechaOGuion(
                                        props.ciclo.fecha_plantacion_formato,
                                    )
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Cosecha estimada
                            </dt>
                            <dd class="mt-1 text-sm tabular-nums">
                                {{
                                    fechaOGuion(
                                        props.ciclo
                                            .fecha_estimada_cosecha_formato,
                                    )
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Fecha de finalización
                            </dt>
                            <dd class="mt-1 text-sm tabular-nums">
                                {{
                                    fechaOGuion(
                                        props.ciclo.fecha_finalizacion_formato,
                                    )
                                }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Superficie utilizada
                            </dt>
                            <dd class="mt-1 text-sm tabular-nums">
                                {{ props.ciclo.superficie }} ha
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Estado
                            </dt>
                            <dd class="mt-1">
                                <StatusBadge
                                    :value="props.ciclo.estado"
                                    :label="props.ciclo.estado_label"
                                />
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Responsable
                            </dt>
                            <dd class="mt-1 text-sm">
                                {{ props.ciclo.responsable ?? 'Sin asignar' }}
                            </dd>
                        </div>
                        <div>
                            <dt
                                class="text-xs font-medium text-muted-foreground"
                            >
                                Actividades
                            </dt>
                            <dd class="mt-1 text-sm tabular-nums">
                                {{ props.ciclo.actividades_count }}
                            </dd>
                        </div>
                    </dl>
                    <div
                        v-if="props.ciclo.observaciones"
                        class="mt-5 border-t border-border/60 pt-4"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Observaciones
                        </p>
                        <p class="mt-1 text-sm whitespace-pre-line">
                            {{ props.ciclo.observaciones }}
                        </p>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Resumen</CardTitle
                    ></CardHeader
                >
                <CardContent class="space-y-3 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-muted-foreground">Ciclo</span>
                        <span class="font-medium">#{{ props.ciclo.id }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-muted-foreground"
                            >Actividades registradas</span
                        >
                        <span class="font-medium tabular-nums">{{
                            props.actividades.length
                        }}</span>
                    </div>
                    <div
                        class="rounded-md bg-muted/40 p-3 text-xs text-muted-foreground"
                    >
                        Producción, recursos y reglas de plantación disponibles
                        para este ciclo.
                    </div>
                    <Link
                        :href="`/produccion/${props.ciclo.id}`"
                        class="block text-sm text-primary hover:underline"
                    >
                        Ver producción del ciclo →
                    </Link>
                </CardContent>
            </Card>
        </div>

        <Card class="mt-5">
            <CardHeader>
                <CardTitle class="flex items-center gap-2 text-base"
                    ><ClipboardList class="size-4" /> Actividades del
                    ciclo</CardTitle
                >
            </CardHeader>
            <CardContent>
                <div v-if="props.actividades.length" class="overflow-x-auto">
                    <table class="agro-table">
                        <thead class="bg-muted/40">
                            <tr>
                                <th class="agro-th">Fecha</th>
                                <th class="agro-th">Tipo</th>
                                <th class="agro-th">Lote</th>
                                <th class="agro-th">Responsable</th>
                                <th class="agro-th">Operario</th>
                                <th class="agro-th">Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="actividad in props.actividades"
                                :key="actividad.id"
                                class="border-t border-border/60"
                            >
                                <td class="agro-td tabular-nums">
                                    {{ actividad.fecha_formato }}
                                </td>
                                <td class="agro-td">
                                    {{ actividad.tipo_label }}
                                </td>
                                <td class="agro-td">
                                    {{ actividad.lote_nombre }}
                                </td>
                                <td class="agro-td">
                                    {{ actividad.responsable }}
                                </td>
                                <td class="agro-td">
                                    {{ actividad.operario }}
                                </td>
                                <td class="agro-td">
                                    <StatusBadge
                                        :value="actividad.estado"
                                        :label="actividad.estado_label"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="Sin actividades"
                    description="Las actividades registradas para este ciclo aparecerán aquí."
                />
            </CardContent>
        </Card>

        <Card class="mt-5">
            <CardHeader>
                <CardTitle class="flex items-center gap-2 text-base"
                    ><ShieldCheck class="size-4" /> Reglas de plantación
                    aplicadas</CardTitle
                >
            </CardHeader>
            <CardContent>
                <div
                    v-if="props.reglas_aplicadas.length"
                    class="overflow-x-auto"
                >
                    <table class="agro-table">
                        <thead class="bg-muted/40">
                            <tr>
                                <th class="agro-th">Regla</th>
                                <th class="agro-th">Resultado</th>
                                <th class="agro-th">Mensaje</th>
                                <th class="agro-th">Parámetro</th>
                                <th class="agro-th">Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="aplicacion in props.reglas_aplicadas"
                                :key="aplicacion.id"
                                class="border-t border-border/60"
                            >
                                <td class="agro-td font-medium">
                                    {{ aplicacion.regla_nombre }}
                                </td>
                                <td class="agro-td">
                                    <StatusBadge
                                        :value="aplicacion.resultado"
                                        :label="aplicacion.resultado_label"
                                    />
                                </td>
                                <td class="agro-td text-muted-foreground">
                                    {{ aplicacion.mensaje }}
                                </td>
                                <td class="agro-td tabular-nums">
                                    {{ aplicacion.parametros_label }}
                                </td>
                                <td class="agro-td text-muted-foreground">
                                    {{ aplicacion.fecha }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="Sin reglas aplicadas"
                    description="Al guardar el ciclo se registran aquí las reglas evaluadas y su resultado."
                />
            </CardContent>
        </Card>
    </div>
</template>
