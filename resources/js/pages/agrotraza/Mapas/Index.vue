<script setup lang="ts">
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, MapPinned, Trash2 } from '@lucide/vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import '@/lib/leaflet-draw-compat';
import 'leaflet-draw';
import 'leaflet-draw/dist/leaflet.draw.css';
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { esGestor } from '@/lib/agrotraza';
import type { Lote, MapaLote, VersionMapaLote } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Lotes', href: '/lotes' },
            { title: 'Mapa manual', href: '#' },
        ],
    },
});

const props = defineProps<{
    lote: Lote;
    mapa: MapaLote | null;
    versiones: VersionMapaLote[];
}>();

const puedeGestionar = esGestor(usePage().props.auth.user.role);
const contenedor = ref<HTMLDivElement | null>(null);
const motivoEliminacion = ref('');

const form = useForm({
    nombre: props.mapa?.nombre ?? `Mapa de ${props.lote.nombre}`,
    descripcion: props.mapa?.descripcion ?? '',
    activo: props.mapa?.activo ?? true,
    motivo: '',
    geojson: props.mapa?.geojson_crudo ?? '',
});

let leafletMap: L.Map | null = null;
let dibujos: L.FeatureGroup | null = null;

const esTrazadoPlano = computed(() => {
    const metadata = props.mapa?.geojson?.metadata;

    return (
        typeof metadata === 'object' &&
        metadata !== null &&
        (metadata as Record<string, unknown>).crs === 'local-m'
    );
});

function sincronizarGeojson(): void {
    if (dibujos === null) {
        return;
    }

    form.geojson = JSON.stringify(dibujos.toGeoJSON());
}

onMounted(() => {
    if (contenedor.value === null || esTrazadoPlano.value) {
        return;
    }

    leafletMap = L.map(contenedor.value).setView([-16.5, -68.15], 11);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution:
            '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 19,
    }).addTo(leafletMap);

    dibujos = L.featureGroup().addTo(leafletMap);

    if (props.mapa !== null && Object.keys(props.mapa.geojson).length > 0) {
        const capa = L.geoJSON(
            props.mapa.geojson as unknown as Parameters<typeof L.geoJSON>[0],
        );
        dibujos.addLayer(capa);

        if (dibujos.getBounds().isValid()) {
            leafletMap.fitBounds(dibujos.getBounds(), { padding: [30, 30] });
        }
    }

    if (!puedeGestionar) {
        return;
    }

    const control = new L.Control.Draw({
        draw: {
            // leaflet-draw 1.0.4 declara `type` sin `var` en
            // L.GeometryUtil.readableArea(). bajo ESM/Vite eso lanza
            // ReferenceError al mostrar el area del tooltip. El mapa es una
            // referencia manual: no mostramos areas calculadas automaticamente.
            polygon: { showArea: false },
            rectangle: { showArea: false },
            polyline: {},
            circle: false,
            circlemarker: false,
            marker: false,
        },
        edit: {
            featureGroup: dibujos,
            edit: {},
            remove: true,
        },
    });
    leafletMap.addControl(control);

    leafletMap.on(L.Draw.Event.CREATED, (evento: L.LeafletEvent) => {
        const creado = evento as L.DrawEvents.Created;
        dibujos?.addLayer(creado.layer);
        sincronizarGeojson();
    });
    leafletMap.on(L.Draw.Event.EDITED, () => sincronizarGeojson());
    leafletMap.on(L.Draw.Event.DELETED, () => sincronizarGeojson());
});

onBeforeUnmount(() => {
    leafletMap?.remove();
    leafletMap = null;
    dibujos = null;
});

function guardar(): void {
    if (esTrazadoPlano.value) {
        form.setError(
            'geojson',
            'Este trazado usa metros y no puede editarse con el mapa geográfico. Use el asistente de trazado del predio.',
        );

        return;
    }

    sincronizarGeojson();
    form.put(`/lotes/${props.lote.id}/mapa`, { preserveScroll: true });
}

function eliminar(): void {
    if (
        !confirm(
            '¿Eliminar el mapa de este lote? La geometría anterior quedará en el historial.',
        )
    ) {
        return;
    }

    router.delete(`/lotes/${props.lote.id}/mapa`, {
        data: { motivo: motivoEliminacion.value },
        preserveScroll: true,
    });
}
</script>

