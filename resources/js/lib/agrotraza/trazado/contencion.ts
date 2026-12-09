import { anilloDe, featurePorClave } from './geojson';
import type { FeatureTrazado } from './tipos';

export function puntoEnPoligono(punto: number[], anillo: number[][]): boolean {
    let dentro = false;
    const x = punto[0] ?? 0;
    const y = punto[1] ?? 0;

    for (let i = 0, j = anillo.length - 1; i < anillo.length - 1; j = i++) {
        const actual = anillo[i];
        const anterior = anillo[j];

        if (actual === undefined || anterior === undefined) {
            return false;
        }

        const xi = actual[0] ?? 0;
        const yi = actual[1] ?? 0;
        const xj = anterior[0] ?? 0;
        const yj = anterior[1] ?? 0;

        if (yi > y !== yj > y && x < ((xj - xi) * (y - yi)) / (yj - yi) + xi) {
            dentro = !dentro;
        }
    }

    return dentro;
}

export function contiene(
    contenedor: FeatureTrazado | null,
    contenido: FeatureTrazado | null,
): boolean {
    if (contenedor === null || contenido === null) {
        return false;
    }

    const exterior = anilloDe(contenedor);
    const interior = anilloDe(contenido);

    if (exterior.length < 4 || interior.length < 4) {
        return false;
    }

    for (let i = 0; i < interior.length - 1; i++) {
        const actual = interior[i];
        const siguiente = interior[i + 1];

        if (actual === undefined || siguiente === undefined) {
            return false;
        }

        const medio = [
            (actual[0] + siguiente[0]) / 2,
            (actual[1] + siguiente[1]) / 2,
        ];

        if (
            !puntoEnPoligono(actual, exterior) ||
            !puntoEnPoligono(medio, exterior)
        ) {
            return false;
        }
    }

    return true;
}

export function clavesInvalidas(features: FeatureTrazado[]): string[] {
    const perimetro = featurePorClave(features, 'predio');
    const invalidas: string[] = [];

    for (const sector of features.filter(
        (feature) => feature.properties.tipo === 'sector',
    )) {
        if (!contiene(perimetro, sector)) {
            invalidas.push(sector.properties.clave);
        }
    }

    for (const lote of features.filter(
        (feature) => feature.properties.tipo === 'lote',
    )) {
        const sector = featurePorClave(
            features,
            lote.properties.sector_clave ?? '',
        );

        if (!contiene(sector, lote) || !contiene(perimetro, lote)) {
            invalidas.push(lote.properties.clave);
        }
    }

    return invalidas;
}
