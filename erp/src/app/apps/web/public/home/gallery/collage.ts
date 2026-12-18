/**
 * @file collage.ts
 * @path src/app/apps/web/public/home/gallery/collage.ts
 * @project JS web-platform
 * @author JS
 * @created 2026
 * @description Sizes of the tiles of the gallery: the photos are divided into groups of two to five, each
 *   filling a whole block of the grid (4 × 2 cells, on a phone 2 cells wide), so a collage of any number of
 *   photos has no hole. Every group starts with a big tile, its side alternates.
 * @usage `collage(photos.length)[index]` - classes of the tile (gallery-section.component.css).
 * @dependencies none
 */

/** Size of a tile in the cells of the grid: 2 × 2, 1 × 2, 1 × 1, or a photo alone in the middle. */
export type TileSize = 'big' | 'tall' | 'small' | 'single';

/** Tile of the collage; `right` = the big tile stands on the right side of its group. */
export interface Tile {
  size: TileSize;
  right: boolean;
}

/** Tiles of a group by the number of its photos. */
const GROUPS: Record<number, readonly TileSize[]> = {
  1: ['single'],
  2: ['big', 'big'],
  3: ['big', 'tall', 'tall'],
  4: ['big', 'tall', 'small', 'small'],
  5: ['big', 'small', 'small', 'small', 'small'],
};

/**
 * @description Tiles of a collage in the order of the photos.
 * @param count Number of the photos.
 * @returns A tile per photo.
 */
export function collage(count: number): Tile[] {
  const tiles: Tile[] = [];
  for (let group = 0; tiles.length < count; group++) {
    const left = count - tiles.length;
    // one photo never remains alone for the last group
    const size = left === 6 ? 3 : Math.min(5, left);
    tiles.push(...GROUPS[size].map(tile => ({ size: tile, right: tile === 'big' && size > 2 && group % 2 === 1 })));
  }

  return tiles;
}