<template>
    <Head :title="`Mapa manual de ${props.lote.nombre}`" />

    <div class="p-4 md:p-6">
        <PageHeader
            :title="`Mapa manual · ${props.lote.nombre}`"
            description="Dibuja polígonos, líneas o puntos para representar el lote. Guarda el GeoJSON resultante; la superficie original del lote nunca se calcula ni se modifica desde el mapa."
        >
            <template #actions>
                <Link href="/lotes">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver a lotes</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <div
            class="mb-4 flex items-start gap-3 rounded-md border border-border/70 bg-muted/40 p-4 text-sm text-muted-foreground"
        >
            <MapPinned class="mt-0.5 size-4 shrink-0" />
            <p>
                {{ props.lote.ruta }} · Superficie registrada:
                <span class="font-medium tabular-nums"
                    >{{ props.lote.superficie ?? '—' }} ha</span
                >. El dibujo es una referencia visual manual, no una medición
                certificada ni un cálculo automático de área.
            </p>
        </div>

        <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_320px]">
            <Card>
                <CardHeader>
                    <CardTitle class="text-base">Mapa 2D del lote</CardTitle>
                </CardHeader>
                <CardContent>
                    <div
                        v-if="esTrazadoPlano"
                        class="flex h-[520px] flex-col items-center justify-center gap-3 rounded-md border border-dashed border-border/70 bg-muted/30 p-6 text-center text-sm text-muted-foreground"
                    >
                        <p class="max-w-md font-medium text-foreground">
                            Este mapa fue trazado en metros (plano 2D) y no
                            puede mostrarse sobre teselas geográficas.
                        </p>
                        <p class="max-w-md">
                            Para consultarlo o editarlo, abra el asistente de
                            trazado del predio. El mapa geográfico
                            reinterpretaría las coordenadas y podría perder la
                            geometría original.
                        </p>
                        <Link
                            v-if="props.lote.predio_id"
                            :href="`/predios/${props.lote.predio_id}/edit`"
                        >
                            <Button variant="outline" size="sm"
                                >Abrir asistente de trazado</Button
                            >
                        </Link>
                    </div>
                    <div
                        v-else
                        ref="contenedor"
                        class="h-[520px] w-full overflow-hidden rounded-md border border-border/70 bg-muted"
                    />
                    <p
                        v-if="!puedeGestionar"
                        class="mt-3 text-xs text-muted-foreground"
                    >
                        Tu rol tiene acceso de lectura. Un administrador o
                        ingeniero puede dibujar y editar geometrías.
                    </p>
                    <p
                        v-if="form.errors.geojson"
                        class="mt-3 text-sm text-destructive"
                    >
                        {{ form.errors.geojson }}
                    </p>
                </CardContent>
            </Card>

            <div class="space-y-5">
                <Card v-if="puedeGestionar">
                    <CardHeader
                        ><CardTitle class="text-base"
                            >Datos del mapa</CardTitle
                        ></CardHeader
                    >
                    <CardContent>
                        <form class="space-y-4" @submit.prevent="guardar">
                            <FormField
                                label="Nombre"
                                required
                                :error="form.errors.nombre"
                            >
                                <Input v-model="form.nombre" />
                            </FormField>
                            <FormField
                                label="Descripción"
                                :error="form.errors.descripcion"
                            >
                                <textarea
                                    v-model="form.descripcion"
                                    rows="3"
                                    class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none"
                                    placeholder="Notas sobre el dibujo"
                                />
                            </FormField>
                            <FormField
                                label="Motivo del cambio"
                                hint="Se registra en el historial cuando la geometría cambia."
                                :error="form.errors.motivo"
                            >
                                <Input
                                    v-model="form.motivo"
                                    placeholder="Ej. Ajuste de límites observado en campo"
                                />
                            </FormField>
                            <label class="flex items-center gap-2 text-sm">
                                <input
                                    v-model="form.activo"
                                    type="checkbox"
                                    class="size-4 rounded border-input"
                                />
                                Mapa activo
                            </label>
                            <textarea
                                v-model="form.geojson"
                                class="hidden"
                                aria-hidden="true"
                                tabindex="-1"
                            />
                            <Button
                                type="submit"
                                class="w-full"
                                :disabled="form.processing || esTrazadoPlano"
                            >
                                Guardar mapa
                            </Button>
                            <p
                                v-if="esTrazadoPlano"
                                class="text-xs text-muted-foreground"
                            >
                                La edición geográfica está desactivada para
                                trazados en metros.
                            </p>
                        </form>

                        <div
                            v-if="props.mapa"
                            class="mt-5 border-t border-border/60 pt-4"
                        >
                            <p
                                class="mb-2 text-xs font-medium text-muted-foreground"
                            >
                                Eliminar mapa
                            </p>
                            <Input
                                v-model="motivoEliminacion"
                                placeholder="Motivo de la eliminación"
                                class="mb-2"
                            />
                            <Button
                                variant="destructive"
                                size="sm"
                                class="w-full"
                                @click="eliminar"
                            >
                                <Trash2 /> Eliminar mapa
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader
                        ><CardTitle class="text-base"
                            >Historial de geometría</CardTitle
                        ></CardHeader
                    >
                    <CardContent>
                        <p
                            v-if="props.mapa"
                            class="mb-3 text-xs text-muted-foreground"
                        >
                            Última actualización: {{ props.mapa.actualizado }}
                        </p>
                        <ul v-if="props.versiones.length" class="space-y-2">
                            <li
                                v-for="version in props.versiones"
                                :key="version.id"
                                class="rounded-md border border-border/60 p-3 text-xs"
                            >
                                <div
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span class="font-medium"
                                        >Versión
                                        {{ version.numero_version }}</span
                                    >
                                    <StatusBadge
                                        :value="`${version.geometrias}`"
                                        :label="`${version.geometrias} geom.`"
                                    />
                                </div>
                                <p class="mt-1 text-muted-foreground">
                                    {{ version.motivo }}
                                </p>
                                <p class="mt-1 text-muted-foreground">
                                    {{ version.usuario }} · {{ version.fecha }}
                                </p>
                            </li>
                        </ul>
                        <EmptyState
                            v-else
                            title="Sin cambios registrados"
                            description="Al editar una geometría se conserva aquí la versión anterior."
                        />
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
