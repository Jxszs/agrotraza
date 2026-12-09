<script setup lang="ts">
import type * as LeafletModule from 'leaflet';
import { onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { clavesInvalidas } from '@/lib/agrotraza/trazado';
import type {
    FeatureTrazado,
    GeometriaPoligono,
    ObjetivoTrazado,
} from '@/lib/agrotraza/trazado';

const props = withDefaults(
    defineProps<{
        features: FeatureTrazado[];
        objetivo: ObjetivoTrazado;
        soloLectura?: boolean;
        tileUrl?: string;
    }>(),
    {
        soloLectura: false,
        tileUrl: 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
    },
);

const emit = defineEmits<{
    create: [geometry: GeometriaPoligono];
    update: [payload: { clave: string; geometry: GeometriaPoligono }];
    remove: [claves: string[]];
    invalid: [claves: string[]];
}>();

const contenedor = ref<HTMLDivElement | null>(null);
const listo = ref(false);
const inicializado = ref(false);

let Leaflet: typeof LeafletModule;
let mapa: LeafletModule.Map | null = null;
let dibujos: LeafletModule.FeatureGroup | null = null;
const capas = new Map<string, LeafletModule.Polygon>();

function color(feature: FeatureTrazado, invalidas: string[]): string {
    if (invalidas.includes(feature.properties.clave)) {
        return '#dc2626';
    }

    if (feature.properties.tipo === 'predio') {
        return '#2563eb';
    }

    return feature.properties.tipo === 'sector' ? '#16a34a' : '#f59e0b';
}

function huella(geometry: GeometriaPoligono): string {
    return JSON.stringify(geometry.coordinates);
}

function geometriaDe(capa: LeafletModule.Polygon): GeometriaPoligono {
    return capa.toGeoJSON().geometry as GeometriaPoligono;
}

function sincronizarCapas(): void {
    if (dibujos === null) {
        return;
    }

    const invalidas = clavesInvalidas(props.features);
    emit('invalid', invalidas);

    const claves = new Set(
        props.features.map((feature) => feature.properties.clave),
    );

    for (const [clave, capa] of capas) {
        if (!claves.has(clave)) {
            dibujos.removeLayer(capa);
            capas.delete(clave);
        }
    }

    for (const feature of props.features) {
        const clave = feature.properties.clave;
        const existente = capas.get(clave);

        if (
            existente !== undefined &&
            huella(geometriaDe(existente)) === huella(feature.geometry)
        ) {
            (existente as unknown as { feature: FeatureTrazado }).feature =
                feature;
            existente.setStyle({
                color: color(feature, invalidas),
                weight: invalidas.includes(clave) ? 3 : 2,
            });

            continue;
        }

        if (existente !== undefined) {
            dibujos.removeLayer(existente);
            capas.delete(clave);
        }

        const anillo = feature.geometry.coordinates[0] ?? [];
        const latlngs = anillo
            .filter(
                (punto): punto is number[] =>
                    Array.isArray(punto) && punto.length >= 2,
            )
            .map((punto) => [punto[1], punto[0]] as [number, number]);

        if (latlngs.length < 3) {
            continue;
        }

        const capa = Leaflet.polygon(latlngs, {
            color: color(feature, invalidas),
            weight: invalidas.includes(clave) ? 3 : 2,
            fillOpacity: 0.12,
        });
        (capa as unknown as { feature: FeatureTrazado }).feature = feature;
        capa.addTo(dibujos);
        capas.set(clave, capa);
    }

    if (!inicializado.value && dibujos.getBounds().isValid()) {
        inicializado.value = true;
        mapa?.fitBounds(dibujos.getBounds(), { padding: [30, 30] });
    }
}

onMounted(async () => {
    if (contenedor.value === null) {
        return;
    }

    const modulo = await import('leaflet');
    Leaflet = modulo.default;
    await import('leaflet/dist/leaflet.css');
    await import('@/lib/leaflet-draw-compat');
    await import('leaflet-draw');
    await import('leaflet-draw/dist/leaflet.draw.css');

    if (contenedor.value === null) {
        return;
    }

    mapa = Leaflet.map(contenedor.value).setView([-16.5, -68.15], 11);
    Leaflet.tileLayer(props.tileUrl, {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19,
    }).addTo(mapa);
    dibujos = Leaflet.featureGroup().addTo(mapa);
    listo.value = true;

    sincronizarCapas();

    if (props.soloLectura) {
        return;
    }

    const control = new Leaflet.Control.Draw({
        draw: {
            polygon: { showArea: false },
            polyline: false,
            rectangle: false,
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
    mapa.addControl(control);

    mapa.on(
        Leaflet.Draw.Event.CREATED,
        (evento: LeafletModule.LeafletEvent) => {
            const creado = evento as LeafletModule.DrawEvents.Created;

            if (!(creado.layer instanceof Leaflet.Polygon)) {
                return;
            }

            emit('create', geometriaDe(creado.layer));
        },
    );

    mapa.on(Leaflet.Draw.Event.EDITED, () => {
        const actualizados = props.features
            .map((feature) => {
                const capa = capas.get(feature.properties.clave);

                if (
                    capa === undefined ||
                    huella(geometriaDe(capa)) === huella(feature.geometry)
                ) {
                    return null;
                }

                return {
                    clave: feature.properties.clave,
                    geometry: geometriaDe(capa),
                };
            })
            .filter(
                (
                    valor,
                ): valor is { clave: string; geometry: GeometriaPoligono } =>
                    valor !== null,
            );

        actualizados.forEach((payload) => emit('update', payload));
    });

    mapa.on(
        Leaflet.Draw.Event.DELETED,
        (evento: LeafletModule.LeafletEvent) => {
            const eliminadas = (evento as LeafletModule.DrawEvents.Deleted)
                .layers;
            const claves: string[] = [];
            eliminadas.eachLayer((capa) => {
                const clave = (capa as unknown as { feature?: FeatureTrazado })
                    .feature?.properties.clave;
                if (clave !== undefined) {
                    claves.push(clave);
                }
            });
            emit('remove', claves);
        },
    );
});

watch(
    () => props.features,
    () => sincronizarCapas(),
    { deep: true },
);

onBeforeUnmount(() => {
    mapa?.remove();
    mapa = null;
    dibujos = null;
    capas.clear();
});
</script>

<template>
    <div
        class="relative h-[520px] w-full overflow-hidden rounded-md border border-border/70 bg-muted"
    >
        <div ref="contenedor" class="h-full w-full" />
        <div
            v-if="!listo"
            class="absolute inset-0 flex items-center justify-center text-xs text-muted-foreground"
        >
            Cargando mapa…
        </div>
        <div
            v-if="listo && objetivo.tipo !== 'predio'"
            class="pointer-events-none absolute top-3 left-3 rounded-md bg-background/90 px-2 py-1 text-xs text-muted-foreground shadow"
        >
            Dibuje un {{ objetivo.tipo }}; la herramienta activa no cambia
            automáticamente.
        </div>
    </div>
</template>
