<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { AreaCultivo, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Áreas de cultivo', href: '/areas-cultivo' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    area: AreaCultivo | null;
    lotes: SelectOption[];
}>();

const esEdicion = props.area !== null;

const form = useForm({
    lote_id: props.area?.lote_id?.toString() ?? '',
    nombre: props.area?.nombre ?? '',
    superficie: props.area?.superficie?.toString() ?? '',
    descripcion: props.area?.descripcion ?? '',
});

function guardar(): void {
    if (esEdicion && props.area) {
        form.put(`/areas-cultivo/${props.area.id}`);
    } else {
        form.post('/areas-cultivo');
    }
}
</script>

<template>
    <Head
        :title="esEdicion ? 'Editar área de cultivo' : 'Nueva área de cultivo'"
    />

    <div class="mx-auto max-w-3xl p-4 md:p-6">
        <PageHeader
            :title="
                esEdicion ? 'Editar área de cultivo' : 'Nueva área de cultivo'
            "
            description="Cada área pertenece a un lote y puede tener un ciclo activo por periodo."
        >
            <template #actions>
                <Link href="/areas-cultivo"
                    ><Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    ></Link
                >
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos del área</CardTitle
                ></CardHeader
            >
            <CardContent>
                <form class="space-y-5" @submit.prevent="guardar">
                    <FormField
                        label="Lote"
                        required
                        :error="form.errors.lote_id"
                    >
                        <select
                            v-model="form.lote_id"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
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
                        label="Nombre"
                        required
                        :error="form.errors.nombre"
                    >
                        <Input
                            v-model="form.nombre"
                            placeholder="Ej. Área norte"
                        />
                    </FormField>
                    <FormField
                        label="Superficie (hectáreas)"
                        hint="Opcional, pero requerida para validar la superficie de los ciclos."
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
                        label="Descripción"
                        :error="form.errors.descripcion"
                    >
                        <textarea
                            v-model="form.descripcion"
                            rows="3"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            placeholder="Notas sobre el área"
                        />
                    </FormField>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/areas-cultivo"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing">
                            <Save />
                            {{ esEdicion ? 'Guardar cambios' : 'Crear área' }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
