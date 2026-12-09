<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save, ShieldAlert } from '@lucide/vue';
import { computed, watch } from 'vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import type { Option, ReglaPlantacion } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Reglas de plantación', href: '/reglas-plantacion' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

const props = defineProps<{
    regla: ReglaPlantacion | null;
    tipos: Option[];
    severidades: Option[];
}>();

const esEdicion = props.regla !== null;

const form = useForm({
    tipo: props.regla?.tipo ?? 'cronologia',
    nombre: props.regla?.nombre ?? '',
    descripcion: props.regla?.descripcion ?? '',
    severidad: props.regla?.severidad ?? 'advertencia',
    activo: props.regla?.activo ?? true,
    parametros: {
        valor: props.regla?.parametros?.valor?.toString() ?? '',
        dias: props.regla?.parametros?.dias?.toString() ?? '',
    },
});

const requiereSuperficie = computed(() => form.tipo.startsWith('superficie_'));
const requiereDias = computed(() => form.tipo.startsWith('duracion_'));

watch(
    () => form.tipo,
    (tipo) => {
        if (!tipo.startsWith('superficie_')) {
            form.parametros.valor = '';
        }
        if (!tipo.startsWith('duracion_')) {
            form.parametros.dias = '';
        }
    },
);

function guardar(): void {
    if (esEdicion && props.regla) {
        form.put(`/reglas-plantacion/${props.regla.id}`);
    } else {
        form.post('/reglas-plantacion');
    }
}
</script>

<template>
    <Head
        :title="
            esEdicion
                ? 'Editar regla de plantación'
                : 'Nueva regla de plantación'
        "
    />

    <div class="mx-auto max-w-3xl p-4 md:p-6">
        <PageHeader
            :title="
                esEdicion
                    ? 'Editar regla de plantación'
                    : 'Nueva regla de plantación'
            "
            description="Selecciona el tipo de comprobación y, si aplica, introduce tú mismo el umbral. No se cargan valores agronómicos sugeridos."
        >
            <template #actions>
                <Link href="/reglas-plantacion">
                    <Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    >
                </Link>
            </template>
        </PageHeader>

        <div
            class="mb-5 flex items-start gap-3 rounded-md border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-700 dark:text-amber-300"
        >
            <ShieldAlert class="mt-0.5 size-4 shrink-0" />
            <p>
                Esta configuración es una regla operativa definida por tu
                organización. El sistema no certifica prácticas agronómicas ni
                recomienda dosis, fechas o superficies.
            </p>
        </div>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Configuración de la regla</CardTitle
                ></CardHeader
            >
            <CardContent>
                <form class="space-y-5" @submit.prevent="guardar">
                    <div class="agro-form-grid">
                        <FormField
                            label="Tipo de regla"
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
                            label="Nombre"
                            required
                            :error="form.errors.nombre"
                        >
                            <Input
                                v-model="form.nombre"
                                placeholder="Ej. Superficie mínima por lote"
                            />
                        </FormField>
                        <FormField
                            label="Severidad"
                            required
                            :error="form.errors.severidad"
                        >
                            <select
                                v-model="form.severidad"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none"
                            >
                                <option
                                    v-for="opcion in props.severidades"
                                    :key="opcion.value"
                                    :value="opcion.value"
                                >
                                    {{ opcion.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            v-if="requiereSuperficie"
                            label="Superficie configurada (ha)"
                            required
                            hint="Valor introducido por ti. No existe un valor predeterminado del sistema."
                            :error="form.errors['parametros.valor']"
                        >
                            <Input
                                v-model="form.parametros.valor"
                                type="number"
                                step="0.01"
                                min="0.01"
                                placeholder="Ej. 1"
                            />
                        </FormField>
                        <FormField
                            v-if="requiereDias"
                            label="Días configurados"
                            required
                            hint="Valor introducido por ti. No existe un valor predeterminado del sistema."
                            :error="form.errors['parametros.dias']"
                        >
                            <Input
                                v-model="form.parametros.dias"
                                type="number"
                                step="1"
                                min="1"
                                placeholder="Ej. 90"
                            />
                        </FormField>
                    </div>

                    <FormField
                        label="Descripción"
                        :error="form.errors.descripcion"
                    >
                        <textarea
                            v-model="form.descripcion"
                            rows="3"
                            class="flex w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none"
                            placeholder="Explica qué comprueba esta regla"
                        />
                    </FormField>

                    <label class="flex items-center gap-2 text-sm">
                        <input
                            v-model="form.activo"
                            type="checkbox"
                            class="size-4 rounded border-input"
                        />
                        Regla activa para nuevos ciclos
                    </label>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/reglas-plantacion"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing">
                            <Save />
                            {{ esEdicion ? 'Guardar cambios' : 'Crear regla' }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
