<script setup lang="ts">
import {
    Crosshair,
    Hand,
    Minus,
    MousePointer2,
    Plus,
    Redo2,
    Trash2,
    Undo2,
} from '@lucide/vue';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    areaHa,
    clavesInvalidas,
    clonarFeature,
    geometriaDePuntos,
    longitudLado,
    puntosDe,
} from '@/lib/agrotraza/trazado';
import type {
    FeatureTrazado,
    GeometriaPoligono,
    ObjetivoTrazado,
    PuntoTrazado,
} from '@/lib/agrotraza/trazado';

const props = withDefaults(
    defineProps<{
        features: FeatureTrazado[];
        objetivo: ObjetivoTrazado;
        crs: 'CRS84' | 'local-m';
        soloLectura?: boolean;
        escalaInicial?: number;
    }>(),
    {
        soloLectura: false,
        escalaInicial: 2,
    },
);

const emit = defineEmits<{
    create: [geometry: GeometriaPoligono];
    update: [payload: { clave: string; geometry: GeometriaPoligono }];
    remove: [claves: string[]];
    replace: [features: FeatureTrazado[]];
    invalid: [claves: string[]];
    scale: [pxPorMetro: number];
}>();

type Herramienta = 'punto' | 'seleccion' | 'pan';

const svg = ref<SVGSVGElement | null>(null);
const tamano = ref({ ancho: 900, alto: 520 });
const pxPorMetro = ref(props.escalaInicial > 0 ? props.escalaInicial : 2);
const desplazamiento = ref({
    x: tamano.value.ancho / 2,
    y: tamano.value.alto / 2,
});
const herramienta = ref<Herramienta>('punto');
const borrador = ref<PuntoTrazado[]>([]);
const seleccion = ref('');
const temporal = ref<{ clave: string; puntos: PuntoTrazado[] } | null>(null);
const historial = ref<FeatureTrazado[][]>([]);
const futuro = ref<FeatureTrazado[][]>([]);
const ajustado = ref(false);

let observador: ResizeObserver | null = null;
let arrastreVertice: {
    clave: string;
    indice: number;
    registrado: boolean;
} | null = null;
let teclasVinculadas = false;
let arrastrePan: {
    x: number;
    y: number;
    offsetX: number;
    offsetY: number;
} | null = null;

const invalidas = computed(() => clavesInvalidas(props.features));

watch(invalidas, (lista) => emit('invalid', lista), { immediate: true });

const seleccionada = computed(
    () =>
        props.features.find(
            (feature) => feature.properties.clave === seleccion.value,
        ) ?? null,
);

function puntosVisibles(feature: FeatureTrazado): PuntoTrazado[] {
    if (
        temporal.value !== null &&
        temporal.value.clave === feature.properties.clave
    ) {
        return temporal.value.puntos;
    }

    return puntosDe(feature);
}

function color(feature: FeatureTrazado): string {
    if (invalidas.value.includes(feature.properties.clave)) {
        return '#dc2626';
    }

    if (feature.properties.tipo === 'predio') {
        return '#2563eb';
    }

    return feature.properties.tipo === 'sector' ? '#16a34a' : '#f59e0b';
}

const poligonos = computed(() =>
    props.features.map((feature) => ({
        feature,
        puntos: puntosVisibles(feature),
        cadena: puntosVisibles(feature)
            .map((punto) => `${aPantalla(punto).x},${aPantalla(punto).y}`)
            .join(' '),
    })),
);

const puntosBorrador = computed(() =>
    borrador.value.map((punto) => aPantalla(punto)),
);

const ladosSeleccionados = computed(() => {
    if (seleccionada.value === null) {
        return [];
    }

    const puntos = puntosVisibles(seleccionada.value);

    return puntos.map((inicio, indice) => {
        const fin = puntos[(indice + 1) % puntos.length] ?? inicio;

        return {
            indice,
            etiqueta:
                indice === puntos.length - 1 ? 'Cierre' : `Lado ${indice + 1}`,
            longitud: longitudLado(inicio, fin),
        };
    });
});

function aPantalla(punto: PuntoTrazado): { x: number; y: number } {
    return {
        x: desplazamiento.value.x + punto.x * pxPorMetro.value,
        y: desplazamiento.value.y - punto.y * pxPorMetro.value,
    };
}

function aMundo(x: number, y: number): PuntoTrazado {
    return {
        x: (x - desplazamiento.value.x) / pxPorMetro.value,
        y: (desplazamiento.value.y - y) / pxPorMetro.value,
    };
}

