<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BookOpen,
    CalendarDays,
    ClipboardList,
    DatabaseBackup,
    FileBarChart,
    FolderGit2,
    Grid3X3,
    History,
    LayoutGrid,
    MapPinned,
    Package,
    ScanLine,
    ShieldCheck,
    Sprout,
    Users,
    Wheat,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { esAdministrador, esGestor } from '@/lib/agrotraza';
import type { NavItem } from '@/types';

const role = usePage().props.auth.user.role;
const puedeGestionar = esGestor(role);
const esAdmin = esAdministrador(role);

const principalNavItems: NavItem[] = [
    { title: 'Panel', href: '/dashboard', icon: LayoutGrid },
    { title: 'Predios', href: '/predios', icon: MapPinned },
    { title: 'Sectores', href: '/sectores', icon: Grid3X3 },
    { title: 'Lotes', href: '/lotes', icon: Sprout },
    { title: 'Actividades', href: '/actividades', icon: ClipboardList },
    ...(puedeGestionar
        ? [{ title: 'Operarios', href: '/operarios', icon: Users }]
        : []),
];

const cultivosNavItems: NavItem[] = [
    { title: 'Cultivos', href: '/cultivos', icon: Wheat },
    { title: 'Áreas de cultivo', href: '/areas-cultivo', icon: ScanLine },
    { title: 'Ciclos de cultivo', href: '/ciclos', icon: CalendarDays },
    {
        title: 'Reglas de plantación',
        href: '/reglas-plantacion',
        icon: ShieldCheck,
    },
];

const produccionNavItems: NavItem[] = [
    { title: 'Resumen de producción', href: '/produccion', icon: FileBarChart },
    ...(esAdmin
        ? [
              {
                  title: 'Unidades de medida',
                  href: '/unidades-medida',
                  icon: Grid3X3,
              },
          ]
        : []),
];

const recursosNavItems: NavItem[] = [
    {
        title: 'Planificación',
        href: '/recursos/planificacion',
        icon: ClipboardList,
    },
    { title: 'Catálogo de recursos', href: '/recursos', icon: Package },
];

const trazabilidadNavItems: NavItem[] = [
    { title: 'Historial por lote', href: '/historial', icon: History },
    { title: 'Reportes', href: '/reportes', icon: FileBarChart },
];

const administracionNavItems: NavItem[] = [
    ...(puedeGestionar
        ? [{ title: 'Auditoría', href: '/auditorias', icon: ShieldCheck }]
        : []),
    ...(esAdmin ? [{ title: 'Usuarios', href: '/usuarios', icon: Users }] : []),
    ...(esAdmin
        ? [{ title: 'Respaldos', href: '/respaldos', icon: DatabaseBackup }]
        : []),
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/vue-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="'/dashboard'">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain label="Operación" :items="principalNavItems" />
            <NavMain label="Cultivos" :items="cultivosNavItems" />
            <NavMain label="Producción" :items="produccionNavItems" />
            <NavMain label="Recursos" :items="recursosNavItems" />
            <NavMain label="Trazabilidad" :items="trazabilidadNavItems" />
            <NavMain
                v-if="administracionNavItems.length"
                label="Administración"
                :items="administracionNavItems"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
