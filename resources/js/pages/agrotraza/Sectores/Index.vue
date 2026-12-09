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
import type { Paginated, Sector } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Sectores', href: '/sectores' },
        ],
    },
});

const props = defineProps<{
    sectores: Paginated<Sector>;
    predios: { value: number; label: string }[];
    filtros: { q?: string; predio_id?: string };
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);

const filtros = reactive({
    q: props.filtros.q ?? '',
    predio_id: props.filtros.predio_id ?? '',
});

function filtrar(): void {
    router.get(
        '/sectores',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.q = '';
    filtros.predio_id = '';
    filtrar();
}

function eliminar(sector: Sector): void {
    if (confirm(`¿Eliminar el sector "${sector.nombre}"?`)) {
        router.delete(`/sectores/${sector.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Sectores" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Sectores"
            description="División interna de cada predio."
        >
            <template #actions>
                <Link v-if="puedeGestionar" href="/sectores/create">
                    <Button size="sm"><Plus /> Nuevo sector</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Buscar sector</label
                    >
                    <Input
                        v-model="filtros.q"
                        placeholder="Nombre del sector"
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
                    >
                        <option value="">Todos los predios</option>
                        <option
                            v-for="predio in props.predios"
                            :key="predio.value"
                            :value="predio.value"
                        >
                            {{ predio.label }}
                        </option>
                    </select>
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
            <div v-if="props.sectores.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Sector</th>
                            <th class="agro-th">Predio</th>
                            <th class="agro-th">Descripción</th>
                            <th class="agro-th">Lotes</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="sector in props.sectores.data"
                            :key="sector.id"
                            class="border-t border-border/60 transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td font-medium">
                                {{ sector.nombre }}
                            </td>
                            <td class="agro-td">
                                {{ sector.predio_nombre ?? '—' }}
                            </td>
                            <td class="agro-td text-muted-foreground">
                                {{ sector.descripcion ?? '—' }}
                            </td>
                            <td class="agro-td">{{ sector.lotes_count }}</td>
                            <td class="agro-td">
                                <div class="flex justify-end gap-1">
                                    <template v-if="puedeGestionar">
                                        <Link
                                            :href="`/sectores/${sector.id}/edit`"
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
                                            @click="eliminar(sector)"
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
                title="No hay sectores registrados"
                description="Crea sectores para organizar los lotes de cada predio."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.sectores.links" />
            </div>
        </div>
    </div>
</template>
