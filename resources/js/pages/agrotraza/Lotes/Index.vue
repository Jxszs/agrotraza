<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { History, MapPinned, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { esGestor } from '@/lib/agrotraza';
import type { Lote, Option, Paginated, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Lotes', href: '/lotes' },
        ],
    },
});

const props = defineProps<{
    lotes: Paginated<Lote>;
    predios: SelectOption[];
    sectores: SelectOption[];
    estados: Option[];
    filtros: {
        q?: string;
        predio_id?: string;
        sector_id?: string;
        estado?: string;
    };
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);

const filtros = reactive({
    q: props.filtros.q ?? '',
    predio_id: props.filtros.predio_id ?? '',
    sector_id: props.filtros.sector_id ?? '',
    estado: props.filtros.estado ?? '',
});

function filtrar(): void {
    router.get(
        '/lotes',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.q = '';
    filtros.predio_id = '';
    filtros.sector_id = '';
    filtros.estado = '';
    filtrar();
}

function sectoresFiltrados(): SelectOption[] {
    if (!filtros.predio_id) {
        return props.sectores;
    }

    return props.sectores.filter(
        (sector) => sector.predio_id === Number(filtros.predio_id),
    );
}

function cambiarEstado(lote: Lote, evento: Event): void {
    const estado = (evento.target as HTMLSelectElement).value;
    router.patch(
        `/lotes/${lote.id}/estado`,
        { estado },
        { preserveScroll: true },
    );
}

function eliminar(lote: Lote): void {
    if (confirm(`¿Eliminar el lote "${lote.nombre}"?`)) {
        router.delete(`/lotes/${lote.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Lotes" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Lotes"
            description="Unidades operativas sobre las que se registran las actividades."
        >
            <template #actions>
                <Link v-if="puedeGestionar" href="/lotes/create">
                    <Button size="sm"><Plus /> Nuevo lote</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Buscar lote</label
                    >
                    <Input
                        v-model="filtros.q"
                        placeholder="Nombre del lote"
                        @keyup.enter="filtrar"
                    />
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Predio</label
                    >
                    <select
                        v-model="filtros.predio_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        @change="filtros.sector_id = ''"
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
                        >Sector</label
                    >
                    <select
                        v-model="filtros.sector_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="sector in sectoresFiltrados()"
                            :key="sector.value"
                            :value="sector.value"
                        >
                            {{ sector.label }}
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
                <div class="flex items-end gap-2 lg:col-span-4">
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
            <div v-if="props.lotes.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Lote</th>
                            <th class="agro-th">Ubicación jerárquica</th>
                            <th class="agro-th">Superficie (ha)</th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th">Actividades</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="lote in props.lotes.data"
                            :key="lote.id"
                            class="border-t border-border/60 transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td font-medium">
                                {{ lote.nombre }}
                            </td>
                            <td class="agro-td text-muted-foreground">
                                {{ lote.ruta }}
                            </td>
                            <td class="agro-td tabular-nums">
                                {{ lote.superficie ?? '—' }}
                            </td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="lote.estado"
                                    :label="lote.estado_label"
                                />
                                <select
                                    v-if="puedeGestionar"
                                    :value="lote.estado"
                                    class="mt-2 block w-full rounded-md border border-input bg-transparent px-2 py-1 text-xs"
                                    title="Cambiar estado"
                                    @change="cambiarEstado(lote, $event)"
                                >
                                    <option
                                        v-for="estado in props.estados"
                                        :key="estado.value"
                                        :value="estado.value"
                                    >
                                        {{ estado.label }}
                                    </option>
                                </select>
                            </td>
                            <td class="agro-td">
                                <Link
                                    :href="`/historial?lote_id=${lote.id}`"
                                    class="text-primary hover:underline"
                                >
                                    {{ lote.actividades_count }} ver historial
                                </Link>
                            </td>
                            <td class="agro-td">
                                <div class="flex justify-end gap-1">
                                    <Link
                                        :href="`/historial?lote_id=${lote.id}`"
                                    >
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Historial"
                                            ><History
                                        /></Button>
                                    </Link>
                                    <Link :href="`/lotes/${lote.id}/mapa`">
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Mapa manual"
                                            ><MapPinned
                                        /></Button>
                                    </Link>
                                    <template v-if="puedeGestionar">
                                        <Link :href="`/lotes/${lote.id}/edit`">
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
                                            @click="eliminar(lote)"
                                        >
                                            <Trash2 />
                                        </Button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="No hay lotes registrados"
                description="Crea lotes dentro de los sectores de tus predios."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.lotes.links" />
            </div>
        </div>
    </div>
</template>
