export type TipoTrazado = 'predio' | 'sector' | 'lote';

export type ModalidadTrazado = 'ninguno' | 'geografico' | 'plano';

export type ModalidadGuardada = 'geografico' | 'plano';

export type CrsTrazado = 'CRS84' | 'local-m';

export interface EscalaVisual {
    px_por_m: number;
}

export interface MetadataTrazado {
    modalidad: ModalidadGuardada;
    crs: CrsTrazado;
    unidad: string | null;
    proveedor: string | null;
    escala_visual?: EscalaVisual;
}

export interface PuntoTrazado {
    x: number;
    y: number;
}

export interface GeometriaPoligono {
    type: 'Polygon';
    coordinates: number[][][];
}

export interface PropiedadesTrazado {
    tipo: TipoTrazado;
    clave: string;
    id: number | null;
    nombre: string;
    descripcion?: string;
    sector_clave?: string;
    estado?: string;
    area_ha?: number;
}

export interface FeatureTrazado {
    type: 'Feature';
    geometry: GeometriaPoligono;
    properties: PropiedadesTrazado;
}

export interface GeojsonTrazado {
    type: 'FeatureCollection';
    metadata: MetadataTrazado;
    features: FeatureTrazado[];
}

export interface ObjetivoTrazado {
    tipo: TipoTrazado;
    sector_clave?: string;
}
