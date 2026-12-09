<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { esAdministrador, etiqueta, TIPOS_RECURSO } from '@/lib/agrotraza';
import type { Option, Recurso } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Recursos', href: '/recursos' },
        ],
    },
});

const props = defineProps<{
    recursos: Recurso[];
    tipos: Option[];
    filtros: { tipo?: string };
}>();

const esAdmin = esAdministrador(usePage().props.auth.user.role);
const filtros = reactive({ tipo: props.filtros.tipo ?? '' });

function filtrar(): void {
    router.get(
        '/recursos',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function cambiarEstado(recurso: Recurso): void {
    router.patch(
        `/recursos/${recurso.id}/estado`,
        { activo: !recurso.activo },
        { preserveScroll: true },
    );
}

function eliminar(recurso: Recurso): void {
    if (confirm(`¿Eliminar el recurso "${recurso.nombre}"?`)) {
        router.delete(`/recursos/${recurso.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Recursos" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Recursos"
            description="Catálogo configurable de recursos. Las dosis son datos introducidos por el usuario, no recomendaciones agronómicas certificadas."
        >
            <template #actions>
                <Link href="/recursos/planificacion">
                    <Button size="sm" variant="outline"
                        >Ver planificación</Button
                    >
                </Link>
                <Link v-if="esAdmin" href="/recursos/create">
                    <Button size="sm"><Plus /> Nuevo recurso</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Categoría</label
                    >
                    <select
                        v-model="filtros.tipo"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                    >
                        <option value="">Todas</option>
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
            <div v-if="props.recursos.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Recurso</th>
                            <th class="agro-th">Categoría</th>
                            <th class="agro-th">Unidad</th>
                            <th class="agro-th text-right">
                                Dosis de referencia
                            </th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="recurso in props.recursos"
                            :key="recurso.id"
                            class="border-t border-border/60"
                        >
                            <td class="agro-td font-medium">
                                {{ recurso.nombre }}
                            </td>
                            <td class="agro-td">
                                {{ etiqueta(TIPOS_RECURSO, recurso.tipo) }}
                            </td>
                            <td class="agro-td">
                                {{ recurso.unidad_simbolo }}
                            </td>
                            <td class="agro-td text-right tabular-nums">
                                {{
                                    recurso.dosis_referencia === null
                                        ? '—'
                                        : `${recurso.dosis_referencia} ${recurso.unidad_simbolo}/ha`
                                }}
                            </td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="
                                        recurso.activo ? 'activo' : 'inactivo'
                                    "
                                    :label="
                                        recurso.activo ? 'Activo' : 'Inactivo'
                                    "
                                />
                            </td>
                            <td class="agro-td">
                                <div class="flex justify-end gap-1">
                                    <template v-if="esAdmin">
                                        <Link
                                            :href="`/recursos/${recurso.id}/edit`"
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
                                            @click="cambiarEstado(recurso)"
                                        >
                                            {{
                                                recurso.activo
                                                    ? 'Desactivar'
                                                    : 'Activar'
                                            }}
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Eliminar"
                                            @click="eliminar(recurso)"
                                            ><Trash2
                                        /></Button>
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
                title="No hay recursos registrados"
                description="Un administrador puede crear recursos para comenzar a estimar y registrar su uso real."
            />
        </div>
    </div>
</template>
