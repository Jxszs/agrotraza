<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { esGestor } from '@/lib/agrotraza';
import type { AreaCultivo, Paginated, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Áreas de cultivo', href: '/areas-cultivo' },
        ],
    },
});

const props = defineProps<{
    areas: Paginated<AreaCultivo>;
    lotes: SelectOption[];
    filtros: { q?: string; lote_id?: string };
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);
const filtros = reactive({
    q: props.filtros.q ?? '',
    lote_id: props.filtros.lote_id ?? '',
});

function filtrar(): void {
    router.get(
        '/areas-cultivo',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.q = '';
    filtros.lote_id = '';
    filtrar();
}

function eliminar(area: AreaCultivo): void {
    if (confirm(`¿Eliminar el área "${area.nombre}"?`)) {
        router.delete(`/areas-cultivo/${area.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Áreas de cultivo" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Áreas de cultivo"
            description="Subdivisiones de un lote que permiten cultivos simultáneos sin duplicar superficie."
        >
            <template #actions>
                <Link v-if="puedeGestionar" href="/areas-cultivo/create">
                    <Button size="sm"><Plus /> Nueva área</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Buscar área</label
                    >
                    <Input
                        v-model="filtros.q"
                        placeholder="Nombre del área"
                        @keyup.enter="filtrar"
                    />
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Lote</label
                    >
                    <select
                        v-model="filtros.lote_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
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
                <div class="flex items-end gap-2 lg:col-span-2">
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
            <div v-if="props.areas.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Área</th>
                            <th class="agro-th">Ubicación</th>
                            <th class="agro-th">Superficie (ha)</th>
                            <th class="agro-th">Ciclos</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="area in props.areas.data"
                            :key="area.id"
                            class="border-t border-border/60 transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td font-medium">
                                {{ area.nombre }}
                                <p
                                    v-if="area.descripcion"
                                    class="mt-0.5 text-xs text-muted-foreground"
                                >
                                    {{ area.descripcion }}
                                </p>
                            </td>
                            <td class="agro-td text-muted-foreground">
                                {{ area.ruta }}
                            </td>
                            <td class="agro-td tabular-nums">
                                {{ area.superficie ?? '—' }}
                            </td>
                            <td class="agro-td tabular-nums">
                                <Link
                                    href="/ciclos"
                                    class="text-primary hover:underline"
                                    >{{ area.ciclos_count }}</Link
                                >
                            </td>
                            <td class="agro-td">
                                <div class="flex justify-end gap-1">
                                    <template v-if="puedeGestionar">
                                        <Link
                                            :href="`/areas-cultivo/${area.id}/edit`"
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
                                            @click="eliminar(area)"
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
                title="No hay áreas de cultivo"
                description="Crea áreas dentro de los lotes para gestionar cultivos simultáneos."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.areas.links" />
            </div>
        </div>
    </div>
</template>
