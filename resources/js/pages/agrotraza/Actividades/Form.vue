<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { computed } from 'vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { Actividad, Option, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Actividades', href: '/actividades' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    actividad: Actividad | null;
    lotes: SelectOption[];
    ciclos: SelectOption[];
    responsables: SelectOption[];
    operarios: SelectOption[];
    unidades: SelectOption[];
    resultados: Option[];
    tipos: Option[];
    estados: Option[];
}>();

const esEdicion = props.actividad !== null;
const hoy = new Date().toISOString().slice(0, 10);
const consulta = new URLSearchParams(usePage().url.split('?')[1] ?? '');

const form = useForm({
    lote_id:
        props.actividad?.lote_id?.toString() ?? consulta.get('lote_id') ?? '',
    ciclo_id:
        props.actividad?.ciclo_id?.toString() ?? consulta.get('ciclo_id') ?? '',
    responsable_id: props.actividad?.responsable_id?.toString() ?? '',
    tipo: props.actividad?.tipo ?? 'labor',
    fecha: props.actividad?.fecha ?? hoy,
    hora: props.actividad?.hora ?? '',
    operario: props.actividad?.operario ?? '',
    operario_id: props.actividad?.operario_id?.toString() ?? '',
    cantidad: props.actividad?.cantidad?.toString() ?? '',
    unidad_id: props.actividad?.unidad_id?.toString() ?? '',
    resultado: props.actividad?.resultado ?? '',
    estado: props.actividad?.estado ?? 'registrada',
    observaciones: props.actividad?.observaciones ?? '',
});

const esRiego = computed(() => form.tipo === 'riego');
const esControlCalidad = computed(() => form.tipo === 'control_calidad');

const ciclosFiltrados = computed<SelectOption[]>(() => {
    if (!form.lote_id) {
        return props.ciclos;
    }

    return props.ciclos.filter(
        (ciclo) => ciclo.lote_id === Number(form.lote_id),
    );
});

function alCambiarLote(): void {
    form.ciclo_id = '';
    form.operario_id = '';
}

function alCambiarOperario(): void {
    const seleccionado = props.operarios.find(
        (item) => item.value.toString() === form.operario_id,
    );

    if (seleccionado) {
        form.operario = seleccionado.label;
    }
}

function guardar(): void {
    if (esEdicion && props.actividad) {
        form.put(`/actividades/${props.actividad.id}`);
    } else {
        form.post('/actividades');
    }
}
</script>

<template>
    <Head :title="esEdicion ? 'Editar actividad' : 'Registrar actividad'" />

    <div class="mx-auto max-w-4xl p-4 md:p-6">
        <PageHeader
            :title="esEdicion ? 'Editar actividad' : 'Registrar actividad'"
            description="Toda actividad queda asociada a un lote y es auditable."
        >
            <template #actions>
                <Link href="/actividades"
                    ><Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    ></Link
                >
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos de la actividad</CardTitle
                ></CardHeader
            >
            <CardContent>
                <form class="space-y-5" @submit.prevent="guardar">
                    <div class="agro-form-grid">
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
                            label="Ciclo de cultivo"
                            hint="Opcional. Sólo se muestran ciclos del lote seleccionado."
                            :error="form.errors.ciclo_id"
                        >
                            <select
                                v-model="form.ciclo_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <option value="">Sin ciclo asociado</option>
                                <option
                                    v-for="ciclo in ciclosFiltrados"
                                    :key="ciclo.value"
                                    :value="ciclo.value"
                                >
                                    {{ ciclo.label }}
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
                        <FormField
                            label="Tipo de actividad"
                            required
                            :error="form.errors.tipo"
                        >
                            <select
                                v-model="form.tipo"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <option
                                    v-for="tipo in props.tipos"
                                    :key="tipo.value"
                                    :value="tipo.value"
                                >
                                    {{ tipo.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            label="Fecha"
                            required
                            :error="form.errors.fecha"
                        >
                            <Input v-model="form.fecha" type="date" />
                        </FormField>
                        <FormField
                            label="Hora"
                            hint="Opcional. HH:MM en hora local."
                            :error="form.errors.hora"
                        >
                            <Input v-model="form.hora" type="time" />
                        </FormField>
                        <FormField
                            label="Ejecutor del padrón"
                            hint="Sólo operarios vigentes en el predio para la fecha elegida."
                            :error="form.errors.operario_id"
                        >
                            <select
                                v-model="form.operario_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                                @change="alCambiarOperario"
                            >
                                <option value="">
                                    Sin operario del padrón
                                </option>
                                <option
                                    v-for="operario in props.operarios"
                                    :key="operario.value"
                                    :value="operario.value"
                                >
                                    {{ operario.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            label="Operario registrado en el historial"
                            required
                            hint="Se completa al elegir del padrón; también admite texto libre para registros históricos."
                            :error="form.errors.operario"
                        >
                            <Input
                                v-model="form.operario"
                                placeholder="Nombre de quien ejecutó la labor"
                            />
                        </FormField>
                        <FormField
                            v-if="esRiego || esControlCalidad"
                            label="Cantidad aplicada"
                            :required="esRiego"
                            :error="form.errors.cantidad"
                        >
                            <Input
                                v-model="form.cantidad"
                                type="number"
                                step="0.0001"
                                min="0"
                            />
                        </FormField>
                        <FormField
                            v-if="esRiego || esControlCalidad"
                            label="Unidad"
                            :required="esRiego"
                            :error="form.errors.unidad_id"
                        >
                            <select
                                v-model="form.unidad_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                            >
                                <option value="">Seleccione</option>
                                <option
                                    v-for="unidad in props.unidades"
                                    :key="unidad.value"
                                    :value="unidad.value"
                                >
                                    {{ unidad.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            v-if="esControlCalidad"
                            label="Resultado"
                            required
                            :error="form.errors.resultado"
                        >
                            <select
                                v-model="form.resultado"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                            >
                                <option value="">Seleccione</option>
                                <option
                                    v-for="resultado in props.resultados"
                                    :key="resultado.value"
                                    :value="resultado.value"
                                >
                                    {{ resultado.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            label="Estado del registro"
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
                    <FormField
                        label="Observaciones"
                        :error="form.errors.observaciones"
                    >
                        <textarea
                            v-model="form.observaciones"
                            rows="4"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            placeholder="Detalles relevantes de la actividad"
                        />
                    </FormField>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/actividades"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing">
                            <Save />
                            {{
                                esEdicion
                                    ? 'Guardar cambios'
                                    : 'Registrar actividad'
                            }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
