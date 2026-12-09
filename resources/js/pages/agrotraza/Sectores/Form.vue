<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { Sector } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Sectores', href: '/sectores' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    sector: Sector | null;
    predios: { value: number; label: string }[];
}>();

const esEdicion = props.sector !== null;

const form = useForm({
    predio_id: props.sector?.predio_id?.toString() ?? '',
    nombre: props.sector?.nombre ?? '',
    descripcion: props.sector?.descripcion ?? '',
});

function guardar(): void {
    if (esEdicion && props.sector) {
        form.put(`/sectores/${props.sector.id}`);
    } else {
        form.post('/sectores');
    }
}
</script>

<template>
    <Head :title="esEdicion ? 'Editar sector' : 'Nuevo sector'" />

    <div class="mx-auto max-w-3xl p-4 md:p-6">
        <PageHeader
            :title="esEdicion ? 'Editar sector' : 'Nuevo sector'"
            description="Cada sector pertenece a un predio."
        >
            <template #actions>
                <Link href="/sectores">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos del sector</CardTitle
                ></CardHeader
            >
            <CardContent>
                <form class="space-y-5" @submit.prevent="guardar">
                    <FormField
                        label="Predio"
                        required
                        :error="form.errors.predio_id"
                    >
                        <select
                            v-model="form.predio_id"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        >
                            <option value="">Seleccione un predio</option>
                            <option
                                v-for="predio in props.predios"
                                :key="predio.value"
                                :value="predio.value"
                            >
                                {{ predio.label }}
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
                            placeholder="Ej. Sector Norte"
                        />
                    </FormField>
                    <FormField
                        label="Descripción"
                        :error="form.errors.descripcion"
                    >
                        <Input
                            v-model="form.descripcion"
                            placeholder="Opcional"
                        />
                    </FormField>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/sectores"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing">
                            <Save />
                            {{ esEdicion ? 'Guardar cambios' : 'Crear sector' }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
