import L from 'leaflet';

type PolylineWithLegacyFlat = typeof L.Polyline & {
    _flat: typeof L.LineUtil.isFlat;
};

// leaflet-draw 1.0.4 still calls `L.Polyline._flat`. Leaflet 1.9.4 aliases that
// static to a deprecated wrapper that logs a warning on every call. Point the
// alias directly at the supported implementation before leaflet-draw loads.
(L.Polyline as PolylineWithLegacyFlat)._flat = L.LineUtil.isFlat;
