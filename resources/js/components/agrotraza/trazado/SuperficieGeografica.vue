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
        perimetroBloqueado?: boolean;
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

type Lugar = { nombre: string; latitud: number; longitud: number };
type ResultadoPhoton = {
    geometry: { coordinates: number[] };
    properties: Record<string, string | undefined>;
};

const consulta = ref('');
const lugares = ref<Lugar[]>([]);
const mensaje = ref('');
const buscando = ref(false);
let solicitud: AbortController | null = null;

watch(consulta, () => {
    solicitud?.abort();
    lugares.value = [];
    mensaje.value = '';
});

async function buscarLugar(): Promise<void> {
    if (buscando.value || consulta.value.trim().length < 3) {
        return;
    }

    const controlador = new AbortController();
    solicitud = controlador;
    buscando.value = true;
    lugares.value = [];
    mensaje.value = 'Buscando ubicaciones…';

    const espera = window.setTimeout(() => controlador.abort(), 12000);

    try {
        const url = new URL('https://photon.komoot.io/api/');
        url.searchParams.set(
            'q',
            consulta.value.trim().replace(/[,;]+/g, ' ').replace(/\s+/g, ' '),
        );
        url.searchParams.set('limit', '8');
        url.searchParams.set('lat', '-33.45');
        url.searchParams.set('lon', '-70.67');
        const respuesta = await fetch(url, {
            signal: controlador.signal,
        });
        if (!respuesta.ok) {
            throw new Error('Búsqueda no disponible');
        }

        const datos: { features: ResultadoPhoton[] } = await respuesta.json();
        if (controlador.signal.aborted) return;

        lugares.value = datos.features.flatMap(
            ({ geometry, properties: p }) => {
                const [longitud, latitud] = geometry.coordinates;
                const calle = [p.street, p.housenumber]
                    .filter(Boolean)
                    .join(' ');
                const nombre = [
                    ...new Set(
                        [p.name, calle, p.city, p.state, p.country].filter(
                            Boolean,
                        ),
                    ),
                ].join(', ');
                return nombre &&
                    Number.isFinite(latitud) &&
                    Number.isFinite(longitud)
                    ? [{ nombre, latitud, longitud }]
                    : [];
            },
        );
        mensaje.value = lugares.value.length
            ? 'Selecciona una ubicación para centrar el mapa.'
            : 'Dirección sin resultados. Prueba con la calle y la comuna sin el número.';
    } catch {
        if (!controlador.signal.aborted || mensaje.value) {
            mensaje.value =
                'No se pudo consultar el buscador. Inténtalo de nuevo.';
        }
    } finally {
        window.clearTimeout(espera);
        buscando.value = false;
    }
}

function centrarLugar(lugar: Lugar): void {
    mapa?.setView([lugar.latitud, lugar.longitud], 16);
    consulta.value = lugar.nombre;
    lugares.value = [];
}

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
            capa.remove();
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
            existente.remove();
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
        if (props.perimetroBloqueado && feature.properties.tipo === 'predio') {
            if (mapa !== null) capa.addTo(mapa);
        } else {
            capa.addTo(dibujos);
        }
        capas.set(clave, capa);
    }

    const limites = Leaflet.featureGroup([...capas.values()]).getBounds();
    if (!inicializado.value && limites.isValid()) {
        inicializado.value = true;
        mapa?.fitBounds(limites, { padding: [30, 30] });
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
    solicitud?.abort();
    mapa?.remove();
    mapa = null;
    dibujos = null;
    capas.clear();
});
</script>

<template>
    <div v-if="!soloLectura" class="mb-3 space-y-2">
        <label class="block text-sm font-medium">
            Buscar dirección o localidad
            <input
                v-model="consulta"
                type="search"
                placeholder="Ej. Alameda 340, Santiago"
                class="mt-1 block w-full rounded-md border bg-background px-3 py-2"
                @keydown.enter.prevent.stop="buscarLugar"
            />
        </label>
        <button
            type="button"
            class="rounded-md border px-3 py-1.5 text-sm disabled:opacity-50"
            :disabled="!listo || buscando || consulta.trim().length < 3"
            @click="buscarLugar"
        >
            Buscar
        </button>
        <p role="status" class="text-sm text-muted-foreground">{{ mensaje }}</p>
        <ul v-if="lugares.length" class="divide-y rounded-md border">
            <li
                v-for="lugar in lugares"
                :key="lugar.nombre + lugar.latitud + lugar.longitud"
            >
                <button
                    type="button"
                    class="w-full px-3 py-2 text-left text-sm hover:bg-muted"
                    @click="centrarLugar(lugar)"
                >
                    {{ lugar.nombre }}
                </button>
            </li>
        </ul>
    </div>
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
