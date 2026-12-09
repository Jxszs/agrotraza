<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { computed, watch } from 'vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { EstimacionRecurso, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Recursos', href: '/recursos' },
            { title: 'Planificación', href: '/recursos/planificacion' },
            { title: 'Nueva estimación', href: '#' },
        ],
    },
});

const props = defineProps<{
    ciclo_id: number | null;
    recurso_id: number | null;
    ciclos: SelectOption[];
    recursos: SelectOption[];
    unidades: SelectOption[];
    ultima: EstimacionRecurso | null;
}>();

const form = useForm({
    ciclo_id: props.ciclo_id?.toString() ?? '',
    recurso_id: props.recurso_id?.toString() ?? '',
    unidad_id: props.unidades[0]?.value.toString() ?? '',
    superficie_ha: props.ultima?.superficie_ha.toString() ?? '',
    dosis: props.ultima?.dosis.toString() ?? '',
    observaciones: '',
});

watch(
    () => form.recurso_id,
    (valor) => {
        const recurso = props.recursos.find(
            (item) => item.value.toString() === valor,
        );

        if (recurso?.unidad_id) {
            form.unidad_id = recurso.unidad_id.toString();
        }
        if (!form.dosis && recurso?.dosis_referencia) {
            form.dosis = recurso.dosis_referencia.toString();
        }
    },
    { immediate: true },
);

const unidad = computed<SelectOption | undefined>(() =>
    props.unidades.find((item) => item.value.toString() === form.unidad_id),
);

const simbolo = computed<string>(
    () => unidad.value?.label.match(/\(([^)]+)\)/)?.[1] ?? '',
);

const estimada = computed<string>(() => {
    const superficie = Number(form.superficie_ha);
    const dosis = Number(form.dosis);

    if (!superficie || !dosis) {
        return '—';
    }

    return new Intl.NumberFormat('es-CO', { maximumFractionDigits: 2 }).format(
        superficie * dosis,
    );
});

function guardar(): void {
    form.post('/recursos/planificacion/estimaciones');
}
</script>

<template>
    <Head title="Nueva estimación de recurso" />

    <div class="mx-auto max-w-4xl p-4 md:p-6">
        <PageHeader
            title="Nueva estimación de recurso"
            description="Cantidad estimada = superficie cultivada (ha) × dosis por hectárea. Se guarda como snapshot; las estimaciones anteriores no se modifican."
        >
            <template #actions>
                <Link href="/recursos/planificacion">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <Card v-if="props.ultima" class="mb-5">
            <CardHeader
                ><CardTitle class="text-base"
                    >Última estimación de este ciclo y recurso</CardTitle
                ></CardHeader
            >
            <CardContent class="text-sm text-muted-foreground">
                <p>
                    {{ props.ultima.superficie_ha }} ha ×
                    {{ props.ultima.dosis }}
                    {{ props.ultima.unidad_simbolo }}/ha =
                    <span class="font-medium text-foreground"
                        >{{ props.ultima.cantidad_estimada }}
                        {{ props.ultima.unidad_simbolo }}</span
                    >
                    · {{ props.ultima.fecha }}
                </p>
                <p class="mt-1 text-xs">
                    Al guardar se conservará y se creará una nueva estimación.
                </p>
            </CardContent>
        </Card>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos de la estimación</CardTitle
                ></CardHeader
            >
            <CardContent>
                <form class="space-y-5" @submit.prevent="guardar">
                    <div class="agro-form-grid">
                        <FormField
                            label="Ciclo de cultivo"
                            required
                            :error="form.errors.ciclo_id"
                        >
                            <select
                                v-model="form.ciclo_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                            >
                                <option value="">Seleccione un ciclo</option>
                                <option
                                    v-for="ciclo in props.ciclos"
                                    :key="ciclo.value"
                                    :value="ciclo.value"
                                >
                                    {{ ciclo.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            label="Recurso"
                            required
                            :error="form.errors.recurso_id"
                        >
                            <select
                                v-model="form.recurso_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                            >
                                <option value="">Seleccione un recurso</option>
                                <option
                                    v-for="recurso in props.recursos"
                                    :key="recurso.value"
                                    :value="recurso.value"
                                >
                                    {{ recurso.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            label="Unidad de la dosis"
                            required
                            :error="form.errors.unidad_id"
                        >
                            <select
                                v-model="form.unidad_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                            >
                                <option
                                    v-for="opcion in props.unidades"
                                    :key="opcion.value"
                                    :value="opcion.value"
                                >
                                    {{ opcion.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            label="Superficie cultivada (ha)"
                            required
                            :error="form.errors.superficie_ha"
                        >
                            <Input
                                v-model="form.superficie_ha"
                                type="number"
                                step="0.01"
                                min="0.01"
                                placeholder="Ej. 3"
                            />
                        </FormField>
                        <FormField
                            label="Dosis por hectárea"
                            required
                            hint="Dato introducido por el usuario; no es una recomendación agronómica certificada."
                            :error="form.errors.dosis"
                        >
                            <Input
                                v-model="form.dosis"
                                type="number"
                                step="0.0001"
                                min="0.0001"
                                placeholder="Ej. 2"
                            />
                        </FormField>
                    </div>

                    <div
                        class="rounded-md border border-border/70 bg-muted/40 p-4"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Cantidad estimada
                        </p>
                        <p class="mt-1 text-2xl font-semibold tabular-nums">
                            {{ estimada }}
                            <span class="text-base text-muted-foreground">{{
                                simbolo
                            }}</span>
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Se registran el factor de conversión y el
                            equivalente a la unidad base ({{
                                unidad?.tipo === 'volumen'
                                    ? 'L'
                                    : unidad?.tipo === 'unidad'
                                      ? 'und'
                                      : 'kg'
                            }}).
                        </p>
                    </div>

                    <FormField
                        label="Observaciones"
                        :error="form.errors.observaciones"
                    >
                        <textarea
                            v-model="form.observaciones"
                            rows="3"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none"
                            placeholder="Notas sobre la dosis estimada"
                        />
                    </FormField>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/recursos/planificacion"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing"
                            ><Save /> Guardar estimación</Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
