<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    ClipboardList,
    DatabaseBackup,
    FileBarChart,
    Grid3X3,
    History,
    MapPinned,
    Plus,
    Sprout,
} from '@lucide/vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatCard from '@/components/agrotraza/StatCard.vue';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { esGestor } from '@/lib/agrotraza';
import type { Actividad, Respaldo } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Panel', href: dashboard() }],
    },
});

interface Estadisticas {
    predios: number;
    predios_activos: number;
    sectores: number;
    lotes: number;
    actividades: number;
    actividades_mes: number;
}

const props = defineProps<{
    estadisticas: Estadisticas;
    porTipo: { tipo: string; label: string; total: number }[];
    actividadesRecientes: Actividad[];
    ultimoRespaldo: Respaldo | null;
}>();

const role = usePage().props.auth.user.role;
const puedeGestionar = esGestor(role);
</script>

<template>
    <Head title="Panel" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Panel de trazabilidad"
            description="Resumen operativo de predios, sectores, lotes y actividades registradas."
        >
            <template #actions>
                <Link v-if="puedeGestionar" href="/actividades/create">
                    <Button size="sm">
                        <Plus />
                        Nueva actividad
                    </Button>
                </Link>
                <Link href="/historial">
                    <Button size="sm" variant="outline">
                        <History />
                        Ver historial
                    </Button>
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                title="Predios"
                :value="props.estadisticas.predios"
                :detail="`${props.estadisticas.predios_activos} activos`"
                :icon="MapPinned"
            />
            <StatCard
                title="Sectores"
                :value="props.estadisticas.sectores"
                :icon="Grid3X3"
            />
            <StatCard
                title="Lotes"
                :value="props.estadisticas.lotes"
                :icon="Sprout"
            />
            <StatCard
                title="Actividades"
                :value="props.estadisticas.actividades"
                :detail="`${props.estadisticas.actividades_mes} este mes`"
                :icon="ClipboardList"
            />
        </div>

        <div class="mt-6 grid gap-4 lg:grid-cols-3">
            <section class="agro-panel p-5 lg:col-span-2">
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold">
                            Actividades recientes
                        </h2>
                        <p class="text-xs text-muted-foreground">
                            Últimos registros cronológicos del sistema
                        </p>
                    </div>
                    <Link
                        href="/actividades"
                        class="text-xs font-medium text-primary hover:underline"
                    >
                        Ver todas
                    </Link>
                </div>

                <div
                    v-if="props.actividadesRecientes.length"
                    class="overflow-x-auto"
                >
                    <table class="agro-table">
                        <thead>
                            <tr class="border-b border-border/70">
                                <th class="agro-th">Fecha</th>
                                <th class="agro-th">Actividad</th>
                                <th class="agro-th">Lote</th>
                                <th class="agro-th">Responsable</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="actividad in props.actividadesRecientes"
                                :key="actividad.id"
                                class="border-b border-border/50 last:border-0"
                            >
                                <td class="agro-td whitespace-nowrap">
                                    {{ actividad.fecha_formato }}
                                </td>
                                <td class="agro-td">
                                    {{ actividad.tipo_label }}
                                </td>
                                <td class="agro-td text-muted-foreground">
                                    {{ actividad.lote_nombre }}
                                </td>
                                <td class="agro-td text-muted-foreground">
                                    {{ actividad.responsable }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p
                    v-else
                    class="py-8 text-center text-sm text-muted-foreground"
                >
                    Aún no hay actividades registradas.
                </p>
            </section>

            <div class="flex flex-col gap-4">
                <section class="agro-panel p-5">
                    <h2 class="mb-4 text-base font-semibold">
                        Actividades por tipo
                    </h2>
                    <ul class="space-y-3">
                        <li
                            v-for="item in props.porTipo"
                            :key="item.tipo"
                            class="flex items-center justify-between gap-3 text-sm"
                        >
                            <span class="text-muted-foreground">{{
                                item.label
                            }}</span>
                            <span class="font-semibold">{{ item.total }}</span>
                        </li>
                    </ul>
                </section>

                <section class="agro-panel p-5">
                    <h2 class="mb-3 text-base font-semibold">
                        Accesos rápidos
                    </h2>
                    <div class="grid grid-cols-2 gap-2">
                        <Link href="/predios">
                            <Button
                                variant="outline"
                                size="sm"
                                class="w-full justify-start"
                            >
                                <MapPinned /> Predios
                            </Button>
                        </Link>
                        <Link href="/lotes">
                            <Button
                                variant="outline"
                                size="sm"
                                class="w-full justify-start"
                            >
                                <Sprout /> Lotes
                            </Button>
                        </Link>
                        <Link href="/reportes">
                            <Button
                                variant="outline"
                                size="sm"
                                class="w-full justify-start"
                            >
                                <FileBarChart /> Reportes
                            </Button>
                        </Link>
                        <Link href="/historial">
                            <Button
                                variant="outline"
                                size="sm"
                                class="w-full justify-start"
                            >
                                <CalendarDays /> Historial
                            </Button>
                        </Link>
                    </div>
                </section>

                <section class="agro-panel p-5">
                    <div class="mb-2 flex items-center gap-2">
                        <DatabaseBackup class="size-4 text-muted-foreground" />
                        <h2 class="text-base font-semibold">Último respaldo</h2>
                    </div>
                    <template v-if="props.ultimoRespaldo">
                        <p class="text-sm">{{ props.ultimoRespaldo.fecha }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ props.ultimoRespaldo.responsable }} ·
                            {{ props.ultimoRespaldo.estado_label }}
                        </p>
                    </template>
                    <p v-else class="text-sm text-muted-foreground">
                        No hay respaldos registrados.
                    </p>
                </section>
            </div>
        </div>
    </div>
</template>
