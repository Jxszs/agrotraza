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
import type { Cultivo, Option, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Cultivos', href: '/cultivos' },
        ],
    },
});

const props = defineProps<{
    cultivos: Paginated<Cultivo>;
    estados: Option[];
    filtros: { q?: string; estado?: string };
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);
const filtros = reactive({
    q: props.filtros.q ?? '',
    estado: props.filtros.estado ?? '',
});

function filtrar(): void {
    router.get(
        '/cultivos',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.q = '';
    filtros.estado = '';
    filtrar();
}

function cambiarEstado(cultivo: Cultivo, evento: Event): void {
    const estado = (evento.target as HTMLSelectElement).value;
    router.patch(
        `/cultivos/${cultivo.id}/estado`,
        { estado },
        { preserveScroll: true },
    );
}

function eliminar(cultivo: Cultivo): void {
    if (confirm(`¿Eliminar el cultivo "${cultivo.nombre}"?`)) {
        router.delete(`/cultivos/${cultivo.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Cultivos" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Cultivos"
            description="Catálogo propio de cultivos y variedades registradas por tu organización."
        >
            <template #actions>
                <Link v-if="puedeGestionar" href="/cultivos/create">
                    <Button size="sm"><Plus /> Nuevo cultivo</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Buscar cultivo</label
                    >
                    <Input
                        v-model="filtros.q"
                        placeholder="Nombre, nombre científico o variedad"
                        @keyup.enter="filtrar"
                    />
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
            <div v-if="props.cultivos.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Cultivo</th>
                            <th class="agro-th">Nombre científico</th>
                            <th class="agro-th">Variedad</th>
                            <th class="agro-th">Ciclos</th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="cultivo in props.cultivos.data"
                            :key="cultivo.id"
                            class="border-t border-border/60 transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td font-medium">
                                {{ cultivo.nombre }}
                                <p
                                    v-if="cultivo.descripcion"
                                    class="mt-0.5 text-xs text-muted-foreground"
                                >
                                    {{ cultivo.descripcion }}
                                </p>
                            </td>
                            <td class="agro-td text-muted-foreground italic">
                                {{ cultivo.nombre_cientifico ?? '—' }}
                            </td>
                            <td class="agro-td">
                                {{ cultivo.variedad ?? '—' }}
                            </td>
                            <td class="agro-td tabular-nums">
                                <Link
                                    href="/ciclos"
                                    class="text-primary hover:underline"
                                    >{{ cultivo.ciclos_count }}</Link
                                >
                            </td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="cultivo.estado"
                                    :label="cultivo.estado_label"
                                />
                                <select
                                    v-if="puedeGestionar"
                                    :value="cultivo.estado"
                                    class="mt-2 block w-full rounded-md border border-input bg-transparent px-2 py-1 text-xs"
                                    title="Cambiar estado"
                                    @change="cambiarEstado(cultivo, $event)"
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
                                <div class="flex justify-end gap-1">
                                    <template v-if="puedeGestionar">
                                        <Link
                                            :href="`/cultivos/${cultivo.id}/edit`"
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
                                            @click="eliminar(cultivo)"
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
                title="No hay cultivos registrados"
                description="Registra el primer cultivo para iniciar ciclos agrícolas."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.cultivos.links" />
            </div>
        </div>
    </div>
</template>
