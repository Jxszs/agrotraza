<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Plus, Save, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import SelectorModalidad from '@/components/agrotraza/trazado/SelectorModalidad.vue';
import SuperficieGeografica from '@/components/agrotraza/trazado/SuperficieGeografica.vue';
import SuperficiePlano2D from '@/components/agrotraza/trazado/SuperficiePlano2D.vue';
import VistaPreviaTrazado from '@/components/agrotraza/trazado/VistaPreviaTrazado.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { ESTADOS_LOTE } from '@/lib/agrotraza';
import {
    areaHa,
    clavesInvalidas,
    clonarFeature,
    crearFeature,
    featurePorClave,
    geometriaDePuntos,
    metadataPorDefecto,
    parsearGeojson,
    serializarGeojson,
} from '@/lib/agrotraza/trazado';
import type {
    FeatureTrazado,
    GeometriaPoligono,
    ModalidadGuardada,
    ModalidadTrazado,
    ObjetivoTrazado,
} from '@/lib/agrotraza/trazado';
import type { Predio, VersionTrazado } from '@/types';

interface SectorDraft {
    clave: string;
    id: number | null;
    nombre: string;
    descripcion: string;
    area: number;
}

interface LoteDraft {
    clave: string;
    id: number | null;
    sector_clave: string;
    nombre: string;
    estado: string;
    area: number;
}

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Predios', href: '/predios' },
            { title: 'Asistente de trazado', href: '#' },
        ],
    },
});

const props = defineProps<{
    predio: Predio | null;
    soloSubdivision?: boolean;
    propietarios: { value: number; label: string }[];
    trazado: { geojson: string | null };
    versiones: VersionTrazado[];
}>();

const esEdicion = props.predio !== null;

const form = useForm({
    nombre: props.predio?.nombre ?? '',
    propietario: props.predio?.propietario ?? '',
    ubicacion: props.predio?.ubicacion ?? '',
    superficie: props.predio?.superficie?.toString() ?? '',
    user_id: props.predio?.user_id?.toString() ?? '',
    activo: props.predio?.activo ?? true,
    motivo: '',
    geojson: '',
});

const inicial = parsearGeojson(props.trazado.geojson);
const geo = ref({
    type: 'FeatureCollection' as const,
    metadata: inicial.metadata,
    features: inicial.features.map(clonarFeature),
});
const features = ref<FeatureTrazado[]>(inicial.features.map(clonarFeature));
const modalidad = ref<ModalidadTrazado>(
    inicial.features.length > 0 ? inicial.metadata.modalidad : 'ninguno',
);
const modalidadGuardada = ref<ModalidadGuardada | null>(
    inicial.features.length > 0 ? inicial.metadata.modalidad : null,
);
const debeRedibujar = ref(false);
const objetivo = ref<ObjetivoTrazado>({
    tipo: props.soloSubdivision ? 'sector' : 'predio',
});
const sectores = ref<SectorDraft[]>([]);
const lotes = ref<LoteDraft[]>([]);
const sectorActivo = ref('');
const areasInvalidas = ref<string[]>([]);

let contador = 0;

form.geojson = serializarGeojson(geo.value);

function registrarContador(clave: string): void {
    const coincidencia = /^(?:sector|lote)-(\d+)$/.exec(clave);

    if (coincidencia !== null) {
        contador = Math.max(contador, Number(coincidencia[1]));
    }
}

function reconstruirDrafts(): void {
    sectores.value = features.value
        .filter((feature) => feature.properties.tipo === 'sector')
        .map((feature) => {
            registrarContador(feature.properties.clave);

            return {
                clave: feature.properties.clave,
                id: feature.properties.id,
                nombre: feature.properties.nombre,
                descripcion: feature.properties.descripcion ?? '',
                area: feature.properties.area_ha ?? 0,
            };
        });

    lotes.value = features.value
        .filter((feature) => feature.properties.tipo === 'lote')
        .map((feature) => {
            registrarContador(feature.properties.clave);

            return {
                clave: feature.properties.clave,
                id: feature.properties.id,
                sector_clave: feature.properties.sector_clave ?? '',
                nombre: feature.properties.nombre,
                estado: feature.properties.estado ?? 'disponible',
                area: feature.properties.area_ha ?? 0,
            };
        });

    if (!sectores.value.some((sector) => sector.clave === sectorActivo.value)) {
        sectorActivo.value = sectores.value[0]?.clave ?? '';
    }
}

