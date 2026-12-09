<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, ShieldCheck, Trash2 } from '@lucide/vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    esAdministrador,
    etiqueta,
    SEVERIDADES_REGLA,
    TIPOS_REGLA_PLANTACION,
} from '@/lib/agrotraza';
import type { Option, ReglaPlantacion } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Reglas de plantación', href: '/reglas-plantacion' },
        ],
    },
});

const props = defineProps<{
    reglas: ReglaPlantacion[];
    tipos: Option[];
    severidades: Option[];
}>();

const esAdmin = esAdministrador(usePage().props.auth.user.role);

function cambiarEstado(regla: ReglaPlantacion): void {
    router.patch(
        `/reglas-plantacion/${regla.id}/estado`,
        { activo: !regla.activo },
        { preserveScroll: true },
    );
}

function eliminar(regla: ReglaPlantacion): void {
    if (confirm(`¿Eliminar la regla "${regla.nombre}"?`)) {
        router.delete(`/reglas-plantacion/${regla.id}`, {
            preserveScroll: true,
        });
    }
}
</script>

<template>
    <Head title="Reglas de plantación" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Reglas de plantación"
            description="Configura comprobaciones estructurales y umbrales introducidos por ti. El sistema no propone ni inventa valores agronómicos."
        >
            <template #actions>
                <Link v-if="esAdmin" href="/reglas-plantacion/create">
                    <Button size="sm"><Plus /> Nueva regla</Button>
                </Link>
            </template>
        </PageHeader>

        <div
            class="mb-4 flex items-start gap-3 rounded-md border border-border/70 bg-muted/40 p-4 text-sm text-muted-foreground"
        >
            <ShieldCheck class="mt-0.5 size-4 shrink-0" />
            <p>
                Las reglas se evalúan en el servidor al guardar un ciclo. Los
                errores bloquean el guardado; las advertencias se muestran al
                usuario y el ciclo se conserva. El resultado de cada regla queda
                registrado en el historial del ciclo.
            </p>
        </div>

        <div class="agro-panel overflow-hidden">
            <div v-if="props.reglas.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Regla</th>
                            <th class="agro-th">Tipo</th>
                            <th class="agro-th">Severidad</th>
                            <th class="agro-th">Parámetro configurado</th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="regla in props.reglas"
                            :key="regla.id"
                            class="border-t border-border/60"
                        >
                            <td class="agro-td">
                                <p class="font-medium">{{ regla.nombre }}</p>
                                <p
                                    v-if="regla.descripcion"
                                    class="text-xs font-normal text-muted-foreground"
                                >
                                    {{ regla.descripcion }}
                                </p>
                            </td>
                            <td class="agro-td">
                                {{
                                    etiqueta(TIPOS_REGLA_PLANTACION, regla.tipo)
                                }}
                            </td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="regla.severidad"
                                    :label="
                                        etiqueta(
                                            SEVERIDADES_REGLA,
                                            regla.severidad,
                                        )
                                    "
                                />
                            </td>
                            <td class="agro-td tabular-nums">
                                {{ regla.parametros_label }}
                            </td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="
                                        regla.activo ? 'activo' : 'inactivo'
                                    "
                                    :label="
                                        regla.activo ? 'Activa' : 'Inactiva'
                                    "
                                />
                            </td>
                            <td class="agro-td">
                                <div
                                    v-if="esAdmin"
                                    class="flex justify-end gap-1"
                                >
                                    <Link
                                        :href="`/reglas-plantacion/${regla.id}/edit`"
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
                                        @click="cambiarEstado(regla)"
                                    >
                                        {{
                                            regla.activo
                                                ? 'Desactivar'
                                                : 'Activar'
                                        }}
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        title="Eliminar"
                                        @click="eliminar(regla)"
                                        ><Trash2
                                    /></Button>
                                </div>
                                <span
                                    v-else
                                    class="text-xs text-muted-foreground"
                                    >Sólo lectura</span
                                >
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="No hay reglas configuradas"
                description="Un administrador puede crear reglas para validar los ciclos de cultivo."
            />
        </div>
    </div>
</template>