function coordenadaEvento(evento: PointerEvent | MouseEvent | WheelEvent): {
    x: number;
    y: number;
} {
    const rect = svg.value?.getBoundingClientRect();

    return {
        x: evento.clientX - (rect?.left ?? 0),
        y: evento.clientY - (rect?.top ?? 0),
    };
}

function limiteEscala(valor: number): number {
    return Math.min(80, Math.max(0.02, valor));
}

function ajustarZoom(factor: number, x: number, y: number): void {
    const mundo = aMundo(x, y);
    pxPorMetro.value = limiteEscala(pxPorMetro.value * factor);
    desplazamiento.value = {
        x: x - mundo.x * pxPorMetro.value,
        y: y + mundo.y * pxPorMetro.value,
    };
    emit('scale', pxPorMetro.value);
}

function ajustarTodo(): void {
    const todos = props.features.flatMap(puntosDe).concat(borrador.value);

    if (todos.length === 0) {
        pxPorMetro.value = props.escalaInicial > 0 ? props.escalaInicial : 2;
        desplazamiento.value = {
            x: tamano.value.ancho / 2,
            y: tamano.value.alto / 2,
        };

        return;
    }

    const xs = todos.map((punto) => punto.x);
    const ys = todos.map((punto) => punto.y);
    const minX = Math.min(...xs);
    const maxX = Math.max(...xs);
    const minY = Math.min(...ys);
    const maxY = Math.max(...ys);
    const ancho = Math.max(maxX - minX, 1);
    const alto = Math.max(maxY - minY, 1);
    const escala = Math.min(
        (tamano.value.ancho - 80) / ancho,
        (tamano.value.alto - 80) / alto,
    );

    pxPorMetro.value = limiteEscala(escala);
    desplazamiento.value = {
        x: tamano.value.ancho / 2 - ((minX + maxX) / 2) * pxPorMetro.value,
        y: tamano.value.alto / 2 + ((minY + maxY) / 2) * pxPorMetro.value,
    };
    emit('scale', pxPorMetro.value);
}

const pasos = [0.1, 0.2, 0.5, 1, 2, 5, 10, 20, 50, 100, 200, 500, 1000];
const paso = computed(
    () =>
        pasos.find((valor) => valor * pxPorMetro.value >= 36) ??
        pasos[pasos.length - 1] ??
        1000,
);

const lineasVerticales = computed(() => {
    const minX = -desplazamiento.value.x / pxPorMetro.value;
    const maxX =
        (tamano.value.ancho - desplazamiento.value.x) / pxPorMetro.value;
    const inicio = Math.ceil(minX / paso.value) * paso.value;
    const lineas: number[] = [];

    for (let valor = inicio; valor <= maxX; valor += paso.value) {
        lineas.push(valor);
    }

    return lineas;
});

const lineasHorizontales = computed(() => {
    const minY =
        (desplazamiento.value.y - tamano.value.alto) / pxPorMetro.value;
    const maxY = desplazamiento.value.y / pxPorMetro.value;
    const inicio = Math.ceil(minY / paso.value) * paso.value;
    const lineas: number[] = [];

    for (let valor = inicio; valor <= maxY; valor += paso.value) {
        lineas.push(valor);
    }

    return lineas;
});

function registrarHistorial(): void {
    historial.value.push(props.features.map(clonarFeature));
    futuro.value = [];
    if (historial.value.length > 50) {
        historial.value.shift();
    }
}

function deshacer(): void {
    const anterior = historial.value.pop();

    if (anterior === undefined) {
        return;
    }

    futuro.value.push(props.features.map(clonarFeature));
    emit('replace', anterior);
}

function rehacer(): void {
    const siguiente = futuro.value.pop();

    if (siguiente === undefined) {
        return;
    }

    historial.value.push(props.features.map(clonarFeature));
    emit('replace', siguiente);
}

function cerrarPoligono(): void {
    if (props.soloLectura || borrador.value.length < 3) {
        return;
    }

    registrarHistorial();
    emit('create', geometriaDePuntos(borrador.value));
    borrador.value = [];
}

function seleccionar(feature: FeatureTrazado): void {
    seleccion.value = feature.properties.clave;
    herramienta.value = 'seleccion';
}

