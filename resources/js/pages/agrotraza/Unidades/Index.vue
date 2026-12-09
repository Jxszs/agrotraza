<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { esAdministrador, etiqueta } from '@/lib/agrotraza';
import type { Option, UnidadMedida } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Unidades de medida', href: '/unidades-medida' },
        ],
    },
});

const props = defineProps<{
    unidades: UnidadMedida[];
    tipos: Option[];
    filtros: { tipo?: string };
}>();

const esAdmin = esAdministrador(usePage().props.auth.user.role);
const filtros = reactive({ tipo: props.filtros.tipo ?? '' });
const tiposMap: Record<string, string> = {
    masa: 'Masa',
    volumen: 'Volumen',
    unidad: 'Unidades',
};

function filtrar(): void {
    router.get(
        '/unidades-medida',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function cambiarEstado(unidad: UnidadMedida): void {
    router.patch(
        `/unidades-medida/${unidad.id}/estado`,
        { activo: !unidad.activo },
        { preserveScroll: true },
    );
}

function eliminar(unidad: UnidadMedida): void {
    if (confirm(`¿Eliminar la unidad "${unidad.nombre}"?`)) {
        router.delete(`/unidades-medida/${unidad.id}`, {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head title="Unidades de medida" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Unidades de medida"
            description="Configuración centralizada de unidades y factores de conversión. Las estimaciones históricas guardan su propio factor."
        >
            <template #actions>
                <Link v-if="esAdmin" href="/unidades-medida/create">
                    <Button size="sm"><Plus /> Nueva unidad</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Tipo</label
                    >
                    <select
                        v-model="filtros.tipo"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="opcion in props.tipos"
                            :key="opcion.value"
                            :value="opcion.value"
                        >
                            {{ opcion.label }}
                        </option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <Button type="submit" size="sm"><Search /> Filtrar</Button>
                </div>
            </form>
        </div>

        <div class="agro-panel overflow-hidden">
            <div v-if="props.unidades.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Unidad</th>
                            <th class="agro-th">Tipo</th>
                            <th class="agro-th text-right">
                                Factor a unidad base
                            </th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="unidad in props.unidades"
                            :key="unidad.id"
                            class="border-t border-border/60"
                        >
                            <td class="agro-td font-medium">
                                {{ unidad.nombre }}
                                <span class="text-muted-foreground"
                                    >({{ unidad.simbolo }})</span
                                >
                            </td>
                            <td class="agro-td">
                                {{ etiqueta(tiposMap, unidad.tipo) }}
                            </td>
                            <td class="agro-td text-right tabular-nums">
                                {{ unidad.factor_base }}
                            </td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="
                                        unidad.activo ? 'activo' : 'inactivo'
                                    "
                                    :label="
                                        unidad.activo ? 'Activa' : 'Inactiva'
                                    "
                                />
                            </td>
                            <td class="agro-td">
                                <div class="flex justify-end gap-1">
                                    <template v-if="esAdmin">
                                        <Link
                                            :href="`/unidades-medida/${unidad.id}/edit`"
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
                                            size="sm"
                                            @click="cambiarEstado(unidad)"
                                        >
                                            {{
                                                unidad.activo
                                                    ? 'Desactivar'
                                                    : 'Activar'
                                            }}
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Eliminar"
                                            @click="eliminar(unidad)"
                                            ><Trash2
                                        /></Button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="No hay unidades registradas"
                description="Registra unidades de masa, volumen o unidades para calcular producción y recursos."
            />
        </div>
    </div>
</template>
