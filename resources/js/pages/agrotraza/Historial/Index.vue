<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { FileBarChart, Pencil, Search, X } from '@lucide/vue';
import { reactive, ref } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { esAdministrador } from '@/lib/agrotraza';
import type { Actividad, Lote, Option, Paginated, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Historial por lote', href: '/historial' },
        ],
    },
});

const props = defineProps<{
    actividades: Paginated<Actividad>;
    lote: Lote | null;
    lotes: SelectOption[];
    predios: SelectOption[];
    ciclos: SelectOption[];
    operarios: SelectOption[];
    tipos: Option[];
    estados: Option[];
    filtros: {
        lote_id?: string;
        fecha_desde?: string;
        fecha_hasta?: string;
        tipo?: string;
    };
}>();

const esAdmin = esAdministrador(usePage().props.auth.user.role);
const corrigiendo = ref<Actividad | null>(null);
const correccion = useForm({
    operario: '',
    operario_id: '' as string,
    fecha: '',
    estado: '',
    observaciones: '',
    motivo: '',
});

function abrirCorreccion(actividad: Actividad): void {
    corrigiendo.value = actividad;
    correccion.reset();
    correccion.operario = actividad.operario;
    correccion.operario_id = actividad.operario_id?.toString() ?? '';
    correccion.fecha = actividad.fecha;
    correccion.estado = actividad.estado;
    correccion.observaciones = actividad.observaciones ?? '';
}

function guardarCorreccion(): void {
    if (!corrigiendo.value) {
        return;
    }

    correccion.patch(`/actividades/${corrigiendo.value.id}/corregir`, {
        onSuccess: () => {
            corrigiendo.value = null;
        },
    });
}

const filtros = reactive({
    lote_id: props.filtros.lote_id ?? '',
    fecha_desde: props.filtros.fecha_desde ?? '',
    fecha_hasta: props.filtros.fecha_hasta ?? '',
    tipo: props.filtros.tipo ?? '',
    estado: '',
});