function alPointerDown(evento: PointerEvent): void {
    if (props.soloLectura) {
        return;
    }

    const punto = coordenadaEvento(evento);

    if (
        herramienta.value === 'pan' ||
        evento.button === 1 ||
        evento.button === 2
    ) {
        arrastrePan = {
            x: punto.x,
            y: punto.y,
            offsetX: desplazamiento.value.x,
            offsetY: desplazamiento.value.y,
        };
        svg.value?.setPointerCapture(evento.pointerId);
        evento.preventDefault();

        return;
    }

    const objetivo = evento.target as Element;

    if (objetivo.closest('[data-dibujo]') !== null) {
        return;
    }

    if (herramienta.value === 'seleccion') {
        seleccion.value = '';

        return;
    }

    borrador.value.push(aMundo(punto.x, punto.y));
}

function alPointerMove(evento: PointerEvent): void {
    const punto = coordenadaEvento(evento);

    if (arrastrePan !== null) {
        desplazamiento.value = {
            x: arrastrePan.offsetX + punto.x - arrastrePan.x,
            y: arrastrePan.offsetY + punto.y - arrastrePan.y,
        };

        return;
    }

    if (arrastreVertice === null || seleccionada.value === null) {
        return;
    }

    const puntos = puntosVisibles(seleccionada.value).map((valor) => ({
        ...valor,
    }));
    puntos[arrastreVertice.indice] = aMundo(punto.x, punto.y);
    temporal.value = { clave: seleccionada.value.properties.clave, puntos };
}

function alPointerUp(evento: PointerEvent): void {
    if (arrastrePan !== null) {
        arrastrePan = null;
        svg.value?.releasePointerCapture(evento.pointerId);

        return;
    }

    if (arrastreVertice === null || temporal.value === null) {
        return;
    }

    const clave = arrastreVertice.clave;
    const geometry = geometriaDePuntos(temporal.value.puntos);
    temporal.value = null;
    arrastreVertice = null;
    emit('update', { clave, geometry });
}

function iniciarArrastre(
    evento: PointerEvent,
    clave: string,
    indice: number,
): void {
    if (props.soloLectura) {
        return;
    }

    evento.stopPropagation();
    seleccion.value = clave;
    herramienta.value = 'seleccion';

    const feature = props.features.find(
        (item) => item.properties.clave === clave,
    );

    if (feature === undefined) {
        return;
    }

    if (!arrastreVertice?.registrado) {
        registrarHistorial();
    }

    arrastreVertice = { clave, indice, registrado: true };
    temporal.value = {
        clave,
        puntos: puntosVisibles(feature).map((punto) => ({ ...punto })),
    };
    svg.value?.setPointerCapture(evento.pointerId);
}

function cambiarLongitud(indice: number, valor: number): void {
    if (seleccionada.value === null || !Number.isFinite(valor) || valor <= 0) {
        return;
    }

    const puntos = puntosVisibles(seleccionada.value).map((punto) => ({
        ...punto,
    }));
    const inicio = puntos[indice];
    const finIndex = (indice + 1) % puntos.length;
    const fin = puntos[finIndex];

    if (inicio === undefined || fin === undefined) {
        return;
    }

    const distancia = Math.hypot(fin.x - inicio.x, fin.y - inicio.y);

    if (distancia === 0) {
        return;
    }

    registrarHistorial();
    puntos[finIndex] = {
        x: inicio.x + ((fin.x - inicio.x) / distancia) * valor,
        y: inicio.y + ((fin.y - inicio.y) / distancia) * valor,
    };
    emit('update', {
        clave: seleccionada.value.properties.clave,
        geometry: geometriaDePuntos(puntos),
    });
}

function eliminarSeleccion(): void {
    if (seleccion.value === '') {
        return;
    }

    registrarHistorial();
    emit('remove', [seleccion.value]);
    seleccion.value = '';
}

function alTeclado(evento: KeyboardEvent): void {
    if (props.soloLectura) {
        return;
    }

    if (evento.key === 'Enter') {
        cerrarPoligono();
    }

    if (evento.key === 'Escape') {
        borrador.value = [];
        seleccion.value = '';
    }
}

function alRueda(evento: WheelEvent): void {
    if (props.soloLectura) {
        return;
    }

    const punto = coordenadaEvento(evento);
    ajustarZoom(evento.deltaY < 0 ? 1.12 : 1 / 1.12, punto.x, punto.y);
}

onMounted(() => {
    if (svg.value === null) {
        return;
    }

    const rect = svg.value.getBoundingClientRect();
    tamano.value = { ancho: rect.width || 900, alto: rect.height || 520 };
    observador = new ResizeObserver((entradas) => {
        const entrada = entradas[0];

        if (entrada === undefined) {
            return;
        }

        tamano.value = {
            ancho: entranceWidth(entrada.contentRect.width),
            alto: entranceWidth(entrada.contentRect.height),
        };
    });
    observador.observe(svg.value);
    ajustarTodo();
    ajustado.value = true;

    if (!teclasVinculadas) {
        window.addEventListener('keydown', alTeclado);
        teclasVinculadas = true;
    }
});