reconstruirDrafts();

watch(
    sectores,
    (lista) => {
        if (!lista.some((sector) => sector.clave === sectorActivo.value)) {
            sectorActivo.value = lista[0]?.clave ?? '';
        }
    },
    { deep: true },
);

const perimetro = computed(() => featurePorClave(features.value, 'predio'));
const puedeDibujarSector = computed(() => perimetro.value !== null);
const puedeDibujarLote = computed(
    () => perimetro.value !== null && sectores.value.length > 0,
);
const sectoresInvalidos = computed(() => areasInvalidas.value.length > 0);
const sumaSectores = computed(() =>
    sectores.value.reduce((total, sector) => total + sector.area, 0),
);
const totalLotes = computed(() => lotes.value.length);
const perimetroArea = computed(() => perimetro.value?.properties.area_ha ?? 0);
const escalaPlano = computed(
    () => geo.value.metadata.escala_visual?.px_por_m ?? 2,
);

function sincronizar(): void {
    for (const sector of sectores.value) {
        const feature = featurePorClave(features.value, sector.clave);

        if (feature !== null) {
            feature.properties.nombre = sector.nombre;
            feature.properties.descripcion = sector.descripcion;
        }
    }

    for (const lote of lotes.value) {
        const feature = featurePorClave(features.value, lote.clave);

        if (feature !== null) {
            feature.properties.nombre = lote.nombre;
            feature.properties.estado = lote.estado;
            feature.properties.sector_clave = lote.sector_clave;
        }
    }

    for (const feature of features.value) {
        feature.properties.area_ha = areaHa(feature, geo.value.metadata.crs);
    }

    geo.value.features = features.value;
    form.geojson = serializarGeojson(geo.value);
    areasInvalidas.value = clavesInvalidas(features.value);

    for (const sector of sectores.value) {
        sector.area =
            featurePorClave(features.value, sector.clave)?.properties.area_ha ??
            0;
    }

    for (const lote of lotes.value) {
        lote.area =
            featurePorClave(features.value, lote.clave)?.properties.area_ha ??
            0;
    }
}

function reemplazarFeatures(nuevas: FeatureTrazado[]): void {
    features.value = nuevas.map(clonarFeature);
    reconstruirDrafts();
    sincronizar();
}

function crear(
    tipo: 'predio' | 'sector' | 'lote',
    geometry: GeometriaPoligono,
): void {
    if (tipo === 'predio') {
        const otra = features.value.filter(
            (feature) => feature.properties.clave !== 'predio',
        );
        const feature = crearFeature(
            'predio',
            'predio',
            props.predio?.id ?? null,
            props.predio?.nombre ?? '',
            geometry,
        );
        reemplazarFeatures([...otra, feature]);

        return;
    }

    if (tipo === 'sector' && perimetro.value === null) {
        return;
    }

    if (
        tipo === 'lote' &&
        (perimetro.value === null || sectorActivo.value === '')
    ) {
        return;
    }

    contador += 1;
    const clave = `${tipo}-${contador}`;
    const feature =
        tipo === 'sector'
            ? crearFeature(
                  'sector',
                  clave,
                  null,
                  `Sector ${sectores.value.length + 1}`,
                  geometry,
                  { descripcion: '' },
              )
            : crearFeature(
                  'lote',
                  clave,
                  null,
                  `Lote ${lotes.value.length + 1}`,
                  geometry,
                  { sector_clave: sectorActivo.value, estado: 'disponible' },
              );

    reemplazarFeatures([...features.value, feature]);

    if (tipo === 'sector') {
        sectorActivo.value = clave;
    }
}

function alCrear(geometry: GeometriaPoligono): void {
    crear(objetivo.value.tipo, geometry);
}

function alActualizar(payload: {
    clave: string;
    geometry: GeometriaPoligono;
}): void {
    reemplazarFeatures(
        features.value.map((feature) =>
            feature.properties.clave === payload.clave
                ? { ...clonarFeature(feature), geometry: payload.geometry }
                : clonarFeature(feature),
        ),
    );
}

