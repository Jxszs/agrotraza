<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { computed } from 'vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { EstimacionProduccion, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Producción', href: '/produccion' },
            { title: 'Nueva estimación', href: '#' },
        ],
    },
});

const props = defineProps<{
    ciclo_id: number | null;
    ciclos: SelectOption[];
    unidades: SelectOption[];
    ultima: EstimacionProduccion | null;
}>();

const form = useForm({
    ciclo_id: props.ciclo_id?.toString() ?? '',
    unidad_id: props.unidades[0]?.value?.toString() ?? '',
    superficie_ha: '',
    rendimiento: '',
    observaciones: '',
});

const simbolo = computed<string>(() => {
    const unidad = props.unidades.find(
        (u) => u.value.toString() === form.unidad_id,
    );
    return unidad?.label.match(/\(([^)]+)\)/)?.[1] ?? '';
});

const estimada = computed<string>(() => {
    const superficie = Number(form.superficie_ha);
    const rendimiento = Number(form.rendimiento);

    if (!superficie || !rendimiento) {
        return '—';
    }

    return new Intl.NumberFormat('es-CO', { maximumFractionDigits: 2 }).format(
        superficie * rendimiento,
    );
});

const unidadBase = computed<string>(() => {
    const unidad = props.unidades.find(
        (u) => u.value.toString() === form.unidad_id,
    );
    return unidad?.tipo === 'volumen'
        ? 'L'
        : unidad?.tipo === 'unidad'
          ? 'und'
          : 'kg';
});

function guardar(): void {
    form.post('/produccion/estimaciones');
}
</script>

<template>
    <Head title="Nueva estimación de producción" />

    <div class="mx-auto max-w-4xl p-4 md:p-6">
        <PageHeader
            title="Nueva estimación de producción"
            description="Proyectada = superficie cultivada (ha) × rendimiento esperado por hectárea. Se guarda como snapshot; las estimaciones anteriores no se modifican."
        >
            <template #actions>
                <Link href="/produccion">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <Card v-if="props.ultima" class="mb-5">
            <CardHeader
                ><CardTitle class="text-base"
                    >Última estimación de este ciclo</CardTitle
                ></CardHeader
            >
            <CardContent class="text-sm text-muted-foreground">
                <p>
                    {{ props.ultima.superficie_ha }} ha ×
                    {{ props.ultima.rendimiento }}
                    {{ props.ultima.unidad_simbolo }}/ha =
                    <span class="font-medium text-foreground"
                        >{{ props.ultima.produccion_estimada }}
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
                            label="Unidad del rendimiento"
                            required
                            :error="form.errors.unidad_id"
                        >
                            <select
                                v-model="form.unidad_id"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                            >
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
                            label="Rendimiento esperado por hectárea"
                            required
                            :hint="
                                simbolo
                                    ? `Ej. 12 ${simbolo}/ha. No es una recomendación agronómica certificada.`
                                    : undefined
                            "
                            :error="form.errors.rendimiento"
                        >
                            <Input
                                v-model="form.rendimiento"
                                type="number"
                                step="0.0001"
                                min="0.0001"
                                placeholder="Ej. 12"
                            />
                        </FormField>
                    </div>

                    <div
                        class="rounded-md border border-border/70 bg-muted/40 p-4"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Producción estimada
                        </p>
                        <p class="mt-1 text-2xl font-semibold tabular-nums">
                            {{ estimada }}
                            <span class="text-base text-muted-foreground">{{
                                simbolo
                            }}</span>
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Equivalente a la unidad base: se registran el factor
                            y el resultado normalizado ({{ unidadBase }}).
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
                            placeholder="Notas sobre el rendimiento esperado"
                        />
                    </FormField>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/produccion"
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
