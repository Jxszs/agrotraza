<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { esGestor } from '@/lib/agrotraza';
import type { Operario, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Operarios', href: '/operarios' },
        ],
    },
});

const props = defineProps<{
    operarios: Paginated<Operario>;
    filtros: { q?: string; activo?: boolean };
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);
const filtros = reactive({ q: props.filtros.q ?? '' });

function filtrar(): void {
    router.get(
        '/operarios',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}
</script>

<template>
    <Head title="Operarios" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Padrón de operarios"
            description="Ejecutores de las labores. Su vigencia se define por predio y fecha; no necesitan cuenta de usuario."
        >
            <template #actions>
                <Link v-if="puedeGestionar" href="/operarios/create">
                    <Button size="sm"><Plus /> Nuevo operario</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Nombre o documento</label
                    >
                    <Input v-model="filtros.q" placeholder="Buscar operario" />
                </div>
                <div class="flex items-end gap-2">
                    <Button type="submit" size="sm"><Search /> Filtrar</Button>
                </div>
            </form>
        </div>

        <div class="agro-panel overflow-hidden">
            <div v-if="props.operarios.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Operario</th>
                            <th class="agro-th">Documento</th>
                            <th class="agro-th">Vigencia por predio</th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="operario in props.operarios.data"
                            :key="operario.id"
                            class="border-t border-border/60"
                        >
                            <td class="agro-td font-medium">
                                {{ operario.nombre }}
                            </td>
                            <td class="agro-td">
                                {{ operario.documento ?? '—' }}
                            </td>
                            <td class="agro-td">
                                <span v-if="operario.asignaciones.length">
                                    {{
                                        operario.asignaciones
                                            .map(
                                                (a) =>
                                                    `${a.predio}: ${a.fecha_inicio}`,
                                            )
                                            .join(' · ')
                                    }}
                                </span>
                                <span v-else class="text-muted-foreground"
                                    >Sin asignación</span
                                >
                            </td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="
                                        operario.activo ? 'activo' : 'inactivo'
                                    "
                                    :label="
                                        operario.activo ? 'Activo' : 'Inactivo'
                                    "
                                />
                            </td>
                            <td class="agro-td text-right">
                                <Link
                                    v-if="puedeGestionar"
                                    :href="`/operarios/${operario.id}/edit`"
                                >
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        title="Editar"
                                        ><Pencil
                                    /></Button>
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <Pagination :links="props.operarios.links" />
            </div>
            <EmptyState
                v-else
                title="No hay operarios registrados"
                description="Registre a quienes ejecutan las labores y asígnelos a los predios donde trabajan."
            />
        </div>
    </div>
</template>