function alEliminar(claves: string[]): void {
    const eliminadas = new Set(claves);
    const clavesSectores = new Set(
        features.value
            .filter(
                (feature) =>
                    feature.properties.tipo === 'sector' &&
                    eliminadas.has(feature.properties.clave),
            )
            .map((feature) => feature.properties.clave),
    );

    reemplazarFeatures(
        features.value.filter(
            (feature) =>
                !eliminadas.has(feature.properties.clave) &&
                !clavesSectores.has(feature.properties.sector_clave ?? ''),
        ),
    );
}

function alReemplazar(nuevas: FeatureTrazado[]): void {
    reemplazarFeatures(nuevas);
}

function alEscala(pxPorMetro: number): void {
    geo.value.metadata.escala_visual = { px_por_m: pxPorMetro };
    sincronizar();
}

function iniciarDibujo(
    tipo: 'predio' | 'sector' | 'lote',
    sectorClave = '',
): void {
    objetivo.value = {
        tipo,
        ...(sectorClave !== '' ? { sector_clave: sectorClave } : {}),
    };

    if (sectorClave !== '') {
        sectorActivo.value = sectorClave;
    }
}

function eliminarSector(clave: string): void {
    alEliminar([clave]);
}

function eliminarLote(clave: string): void {
    alEliminar([clave]);
}

function eliminarPerimetro(): void {
    alEliminar(['predio']);
}

function reiniciarTrazado(nuevaModalidad?: ModalidadGuardada): void {
    const destino =
        nuevaModalidad ??
        (modalidad.value === 'plano' ? 'plano' : 'geografico');

    if (modalidadGuardada.value !== null || features.value.length > 0) {
        if (
            !confirm(
                'El trazado actual se descartará en esta sesión. Los sectores, lotes y su historial se conservan. Debe dibujar un nuevo perímetro antes de guardar.',
            )
        ) {
            return;
        }
    }

    reemplazarFeatures([]);
    modalidad.value = destino;
    geo.value.metadata = metadataPorDefecto(destino);
    objetivo.value = { tipo: 'predio' };
    debeRedibujar.value = modalidadGuardada.value !== null;
    sincronizar();
}

function cambiarModalidad(valor: ModalidadTrazado): void {
    if (valor === modalidad.value) {
        return;
    }

    if (valor === 'ninguno' && modalidadGuardada.value !== null) {
        alert(
            'Para retirar el trazado guardado use el módulo clásico del predio o reinicie y vuelva a dibujar.',
        );

        return;
    }

    if (valor === 'ninguno') {
        if (
            features.value.length > 0 &&
            !confirm('Se descartará el dibujo actual. ¿Continuar?')
        ) {
            return;
        }

        reemplazarFeatures([]);
        modalidad.value = 'ninguno';
        geo.value.metadata = metadataPorDefecto('geografico');
        sincronizar();

        return;
    }

    if (
        features.value.length > 0 &&
        modalidadGuardada.value === null &&
        !confirm(
            'Cambiar de modalidad descarta el dibujo actual porque usa otra escala de coordenadas. ¿Continuar?',
        )
    ) {
        return;
    }

    if (modalidadGuardada.value !== null && modalidadGuardada.value !== valor) {
        reiniciarTrazado(valor);

        return;
    }

    modalidad.value = valor;
    geo.value.metadata = metadataPorDefecto(valor);
    sincronizar();
}

function guardar(): void {
    form.clearErrors();
    sincronizar();

    if (debeRedibujar.value && features.value.length === 0) {
        form.setError(
            'geojson',
            'Debe dibujar el nuevo perímetro para completar el cambio de modalidad.',
        );

        return;
    }

    if (modalidad.value === 'ninguno') {
        if (props.soloSubdivision) {
            form.setError(
                'geojson',
                'El administrador debe delimitar el predio antes de subdividirlo.',
            );
            return;
        }

        if (esEdicion && props.predio) {
            form.put(`/predios/${props.predio.id}`, { preserveScroll: true });
        } else {
            form.post('/predios', { preserveScroll: true });
        }

        return;
    }

    if (perimetro.value === null) {
        form.setError(
            'geojson',
            'Debe dibujar el perímetro del predio antes de guardar.',
        );

        return;
    }

    if (sectoresInvalidos.value) {
        form.setError(
            'geojson',
            'Corrija los trazados marcados en rojo: deben quedar dentro de su límite.',
        );

        return;
    }

    if (esEdicion && props.predio) {
        form.put(`/predios/${props.predio.id}`, { preserveScroll: true });
    } else {
        form.post('/predios', { preserveScroll: true });
    }
}

