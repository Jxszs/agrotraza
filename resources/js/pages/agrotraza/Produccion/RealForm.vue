<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import { computed } from 'vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { ProduccionReal, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Producción', href: '/produccion' },
            { title: 'Producción real', href: '#' },
        ],
    },
});

const props = defineProps<{
    real: ProduccionReal | null;
    ciclo_id: number | null;
    ciclos: SelectOption[];
    unidades: SelectOption[];
    fecha: string;
}>();

const esEdicion = props.real !== null;

const form = useForm({
    ciclo_id:
        props.real?.ciclo_id.toString() ?? props.ciclo_id?.toString() ?? '',
    unidad_id:
        props.real?.unidad_id.toString() ??
        props.unidades[0]?.value?.toString() ??
        '',
    cantidad: props.real?.cantidad.toString() ?? '',
    fecha: props.real?.fecha ?? props.fecha,
    observaciones: props.real?.observaciones ?? '',
});

const unidad = computed<SelectOption | undefined>(() =>
    props.unidades.find((u) => u.value.toString() === form.unidad_id),
);

const simbolo = computed<string>(
    () => unidad.value?.label.match(/\(([^)]+)\)/)?.[1] ?? '',
);

const base = computed<string>(() => {
    const cantidad = Number(form.cantidad);
    const factor = unidad.value?.factor_base ?? 0;

    if (!cantidad || !factor) {
        return '—';
    }

    const etiqueta =
        unidad.value?.tipo === 'volumen'
            ? 'L'
            : unidad.value?.tipo === 'unidad'
              ? 'und'
              : 'kg';

    return `${new Intl.NumberFormat('es-CO', { maximumFractionDigits: 2 }).format(cantidad * factor)} ${etiqueta}`;
});

function guardar(): void {
    if (esEdicion && props.real) {
        form.put(`/produccion/reales/${props.real.id}`);
    } else {
        form.post('/produccion/reales');
    }
}
</script>

<template>
    <Head
        :title="
            esEdicion ? 'Corregir producción real' : 'Registrar producción real'
        "
    />

    <div class="mx-auto max-w-4xl p-4 md:p-6">
        <PageHeader
            :title="
                esEdicion
                    ? 'Corregir producción real'
                    : 'Registrar producción real'
            "
            description="La cosecha real es un dato independiente de la estimación. Puedes registrar varias cosechas parciales por ciclo."
        >
            <template #actions>
                <Link href="/produccion">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos de la cosecha</CardTitle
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
                            label="Unidad"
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
                            label="Cantidad producida"
                            required
                            :error="form.errors.cantidad"
                        >
                            <Input
                                v-model="form.cantidad"
                                type="number"
                                step="0.0001"
                                min="0.0001"
                                placeholder="Ej. 300"
                            />
                        </FormField>
                        <FormField
                            label="Fecha de la cosecha"
                            required
                            :error="form.errors.fecha"
                        >
                            <Input v-model="form.fecha" type="date" />
                        </FormField>
                    </div>

                    <div
                        class="rounded-md border border-border/70 bg-muted/40 p-4 text-sm"
                    >
                        <p class="text-xs font-medium text-muted-foreground">
                            Valor normalizado para comparación
                        </p>
                        <p class="mt-1 font-medium tabular-nums">{{ base }}</p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            El sistema conserva la unidad original y su factor;
                            no mezcla kilogramos con litros ni toneladas sin
                            conversión.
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
                            placeholder="Notas sobre la cosecha"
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
                        <Button type="submit" :disabled="form.processing">
                            <Save />
                            {{
                                esEdicion
                                    ? 'Guardar corrección'
                                    : 'Registrar cosecha'
                            }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
