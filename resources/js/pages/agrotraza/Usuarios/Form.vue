<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ArrowLeft, Save } from '@lucide/vue';
import FormField from '@/components/agrotraza/FormField.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Usuarios', href: '/usuarios' },
            { title: 'Formulario', href: '#' },
        ],
    },
});

interface UsuarioForm {
    id?: number;
    name: string;
    email: string;
    role: string;
    activo: boolean;
}

const props = defineProps<{
    usuario: UsuarioForm | null;
    roles: { value: string; label: string }[];
}>();

const esEdicion = props.usuario !== null;

const form = useForm({
    name: props.usuario?.name ?? '',
    email: props.usuario?.email ?? '',
    role: props.usuario?.role ?? 'ingeniero',
    activo: props.usuario?.activo ?? true,
    password: '',
});

function guardar(): void {
    if (esEdicion && props.usuario?.id) {
        form.put(`/usuarios/${props.usuario.id}`);
    } else {
        form.post('/usuarios');
    }
}
</script>

<template>
    <Head :title="esEdicion ? 'Editar usuario' : 'Nuevo usuario'" />

    <div class="mx-auto max-w-3xl p-4 md:p-6">
        <PageHeader
            :title="esEdicion ? 'Editar usuario' : 'Nuevo usuario'"
            description="El rol define el alcance de la información autorizada."
        >
            <template #actions>
                <Link href="/usuarios"
                    ><Button variant="outline" size="sm"
                        ><ArrowLeft /> Volver</Button
                    ></Link
                >
            </template>
        </PageHeader>

        <Card>
            <CardHeader
                ><CardTitle class="text-base"
                    >Datos de la cuenta</CardTitle
                ></CardHeader
            >
            <CardContent>
                <form class="space-y-5" @submit.prevent="guardar">
                    <div class="agro-form-grid">
                        <FormField
                            label="Nombre"
                            required
                            :error="form.errors.name"
                        >
                            <Input
                                v-model="form.name"
                                placeholder="Nombre completo"
                            />
                        </FormField>
                        <FormField
                            label="Correo electrónico"
                            required
                            :error="form.errors.email"
                        >
                            <Input
                                v-model="form.email"
                                type="email"
                                placeholder="usuario@ejemplo.com"
                            />
                        </FormField>
                        <FormField
                            label="Rol"
                            required
                            :error="form.errors.role"
                        >
                            <select
                                v-model="form.role"
                                class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            >
                                <option
                                    v-for="rol in props.roles"
                                    :key="rol.value"
                                    :value="rol.value"
                                >
                                    {{ rol.label }}
                                </option>
                            </select>
                        </FormField>
                        <FormField
                            :label="
                                esEdicion
                                    ? 'Nueva contraseña (opcional)'
                                    : 'Contraseña'
                            "
                            :required="!esEdicion"
                            :error="form.errors.password"
                            hint="Mínimo 8 caracteres."
                        >
                            <Input
                                v-model="form.password"
                                type="password"
                                autocomplete="new-password"
                            />
                        </FormField>
                        <FormField label="Estado" :error="form.errors.activo">
                            <label class="flex h-9 items-center gap-2 text-sm">
                                <input
                                    v-model="form.activo"
                                    type="checkbox"
                                    class="size-4 accent-emerald-600"
                                />
                                Cuenta activa
                            </label>
                        </FormField>
                    </div>

                    <div
                        class="flex justify-end gap-2 border-t border-border/60 pt-4"
                    >
                        <Link href="/usuarios"
                            ><Button type="button" variant="ghost"
                                >Cancelar</Button
                            ></Link
                        >
                        <Button type="submit" :disabled="form.processing">
                            <Save />
                            {{
                                esEdicion ? 'Guardar cambios' : 'Crear usuario'
                            }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
