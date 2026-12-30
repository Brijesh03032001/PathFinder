import { geoAlbersUsa, geoPath } from "d3-geo";
import { feature, mesh } from "topojson-client";
import type { GeometryCollection, Topology } from "topojson-specification";
import statesTopo from "us-atlas/states-10m.json";

/** The same projection us-atlas uses for its 975 x 610 maps. */
export const MAP_W = 975;
export const MAP_H = 610;

const projection = geoAlbersUsa().scale(1300).translate([MAP_W / 2, MAP_H / 2]);
const pathOf = geoPath(projection);

const topo = statesTopo as unknown as Topology<{ states: GeometryCollection }>;

export const LAND_PATH = pathOf(feature(topo, topo.objects.states)) ?? "";
export const BORDER_PATH = pathOf(mesh(topo, topo.objects.states, (a, b) => a !== b)) ?? "";
export const OUTLINE_PATH = pathOf(mesh(topo, topo.objects.states, (a, b) => a === b)) ?? "";

export type Pt = [number, number];

export function project(lon: number, lat: number): Pt {
  return (projection([lon, lat]) as Pt | null) ?? [0, 0];
}

/** Point and heading (degrees) at distance `d` along a polyline. */
export function pointAlong(points: Pt[], d: number): { x: number; y: number; angle: number; upto: Pt[] } {
  if (points.length === 0) return { x: 0, y: 0, angle: 0, upto: [] };
  let remaining = d;
  const upto: Pt[] = [points[0]];
  for (let i = 1; i < points.length; i++) {
    const [x0, y0] = points[i - 1];
    const [x1, y1] = points[i];
    const len = Math.hypot(x1 - x0, y1 - y0);
    const angle = (Math.atan2(y1 - y0, x1 - x0) * 180) / Math.PI;
    if (remaining <= len || i === points.length - 1) {
      const t = len === 0 ? 1 : Math.min(1, remaining / len);
      const x = x0 + (x1 - x0) * t;
      const y = y0 + (y1 - y0) * t;
      upto.push([x, y]);
      return { x, y, angle, upto };
    }
    remaining -= len;
    upto.push(points[i]);
  }
  return { x: points[0][0], y: points[0][1], angle: 0, upto };
}

export function polylineLength(points: Pt[]): number {
  let total = 0;
  for (let i = 1; i < points.length; i++) total += Math.hypot(points[i][0] - points[i - 1][0], points[i][1] - points[i - 1][1]);
  return total;
}
