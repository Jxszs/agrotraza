export const ROLES: Record<string, string> = {
    administrador: 'Administrador',
    ingeniero: 'Ingeniero Agrónomo',
    propietario: 'Propietario',
};

export const TIPOS_ACTIVIDAD: Record<string, string> = {
    labor: 'Labor',
    tratamiento: 'Tratamiento',
    inspeccion: 'Inspección',
    cosecha: 'Cosecha',
    control_calidad: 'Control de calidad',
};

export const ESTADOS_ACTIVIDAD: Record<string, string> = {
    registrada: 'Registrada',
    en_proceso: 'En proceso',
    finalizada: 'Finalizada',
    anulada: 'Anulada',
};

export const ESTADOS_LOTE: Record<string, string> = {
    disponible: 'Disponible',
    en_produccion: 'En producción',
    mantenimiento: 'Mantenimiento',
    inactivo: 'Inactivo',
};

export const ESTADOS_RESPALDO: Record<string, string> = {
    en_proceso: 'En proceso',
    completado: 'Completado',
    fallido: 'Fallido',
};

export const ESTADOS_CULTIVO: Record<string, string> = {
    activo: 'Activo',
    inactivo: 'Inactivo',
};

export const ESTADOS_CICLO: Record<string, string> = {
    planificado: 'Planificado',
    en_curso: 'En curso',
    cosechado: 'Cosechado',
    finalizado: 'Finalizado',
    cancelado: 'Cancelado',
};

export const TIPOS_UNIDAD: Record<string, string> = {
    masa: 'Masa',
    volumen: 'Volumen',
    unidad: 'Unidades',
};

export const TIPOS_RECURSO: Record<string, string> = {
    semilla: 'Semilla',
    fertilizante: 'Fertilizante',
    agroquimico: 'Agroquímico',
    mano_obra: 'Mano de obra',
    agua: 'Agua',
    maquinaria: 'Maquinaria',
    otro: 'Otro',
};

export const TIPOS_REGLA_PLANTACION: Record<string, string> = {
    cronologia: 'Orden de fechas del ciclo',
    superficie_minima: 'Superficie mínima por ciclo (ha)',
    superficie_maxima: 'Superficie máxima por ciclo (ha)',
    duracion_minima: 'Duración mínima plantación a cosecha (días)',
    duracion_maxima: 'Duración máxima plantación a cosecha (días)',
    requiere_responsable: 'Responsable asignado al ciclo',
};

export const SEVERIDADES_REGLA: Record<string, string> = {
    error: 'Error (bloquea el guardado)',
    advertencia: 'Advertencia (permite guardar)',
};

export const RESULTADOS_REGLA: Record<string, string> = {
    cumplida: 'Cumplida',
    advertencia: 'Advertencia',
    error: 'Error',
    omitida: 'No evaluada',
};

export function etiqueta(
    catalogo: Record<string, string>,
    valor?: string | null,
): string {
    if (!valor) {
        return '—';
    }

    return catalogo[valor] ?? valor;
}

export function esGestor(role?: unknown): boolean {
    return role === 'administrador' || role === 'ingeniero';
}

export function esAdministrador(role?: unknown): boolean {
    return role === 'administrador';
}
