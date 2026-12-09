<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { computed } from 'vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    etiqueta,
    SEVERIDADES_REGLA,
    TIPOS_REGLA_PLANTACION,
} from '@/lib/agrotraza';
import type {
    CicloCultivo,
    Option,
    ReglaPlantacion,
    SelectOption,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Ciclos de cultivo', href: '/ciclos' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    ciclo: CicloCultivo | null;
    cultivos: SelectOption[];
    lotes: SelectOption[];
    areas: SelectOption[];
    responsables: SelectOption[];
    estados: Option[];
    reglas: ReglaPlantacion[];
}>();

const esEdicion = props.ciclo !== null;
const hoy = new Date().toISOString().slice(0, 10);

const form = useForm({
    cultivo_id: props.ciclo?.cultivo_id?.toString() ?? '',
    lote_id: props.ciclo?.lote_id?.toString() ?? '',
    area_cultivo_id: props.ciclo?.area_cultivo_id?.toString() ?? '',
    responsable_id: props.ciclo?.responsable_id?.toString() ?? '',
    fecha_inicio: props.ciclo?.fecha_inicio ?? hoy,
    fecha_plantacion: props.ciclo?.fecha_plantacion ?? '',
    fecha_estimada_cosecha: props.ciclo?.fecha_estimada_cosecha ?? '',
    fecha_finalizacion: props.ciclo?.fecha_finalizacion ?? '',
    superficie: props.ciclo?.superficie?.toString() ?? '',
    estado: props.ciclo?.estado ?? 'planificado',
    observaciones: props.ciclo?.observaciones ?? '',
});

const areasFiltradas = computed<SelectOption[]>(() => {
    if (!form.lote_id) {
        return [];
    }

    return props.areas.filter((area) => area.lote_id === Number(form.lote_id));
});

function alCambiarLote(): void {
    form.area_cultivo_id = '';
}

function guardar(): void {
    if (esEdicion && props.ciclo) {
        form.put(`/ciclos/${props.ciclo.id}`);
    } else {
        form.post('/ciclos');
    }
}
</script>

