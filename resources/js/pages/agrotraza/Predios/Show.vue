<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    Download,
    FileBarChart,
    Pencil,
    Printer,
} from '@lucide/vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { esGestor } from '@/lib/agrotraza';
import type { Actividad, Lote, Predio } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Predios', href: '/predios' },
            { title: 'Detalle', href: '#' },
        ],
    },
});

const props = defineProps<{
    predio: Predio;
    sectores: {
        id: number;
        nombre: string;
        descripcion: string | null;
        superficie: number | null;
        lotes: Lote[];
    }[];
    actividades: Actividad[];
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);
</script>

<template>
    <Head :title="props.predio.nombre" />

    <div class="p-4 md:p-6">
        <PageHeader
            :title="props.predio.nombre"
            description="Detalle y estructura del predio."
        >
            <template #actions>
                <Link href="/predios">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
                <Link :href="`/reportes?predio_id=${props.predio.id}`">
                    <Button variant="outline" size="sm"
                        ><FileBarChart /> Ver reporte</Button
                    >
                </Link>
                <Link
                    :href="`/reportes/exportar-csv?predio_id=${props.predio.id}`"
                >
                    <Button variant="outline" size="sm"
                        ><Download /> Descargar CSV</Button
                    >
                </Link>
                <Link :href="`/reportes/imprimir?predio_id=${props.predio.id}`">
                    <Button variant="outline" size="sm"
                        ><Printer /> Imprimir</Button
                    >
                </Link>
                <Link
                    v-if="puedeGestionar"
                    :href="`/predios/${props.predio.id}/edit`"
                >
                    <Button size="sm"><Pencil /> Editar</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 lg:grid-cols-3">
            <Card class="lg:col-span-1">
                <CardHeader
                    ><CardTitle class="text-base"
                        >Información general</CardTitle
                    ></CardHeader
                >
                <CardContent class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4">
                        <span class="text-muted-foreground">Propietario</span>
                        <span class="text-right font-medium">{{
                            props.predio.propietario
                        }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-muted-foreground">Ubicación</span>
                        <span class="text-right">{{
                            props.predio.ubicacion ?? '—'
                        }}</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-muted-foreground">Superficie</span>
                        <span>{{ props.predio.superficie ?? '—' }} ha</span>
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-muted-foreground">Estado</span>
                        <StatusBadge
                            :value="props.predio.activo ? 'activo' : 'inactivo'"
                            :label="props.predio.activo ? 'Activo' : 'Inactivo'"
                        />
                    </div>
                    <div class="flex justify-between gap-4">
                        <span class="text-muted-foreground"
                            >Sectores / lotes</span
                        >
                        <span
                            >{{ props.predio.sectores_count }} /
                            {{ props.predio.lotes_count }}</span
                        >
                    </div>
                </CardContent>
            </Card>

            <Card class="lg:col-span-2">
                <CardHeader
                    ><CardTitle class="text-base"
                        >Sectores y lotes</CardTitle
                    ></CardHeader
                >
                <CardContent>
                    <div v-if="props.sectores.length" class="space-y-4">
                        <div
                            v-for="sector in props.sectores"
                            :key="sector.id"
                            class="rounded-lg border border-border/70 p-4"
                        >
                            <div class="mb-2 flex items-center justify-between">
                                <h3 class="font-medium">{{ sector.nombre }}</h3>
                                <span class="text-xs text-muted-foreground">
                                    {{ sector.lotes.length }} lotes ·
                                    {{ sector.superficie?.toFixed(2) ?? '—' }}
                                    ha estimadas
                                </span>
                            </div>
                            <p
                                v-if="sector.descripcion"
                                class="mb-3 text-xs text-muted-foreground"
                            >
                                {{ sector.descripcion }}
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <Link
                                    v-for="lote in sector.lotes"
                                    :key="lote.id"
                                    :href="`/historial?lote_id=${lote.id}`"
                                    class="rounded-md bg-muted px-3 py-1.5 text-xs hover:bg-accent"
                                >
                                    {{ lote.nombre }} · {{ lote.estado_label }}
                                </Link>
                                <span
                                    v-if="!sector.lotes.length"
                                    class="text-xs text-muted-foreground"
                                >
                                    Sin lotes registrados.
                                </span>
                            </div>
                        </div>
                    </div>
                    <EmptyState
                        v-else
                        title="Sin sectores"
                        description="Este predio aún no tiene sectores registrados."
                    />
                </CardContent>
            </Card>
        </div>

        <Card class="mt-4">
            <CardHeader
                ><CardTitle class="text-base"
                    >Últimas actividades del predio</CardTitle
                ></CardHeader
            >
            <CardContent>
                <div v-if="props.actividades.length" class="overflow-x-auto">
                    <table class="agro-table">
                        <thead>
                            <tr class="border-b border-border/70">
                                <th class="agro-th">Fecha</th>
                                <th class="agro-th">Tipo</th>
                                <th class="agro-th">Lote</th>
                                <th class="agro-th">Responsable</th>
                                <th class="agro-th">Operario</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="actividad in props.actividades"
                                :key="actividad.id"
                                class="border-b border-border/50"
                            >
                                <td class="agro-td whitespace-nowrap">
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
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="Sin actividades"
                    description="No hay actividades registradas en este predio."
                />
            </CardContent>
        </Card>
    </div>
</template>
