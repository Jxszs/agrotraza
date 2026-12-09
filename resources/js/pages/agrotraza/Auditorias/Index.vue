<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Search, ShieldCheck } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Auditoria, Paginated, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Auditoría', href: '/auditorias' },
        ],
    },
});

const props = defineProps<{
    auditorias: Paginated<Auditoria>;
    usuarios: SelectOption[];
    filtros: {
        user_id?: string;
        entidad?: string;
        fecha_desde?: string;
        fecha_hasta?: string;
    };
}>();

const filtros = reactive({
    user_id: props.filtros.user_id ?? '',
    entidad: props.filtros.entidad ?? '',
    fecha_desde: props.filtros.fecha_desde ?? '',
    fecha_hasta: props.filtros.fecha_hasta ?? '',
});

function filtrar(): void {
    router.get(
        '/auditorias',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.user_id = '';
    filtros.entidad = '';
    filtros.fecha_desde = '';
    filtros.fecha_hasta = '';
    filtrar();
}

function resumen(valores: Record<string, unknown> | null): string {
    if (!valores || !Object.keys(valores).length) {
        return '—';
    }

    return Object.entries(valores)
        .map(
            ([clave, valor]) =>
                `${clave}: ${typeof valor === 'object' ? JSON.stringify(valor) : String(valor)}`,
        )
        .join(' · ');
}
</script>

<template>
    <Head title="Auditoría" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Auditoría de cambios"
            description="Registro de usuarios, acciones, fechas y valores anteriores y nuevos."
        >
            <template #actions>
                <span
                    class="flex items-center gap-2 rounded-md border border-border/70 px-3 py-1.5 text-xs text-muted-foreground"
                >
                    <ShieldCheck class="size-4" /> Trazabilidad activa
                </span>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Usuario</label
                    >
                    <select
                        v-model="filtros.user_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="usuario in props.usuarios"
                            :key="usuario.value"
                            :value="usuario.value"
                        >
                            {{ usuario.label }}
                        </option>
                    </select>
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Entidad</label
                    >
                    <Input
                        v-model="filtros.entidad"
                        placeholder="Predio, Lote, Actividad..."
                        @keyup.enter="filtrar"
                    />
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
            <div v-if="props.auditorias.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Fecha</th>
                            <th class="agro-th">Usuario</th>
                            <th class="agro-th">Acción</th>
                            <th class="agro-th">Entidad</th>
                            <th class="agro-th">Valor anterior</th>
                            <th class="agro-th">Valor nuevo</th>
                            <th class="agro-th">IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="evento in props.auditorias.data"
                            :key="evento.id"
                            class="border-t border-border/60 transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td whitespace-nowrap">
                                {{ evento.fecha }}
                            </td>
                            <td class="agro-td">{{ evento.usuario }}</td>
                            <td class="agro-td font-medium">
                                {{ evento.accion }}
                            </td>
                            <td class="agro-td text-muted-foreground">
                                {{ evento.entidad
                                }}<span v-if="evento.entidad_id">
                                    #{{ evento.entidad_id }}</span
                                >
                            </td>
                            <td
                                class="agro-td max-w-64 text-xs break-words text-muted-foreground"
                            >
                                {{ resumen(evento.valores_anteriores) }}
                            </td>
                            <td
                                class="agro-td max-w-64 text-xs break-words text-muted-foreground"
                            >
                                {{ resumen(evento.valores_nuevos) }}
                            </td>
                            <td class="agro-td text-xs text-muted-foreground">
                                {{ evento.ip ?? '—' }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="Sin eventos de auditoría"
                description="Los cambios se registrarán automáticamente."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.auditorias.links" />
            </div>
        </div>
    </div>
</template>
