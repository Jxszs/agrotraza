<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { Option, Recurso, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Recursos', href: '/recursos' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    recurso: Recurso | null;
    tipos: Option[];
    unidades: SelectOption[];
}>();

const esEdicion = props.recurso !== null;

const form = useForm({
    nombre: props.recurso?.nombre ?? '',
    tipo: props.recurso?.tipo ?? 'semilla',
    unidad_id:
        props.recurso?.unidad_id.toString() ??
        props.unidades[0]?.value.toString() ??
        '',
    dosis_referencia: props.recurso?.dosis_referencia?.toString() ?? '',
    activo: props.recurso?.activo ?? true,
    observaciones: props.recurso?.observaciones ?? '',
});

function guardar(): void {
    if (esEdicion && props.recurso) {
        form.put(`/recursos/${props.recurso.id}`);
    } else {
        form.post('/recursos');
    }
}
</script>

<template>
    <Head :title="esEdicion ? 'Editar recurso' : 'Nuevo recurso'" />

    <div class="mx-auto max-w-3xl p-4 md:p-6">
        <PageHeader
            :title="esEdicion ? 'Editar recurso' : 'Nuevo recurso'"
            description="Define una categoría y su unidad. La dosis de referencia es opcional y representa un parámetro interno configurable, no una recomendación agronómica."
        >
            <template #actions>
                <Link href="/recursos">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos del recurso</CardTitle
                ></CardHeader
            >
            <CardContent>
                <form class="space-y-5" @submit.prevent="guardar">
                    <div class="agro-form-grid">
                        <FormField
                            label="Nombre"
                            required
                            :error="form.errors.nombre"
                        >
                            <Input
                                v-model="form.nombre"
                                placeholder="Ej. Compost orgánico"
                            />
                        </FormField>
                        <FormField
                            label="Categoría"
                            required
                            :error="form.errors.tipo"
                        >
                            <select
                                v-model="form.tipo"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                            >
                                <option
                                    v-for="opcion in props.tipos"
                                    :key="opcion.value"
                                    :value="opcion.value"
                                >
                                    {{ opcion.label }}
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
                                    v-for="unidad in props.unidades"
                                    :key="unidad.value"
                                    :value="unidad.value"
                                >
                                    {{ unidad.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            label="Dosis de referencia por hectárea"
                            hint="Opcional. Déjala vacía si no deseas guardar un parámetro inicial."
                            :error="form.errors.dosis_referencia"
                        >
                            <Input
                                v-model="form.dosis_referencia"
                                type="number"
                                step="0.0001"
                                min="0"
                                placeholder="Ej. 0"
                            />
                        </FormField>
                    </div>

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="form.activo"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Recurso activo para nuevas estimaciones
                    </label>

                    <FormField
                        label="Observaciones"
                        :error="form.errors.observaciones"
                    >
                        <textarea
                            v-model="form.observaciones"
                            rows="3"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none"
                            placeholder="Notas internas sobre el recurso"
                        />
                    </FormField>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/recursos"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing">
                            <Save />
                            {{
                                esEdicion
                                    ? 'Guardar cambios'
                                    : 'Registrar recurso'
                            }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
