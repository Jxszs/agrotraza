<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { esGestor } from '@/lib/agrotraza';
import type { Actividad, Option, Paginated, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Actividades', href: '/actividades' },
        ],
    },
});

const props = defineProps<{
    actividades: Paginated<Actividad>;
    lotes: SelectOption[];
    responsables: SelectOption[];
    tipos: Option[];
    estados: Option[];
    filtros: {
        lote_id?: string;
        tipo?: string;
        estado?: string;
        fecha_desde?: string;
        fecha_hasta?: string;
    };
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);

const filtros = reactive({
    lote_id: props.filtros.lote_id ?? '',
    tipo: props.filtros.tipo ?? '',
    estado: props.filtros.estado ?? '',
    fecha_desde: props.filtros.fecha_desde ?? '',
    fecha_hasta: props.filtros.fecha_hasta ?? '',
});

function filtrar(): void {
    router.get(
        '/actividades',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.lote_id = '';
    filtros.tipo = '';
    filtros.estado = '';
    filtros.fecha_desde = '';
    filtros.fecha_hasta = '';
    filtrar();
}

function eliminar(actividad: Actividad): void {
    if (
        confirm(
            '¿Eliminar esta actividad? El evento quedará registrado en la auditoría.',
        )
    ) {
        router.delete(`/actividades/${actividad.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Actividades" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Actividades agrícolas"
            description="Labores, tratamientos, inspecciones, cosechas y controles de calidad."
        >
            <template #actions>
                <Link v-if="puedeGestionar" href="/actividades/create">
                    <Button size="sm"><Plus /> Registrar actividad</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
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
                        >Tipo</label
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
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Estado</label
                    >
                    <select
                        v-model="filtros.estado"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="estado in props.estados"
                            :key="estado.value"
                            :value="estado.value"
                        >
                            {{ estado.label }}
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
                <div class="flex items-end gap-2">
                    <Button type="submit" size="sm"><Search /> Filtrar</Button>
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
            <div v-if="props.actividades.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Fecha</th>
                            <th class="agro-th">Tipo</th>
                            <th class="agro-th">Lote</th>
                            <th class="agro-th">Ciclo</th>
                            <th class="agro-th">Responsable</th>
                            <th class="agro-th">Operario</th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th text-right">Acciones</th>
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
                            <td class="agro-td font-medium">
                                {{ actividad.tipo_label }}
                            </td>
                            <td class="agro-td text-muted-foreground">
                                {{ actividad.lote_nombre }}
                            </td>
                            <td class="agro-td text-muted-foreground">
                                {{ actividad.ciclo_nombre ?? '—' }}
                            </td>
                            <td class="agro-td">{{ actividad.responsable }}</td>
                            <td class="agro-td">{{ actividad.operario }}</td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="actividad.estado"
                                    :label="actividad.estado_label"
                                />
                            </td>
                            <td class="agro-td">
                                <div class="flex justify-end gap-1">
                                    <template v-if="puedeGestionar">
                                        <Link
                                            :href="`/actividades/${actividad.id}/edit`"
                                        >
                                            <Button
                                                variant="ghost"
                                                size="icon-sm"
                                                title="Editar"
                                                ><Pencil
                                            /></Button>
                                        </Link>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Eliminar"
                                            @click="eliminar(actividad)"
                                        >
                                            <Trash2 />
                                        </Button>
                                    </template>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground"
                                        >Sólo lectura</span
                                    >
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="No hay actividades"
                description="Registra la primera actividad sobre un lote."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.actividades.links" />
            </div>
        </div>
    </div>
</template>
