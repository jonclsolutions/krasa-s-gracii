/**
 * @file opening-scene.ts
 * @path src/app/apps/web/public/home/opening/opening-scene.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Arithmetic of the opening scene (opening-scene.directive.ts) without the DOM: how far the
 *   scene is for a scroll position and where the mirror and a tile are at that moment.
 * @usage `sceneProgress(scrollY, end)`, `mirrorPose(progress, shift)`, `tilePose(progress, index, flight)`.
 * @dependencies ../../reveal/smooth-scroll.ts (clamp01)
 */

import { clamp01 } from '../../reveal/smooth-scroll';

/** Size of the mirror while it peeks into the introduction (1 = its size in the section O značce). */
export const MIRROR_START_SCALE = 1.3;
/** Share of the scene after which the first tile leaves and the delay of every next one. */
const TILE_START = 0.12;
const TILE_STEP = 0.035;
/** Share of the way on which a landing tile is the farthest to the side. */
export const SWING_PEAK = 0.63;
const SWING_POWER = Math.log(0.5) / Math.log(SWING_PEAK);

/** Position and look of an element: shift from its place in the layout, size, visibility. */
export interface Pose {
  x: number;
  y: number;
  scale: number;
  opacity: number;
}

/** Way of a tile from its place in the introduction to its goal. */
export interface Flight {
  x: number;
  y: number;
  /** Size at the goal. */
  scale: number;
  /** The tile disappears behind the mirror instead of landing beside a value. */
  vanishes: boolean;
  /** The farthest shift to the side on the way (px, negative = to the left). */
  swing: number;
}

/**
 * @description Share of the scene for a scroll position.
 * @param scroll Scrolled distance of the page (px).
 * @param end Scrolled distance at which the scene is over (px).
 * @returns 0 at the top of the page, 1 from `end` on (also when there is nothing to scroll).
 */
export const sceneProgress = (scroll: number, end: number): number => end > 0 ? clamp01(scroll / end) : 1;

/**
 * @description Mirror: from the bottom edge of the introduction to its place, getting smaller.
 * @param progress Share of the scene.
 * @param shift Distance of the peeking mirror from its place (px, negative = above it).
 * @returns Its pose.
 */
export const mirrorPose = (progress: number, shift: number): Pose =>
  ({ x: 0, y: shift * (1 - progress), scale: MIRROR_START_SCALE + (1 - MIRROR_START_SCALE) * progress, opacity: 1 });

/**
 * @description Tile: waits, then flies to its goal with a soft start and end; the tiles leave one
 *   after another and all have arrived at the end of the scene. A tile landing beside a value swings
 *   to the side on the way, so it goes around the texts.
 * @param progress Share of the scene.
 * @param index Order of the tile.
 * @param flight Its way.
 * @returns Its pose.
 */
export function tilePose(progress: number, index: number, flight: Flight): Pose {
  const start = TILE_START + index * TILE_STEP;
  const way = clamp01((progress - start) / (1 - start));
  const eased = way * way * (3 - 2 * way);
  const swing = flight.swing * Math.sin(Math.PI * eased ** SWING_POWER);

  return {
    x: flight.x * eased + swing,
    y: flight.y * eased,
    scale: 1 + (flight.scale - 1) * eased,
    opacity: flight.vanishes ? clamp01((1 - eased) * 4) : 1,
  };
}