<template>
    <Head
        :title="
            esEdicion ? 'Editar ciclo de cultivo' : 'Iniciar ciclo de cultivo'
        "
    />

    <div class="mx-auto max-w-5xl p-4 md:p-6">
        <PageHeader
            :title="
                esEdicion
                    ? 'Editar ciclo de cultivo'
                    : 'Iniciar ciclo de cultivo'
            "
            description="El sistema valida fechas, área y superficie disponible, además de las reglas de plantación configuradas por tu organización."
        >
            <template #actions>
                <Link href="/ciclos"
                    ><Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    ></Link
                >
            </template>
        </PageHeader>

        <form class="space-y-5" @submit.prevent="guardar">
            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Cultivo y ubicación</CardTitle
                    ></CardHeader
                >
                <CardContent>
                    <div class="agro-form-grid">
                        <FormField
                            label="Cultivo"
                            required
                            :error="form.errors.cultivo_id"
                        >
                            <select
                                v-model="form.cultivo_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <option value="">Seleccione un cultivo</option>
                                <option
                                    v-for="cultivo in props.cultivos"
                                    :key="cultivo.value"
                                    :value="cultivo.value"
                                >
                                    {{ cultivo.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            label="Lote"
                            required
                            :error="form.errors.lote_id"
                        >
                            <select
                                v-model="form.lote_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                @change="alCambiarLote"
                            >
                                <option value="">Seleccione un lote</option>
                                <option
                                    v-for="lote in props.lotes"
                                    :key="lote.value"
                                    :value="lote.value"
                                >
                                    {{ lote.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            label="Área de cultivo"
                            hint="Opcional. Si se indica, el ciclo ocupa sólo esa área."
                            :error="form.errors.area_cultivo_id"
                        >
                            <select
                                v-model="form.area_cultivo_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <option value="">Todo el lote</option>
                                <option
                                    v-for="area in areasFiltradas"
                                    :key="area.value"
                                    :value="area.value"
                                >
                                    {{ area.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            label="Responsable"
                            :error="form.errors.responsable_id"
                        >
                            <select
                                v-model="form.responsable_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <option value="">Sin asignar</option>
                                <option
                                    v-for="persona in props.responsables"
                                    :key="persona.value"
                                    :value="persona.value"
                                >
                                    {{ persona.label }}
                                </option>
                            </select>
                        </FormField>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader
                    ><CardTitle class="text-base"
                        >Fechas y superficie</CardTitle
                    ></CardHeader
                >
                <CardContent>
                    <div class="agro-form-grid">
                        <FormField
                            label="Fecha de inicio"
                            required
                            :error="form.errors.fecha_inicio"
                        >
                            <Input v-model="form.fecha_inicio" type="date" />
                        </FormField>
                        <FormField
                            label="Fecha de plantación"
                            :error="form.errors.fecha_plantacion"
                        >
                            <Input
                                v-model="form.fecha_plantacion"
                                type="date"
                            />
                        </FormField>
                        <FormField
                            label="Fecha estimada de cosecha"
                            :error="form.errors.fecha_estimada_cosecha"
                        >
                            <Input
                                v-model="form.fecha_estimada_cosecha"
                                type="date"
                            />
                        </FormField>
                        <FormField
                            label="Fecha de finalización"
                            :error="form.errors.fecha_finalizacion"
                        >
                            <Input
                                v-model="form.fecha_finalizacion"
                                type="date"
                            />
                        </FormField>
                        <FormField
                            label="Superficie utilizada (ha)"
                            required
                            :error="form.errors.superficie"
                        >
                            <Input
                                v-model="form.superficie"
                                type="number"
                                step="0.01"
                                min="0.01"
                                placeholder="0.00"
                            />
                        </FormField>
                        <FormField
                            label="Estado del ciclo"
                            required
                            :error="form.errors.estado"
                        >
                            <select
                                v-model="form.estado"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <option
                                    v-for="estado in props.estados"
                                    :key="estado.value"
                                    :value="estado.value"
                                >
                                    {{ estado.label }}
                                </option>
                            </select>
                        </FormField>
                    </div>
                    <div class="mt-5">
                        <FormField
                            label="Observaciones"
                            :error="form.errors.observaciones"
                        >
                            <textarea
                                v-model="form.observaciones"
                                rows="4"
                                class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                placeholder="Notas del ciclo"
                            />
                        </FormField>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle class="text-base"
                        >Reglas de plantación activas</CardTitle
                    >
                </CardHeader>
                <CardContent>
                    <p class="mb-3 text-xs text-muted-foreground">
                        Estas reglas se validan en el servidor al guardar. Los
                        errores bloquean el guardado; las advertencias se
                        muestran después de guardar.
                    </p>
                    <ul v-if="props.reglas.length" class="space-y-2">
                        <li
                            v-for="regla in props.reglas"
                            :key="regla.id"
                            class="flex flex-wrap items-center gap-x-2 gap-y-1 rounded-md border border-border/60 p-3 text-sm"
                        >
                            <span class="font-medium">{{ regla.nombre }}</span>
                            <span class="text-xs text-muted-foreground">
                                {{
                                    etiqueta(TIPOS_REGLA_PLANTACION, regla.tipo)
                                }}
                            </span>
                            <span class="text-xs text-muted-foreground"
                                >· {{ regla.parametros_label }}</span
                            >
                            <span class="ml-auto text-xs font-medium">
                                {{
                                    etiqueta(SEVERIDADES_REGLA, regla.severidad)
                                }}
                            </span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">
                        No hay reglas activas. Puedes configurarlas desde Reglas
                        de plantación.
                    </p>
                </CardContent>
            </Card>

            <div class="flex justify-end gap-2 border-t border-border/60 pt-4">
                <Link href="/ciclos"
                    ><Button type="button" variant="ghost"
                        >Cancelar</Button
                    ></Link
                >
                <Button type="submit" :disabled="form.processing">
                    <Save />
                    {{ esEdicion ? 'Guardar cambios' : 'Iniciar ciclo' }}
                </Button>
            </div>
        </form>
    </div>
</template>
