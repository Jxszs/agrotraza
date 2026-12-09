export interface SelectOption {
    value: number;
    label: string;
    predio_id?: number;
    sector_id?: number;
    lote_id?: number;
    tipo?: string;
    factor_base?: number;
    unidad_id?: number;
    simbolo?: string;
    dosis_referencia?: number | null;
}

export interface Option {
    value: string;
    label: string;
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface PaginationMeta {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
}

export interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    meta: PaginationMeta;
}

export interface Predio {
    id: number;
    nombre: string;
    propietario: string;
    ubicacion: string | null;
    superficie: number | null;
    user_id: number | null;
    propietario_usuario: string | null;
    activo: boolean;
    sectores_count: number;
    lotes_count: number;
}

export interface Sector {
    id: number;
    predio_id: number;
    predio_nombre: string | null;
    nombre: string;
    descripcion: string | null;
    superficie: number | null;
    lotes_count: number;
}

export interface Lote {
    id: number;
    sector_id: number;
    sector_nombre: string | null;
    predio_id: number | null;
    predio_nombre: string | null;
    ruta: string;
    nombre: string;
    superficie: number | null;
    estado: string;
    estado_label: string;
    actividades_count: number;
}

export interface Actividad {
    id: number;
    lote_id: number;
    ciclo_id: number | null;
    ciclo_nombre: string | null;
    lote_nombre: string | null;
    ruta_lote: string;
    predio_id: number | null;
    responsable_id: number | null;
    responsable: string;
    registrado_por: string;
    registrado_por_id: number | null;
    user_id: number | null;
    tipo: string;
    tipo_label: string;
    fecha: string;
    fecha_formato: string;
    hora: string | null;
    operario: string;
    operario_id: number | null;
    ejecutor: string | null;
    cantidad: number | null;
    unidad_id: number | null;
    unidad_simbolo: string | null;
    cosecha_id: number | null;
    resultado: string | null;
    resultado_label: string | null;
    evaluado_por: string | null;
    estado: string;
    estado_label: string;
    observaciones: string | null;
}

export interface Operario {
    id: number;
    nombre: string;
    documento: string | null;
    telefono: string | null;
    email: string | null;
    activo: boolean;
    etiqueta: string;
    asignaciones: {
        id: number;
        predio_id: number;
        predio: string | null;
        fecha_inicio: string;
        fecha_fin: string | null;
    }[];
}

export interface Cultivo {
    id: number;
    nombre: string;
    nombre_cientifico: string | null;
    variedad: string | null;
    descripcion: string | null;
    estado: string;
    estado_label: string;
    informacion_adicional: Record<string, unknown> | null;
    ciclos_count: number;
}

export interface AreaCultivo {
    id: number;
    lote_id: number;
    lote_nombre: string;
    predio_nombre: string;
    ruta: string;
    nombre: string;
    superficie: number | null;
    descripcion: string | null;
    ciclos_count: number;
}

export interface CicloCultivo {
    id: number;
    cultivo_id: number;
    cultivo_nombre: string;
    variedad: string | null;
    lote_id: number;
    lote_nombre: string;
    ruta_lote: string;
    area_cultivo_id: number | null;
    area_nombre: string | null;
    responsable_id: number | null;
    responsable: string | null;
    fecha_inicio: string;
    fecha_inicio_formato: string;
    fecha_plantacion: string | null;
    fecha_plantacion_formato: string | null;
    fecha_estimada_cosecha: string | null;
    fecha_estimada_cosecha_formato: string | null;
    fecha_finalizacion: string | null;
    fecha_finalizacion_formato: string | null;
    superficie: number;
    estado: string;
    estado_label: string;
    observaciones: string | null;
    actividades_count: number;
    etiqueta: string;
}

export interface UnidadMedida {
    id: number;
    nombre: string;
    simbolo: string;
    tipo: string;
    tipo_label: string;
    factor_base: number;
    activo: boolean;
    etiqueta: string;
}

export interface EstimacionProduccion {
    id: number;
    ciclo_id: number;
    ciclo_etiqueta: string | null;
    unidad_id: number;
    unidad_simbolo: string;
    unidad_tipo: string;
    superficie_ha: number;
    rendimiento: number;
    produccion_estimada: number;
    produccion_base: number;
    unidad_base: string;
    usuario: string;
    fecha: string;
    observaciones: string | null;
}

