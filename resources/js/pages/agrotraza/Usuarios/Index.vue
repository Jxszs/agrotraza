<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Trash2 } from '@lucide/vue';
import { reactive } from 'vue';
import EmptyState from '@/components/agrotraza/EmptyState.vue';
import PageHeader from '@/components/agrotraza/PageHeader.vue';
import Pagination from '@/components/agrotraza/Pagination.vue';
import StatusBadge from '@/components/agrotraza/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { Paginated, UsuarioGestion } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Panel', href: '/dashboard' },
            { title: 'Usuarios', href: '/usuarios' },
        ],
    },
});

const props = defineProps<{
    usuarios: Paginated<UsuarioGestion>;
    roles: { value: string; label: string }[];
    filtros: { q?: string; role?: string };
}>();

const filtros = reactive({
    q: props.filtros.q ?? '',
    role: props.filtros.role ?? '',
});

function filtrar(): void {
    router.get(
        '/usuarios',
        { ...filtros },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

function limpiar(): void {
    filtros.q = '';
    filtros.role = '';
    filtrar();
}

function cambiarEstado(usuario: UsuarioGestion): void {
    router.patch(
        `/usuarios/${usuario.id}/estado`,
        { activo: !usuario.activo },
        { preserveScroll: true },
    );
}

function eliminar(usuario: UsuarioGestion): void {
    if (confirm(`¿Eliminar al usuario "${usuario.name}"?`)) {
        router.delete(`/usuarios/${usuario.id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="Usuarios" />

    <div class="p-4 md:p-6">
        <PageHeader
            title="Gestión de usuarios"
            description="Roles mínimos: Administrador, Ingeniero Agrónomo y Propietario."
        >
            <template #actions>
                <Link href="/usuarios/create">
                    <Button size="sm"><Plus /> Nuevo usuario</Button>
                </Link>
            </template>
        </PageHeader>

        <div class="agro-panel mb-4 p-4">
            <form class="agro-filter-grid" @submit.prevent="filtrar">
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Buscar</label
                    >
                    <Input
                        v-model="filtros.q"
                        placeholder="Nombre o correo"
                        @keyup.enter="filtrar"
                    />
                </div>
                <div>
                    <label
                        class="mb-1.5 block text-xs font-medium text-muted-foreground"
                        >Rol</label
                    >
                    <select
                        v-model="filtros.role"
                        class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <option value="">Todos</option>
                        <option
                            v-for="rol in props.roles"
                            :key="rol.value"
                            :value="rol.value"
                        >
                            {{ rol.label }}
                        </option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <Button type="submit" size="sm"><Search /> Filtrar</Button>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        @click="limpiar"
                        >Limpiar</Button
                    >
                </div>
            </form>
        </div>

        <div class="agro-panel overflow-hidden">
            <div v-if="props.usuarios.data.length" class="overflow-x-auto">
                <table class="agro-table">
                    <thead class="bg-muted/40">
                        <tr>
                            <th class="agro-th">Nombre</th>
                            <th class="agro-th">Correo</th>
                            <th class="agro-th">Rol</th>
                            <th class="agro-th">Verificación</th>
                            <th class="agro-th">Estado</th>
                            <th class="agro-th text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="usuario in props.usuarios.data"
                            :key="usuario.id"
                            class="border-t border-border/60 transition-colors hover:bg-muted/30"
                        >
                            <td class="agro-td font-medium">
                                {{ usuario.name }}
                            </td>
                            <td class="agro-td text-muted-foreground">
                                {{ usuario.email }}
                            </td>
                            <td class="agro-td">{{ usuario.role_label }}</td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="
                                        usuario.email_verified
                                            ? 'verificado'
                                            : 'pendiente'
                                    "
                                    :label="
                                        usuario.email_verified
                                            ? 'Verificado'
                                            : 'Pendiente'
                                    "
                                />
                            </td>
                            <td class="agro-td">
                                <StatusBadge
                                    :value="
                                        usuario.activo ? 'activo' : 'inactivo'
                                    "
                                    :label="
                                        usuario.activo ? 'Activo' : 'Inactivo'
                                    "
                                />
                            </td>
                            <td class="agro-td">
                                <div class="flex justify-end gap-1">
                                    <Link
                                        :href="`/usuarios/${usuario.id}/edit`"
                                    >
                                        <Button
                                            variant="ghost"
                                            size="icon-sm"
                                            title="Editar"
                                            ><Pencil
                                        /></Button>
                                    </Link>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        :title="
                                            usuario.activo
                                                ? 'Desactivar'
                                                : 'Activar'
                                        "
                                        @click="cambiarEstado(usuario)"
                                    >
                                        <span class="text-xs font-bold">{{
                                            usuario.activo ? 'Off' : 'On'
                                        }}</span>
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon-sm"
                                        title="Eliminar"
                                        @click="eliminar(usuario)"
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <EmptyState
                v-else
                title="No hay usuarios"
                description="Crea cuentas para el equipo operativo."
            />
            <div class="px-4 pb-4">
                <Pagination :links="props.usuarios.links" />
            </div>
        </div>
    </div>
</template>
