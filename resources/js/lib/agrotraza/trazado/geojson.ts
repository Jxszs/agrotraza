import type {
    FeatureTrazado,
    GeojsonTrazado,
    GeometriaPoligono,
    MetadataTrazado,
    ModalidadGuardada,
    PuntoTrazado,
    TipoTrazado,
} from './tipos';

function esObjeto(valor: unknown): valor is Record<string, unknown> {
    return typeof valor === 'object' && valor !== null && !Array.isArray(valor);
}

export function metadataPorDefecto(
    modalidad: ModalidadGuardada = 'geografico',
): MetadataTrazado {
    return modalidad === 'plano'
        ? { modalidad: 'plano', crs: 'local-m', unidad: 'm', proveedor: null }
        : {
              modalidad: 'geografico',
              crs: 'CRS84',
              unidad: null,
              proveedor: 'osm',
          };
}

export function metadataDesde(crudo: unknown): MetadataTrazado {
    if (!esObjeto(crudo)) {
        return metadataPorDefecto();
    }

    const crs = crudo.crs === 'local-m' ? 'local-m' : 'CRS84';
    const modalidad: ModalidadGuardada =
        crs === 'local-m' ? 'plano' : 'geografico';
    const escala =
        esObjeto(crudo.escala_visual) &&
        typeof crudo.escala_visual.px_por_m === 'number' &&
        Number.isFinite(crudo.escala_visual.px_por_m) &&
        crudo.escala_visual.px_por_m > 0
            ? { px_por_m: crudo.escala_visual.px_por_m }
            : undefined;

    return {
        modalidad,
        crs,
        unidad: crs === 'local-m' ? 'm' : null,
        proveedor:
            typeof crudo.proveedor === 'string' && crudo.proveedor.trim() !== ''
                ? crudo.proveedor.trim()
                : null,
        ...(escala === undefined ? {} : { escala_visual: escala }),
    };
}

export function esFeatureTrazado(valor: unknown): valor is FeatureTrazado {
    if (
        !esObjeto(valor) ||
        valor.type !== 'Feature' ||
        !esObjeto(valor.geometry)
    ) {
        return false;
    }

    const geometry = valor.geometry;
    const properties = valor.properties;
    const coordinates = geometry.coordinates;

    return (
        geometry.type === 'Polygon' &&
        Array.isArray(coordinates) &&
        Array.isArray(coordinates[0]) &&
        esObjeto(properties) &&
        typeof properties.tipo === 'string' &&
        ['predio', 'sector', 'lote'].includes(properties.tipo) &&
        typeof properties.clave === 'string'
    );
}

export function parsearGeojson(
    crudo: string | null | undefined,
): GeojsonTrazado {
    if (crudo === null || crudo === undefined || crudo.trim() === '') {
        return {
            type: 'FeatureCollection',
            metadata: metadataPorDefecto(),
            features: [],
        };
    }

    try {
        const parsed: unknown = JSON.parse(crudo);

        if (!esObjeto(parsed) || !Array.isArray(parsed.features)) {
            return {
                type: 'FeatureCollection',
                metadata: metadataPorDefecto(),
                features: [],
            };
        }

        const metadata = metadataDesde(parsed.metadata);
        const features = parsed.features.filter(esFeatureTrazado);

        return { type: 'FeatureCollection', metadata, features };
    } catch {
        return {
            type: 'FeatureCollection',
            metadata: metadataPorDefecto(),
            features: [],
        };
    }
}

export function serializarGeojson(geojson: GeojsonTrazado): string {
    if (geojson.features.length === 0) {
        return '';
    }

    return JSON.stringify({
        type: 'FeatureCollection',
        metadata: geojson.metadata,
        features: geojson.features,
    });
}

export function anilloDe(feature: FeatureTrazado): number[][] {
    return feature.geometry.coordinates[0] ?? [];
}

export function puntosDe(feature: FeatureTrazado): PuntoTrazado[] {
    return anilloDe(feature).map((punto) => ({
        x: Number(punto[0]),
        y: Number(punto[1]),
    }));
}

export function geometriaDePuntos(puntos: PuntoTrazado[]): GeometriaPoligono {
    const anillo = puntos.map((punto) => [punto.x, punto.y]);
    const primero = anillo[0];

    if (anillo.length > 0 && primero !== undefined) {
        anillo.push([...primero]);
    }

    return { type: 'Polygon', coordinates: [anillo] };
}

export function featurePorClave(
    features: FeatureTrazado[],
    clave: string,
): FeatureTrazado | null {
    return (
        features.find((feature) => feature.properties.clave === clave) ?? null
    );
}

export function clonarFeature(feature: FeatureTrazado): FeatureTrazado {
    return JSON.parse(JSON.stringify(feature)) as FeatureTrazado;
}

export function crearFeature(
    tipo: TipoTrazado,
    clave: string,
    id: number | null,
    nombre: string,
    geometria: GeometriaPoligono,
    extra: Partial<FeatureTrazado['properties']> = {},
): FeatureTrazado {
    return {
        type: 'Feature',
        geometry: geometria,
        properties: {
            tipo,
            clave,
            id,
            nombre,
            ...extra,
        },
    };
}