sincronizar();
</script>

<template>
    <Head
        :title="
            esEdicion ? 'Editar predio y trazado' : 'Nuevo predio con trazado'
        "
    />

    <div class="p-4 md:p-6">
        <PageHeader
            :title="
                esEdicion
                    ? 'Editar predio y trazado'
                    : 'Nuevo predio con trazado'
            "
            description="Datos generales, perímetro, sectores y lotes en un solo flujo. Las superficies de subdivisiones son estimaciones calculadas desde el dibujo."
        >
            <template #actions>
                <Link href="/predios">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <form class="mt-5 space-y-5" @submit.prevent="guardar">
            <Card v-if="!soloSubdivision">
                <CardHeader
                    ><CardTitle class="text-base"
                        >1. Datos generales del predio</CardTitle
                    ></CardHeader
                >
                <CardContent>
                    <div class="agro-form-grid">
                        <FormField
                            label="Nombre"
                            required
                            :error="form.errors.nombre"
                        >
                            <Input
                                v-model="form.nombre"
                                placeholder="Ej. Finca La Esperanza"
                            />
                        </FormField>
                        <FormField
                            label="Propietario"
                            required
                            :error="form.errors.propietario"
                        >
                            <Input
                                v-model="form.propietario"
                                placeholder="Nombre del propietario"
                            />
                        </FormField>
                        <FormField
                            label="Ubicación"
                            :error="form.errors.ubicacion"
                        >
                            <Input
                                v-model="form.ubicacion"
                                placeholder="Vereda, municipio, departamento"
                            />
                        </FormField>
                        <FormField
                            label="Superficie declarada (hectáreas)"
                            hint="Se conserva tal como la captura el usuario; el perímetro dibujado no la sobrescribe."
                            :error="form.errors.superficie"
                        >
                            <Input
                                v-model="form.superficie"
                                type="number"
                                step="0.01"
                                min="0"
                                placeholder="0.00"
                            />
                        </FormField>
                        <FormField
                            label="Propietario registrado en el sistema"
                            :error="form.errors.user_id"
                            hint="Permite que un usuario con rol Propietario consulte este predio."
                        >
                            <select
                                v-model="form.user_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <option value="">Sin asignar</option>
                                <option
                                    v-for="opcion in props.propietarios"
                                    :key="opcion.value"
                                    :value="opcion.value"
                                >
                                    {{ opcion.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField label="Estado" :error="form.errors.activo">
                            <label class="flex h-9 items-center gap-2 text-sm">
                                <input
                                    v-model="form.activo"
                                    type="checkbox"
                                    class="size-4 accent-emerald-600"
                                />
                                Predio activo
                            </label>
                        </FormField>
                    </div>
                </CardContent>
            </Card>

            <div class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
                <Card>
                    <CardHeader>
                        <CardTitle class="text-base"
                            >2. Trazado y subdivisión</CardTitle
                        >
                    </CardHeader>
                    <CardContent>
                        <SelectorModalidad
                            v-if="!soloSubdivision"
                            :model-value="modalidad"
                            :bloqueada="modalidadGuardada !== null"
                            :modalidad-guardada="modalidadGuardada"
                            @update:model-value="cambiarModalidad"
                            @reiniciar="reiniciarTrazado($event)"
                        />

                        <div
                            v-if="modalidad !== 'ninguno'"
                            class="mb-3 flex flex-wrap items-center gap-2"
                        >
                            <Button
                                type="button"
                                size="sm"
                                :variant="
                                    objetivo.tipo === 'predio'
                                        ? 'default'
                                        : 'outline'
                                "
                                v-if="!soloSubdivision"
                                @click="iniciarDibujo('predio')"
                            >
                                Perímetro
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                :variant="
                                    objetivo.tipo === 'sector'
                                        ? 'default'
                                        : 'outline'
                                "
                                :disabled="!puedeDibujarSector"
                                @click="iniciarDibujo('sector')"
                            >
                                Sector
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                :variant="
                                    objetivo.tipo === 'lote'
                                        ? 'default'
                                        : 'outline'
                                "
                                :disabled="!puedeDibujarLote"
                                @click="iniciarDibujo('lote')"
                            >
                                Lote
                            </Button>
                            <span class="ml-auto text-xs text-muted-foreground">
                                Herramienta activa: {{ objetivo.tipo }}
                            </span>
                        </div>

                        <SuperficieGeografica
                            v-if="modalidad === 'geografico'"
                            :perimetro-bloqueado="soloSubdivision"
                            :features="features"
                            :objetivo="objetivo"
                            @create="alCrear"
                            @update="alActualizar"
                            @remove="alEliminar"
                            @invalid="areasInvalidas = $event"
                        />
                        <SuperficiePlano2D
                            v-else-if="modalidad === 'plano'"
                            :features="features"
                            :objetivo="objetivo"
                            crs="local-m"
                            :solo-lectura="soloSubdivision"
                            :escala-inicial="escalaPlano"
                            @create="alCrear"
                            @update="alActualizar"
                            @remove="alEliminar"
                            @replace="alReemplazar"
                            @invalid="areasInvalidas = $event"
                            @scale="alEscala"
                        />
                        <div
                            v-else
                            class="flex h-[220px] flex-col items-center justify-center rounded-md border border-dashed border-border/70 bg-muted/30 text-center text-sm text-muted-foreground"
                        >
                            <p class="font-medium text-foreground">
                                Sin trazado
                            </p>
                            <p class="mt-1">
                                {{
                                    soloSubdivision
                                        ? 'El administrador debe delimitar el predio antes de subdividirlo.'
                                        : 'Puede guardar solo los datos generales del predio.'
                                }}
                            </p>
                        </div>

                        <div
                            class="mt-3 flex flex-wrap items-center justify-between gap-3 text-xs text-muted-foreground"
                        >
                            <span>
                                Azul: perímetro · Verde: sectores · Ámbar: lotes
                                · Rojo: fuera de límite
                            </span>
                            <span v-if="perimetroArea > 0" class="tabular-nums">
                                Perímetro estimado:
                                {{ perimetroArea.toFixed(2) }} ha (sólo
                                referencia)
                            </span>
                        </div>

                        <p
                            v-if="form.errors.geojson"
                            class="mt-3 text-sm text-destructive"
                        >
                            {{ form.errors.geojson }}
                        </p>
                    </CardContent>
                </Card>

                <div class="space-y-5">
                    <Card>
                        <CardHeader
                            ><CardTitle class="text-base"
                                >3. Subdivisiones</CardTitle
                            ></CardHeader
                        >
                        <CardContent>
                            <EmptyState
                                v-if="sectores.length === 0"
                                title="Sin sectores"
                                description="Dibuje el perímetro y luego use la herramienta Sector."
                            />

                            <div v-else class="space-y-3">
                                <div
                                    v-for="sector in sectores"
                                    :key="sector.clave"
                                    class="rounded-md border border-border/70 p-3"
                                >
                                    <div class="flex items-start gap-2">
                                        <div class="min-w-0 flex-1 space-y-2">
                                            <Input
                                                v-model="sector.nombre"
                                                placeholder="Nombre del sector"
                                                @input="sincronizar"
                                            />
                                            <Input
                                                v-model="sector.descripcion"
                                                placeholder="Descripción (opcional)"
                                                @input="sincronizar"
                                            />
                                            <p
                                                class="text-xs text-muted-foreground"
                                            >
                                                Superficie estimada:
                                                <span
                                                    class="font-medium tabular-nums"
                                                    >{{
                                                        sector.area.toFixed(2)
                                                    }}
                                                    ha</span
                                                >
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            @click="
                                                eliminarSector(sector.clave)
                                            "
                                        >
                                            <Trash2 />
                                        </Button>
                                    </div>

                                    <div
                                        class="mt-3 space-y-2 border-t border-border/60 pt-3"
                                    >
                                        <div
                                            v-for="lote in lotes.filter(
                                                (item) =>
                                                    item.sector_clave ===
                                                    sector.clave,
                                            )"
                                            :key="lote.clave"
                                            class="rounded bg-muted/50 p-2"
                                        >
                                            <div class="flex items-start gap-2">
                                                <div
                                                    class="min-w-0 flex-1 space-y-2"
                                                >
                                                    <Input
                                                        v-model="lote.nombre"
                                                        placeholder="Nombre del lote"
                                                        @input="sincronizar"
                                                    />
                                                    <select
                                                        v-model="lote.estado"
                                                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                                                        @change="sincronizar"
                                                    >
                                                        <option
                                                            v-for="(
                                                                etiqueta, valor
                                                            ) in ESTADOS_LOTE"
                                                            :key="valor"
                                                            :value="valor"
                                                        >
                                                            {{ etiqueta }}
                                                        </option>
                                                    </select>
                                                    <p
                                                        class="text-xs text-muted-foreground"
                                                    >
                                                        {{
                                                            lote.area.toFixed(2)
                                                        }}
                                                        ha estimadas
                                                    </p>
                                                </div>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    @click="
                                                        eliminarLote(lote.clave)
                                                    "
                                                >
                                                    <Trash2 />
                                                </Button>
                                            </div>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            class="w-full"
                                            @click="
                                                iniciarDibujo(
                                                    'lote',
                                                    sector.clave,
                                                )
                                            "
                                        >
                                            <Plus /> Dibujar lote aquí
                                        </Button>
                                    </div>
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader
                            ><CardTitle class="text-base"
                                >4. Vista previa</CardTitle
                            ></CardHeader
                        >
                        <CardContent class="space-y-2 text-sm">
                            <VistaPreviaTrazado
                                :features="features"
                                :invalidas="areasInvalidas"
                            />
                            <div class="flex justify-between">
                                <span class="text-muted-foreground"
                                    >Sectores</span
                                >
                                <span>{{ sectores.length }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground">Lotes</span>
                                <span>{{ totalLotes }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-muted-foreground"
                                    >Suma superficies de sectores</span
                                >
                                <span class="font-medium tabular-nums"
                                    >{{ sumaSectores.toFixed(2) }} ha</span
                                >
                            </div>
                            <div
                                v-if="sectoresInvalidos"
                                class="rounded-md bg-destructive/10 p-2 text-xs text-destructive"
                            >
                                Hay trazados fuera de límite. Corríjalos antes
                                de guardar.
                            </div>
                            <p class="pt-2 text-xs text-muted-foreground">
                                Las superficies calculadas son estimaciones de
                                referencia, no mediciones certificadas. El
                                historial de actividades no se modifica al
                                ajustar geometrías.
                            </p>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader
                            ><CardTitle class="text-base"
                                >5. Guardado</CardTitle
                            ></CardHeader
                        >
                        <CardContent class="space-y-4">
                            <FormField
                                label="Motivo del cambio"
                                hint="Se registra en el historial de geometrías."
                                :error="form.errors.motivo"
                            >
                                <Input
                                    v-model="form.motivo"
                                    placeholder="Ej. Trazado inicial del predio"
                                />
                            </FormField>
                            <textarea
                                v-model="form.geojson"
                                class="hidden"
                                aria-hidden="true"
                                tabindex="-1"
                            />
                            <Button
                                type="submit"
                                class="w-full"
                                :disabled="form.processing"
                            >
                                <Save />
                                {{
                                    esEdicion
                                        ? 'Guardar cambios'
                                        : 'Crear predio completo'
                                }}
                            </Button>
                        </CardContent>
                    </Card>

                    <Card v-if="props.versiones.length">
                        <CardHeader
                            ><CardTitle class="text-base"
                                >Historial de geometrías</CardTitle
                            ></CardHeader
                        >
                        <CardContent>
                            <ul class="space-y-2">
                                <li
                                    v-for="(version, indice) in props.versiones"
                                    :key="`${version.tipo}-${version.numero_version}-${indice}`"
                                    class="rounded-md border border-border/60 p-3 text-xs"
                                >
                                    <div
                                        class="flex items-center justify-between gap-2"
                                    >
                                        <span class="font-medium"
                                            >{{ version.tipo }} · v{{
                                                version.numero_version
                                            }}</span
                                        >
                                        <span class="text-muted-foreground"
                                            >{{
                                                version.geometrias
                                            }}
                                            geom.</span
                                        >
                                    </div>
                                    <p class="mt-1 text-muted-foreground">
                                        {{ version.motivo }}
                                    </p>
                                    <p class="mt-1 text-muted-foreground">
                                        {{ version.usuario }} ·
                                        {{ version.fecha }}
                                    </p>
                                </li>
                            </ul>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <div class="flex justify-end">
                <Link href="/predios">
                    <Button type="button" variant="ghost">Cancelar</Button>
                </Link>
            </div>
        </form>
    </div>
</template>
