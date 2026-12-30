# Media

| File | What |
|---|---|
| `demo.mp4` | full 2.5 minute tour, 1560 × 1080 |
| `demo.gif` | 30 second sped-up preview used in the main README |
| `poster.png` | still frame from the video |
| `*-dark.png`, `*-light.png` | screenshots of each screen in both themes |
| `banner.svg` | README banner |

## Regenerate

Start the stack (`docker compose up -d`), then:

```bash
cd scripts
npm install && npx playwright install chromium

npm run screenshots        # docs/media/*.png
npm run record             # scripts/out/demo.webm
```

Convert the recording to MP4 and a README-sized GIF:

```bash
ffmpeg -y -i scripts/out/demo.webm -c:v libx264 -preset slow -crf 27 \
  -pix_fmt yuv420p -r 30 -movflags +faststart -an docs/media/demo.mp4

ffmpeg -y -i docs/media/demo.mp4 \
  -vf "setpts=PTS/5,fps=10,scale=800:-1:flags=lanczos,split[a][b];[a]palettegen=max_colors=128:stats_mode=diff[p];[b][p]paletteuse=dither=bayer:bayer_scale=4:diff_mode=rectangle" \
  -loop 0 docs/media/demo.gif

ffmpeg -y -ss 00:00:30 -i docs/media/demo.mp4 -frames:v 1 -vf scale=1280:-1 docs/media/poster.png
```

Playwright's recordings do not include the mouse pointer, so `scripts/lib.mjs` draws a visible cursor with click ripples inside the page.
