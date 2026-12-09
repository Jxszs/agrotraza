<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ClipboardList,
    FileBarChart,
    Pencil,
    Plus,
    Search,
    Sprout,
} from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import StatCard from '@/components/agrotraza/StatCard.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { esGestor } from '@/lib/agrotraza';
import type {
    EstadisticaProduccion,
    EstimacionProduccion,
    Option,
    Paginated,
    ProduccionReal,
    SelectOption,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Producción', href: '/produccion' },
        ],
    },
});

const props = defineProps<{
    estadisticas: EstadisticaProduccion[];
    dimension: string;
    filtros: {
        dimension?: string;
        cultivo_id?: number;
        lote_id?: number;
        predio_id?: number;
        fecha_desde?: string;
        fecha_hasta?: string;
    };
    cultivos: SelectOption[];
    lotes: SelectOption[];
    predios: SelectOption[];
    estimaciones: Paginated<EstimacionProduccion>;
    reales: Paginated<ProduccionReal>;
    resumen: {
        ciclos_con_datos: number;
        estimaciones: number;
        registros_reales: number;
    };
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);
const filtros = reactive({
    dimension: props.filtros.dimension ?? 'cultivo',
    cultivo_id: props.filtros.cultivo_id?.toString() ?? '',
    lote_id: props.filtros.lote_id?.toString() ?? '',
    predio_id: props.filtros.predio_id?.toString() ?? '',
    fecha_desde: props.filtros.fecha_desde ?? '',
    fecha_hasta: props.filtros.fecha_hasta ?? '',
});

const dimensiones: Option[] = [
    { value: 'cultivo', label: 'Por cultivo' },
    { value: 'lote', label: 'Por lote' },
    { value: 'predio', label: 'Por predio' },
    { value: 'ciclo', label: 'Por ciclo' },
];

const numero = new Intl.NumberFormat('es-CO', { maximumFractionDigits: 2 });

function formato(valor: number | null): string {
    return valor === null ? '—' : numero.format(valor);
}

