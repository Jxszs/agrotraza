<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { Cultivo, Option } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Cultivos', href: '/cultivos' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    cultivo: Cultivo | null;
    estados: Option[];
}>();

const esEdicion = props.cultivo !== null;

const form = useForm({
    nombre: props.cultivo?.nombre ?? '',
    nombre_cientifico: props.cultivo?.nombre_cientifico ?? '',
    variedad: props.cultivo?.variedad ?? '',
    descripcion: props.cultivo?.descripcion ?? '',
    estado: props.cultivo?.estado ?? 'activo',
    informacion_adicional: props.cultivo?.informacion_adicional
        ? JSON.stringify(props.cultivo.informacion_adicional, null, 2)
        : '',
});

function guardar(): void {
    if (esEdicion && props.cultivo) {
        form.put(`/cultivos/${props.cultivo.id}`);
    } else {
        form.post('/cultivos');
    }
}
</script>

<template>
    <Head :title="esEdicion ? 'Editar cultivo' : 'Nuevo cultivo'" />

    <div class="mx-auto max-w-4xl p-4 md:p-6">
        <PageHeader
            :title="esEdicion ? 'Editar cultivo' : 'Nuevo cultivo'"
            description="Los cultivos se registran manualmente; el sistema no impone catálogos agrícolas universales."
        >
            <template #actions>
                <Link href="/cultivos"
                    ><Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    ></Link
                >
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos del cultivo</CardTitle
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
                                placeholder="Ej. Tomate"
                            />
                        </FormField>
                        <FormField
                            label="Nombre científico"
                            :error="form.errors.nombre_cientifico"
                        >
                            <Input
                                v-model="form.nombre_cientifico"
                                placeholder="Ej. Solanum lycopersicum"
                            />
                        </FormField>
                        <FormField
                            label="Variedad"
                            :error="form.errors.variedad"
                        >
                            <Input
                                v-model="form.variedad"
                                placeholder="Variedad o cultivar (opcional)"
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
                    </div>
                    <FormField
                        label="Descripción"
                        :error="form.errors.descripcion"
                    >
                        <textarea
                            v-model="form.descripcion"
                            rows="3"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            placeholder="Notas generales del cultivo"
                        />
                    </FormField>
                    <FormField
                        label="Información adicional (JSON)"
                        hint="Opcional. Un objeto JSON con datos configurables propios de tu organización."
                        :error="form.errors.informacion_adicional"
                    >
                        <textarea
                            v-model="form.informacion_adicional"
                            rows="5"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 font-mono text-xs shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            placeholder='{"requerimiento": "dato interno"}'
                        />
                    </FormField>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/cultivos"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing">
                            <Save />
                            {{
                                esEdicion
                                    ? 'Guardar cambios'
                                    : 'Registrar cultivo'
                            }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
