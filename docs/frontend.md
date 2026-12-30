# Frontend

Next.js 16 (App Router, React 19, TypeScript). Styling is a single hand-written stylesheet with CSS variables. The only runtime dependencies besides React are `d3-geo`, `topojson-client` and `us-atlas` for the map.

## Layout

```
web/
├── app/                    routes. Pages are thin server components that render a client component.
│   ├── api/[...path]/      runtime proxy to the PHP gateway
│   ├── maze/  roadtrip/  tutor/  dashboard/
│   ├── layout.tsx          fonts, theme bootstrap script, header, footer
│   └── globals.css         theme tokens, components, animations
├── components/             MazeLab, RoadTrip, GridCanvas, TutorHub, Dashboard, ...
└── lib/
    ├── replay.ts           trace replay engine          (tested)
    ├── playback.ts         animation maths, clamped     (tested)
    ├── hooks.ts            usePlayback, useReveal, useProgress, useStored, useStatus
    ├── theme.ts            theme store and canvas palettes
    ├── usmap.ts            map projection and geometry
    ├── api.ts              fetch wrapper
    └── types.ts            shared types
```

## The proxy

The browser calls `/api/*` on its own origin. `app/api/[...path]/route.ts` forwards the request to `GATEWAY_URL`, read from the environment **when the server runs**, not at build time. That is why one image works in any environment, and why there is no CORS to configure.

It forwards only `Content-Type` and `X-Forwarded-For` upstream, and returns only a short list of response headers (`content-type`, `retry-after`, `x-ratelimit-*`, `x-cache`). If the gateway is unreachable it answers `502` with a JSON error that the UI shows inline.

## Replay engine

The browser never runs a search. The PHP engine returns the full trace of what each algorithm did, and `Replayer` turns that into frames.

```mermaid
flowchart LR
    A[PHP engine] -->|"events [0,n,from] [1,n]"| B[results state]
    B --> C[Replayer<br/>state, parent, rank]
    P[usePlayback<br/>index = events applied] --> C
    C --> D[GridCanvas<br/>2D canvas]
    C --> E[RoadTrip<br/>SVG map]
    P --> F[PlaybackBar<br/>scrub, step, speed]
```

- `Replayer.seek(n)` applies events up to `n`. Moving forward is incremental. Moving backward resets and replays, so scrubbing is exact and cheap (a few thousand events).
- It tracks three things per node: `state` (unseen, frontier, visited), `parent` (the node that discovered it last, which is the best parent for Dijkstra and A\*) and `rank` (visit order, used to colour the heat gradient).
- `visitedPrefix(events)` gives live counters without rebuilding state.
- `usePlayback(total)` advances a position in events per second, so a given speed feels the same on small and large mazes. The speed slider is logarithmic (20 to 4000 events per second).

### A bug worth knowing about

`requestAnimationFrame` hands you the timestamp of the start of the frame, which can be a few milliseconds earlier than a `performance.now()` read just before. On the first frame the elapsed time could be slightly negative, the position went below zero and the index became `-1`, which crashed a counter (`undefined.toLocaleString()`). It only happened on some runs.

The arithmetic now lives in `lib/playback.ts` as pure functions that clamp to valid ranges, with a regression test for the negative first frame. The hooks use them everywhere.

## Rendering

**Mazes** use a `<canvas>`. Each frame redraws the board: open cells, walls, mud, then the replay state. Visited cells are coloured by visit order, the most recent ones glow, the final route is a glowing polyline revealed node by node, and start and goal are markers. The canvas is sized from its container with a `ResizeObserver` and scaled by `devicePixelRatio` so it stays sharp. Pointer events paint walls, mud and endpoints while you drag.

**The map** is SVG. State outlines come from US Census geometry (`us-atlas`) projected with `geoAlbersUsa`, the same projection the atlas uses, so city coordinates line up. Explored edges march with an animated dash, frontier cities ping, the route glows, and the car is positioned along the route polyline by distance, rotated to its heading and flipped so it never drives upside down.

The map re-derives its replay snapshot per frame from a few hundred events, which is simpler than keeping mutable state and fast enough.

## Theming

Light and dark are both first class.

```mermaid
flowchart TD
    S[inline script in head] -->|"reads localStorage, else prefers-color-scheme"| T["html data-theme = light or dark"]
    T --> V[CSS variables in globals.css]
    T --> O[MutationObserver]
    O --> H[useTheme via useSyncExternalStore]
    H --> P[PALETTES for canvas drawing]
    TG[ThemeToggle] -->|setTheme| T
```

- A tiny inline script sets `data-theme` before first paint, so there is no flash of the wrong theme.
- Every colour in the DOM and SVG is a CSS variable, so switching is instant and transitions smoothly.
- Canvas cannot read CSS variables per pixel, so `lib/theme.ts` holds a matching palette for each theme and `useTheme()` redraws when the attribute changes.
- The choice is saved in `localStorage` (`pathlab-theme`). Without a saved choice the OS preference is used.

## Animation inventory

| Where | What | How |
|---|---|---|
| Page load | staggered fade-up | CSS keyframes with delays |
| Hero | wave, route draw, car drive | SVG `stroke-dashoffset` and CSS `offset-path` |
| Buttons | animated gradient, lift on hover | CSS |
| Tables | rows fade in, bars grow | CSS with a per-row delay |
| Theme toggle | knob slide, sun and moon swap | CSS transition |
| Chat | message pop-in, typing dots | CSS |
| Quiz | correct pulse, wrong shake | CSS |
| Maze, map | search, route, car | rAF hooks driving canvas and SVG |

`prefers-reduced-motion: reduce` shortens all CSS animations and transitions to near zero.

## Accessibility

- Controls are real `<button>`, `<select>` and `<input>` elements with labels.
- Segmented controls use `role="radiogroup"` and `role="radio"`, tabs use `role="tab"`.
- Map cities are focusable and respond to Enter and Space.
- The canvas and map have `role="img"` with a text label. Chat logs use `aria-live`.
- Focus rings are visible, and colour is never the only signal (results also say "Optimal", "Found" or "No path").

## Testing

```bash
cd web
npm run lint     # ESLint with the Next.js rules
npx tsc --noEmit # strict type check
npm test         # node:test, no extra dependencies
```

The tests cover the replay engine (forward, backward, clamping, prefix counts) and the animation maths. Both modules avoid TypeScript-only syntax so Node can run them directly.