function filtrar(): void {
    router.get(
        '/produccion',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.dimension = 'cultivo';
    filtros.cultivo_id = '';
    filtros.lote_id = '';
    filtros.predio_id = '';
    filtros.fecha_desde = '';
    filtros.fecha_hasta = '';
    filtrar();
}
</script>

<template>
    <Head title="Producción" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Producción"
            description="Producción proyectada y real, claramente diferenciadas. Los cálculos usan las unidades configuradas y convierten a una base antes de comparar."
        >
            <template #actions>
                <Link
                    v-if="puedeGestionar"
                    href="/produccion/estimaciones/create"
                >
                    <Button size="sm"><Plus /> Nueva estimación</Button>
                </Link>
                <Link v-if="puedeGestionar" href="/produccion/reales/create">
                    <Button size="sm" variant="outline"
                        ><Sprout /> Registrar cosecha</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <div class="mb-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <StatCard
                title="Ciclos con datos"
                :value="props.resumen.ciclos_con_datos"
                detail="Estimación o producción real"
                :icon="Sprout"
            />
            <StatCard
                title="Estimaciones"
                :value="props.resumen.estimaciones"
                detail="Snapshot histórico inmutable"
                :icon="FileBarChart"
            />
            <StatCard
                title="Cosechas registradas"
                :value="props.resumen.registros_reales"
                detail="Incluye cosechas parciales"
                :icon="ClipboardList"
            />
            <StatCard
                title="Criterio de agrupación"
                :value="
                    dimensiones.find((d) => d.value === props.dimension)
                        ?.label ?? 'Cultivo'
                "
                detail="Selecciona otro criterio en los filtros"
            />
        </div>

        <div class="agro-panel mb-5 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Agrupar por</label
                    >
                    <select
                        v-model="filtros.dimension"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                    >
                        <option
                            v-for="opcion in dimensiones"
                            :key="opcion.value"
                            :value="opcion.value"
                        >
                            {{ opcion.label }}
                        </option>
                    </select>
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Cultivo</label
                    >
                    <select
                        v-model="filtros.cultivo_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="cultivo in props.cultivos"
                            :key="cultivo.value"
                            :value="cultivo.value"
                        >
                            {{ cultivo.label }}
                        </option>
                    </select>
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Lote</label
                    >
                    <select
                        v-model="filtros.lote_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                    >
                        <option value="">Todos</option>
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
                        >Predio</label
                    >
                    <select
                        v-model="filtros.predio_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="predio in props.predios"
                            :key="predio.value"
                            :value="predio.value"
                        >
                            {{ predio.label }}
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
                <div class="flex items-end gap-2 lg:col-span-2">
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

        <div class="agro-panel mb-5 overflow-hidden">
            <div class="border-b border-border/60 px-4 py-3">
                <h2 class="text-sm font-semibold">
                    Estadísticas de producción
                </h2>
                <p class="mt-0.5 text-xs text-muted-foreground">
                    Los totales se expresan en la unidad base de cada tipo (kg,
                    L o und). Nunca se suman unidades distintas.
                </p>
            </div>
            <div v-if="props.estadisticas.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Grupo</th>
                            <th class="agro-th">Tipo</th>
                            <th class="agro-th text-right">Ciclos</th>
                            <th class="agro-th text-right">Proyectada</th>
                            <th class="agro-th text-right">Real</th>
                            <th class="agro-th text-right">Diferencia</th>
                            <th class="agro-th text-right">Desviación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="(estadistica, indice) in props.estadisticas"
                            :key="`${estadistica.etiqueta}-${estadistica.tipo}-${indice}`"
                            class="border-t border-border/60"
                        >
                            <td class="agro-td font-medium">
                                {{ estadistica.etiqueta }}
                            </td>
                            <td class="agro-td text-muted-foreground">
                                {{ estadistica.unidad_base }}
                            </td>
                            <td class="agro-td text-right tabular-nums">
                                {{ estadistica.ciclos }}
                            </td>
                            <td class="agro-td text-right tabular-nums">
                                {{ formato(estadistica.estimada_base) }}
                            </td>
                            <td
                                class="agro-td text-right font-medium tabular-nums"
                            >
                                {{ formato(estadistica.real_base) }}
                            </td>
                            <td class="agro-td text-right tabular-nums">
                                {{ formato(estadistica.diferencia) }}
                            </td>
                            <td class="agro-td text-right tabular-nums">
                                {{
                                    estadistica.porcentaje === null
                                        ? '—'
                                        : `${formato(estadistica.porcentaje)} %`
                                }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="Sin estadísticas para los filtros"
                description="Registra una estimación o una cosecha para ver comparaciones por cultivo, lote, predio o ciclo."
            />
        </div>

        <div class="grid gap-5 xl:grid-cols-2">
            <div class="agro-panel overflow-hidden">
                <div class="border-b border-border/60 px-4 py-3">
                    <h2 class="text-sm font-semibold">
                        Estimaciones recientes
                        <span class="text-muted-foreground">(proyectada)</span>
                    </h2>
                </div>
                <div
                    v-if="props.estimaciones.data.length"
                    class="overflow-x-auto"
                >
                    <table class="agro-table">
                        <thead class="bg-muted/40">
                            <tr>
                                <th class="agro-th">Ciclo</th>
                                <th class="agro-th text-right">Superficie</th>
                                <th class="agro-th text-right">Rendimiento</th>
                                <th class="agro-th text-right">Proyectada</th>
                                <th class="agro-th">Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="estimacion in props.estimaciones.data"
                                :key="estimacion.id"
                                class="border-t border-border/60"
                            >
                                <td class="agro-td">
                                    <Link
                                        :href="`/produccion/${estimacion.ciclo_id}`"
                                        class="text-primary hover:underline"
                                    >
                                        {{
                                            estimacion.ciclo_etiqueta ??
                                            `#${estimacion.ciclo_id}`
                                        }}
                                    </Link>
                                </td>
                                <td class="agro-td text-right tabular-nums">
                                    {{ formato(estimacion.superficie_ha) }} ha
                                </td>
                                <td class="agro-td text-right tabular-nums">
                                    {{ formato(estimacion.rendimiento) }}
                                    {{ estimacion.unidad_simbolo }}/ha
                                </td>
                                <td
                                    class="agro-td text-right font-medium tabular-nums"
                                >
                                    {{
                                        formato(estimacion.produccion_estimada)
                                    }}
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
                <div class="px-4 pb-4">
                    <Pagination :links="props.estimaciones.links" />
                </div>
            </div>

            <div class="agro-panel overflow-hidden">
                <div class="border-b border-border/60 px-4 py-3">
                    <h2 class="text-sm font-semibold">
                        Producción real reciente
                        <span class="text-muted-foreground">(cosechas)</span>
                    </h2>
                </div>
                <div v-if="props.reales.data.length" class="overflow-x-auto">
                    <table class="agro-table">
                        <thead class="bg-muted/40">
                            <tr>
                                <th class="agro-th">Ciclo</th>
                                <th class="agro-th text-right">Cantidad</th>
                                <th class="agro-th">Fecha</th>
                                <th class="agro-th">Registrado por</th>
                                <th class="agro-th text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="real in props.reales.data"
                                :key="real.id"
                                class="border-t border-border/60"
                            >
                                <td class="agro-td">
                                    <Link
                                        :href="`/produccion/${real.ciclo_id}`"
                                        class="text-primary hover:underline"
                                    >
                                        {{
                                            real.ciclo_etiqueta ??
                                            `#${real.ciclo_id}`
                                        }}
                                    </Link>
                                </td>
                                <td
                                    class="agro-td text-right font-medium tabular-nums"
                                >
                                    {{ formato(real.cantidad) }}
                                    {{ real.unidad_simbolo }}
                                </td>
                                <td class="agro-td tabular-nums">
                                    {{ real.fecha_formato }}
                                </td>
                                <td class="agro-td text-muted-foreground">
                                    {{ real.usuario }}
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
                    title="Sin cosechas registradas"
                    description="Las cosechas parciales o totales aparecerán aquí."
                />
                <div class="px-4 pb-4">
                    <Pagination :links="props.reales.links" />
                </div>
            </div>
        </div>
    </div>
</template>
