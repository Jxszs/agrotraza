<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Plus, Save, Trash2 } from '@lucide/vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { Operario, SelectOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Operarios', href: '/operarios' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    operario: Operario | null;
    predios: SelectOption[];
}>();

const esEdicion = props.operario !== null;
const hoy = new Date().toISOString().slice(0, 10);

const form = useForm({
    nombre: props.operario?.nombre ?? '',
    documento: props.operario?.documento ?? '',
    telefono: props.operario?.telefono ?? '',
    email: props.operario?.email ?? '',
    activo: props.operario?.activo ?? true,
    asignaciones:
        props.operario?.asignaciones.map((a) => ({
            predio_id: a.predio_id.toString(),
            fecha_inicio: a.fecha_inicio,
            fecha_fin: a.fecha_fin ?? '',
        })) ?? [],
});

function agregarAsignacion(): void {
    form.asignaciones.push({ predio_id: '', fecha_inicio: hoy, fecha_fin: '' });
}

function guardar(): void {
    if (esEdicion && props.operario) {
        form.put(`/operarios/${props.operario.id}`);
    } else {
        form.post('/operarios');
    }
}
</script>

<template>
    <Head :title="esEdicion ? 'Editar operario' : 'Nuevo operario'" />

    <div class="mx-auto max-w-4xl p-4 md:p-6">
        <PageHeader
            :title="esEdicion ? 'Editar operario' : 'Nuevo operario'"
            description="El operario ejecuta labores; el registro de la actividad lo hace el usuario autenticado."
        >
            <template #actions>
                <Link href="/operarios"
                    ><Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    ></Link
                >
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos del operario</CardTitle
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
                                placeholder="Nombre y apellido"
                            />
                        </FormField>
                        <FormField
                            label="Documento"
                            :error="form.errors.documento"
                        >
                            <Input
                                v-model="form.documento"
                                placeholder="Cédula / NIT"
                            />
                        </FormField>
                        <FormField
                            label="Teléfono"
                            :error="form.errors.telefono"
                        >
                            <Input v-model="form.telefono" />
                        </FormField>
                        <FormField label="Correo" :error="form.errors.email">
                            <Input v-model="form.email" type="email" />
                        </FormField>
                    </div>

                    <div class="flex items-center gap-2">
                        <input
                            id="operario-activo"
                            v-model="form.activo"
                            type="checkbox"
                            class="h-4 w-4"
                        />
                        <label for="operario-activo" class="text-sm"
                            >Operario activo</label
                        >
                    </div>

                    <div class="border-t border-border/60 pt-4">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-sm font-semibold">
                                Vigencia por predio
                            </h3>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                @click="agregarAsignacion"
                            >
                                <Plus /> Agregar periodo
                            </Button>
                        </div>
                        <p class="mb-3 text-xs text-muted-foreground">
                            Sólo podrá figurar como ejecutor de actividades
                            fechadas dentro de un periodo vigente.
                        </p>
                        <div
                            v-for="(asignacion, indice) in form.asignaciones"
                            :key="indice"
                            class="agro-form-grid mb-2 items-end"
                        >
                            <FormField
                                label="Predio"
                                :error="
                                    form.errors[
                                        `asignaciones.${indice}.predio_id`
                                    ]
                                "
                            >
                                <select
                                    v-model="asignacion.predio_id"
                                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm"
                                >
                                    <option value="">Seleccione</option>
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
                                label="Desde"
                                :error="
                                    form.errors[
                                        `asignaciones.${indice}.fecha_inicio`
                                    ]
                                "
                            >
                                <Input
                                    v-model="asignacion.fecha_inicio"
                                    type="date"
                                />
                            </FormField>
                            <FormField
                                label="Hasta (opcional)"
                                :error="
                                    form.errors[
                                        `asignaciones.${indice}.fecha_fin`
                                    ]
                                "
                            >
                                <Input
                                    v-model="asignacion.fecha_fin"
                                    type="date"
                                />
                            </FormField>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon-sm"
                                title="Quitar"
                                @click="form.asignaciones.splice(indice, 1)"
                            >
                                <Trash2 />
                            </Button>
                        </div>
                        <p
                            v-if="!form.asignaciones.length"
                            class="text-xs text-muted-foreground"
                        >
                            Sin periodos: el operario no podrá seleccionarse en
                            actividades con fecha.
                        </p>
                    </div>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/operarios"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing"
                            ><Save /> Guardar</Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
