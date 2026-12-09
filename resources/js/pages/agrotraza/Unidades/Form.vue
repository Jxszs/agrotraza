<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { Option, UnidadMedida } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Unidades de medida', href: '/unidades-medida' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    unidad: UnidadMedida | null;
    tipos: Option[];
}>();

const esEdicion = props.unidad !== null;

const form = useForm({
    nombre: props.unidad?.nombre ?? '',
    simbolo: props.unidad?.simbolo ?? '',
    tipo: props.unidad?.tipo ?? 'masa',
    factor_base: props.unidad?.factor_base?.toString() ?? '1',
    activo: props.unidad?.activo ?? true,
});

function guardar(): void {
    if (esEdicion && props.unidad) {
        form.put(`/unidades-medida/${props.unidad.id}`);
    } else {
        form.post('/unidades-medida');
    }
}
</script>

<template>
    <Head
        :title="
            esEdicion ? 'Editar unidad de medida' : 'Nueva unidad de medida'
        "
    />

    <div class="mx-auto max-w-3xl p-4 md:p-6">
        <PageHeader
            :title="
                esEdicion ? 'Editar unidad de medida' : 'Nueva unidad de medida'
            "
            description="El factor indica cuántas unidades base equivalen a una unidad de este tipo. Ejemplo: 1 t = 1000 kg."
        >
            <template #actions>
                <Link href="/unidades-medida">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos de la unidad</CardTitle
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
                                placeholder="Ej. Tonelada métrica"
                            />
                        </FormField>
                        <FormField
                            label="Símbolo"
                            required
                            :error="form.errors.simbolo"
                        >
                            <Input v-model="form.simbolo" placeholder="Ej. t" />
                        </FormField>
                        <FormField
                            label="Tipo"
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
                            label="Factor a unidad base"
                            required
                            hint="kg para masa, L para volumen, und para unidades."
                            :error="form.errors.factor_base"
                        >
                            <Input
                                v-model="form.factor_base"
                                type="number"
                                step="0.000001"
                                min="0.000001"
                            />
                        </FormField>
                    </div>

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="form.activo"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Unidad activa para nuevos registros
                    </label>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/unidades-medida"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing"
                            ><Save />
                            {{
                                esEdicion
                                    ? 'Guardar cambios'
                                    : 'Registrar unidad'
                            }}</Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