function filtrar(): void {
    router.get(
        '/historial',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.lote_id = '';
    filtros.fecha_desde = '';
    filtros.fecha_hasta = '';
    filtros.tipo = '';
    filtros.estado = '';
    filtrar();
}

const consultaReporte = (): string => {
    const params = new URLSearchParams();

    if (filtros.lote_id) params.set('lote_id', filtros.lote_id);
    if (filtros.fecha_desde) params.set('fecha_desde', filtros.fecha_desde);
    if (filtros.fecha_hasta) params.set('fecha_hasta', filtros.fecha_hasta);
    if (filtros.tipo) params.set('tipo', filtros.tipo);
    if (filtros.estado) params.set('estado', filtros.estado);

    const query = params.toString();

    return query ? `/reportes?${query}` : '/reportes';
};
</script>

<template>
    <Head title="Historial por lote" />

    <div class="p-4 md:p-6">
        <PageHeader
            :title="
                props.lote
                    ? `Historial de ${props.lote.nombre}`
                    : 'Historial por lote'
            "
            :description="
                props.lote
                    ? props.lote.ruta
                    : 'Consulta cronológica de todas las actividades registradas.'
            "
        >
            <template #actions>
                <Link :href="consultaReporte()">
                    <Button size="sm" variant="outline"
                        ><FileBarChart /> Generar reporte</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div class="md:col-span-2">
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Lote</label
                    >
                    <select
                        v-model="filtros.lote_id"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">Todos los lotes</option>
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
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Tipo</label
                    >
                    <select
                        v-model="filtros.tipo"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="tipo in props.tipos"
                            :key="tipo.value"
                            :value="tipo.value"
                        >
                            {{ tipo.label }}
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
                <div class="flex items-end gap-2">
                    <Button type="submit" size="sm"
                        ><Search /> Consultar</Button
                    >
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
            <div v-if="props.actividades.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Fecha</th>
                            <th class="agro-th">Actividad</th>
                            <th class="agro-th">Lote</th>
                            <th class="agro-th">Responsable</th>
                            <th class="agro-th">Registrado por</th>
                            <th class="agro-th">Ejecutor</th>
                            <th class="agro-th">Estado del registro</th>
                            <th class="agro-th">Observaciones</th>
                            <th v-if="esAdmin" class="agro-th text-right">
                                Acciones
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="actividad in props.actividades.data"
                            :key="actividad.id"
                            class="border-t border-border/60 align-top transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td font-medium whitespace-nowrap">
                                {{ actividad.fecha_formato }}
                            </td>
                            <td class="agro-td">{{ actividad.tipo_label }}</td>
                            <td class="agro-td text-muted-foreground">
                                {{ actividad.ruta_lote }}
                            </td>
                            <td class="agro-td">{{ actividad.responsable }}</td>
                            <td class="agro-td">
                                {{ actividad.registrado_por }}
                            </td>
                            <td class="agro-td">{{ actividad.operario }}</td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="actividad.estado"
                                    :label="actividad.estado_label"
                                />
                            </td>
                            <td class="agro-td max-w-72 text-muted-foreground">
                                {{ actividad.observaciones ?? '—' }}
                            </td>
                            <td v-if="esAdmin" class="agro-td text-right">
                                <Button
                                    variant="ghost"
                                    size="icon-sm"
                                    title="Corregir ejecutor"
                                    @click="abrirCorreccion(actividad)"
                                >
                                    <Pencil />
                                </Button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="Sin registros en el historial"
                description="Ajusta los filtros o registra una actividad para ver la cronología."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.actividades.links" />
            </div>
        </div>

        <div
            v-if="corrigiendo"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
        >
            <div
                class="agro-panel max-h-[90vh] w-full max-w-lg overflow-y-auto p-5"
            >
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold">
                            Corregir actividad #{{ corrigiendo.id }}
                        </h2>
                        <p class="text-xs text-muted-foreground">
                            Registrada por {{ corrigiendo.registrado_por }}. El
                            cambio quedará auditado.
                        </p>
                    </div>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        @click="corrigiendo = null"
                        ><X
                    /></Button>
                </div>
                <form class="space-y-4" @submit.prevent="guardarCorreccion">
                    <div>
                        <label class="mb-1.5 block text-xs font-medium"
                            >Ejecutor del padrón</label
                        >
                        <select
                            v-model="correccion.operario_id"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
                        >
                            <option value="">Sin operario del padrón</option>
                            <option
                                v-for="operario in props.operarios"
                                :key="operario.value"
                                :value="operario.value"
                            >
                                {{ operario.label }}
                            </option>
                        </select>
                        <p
                            v-if="correccion.errors.operario_id"
                            class="text-xs text-destructive"
                        >
                            {{ correccion.errors.operario_id }}
                        </p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium"
                            >Nombre en el historial</label
                        >
                        <Input v-model="correccion.operario" />
                        <p
                            v-if="correccion.errors.operario"
                            class="text-xs text-destructive"
                        >
                            {{ correccion.errors.operario }}
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1.5 block text-xs font-medium"
                                >Fecha</label
                            >
                            <Input v-model="correccion.fecha" type="date" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-medium"
                                >Estado</label
                            >
                            <select
                                v-model="correccion.estado"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
                            >
                                <option
                                    v-for="estado in props.estados"
                                    :key="estado.value"
                                    :value="estado.value"
                                >
                                    {{ estado.label }}
                                </option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium"
                            >Observaciones</label
                        >
                        <textarea
                            v-model="correccion.observaciones"
                            rows="3"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                        />
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-medium"
                            >Motivo de la corrección *</label
                        >
                        <Input
                            v-model="correccion.motivo"
                            placeholder="Explique qué se corrigió y por qué"
                        />
                        <p
                            v-if="correccion.errors.motivo"
                            class="text-xs text-destructive"
                        >
                            {{ correccion.errors.motivo }}
                        </p>
                    </div>
                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Button
                            type="button"
                            variant="ghost"
                            @click="corrigiendo = null"
                            >Cancelar</Button
                        >
                        <Button type="submit" :disabled="correccion.processing"
                            >Guardar corrección</Button
                        >
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
