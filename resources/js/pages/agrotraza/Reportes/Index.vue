<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, FileBarChart, Printer, Search } from '@lucide/vue';
import { computed, reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Actividad, Lote, Option, Paginated, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Reportes', href: '/reportes' },
        ],
    },
});

const props = defineProps<{
    actividades: Paginated<Actividad>;
    lote: Lote | null;
    lotes: SelectOption[];
    tipos: Option[];
    filtros: {
        lote_id?: string;
        fecha_desde?: string;
        fecha_hasta?: string;
        tipo?: string;
    };
}>();

const filtros = reactive({
    lote_id: props.filtros.lote_id ?? '',
    fecha_desde: props.filtros.fecha_desde ?? '',
    fecha_hasta: props.filtros.fecha_hasta ?? '',
    tipo: props.filtros.tipo ?? '',
});

const consulta = computed(() => {
    const parametros = new URLSearchParams();

    if (filtros.lote_id) parametros.set('lote_id', filtros.lote_id);
    if (filtros.fecha_desde) parametros.set('fecha_desde', filtros.fecha_desde);
    if (filtros.fecha_hasta) parametros.set('fecha_hasta', filtros.fecha_hasta);
    if (filtros.tipo) parametros.set('tipo', filtros.tipo);

    const texto = parametros.toString();

    return texto ? `?${texto}` : '';
});

function filtrar(): void {
    router.get(
        '/reportes',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.lote_id = '';
    filtros.fecha_desde = '';
    filtros.fecha_hasta = '';
    filtros.tipo = '';
    filtrar();
}
</script>

<template>
    <Head title="Reportes de trazabilidad" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Reportes de trazabilidad"
            description="Filtra por lote y fechas, consulta en pantalla y exporta el historial."
        >
            <template #actions>
                <a :href="`/reportes/imprimir${consulta}`" target="_blank">
                    <Button size="sm" variant="outline"
                        ><Printer /> Exportar PDF</Button
                    >
                </a>
                <a :href="`/reportes/exportar-csv${consulta}`" download>
                    <Button size="sm"><Download /> Exportar Excel (CSV)</Button>
                </a>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div class="md:col-span-2">
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Lote</label
                    >
                    <select
                        v-model="filtros.lote_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">Todos los lotes</option>
                        <option
                            v-for="lote in props.lotes"
                            :key="lote.value"
                            :value="lote.value"
                        >
                            {{ lote.label }}
                        </option>
                    </select>
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Desde</label
                    >
                    <Input v-model="filtros.fecha_desde" type="date" />
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Hasta</label
                    >
                    <Input v-model="filtros.fecha_hasta" type="date" />
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Tipo de actividad</label
                    >
                    <select
                        v-model="filtros.tipo"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="tipo in props.tipos"
                            :key="tipo.value"
                            :value="tipo.value"
                        >
                            {{ tipo.label }}
                        </option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <Button type="submit" size="sm"><Search /> Aplicar</Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        @click="limpiar"
                        >Limpiar</Button
                    >
                </div>
            </form>
        </div>

        <div class="agro-panel overflow-hidden">
            <div
                class="flex flex-wrap items-center justify-between gap-2 border-b border-border/60 px-4 py-3"
            >
                <div class="flex items-center gap-2 text-sm font-medium">
                    <FileBarChart class="size-4 text-muted-foreground" />
                    {{ props.lote ? props.lote.ruta : 'Todos los lotes' }}
                </div>
                <span class="text-xs text-muted-foreground">
                    {{ props.actividades.meta.total }} registros
                </span>
            </div>

            <div v-if="props.actividades.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Fecha</th>
                            <th class="agro-th">Tipo</th>
                            <th class="agro-th">Lote</th>
                            <th class="agro-th">Responsable</th>
                            <th class="agro-th">Operario</th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th">Observaciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="actividad in props.actividades.data"
                            :key="actividad.id"
                            class="border-t border-border/60 transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td whitespace-nowrap">
                                {{ actividad.fecha_formato }}
                            </td>
                            <td class="agro-td">{{ actividad.tipo_label }}</td>
                            <td class="agro-td text-muted-foreground">
                                {{ actividad.ruta_lote }}
                            </td>
                            <td class="agro-td">{{ actividad.responsable }}</td>
                            <td class="agro-td">{{ actividad.operario }}</td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="actividad.estado"
                                    :label="actividad.estado_label"
                                />
                            </td>
                            <td class="agro-td max-w-72 text-muted-foreground">
                                {{ actividad.observaciones ?? '—' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="Sin datos para el reporte"
                description="Ajusta los filtros para consultar otro periodo o lote."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.actividades.links" />
            </div>
        </div>
    </div>
</template>
