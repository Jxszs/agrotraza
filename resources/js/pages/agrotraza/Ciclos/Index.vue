<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Eye, Pencil, Plus, Search, Trash2, CheckCircle2 } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { esGestor } from '@/lib/agrotraza';
import type { CicloCultivo, Option, Paginated, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Ciclos de cultivo', href: '/ciclos' },
        ],
    },
});

const props = defineProps<{
    ciclos: Paginated<CicloCultivo>;
    cultivos: SelectOption[];
    lotes: SelectOption[];
    estados: Option[];
    filtros: {
        q?: string;
        cultivo_id?: string;
        lote_id?: string;
        estado?: string;
        fecha_desde?: string;
        fecha_hasta?: string;
    };
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);
const filtros = reactive({
    q: props.filtros.q ?? '',
    cultivo_id: props.filtros.cultivo_id ?? '',
    lote_id: props.filtros.lote_id ?? '',
    estado: props.filtros.estado ?? '',
    fecha_desde: props.filtros.fecha_desde ?? '',
    fecha_hasta: props.filtros.fecha_hasta ?? '',
});

function filtrar(): void {
    router.get(
        '/ciclos',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.q = '';
    filtros.cultivo_id = '';
    filtros.lote_id = '';
    filtros.estado = '';
    filtros.fecha_desde = '';
    filtros.fecha_hasta = '';
    filtrar();
}

function finalizar(ciclo: CicloCultivo): void {
    if (
        confirm(
            `¿Finalizar el ciclo de ${ciclo.cultivo_nombre} en ${ciclo.lote_nombre}?`,
        )
    ) {
        router.patch(
            `/ciclos/${ciclo.id}/finalizar`,
            {},
            { preserveScroll: true },
        );
    }
}

function eliminar(ciclo: CicloCultivo): void {
    if (
        confirm(
            `¿Eliminar el ciclo de ${ciclo.cultivo_nombre} del ${ciclo.fecha_inicio_formato}?`,
        )
    ) {
        router.delete(`/ciclos/${ciclo.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Ciclos de cultivo" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Ciclos de cultivo"
            description="Historial de cultivos por lote, área, temporada y estado."
        >
            <template #actions>
                <Link v-if="puedeGestionar" href="/ciclos/create">
                    <Button size="sm"><Plus /> Iniciar ciclo</Button>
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
                        placeholder="Cultivo o lote"
                        @keyup.enter="filtrar"
                    />
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Cultivo</label
                    >
                    <select
                        v-model="filtros.cultivo_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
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
            <div v-if="props.ciclos.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Cultivo</th>
                            <th class="agro-th">Lote / Área</th>
                            <th class="agro-th">Inicio</th>
                            <th class="agro-th">Cosecha estimada</th>
                            <th class="agro-th">Superficie (ha)</th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="ciclo in props.ciclos.data"
                            :key="ciclo.id"
                            class="border-t border-border/60 transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td font-medium">
                                <Link
                                    :href="`/ciclos/${ciclo.id}`"
                                    class="hover:underline"
                                    >{{ ciclo.cultivo_nombre }}</Link
                                >
                                <p
                                    v-if="ciclo.variedad"
                                    class="mt-0.5 text-xs text-muted-foreground"
                                >
                                    {{ ciclo.variedad }}
                                </p>
                            </td>
                            <td class="agro-td">
                                <div>{{ ciclo.lote_nombre }}</div>
                                <div
                                    v-if="ciclo.area_nombre"
                                    class="text-xs text-muted-foreground"
                                >
                                    Área: {{ ciclo.area_nombre }}
                                </div>
                                <div class="text-xs text-muted-foreground">
                                    {{ ciclo.ruta_lote }}
                                </div>
                            </td>
                            <td class="agro-td tabular-nums">
                                {{ ciclo.fecha_inicio_formato }}
                            </td>
                            <td class="agro-td tabular-nums">
                                {{
                                    ciclo.fecha_estimada_cosecha_formato ?? '—'
                                }}
                            </td>
                            <td class="agro-td tabular-nums">
                                {{ ciclo.superficie }}
                            </td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="ciclo.estado"
                                    :label="ciclo.estado_label"
                                />
                                <div class="mt-1 text-xs text-muted-foreground">
                                    {{ ciclo.actividades_count }} actividades
                                </div>
                            </td>
                            <td class="agro-td">
                                <div class="flex justify-end gap-1">
                                    <Link :href="`/ciclos/${ciclo.id}`">
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Ver detalle"
                                            ><Eye
                                        /></Button>
                                    </Link>
                                    <template v-if="puedeGestionar">
                                        <Link
                                            :href="`/ciclos/${ciclo.id}/edit`"
                                        >
                                            <Button
                                                variant="ghost"
                                                size="icon-sm"
                                                title="Editar"
                                                ><Pencil
                                            /></Button>
                                        </Link>
                                        <Button
                                            v-if="
                                                ![
                                                    'finalizado',
                                                    'cancelado',
                                                ].includes(ciclo.estado)
                                            "
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Finalizar"
                                            @click="finalizar(ciclo)"
                                        >
                                            <CheckCircle2 />
                                        </Button>
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Eliminar"
                                            @click="eliminar(ciclo)"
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
                title="No hay ciclos registrados"
                description="Inicia un ciclo para asociar cultivo, lote, superficie y responsable."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.ciclos.links" />
            </div>
        </div>
    </div>
</template>
