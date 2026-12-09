<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { DatabaseBackup, Download, Plus } from '@lucide/vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import type { Paginated, Respaldo } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Respaldos', href: '/respaldos' },
        ],
    },
});

const props = defineProps<{
    respaldos: Paginated<Respaldo>;
}>();

function generar(): void {
    if (confirm('¿Generar un respaldo completo de la base de datos ahora?')) {
        router.post('/respaldos', {}, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Respaldos" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Respaldos de información"
            description="Registro de copias de seguridad y su estado. El sistema programa un respaldo diario a las 02:00."
        >
            <template #actions>
                <Button size="sm" @click="generar"
                    ><Plus /> Generar respaldo</Button
                >
            </template>
        </PageHeader>

        <Card class="mb-4">
            <CardContent class="flex items-start gap-3">
                <DatabaseBackup
                    class="mt-0.5 size-5 shrink-0 text-muted-foreground"
                />
                <div class="text-sm">
                    <p class="font-medium">Respaldo automático programado</p>
                    <p class="text-muted-foreground">
                        Ejecuta
                        <code class="rounded bg-muted px-1 py-0.5 text-xs"
                            >php artisan agrotraza:backup</code
                        >
                        cada día a las 02:00. Cada ejecución registra fecha,
                        responsable y estado.
                    </p>
                </div>
            </CardContent>
        </Card>

        <div class="agro-panel overflow-hidden">
            <div v-if="props.respaldos.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Fecha</th>
                            <th class="agro-th">Responsable</th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th">Tamaño</th>
                            <th class="agro-th">Observaciones</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="respaldo in props.respaldos.data"
                            :key="respaldo.id"
                            class="border-t border-border/60 transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td whitespace-nowrap">
                                {{ respaldo.fecha }}
                            </td>
                            <td class="agro-td">{{ respaldo.responsable }}</td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="respaldo.estado"
                                    :label="respaldo.estado_label"
                                />
                            </td>
                            <td class="agro-td">{{ respaldo.tamano }}</td>
                            <td class="agro-td max-w-80 text-muted-foreground">
                                {{ respaldo.observaciones ?? '—' }}
                            </td>
                            <td class="agro-td">
                                <div class="flex justify-end">
                                    <a
                                        v-if="respaldo.puede_descargar"
                                        :href="`/respaldos/${respaldo.id}/descargar`"
                                        download
                                    >
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Descargar"
                                            ><Download
                                        /></Button>
                                    </a>
                                    <span
                                        v-else
                                        class="text-xs text-muted-foreground"
                                        >Sin archivo</span
                                    >
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="No hay respaldos registrados"
                description="Genera el primer respaldo de la información."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.respaldos.links" />
            </div>
        </div>
    </div>
</template>