function entranceWidth(valor: number): number {
    return valor > 0 ? valor : 900;
}

watch(
    () => props.features.length,
    () => {
        if (props.features.length > 0 && !ajustado.value) {
            ajustarTodo();
            ajustado.value = true;
        }
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    observador?.disconnect();

    if (teclasVinculadas) {
        window.removeEventListener('keydown', alTeclado);
        teclasVinculadas = false;
    }
});
</script>

<template>
    <div class="space-y-3">
        <div
            class="flex flex-wrap items-center gap-2 rounded-md border border-border/70 bg-muted/30 p-2"
        >
            <Button
                type="button"
                size="sm"
                :variant="herramienta === 'punto' ? 'default' : 'outline'"
                :disabled="soloLectura"
                @click="herramienta = 'punto'"
            >
                <MousePointer2 /> Puntos
            </Button>
            <Button
                type="button"
                size="sm"
                :variant="herramienta === 'seleccion' ? 'default' : 'outline'"
                @click="herramienta = 'seleccion'"
            >
                <Crosshair /> Seleccionar
            </Button>
            <Button
                type="button"
                size="sm"
                :variant="herramienta === 'pan' ? 'default' : 'outline'"
                @click="herramienta = 'pan'"
            >
                <Hand /> Desplazar
            </Button>
            <span class="mx-1 h-5 w-px bg-border" />
            <Button
                type="button"
                size="icon-sm"
                variant="outline"
                :disabled="soloLectura"
                @click="ajustarZoom(1.2, tamano.ancho / 2, tamano.alto / 2)"
            >
                <Plus />
            </Button>
            <Button
                type="button"
                size="icon-sm"
                variant="outline"
                :disabled="soloLectura"
                @click="ajustarZoom(1 / 1.2, tamano.ancho / 2, tamano.alto / 2)"
            >
                <Minus />
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                @click="ajustarTodo"
                >Ajustar</Button
            >
            <span class="mx-1 h-5 w-px bg-border" />
            <Button
                type="button"
                size="icon-sm"
                variant="outline"
                :disabled="historial.length === 0 || soloLectura"
                @click="deshacer"
            >
                <Undo2 />
            </Button>
            <Button
                type="button"
                size="icon-sm"
                variant="outline"
                :disabled="futuro.length === 0 || soloLectura"
                @click="rehacer"
            >
                <Redo2 />
            </Button>
            <span class="ml-auto text-xs text-muted-foreground tabular-nums">
                Escala: {{ pxPorMetro.toFixed(2) }} px/m · Cuadrícula:
                {{ paso }} m
            </span>
        </div>

        <svg
            ref="svg"
            class="h-[520px] w-full touch-none rounded-md border border-border/70 bg-background"
            :class="
                herramienta === 'pan'
                    ? 'cursor-grab'
                    : herramienta === 'punto'
                      ? 'cursor-crosshair'
                      : 'cursor-default'
            "
            @pointerdown="alPointerDown"
            @pointermove="alPointerMove"
            @pointerup="alPointerUp"
            @pointercancel="alPointerUp"
            @dblclick.prevent="cerrarPoligono"
            @wheel.prevent="alRueda"
            @contextmenu.prevent
        >
            <g
                class="pointer-events-none"
                stroke="currentColor"
                stroke-opacity="0.12"
                stroke-width="1"
            >
                <line
                    v-for="valor in lineasVerticales"
                    :key="`v-${valor}`"
                    :x1="aPantalla({ x: valor, y: 0 }).x"
                    y1="0"
                    :x2="aPantalla({ x: valor, y: 0 }).x"
                    :y2="tamano.alto"
                />
                <line
                    v-for="valor in lineasHorizontales"
                    :key="`h-${valor}`"
                    x1="0"
                    :y1="aPantalla({ x: 0, y: valor }).y"
                    :x2="tamano.ancho"
                    :y2="aPantalla({ x: 0, y: valor }).y"
                />
            </g>

            <polygon
                v-for="item in poligonos"
                :key="item.feature.properties.clave"
                data-dibujo="poligono"
                :points="item.cadena"
                :fill="color(item.feature)"
                fill-opacity="0.12"
                :stroke="color(item.feature)"
                :stroke-width="
                    seleccion === item.feature.properties.clave ? 3 : 2
                "
                class="cursor-pointer"
                @pointerdown.stop="seleccionar(item.feature)"
            />

            <g v-if="borrador.length > 0" data-dibujo="borrador">
                <polyline
                    :points="
                        puntosBorrador
                            .map((punto) => `${punto.x},${punto.y}`)
                            .join(' ')
                    "
                    fill="none"
                    stroke="#2563eb"
                    stroke-width="2"
                    stroke-dasharray="6 4"
                />
                <circle
                    v-for="(punto, indice) in puntosBorrador"
                    :key="`borrador-${indice}`"
                    :cx="punto.x"
                    :cy="punto.y"
                    r="4"
                    fill="#2563eb"
                />
            </g>

            <g v-if="seleccionada !== null && !soloLectura">
                <circle
                    v-for="(punto, indice) in puntosVisibles(seleccionada)"
                    :key="`vertice-${seleccionada.properties.clave}-${indice}`"
                    data-dibujo="vertice"
                    :cx="aPantalla(punto).x"
                    :cy="aPantalla(punto).y"
                    r="6"
                    fill="white"
                    :stroke="color(seleccionada)"
                    stroke-width="2"
                    class="cursor-move"
                    @pointerdown="
                        iniciarArrastre(
                            $event,
                            seleccionada.properties.clave,
                            indice,
                        )
                    "
                />
                <text
                    v-for="lado in ladosSeleccionados"
                    :key="`lado-${lado.indice}`"
                    :x="
                        (aPantalla(
                            puntosVisibles(seleccionada)[lado.indice] ?? {
                                x: 0,
                                y: 0,
                            },
                        ).x +
                            aPantalla(
                                puntosVisibles(seleccionada)[
                                    (lado.indice + 1) %
                                        puntosVisibles(seleccionada).length
                                ] ?? { x: 0, y: 0 },
                            ).x) /
                        2
                    "
                    :y="
                        (aPantalla(
                            puntosVisibles(seleccionada)[lado.indice] ?? {
                                x: 0,
                                y: 0,
                            },
                        ).y +
                            aPantalla(
                                puntosVisibles(seleccionada)[
                                    (lado.indice + 1) %
                                        puntosVisibles(seleccionada).length
                                ] ?? { x: 0, y: 0 },
                            ).y) /
                            2 -
                        6
                    "
                    class="fill-foreground text-[10px]"
                    text-anchor="middle"
                >
                    {{ lado.longitud.toFixed(2) }} m
                </text>
            </g>
        </svg>

        <div
            class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
        >
            <span
                >Click para marcar puntos · doble click o Enter para cerrar ·
                Esc cancela</span
            >
            <Button
                type="button"
                size="sm"
                variant="outline"
                :disabled="borrador.length < 3 || soloLectura"
                @click="cerrarPoligono"
            >
                Cerrar polígono
            </Button>
            <Button
                type="button"
                size="sm"
                variant="ghost"
                :disabled="borrador.length === 0 || soloLectura"
                @click="borrador = []"
            >
                Cancelar punto
            </Button>
            <Button
                type="button"
                size="sm"
                variant="ghost"
                :disabled="seleccion === '' || soloLectura"
                @click="eliminarSeleccion"
            >
                <Trash2 /> Eliminar selección
            </Button>
            <span
                v-if="seleccionada !== null"
                class="ml-auto font-medium text-foreground"
            >
                {{ seleccionada.properties.nombre }} ·
                {{ areaHa(seleccionada, crs).toFixed(2) }} ha
            </span>
        </div>

        <div
            v-if="seleccionada !== null && !soloLectura"
            class="rounded-md border border-border/70 bg-muted/30 p-3"
        >
            <p class="mb-2 text-xs font-medium">
                Dimensiones de los lados (metros)
            </p>
            <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                <label
                    v-for="lado in ladosSeleccionados"
                    :key="lado.indice"
                    class="flex items-center gap-2 text-xs"
                >
                    <span class="w-16 shrink-0 text-muted-foreground">{{
                        lado.etiqueta
                    }}</span>
                    <input
                        type="number"
                        min="0.01"
                        step="0.01"
                        :value="lado.longitud.toFixed(2)"
                        class="h-8 w-full rounded-md border border-input bg-background px-2 text-sm tabular-nums"
                        @change="
                            cambiarLongitud(
                                lado.indice,
                                Number(
                                    ($event.target as HTMLInputElement).value,
                                ),
                            )
                        "
                    />
                </label>
            </div>
            <p class="mt-2 text-xs text-muted-foreground">
                Editar una longitud mueve el vértice siguiente conservando la
                dirección del lado. Arrastre vértices para ajustar rumbos.
            </p>
        </div>
    </div>
</template>
