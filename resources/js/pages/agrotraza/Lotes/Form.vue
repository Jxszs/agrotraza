<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { Lote, Option, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Lotes', href: '/lotes' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    lote: Lote | null;
    sectores: SelectOption[];
    estados: Option[];
}>();

const esEdicion = props.lote !== null;

const form = useForm({
    sector_id: props.lote?.sector_id?.toString() ?? '',
    nombre: props.lote?.nombre ?? '',
    superficie: props.lote?.superficie?.toString() ?? '',
    estado: props.lote?.estado ?? 'disponible',
});

function guardar(): void {
    if (esEdicion && props.lote) {
        form.put(`/lotes/${props.lote.id}`);
    } else {
        form.post('/lotes');
    }
}
</script>

<template>
    <Head :title="esEdicion ? 'Editar lote' : 'Nuevo lote'" />

    <div class="mx-auto max-w-3xl p-4 md:p-6">
        <PageHeader
            :title="esEdicion ? 'Editar lote' : 'Nuevo lote'"
            description="Cada lote pertenece a un sector."
        >
            <template #actions>
                <Link href="/lotes"
                    ><Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    ></Link
                >
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos del lote</CardTitle
                ></CardHeader
            >
            <CardContent>
                <form class="space-y-5" @submit.prevent="guardar">
                    <FormField
                        label="Sector"
                        required
                        :error="form.errors.sector_id"
                    >
                        <select
                            v-model="form.sector_id"
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        >
                            <option value="">Seleccione un sector</option>
                            <option
                                v-for="sector in props.sectores"
                                :key="sector.value"
                                :value="sector.value"
                            >
                                {{ sector.label }}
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
                            placeholder="Ej. Lote 01"
                        />
                    </FormField>
                    <FormField
                        label="Superficie (hectáreas)"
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
                        label="Estado"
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

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/lotes"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing">
                            <Save />
                            {{ esEdicion ? 'Guardar cambios' : 'Crear lote' }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
