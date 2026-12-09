<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Download, Eye, Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { esAdministrador, esGestor } from '@/lib/agrotraza';
import type { Paginated, Predio } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Predios', href: '/predios' },
        ],
    },
});

const props = defineProps<{
    predios: Paginated<Predio>;
    filtros: { q?: string; activo?: string };
}>();

const role = usePage().props.auth.user.role;
const puedeGestionar = esGestor(role);
const puedeCrear = esAdministrador(role);

const filtros = reactive({
    q: props.filtros.q ?? '',
    activo: props.filtros.activo ?? '',
});

function filtrar(): void {
    router.get(
        '/predios',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.q = '';
    filtros.activo = '';
    filtrar();
}

function cambiarEstado(predio: Predio): void {
    router.patch(
        `/predios/${predio.id}/estado`,
        { activo: !predio.activo },
        { preserveScroll: true },
    );
}

function eliminar(predio: Predio): void {
    if (
        confirm(
            `¿Desactivar el predio "${predio.nombre}"? Su historial se conservará.`,
        )
    ) {
        router.delete(`/predios/${predio.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Predios" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Predios"
            description="Gestión jerárquica de la información de predios agrícolas."
        >
            <template #actions>
                <Link v-if="puedeCrear" href="/predios/create">
                    <Button size="sm"><Plus /> Nuevo predio</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Buscar</label
                    >
                    <Input
                        v-model="filtros.q"
                        placeholder="Nombre, propietario o ubicación"
                        @keyup.enter="filtrar"
                    />
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Estado</label
                    >
                    <select
                        v-model="filtros.activo"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">Todos</option>
                        <option value="1">Activos</option>
                        <option value="0">Inactivos</option>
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
            <div v-if="props.predios.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Predio</th>
                            <th class="agro-th">Propietario</th>
                            <th class="agro-th">Ubicación</th>
                            <th class="agro-th">Superficie (ha)</th>
                            <th class="agro-th">Estructura</th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="predio in props.predios.data"
                            :key="predio.id"
                            class="border-t border-border/60 transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td font-medium">
                                {{ predio.nombre }}
                            </td>
                            <td class="agro-td">{{ predio.propietario }}</td>
                            <td class="agro-td text-muted-foreground">
                                {{ predio.ubicacion ?? '—' }}
                            </td>
                            <td class="agro-td tabular-nums">
                                {{ predio.superficie ?? '—' }}
                            </td>
                            <td class="agro-td text-muted-foreground">
                                {{ predio.sectores_count }} sectores ·
                                {{ predio.lotes_count }} lotes
                            </td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="
                                        predio.activo ? 'activo' : 'inactivo'
                                    "
                                    :label="
                                        predio.activo ? 'Activo' : 'Inactivo'
                                    "
                                />
                            </td>
                            <td class="agro-td">
                                <div class="flex justify-end gap-1">
                                    <Link :href="`/predios/${predio.id}`">
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Ver detalle"
                                            ><Eye
                                        /></Button>
                                    </Link>
                                    <Link
                                        :href="`/reportes/exportar-csv?predio_id=${predio.id}`"
                                    >
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Descargar CSV del predio"
                                            ><Download
                                        /></Button>
                                    </Link>
                                    <template v-if="puedeGestionar">
                                        <Link
                                            :href="`/predios/${predio.id}/edit`"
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
                                            :title="
                                                predio.activo
                                                    ? 'Desactivar'
                                                    : 'Activar'
                                            "
                                            @click="cambiarEstado(predio)"
                                        >
                                            <span class="text-xs font-bold">{{
                                                predio.activo ? 'Off' : 'On'
                                            }}</span>
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Desactivar predio"
                                            @click="eliminar(predio)"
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
                title="No hay predios registrados"
                :description="
                    puedeCrear
                        ? 'Crea un predio para comenzar a organizar sectores y lotes.'
                        : 'Los predios asignados a tu cuenta aparecerán aquí.'
                "
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.predios.links" />
            </div>
        </div>
    </div>
</template>