export interface ProduccionReal {
    id: number;
    ciclo_id: number;
    ciclo_etiqueta: string | null;
    unidad_id: number;
    unidad_simbolo: string;
    unidad_tipo: string;
    cantidad: number;
    cantidad_base: number;
    unidad_base: string;
    fecha: string;
    fecha_formato: string;
    usuario: string;
    observaciones: string | null;
}

export interface EstadisticaProduccion {
    dimension: string;
    etiqueta: string;
    tipo: string;
    unidad_base: string;
    estimada_base: number;
    real_base: number;
    diferencia: number;
    porcentaje: number | null;
    ciclos: number;
}

export interface ComparacionProduccion {
    estimacion: EstimacionProduccion | null;
    estimada_base: number | null;
    real_base: number;
    diferencia: number | null;
    porcentaje: number | null;
    unidad_base: string;
    comparable: boolean;
    estimaciones_count: number;
}

export interface Recurso {
    id: number;
    nombre: string;
    tipo: string;
    tipo_label: string;
    unidad_id: number;
    unidad_simbolo: string;
    unidad_tipo: string;
    dosis_referencia: number | null;
    activo: boolean;
    observaciones: string | null;
}

export interface EstimacionRecurso {
    id: number;
    ciclo_id: number;
    recurso_id: number;
    recurso_nombre: string;
    unidad_id: number;
    unidad_simbolo: string;
    superficie_ha: number;
    dosis: number;
    cantidad_estimada: number;
    cantidad_base: number;
    unidad_base: string;
    usuario: string;
    fecha: string;
    observaciones: string | null;
}

export interface UsoRecurso {
    id: number;
    ciclo_id: number;
    recurso_id: number;
    recurso_nombre: string;
    unidad_id: number;
    unidad_simbolo: string;
    cantidad: number;
    cantidad_base: number;
    unidad_base: string;
    fecha: string;
    fecha_formato: string;
    usuario: string;
    observaciones: string | null;
}

export interface FilaRecurso {
    recurso_id: number;
    recurso_nombre: string;
    recurso_tipo: string;
    tipo: string;
    unidad_base: string;
    estimada_base: number | null;
    usada_base: number;
    diferencia: number | null;
    porcentaje: number | null;
    comparable: boolean;
    estimaciones_count: number;
    usos_count: number;
    ultima_estimacion: EstimacionRecurso | null;
}

export interface ResumenRecursoCiclo {
    ciclo: CicloCultivo;
    recursos: number;
    estimaciones: number;
    usos: number;
}

export interface ReglaPlantacion {
    id: number;
    tipo: string;
    tipo_label: string;
    nombre: string;
    descripcion: string | null;
    severidad: string;
    severidad_label: string;
    parametros: Record<string, number>;
    parametros_label: string;
    activo: boolean;
}

export interface ReglaPlantacionAplicada {
    id: number;
    ciclo_id: number;
    regla_id: number | null;
    regla_tipo: string;
    regla_nombre: string;
    severidad: string;
    resultado: string;
    resultado_label: string;
    mensaje: string;
    parametros_label: string;
    valores_evaluados: Record<string, unknown>;
    usuario: string;
    fecha: string;
}

export interface MapaLote {
    id: number;
    lote_id: number;
    nombre: string;
    descripcion: string | null;
    geojson: Record<string, unknown>;
    geojson_crudo: string;
    activo: boolean;
    actualizado: string;
}

export interface VersionMapaLote {
    id: number;
    numero_version: number;
    motivo: string;
    geometrias: number;
    usuario: string;
    fecha: string;
}

export interface VersionTrazado {
    tipo: string;
    numero_version: number;
    motivo: string;
    geometrias: number;
    usuario: string;
    fecha: string;
}

export interface Auditoria {
    id: number;
    usuario: string;
    accion: string;
    entidad: string;
    entidad_id: number | null;
    valores_anteriores: Record<string, unknown> | null;
    valores_nuevos: Record<string, unknown> | null;
    ip: string | null;
    fecha: string;
}

export interface Respaldo {
    id: number;
    fecha: string;
    responsable: string;
    estado: string;
    estado_label: string;
    ruta_archivo: string | null;
    puede_descargar: boolean;
    tamano: string;
    observaciones: string | null;
}

export interface UsuarioGestion {
    id: number;
    name: string;
    email: string;
    role: string;
    role_label: string;
    activo: boolean;
    email_verified: boolean;
}
