import { anilloDe } from './geojson';
import type { CrsTrazado, FeatureTrazado } from './tipos';

const RADIO_TIERRA_METROS = 6378137;

function redondear(valor: number): number {
    return Math.round(valor * 100) / 100;
}

export function areaHa(
    feature: FeatureTrazado | null,
    crs: CrsTrazado,
): number {
    if (feature === null) {
        return 0;
    }

    const anillo = anilloDe(feature);

    if (anillo.length < 4) {
        return 0;
    }

    if (crs === 'local-m') {
        let suma = 0;

        for (let i = 0; i < anillo.length - 1; i++) {
            const actual = anillo[i];
            const siguiente = anillo[i + 1];

            if (actual === undefined || siguiente === undefined) {
                return 0;
            }

            suma += actual[0] * siguiente[1] - siguiente[0] * actual[1];
        }

        return redondear(Math.abs(suma) / 2 / 10000);
    }

    let suma = 0;

    for (let i = 0; i < anillo.length - 1; i++) {
        const actual = anillo[i];
        const siguiente = anillo[i + 1];

        if (actual === undefined || siguiente === undefined) {
            return 0;
        }

        const latActual = (actual[1] * Math.PI) / 180;
        const latSiguiente = (siguiente[1] * Math.PI) / 180;
        const lonActual = (actual[0] * Math.PI) / 180;
        const lonSiguiente = (siguiente[0] * Math.PI) / 180;

        suma +=
            (lonSiguiente - lonActual) *
            (2 + Math.sin(latActual) + Math.sin(latSiguiente));
    }

    return redondear((Math.abs(suma) * RADIO_TIERRA_METROS ** 2) / 2 / 10000);
}

export function longitudLado(
    inicio: { x: number; y: number },
    fin: { x: number; y: number },
): number {
    return Math.hypot(fin.x - inicio.x, fin.y - inicio.y);
}
