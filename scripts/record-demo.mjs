// Records the README demo: a scripted tour of the running app.
//   docker compose up -d          (stack must be running)
//   cd scripts && npm install && npx playwright install chromium && npm run record
// Output: scripts/out/demo.webm. docs/media/make-media.sh converts it to MP4 and GIF.
import { mkdirSync, renameSync, rmSync } from "node:fs";
import { chromium } from "playwright";
import { BASE, glideClick, installCursor, sleep, smoothScroll, typeSlowly } from "./lib.mjs";

const OUT = new URL("./out/", import.meta.url).pathname;
rmSync(OUT, { recursive: true, force: true });
mkdirSync(OUT, { recursive: true });

// Tall enough that the whole maze canvas, sidebar and map are visible without cropping.
const SIZE = { width: 1560, height: 1080 };

const browser = await chromium.launch();
const context = await browser.newContext({
  viewport: SIZE,
  recordVideo: { dir: OUT, size: SIZE },
  colorScheme: "dark",
  deviceScaleFactor: 1,
});
await installCursor(context);
const page = await context.newPage();
page.setDefaultTimeout(45_000);
page.on("pageerror", (e) => console.error("PAGEERROR:", e.message, "\n", (e.stack ?? "").split("\n").slice(0, 6).join("\n")));

const go = async (path) => {
  await page.goto(BASE + path);
  await page.waitForLoadState("networkidle");
  await sleep(700);
};
const mark = (name) => console.log(`[${new Date().toISOString().slice(11, 19)}] ${name} @ ${new URL(page.url()).pathname}`);
const idle = (locator) => locator.waitFor({ state: "detached", timeout: 45_000 }).catch(() => {});

try {
  mark("1. Home");
  await go("/");
  await page.mouse.move(640, 360, { steps: 10 });
  await sleep(3200);
  await smoothScroll(page, 760, 1200);
  await sleep(1800);
  await smoothScroll(page, 1500, 1200);
  await sleep(2200);
  await smoothScroll(page, 0, 900);
  await sleep(500);

  // 2. Maze Lab: single algorithm, then a five-way race -----------------------
  await glideClick(page, page.getByRole("link", { name: "Maze Lab" }).first());
  await page.waitForSelector("canvas");
  await sleep(1500);
  await glideClick(page, page.getByRole("button", { name: /Visualize/ }));
  await sleep(7500);
  await smoothScroll(page, 560, 1100);
  await sleep(2600);
  await smoothScroll(page, 0, 800);
  await glideClick(page, page.getByRole("radio", { name: "Race all 5" }));
  await glideClick(page, page.getByRole("button", { name: /Run again/ }));
  await sleep(9500);
  await smoothScroll(page, 700, 1100);
  await sleep(2200);
  await glideClick(page, page.getByRole("button", { name: "Explain" }));
  await idle(page.locator(".explain .spinner"));
  await sleep(4500);
  await smoothScroll(page, 0, 700);

  mark("3. Road trip: Houston closed, forced detour, car drives");
  await glideClick(page, page.getByRole("link", { name: "Road Trip" }).first());
  await page.waitForSelector("svg[role=img]");
  await sleep(1500);
  await glideClick(page, page.getByRole("button", { name: /Dallas → New Orleans/ }));
  await sleep(1400);
  await glideClick(page, page.getByRole("button", { name: "Find route" }));
  await sleep(15500);
  await glideClick(page, page.getByRole("radio", { name: "Greedy" }));
  await sleep(6500);
  await smoothScroll(page, 650, 1000);
  await sleep(2200);
  await smoothScroll(page, 0, 700);

  mark("4. Tutor: chat, quiz, WhatsApp");
  await glideClick(page, page.getByRole("link", { name: "AI Tutor" }).first());
  await sleep(1200);
  await glideClick(page, page.getByRole("button", { name: /What is A\* and why/ }));
  await idle(page.locator(".typing").first());
  await sleep(4200);

  await glideClick(page, page.getByRole("tab", { name: "Quiz" }));
  await sleep(1500);
  await typeSlowly(page, page.getByLabel("Player name"), "Brijesh");
  await sleep(600);
  await glideClick(page, page.locator(".opt").nth(1));
  await sleep(3500);
  await glideClick(page, page.getByRole("button", { name: /Next question/ }));
  await sleep(1800);
  await glideClick(page, page.locator(".opt").nth(0));
  await sleep(3200);

  await glideClick(page, page.getByRole("tab", { name: "WhatsApp bot" }));
  await sleep(2000);
  await glideClick(page, page.getByRole("button", { name: "route Seattle to Miami" }));
  await idle(page.locator(".wa-log .typing").first());
  await sleep(2500);
  await page.locator(".wa-log").evaluate((el) => el.scrollTo({ top: 0, behavior: "smooth" }));
  await sleep(2800);

  mark("5. Dashboard");
  await glideClick(page, page.getByRole("link", { name: "Dashboard" }).first());
  await sleep(3800);

  mark("6. Light theme");
  await glideClick(page, page.getByRole("button", { name: /Switch to light theme/ }));
  await sleep(2600);
  await glideClick(page, page.getByRole("link", { name: "Maze Lab" }).first());
  await page.waitForSelector("canvas");
  await sleep(1200);
  await glideClick(page, page.getByRole("button", { name: /Run again|Visualize/ }));
  await sleep(6500);
  await glideClick(page, page.getByRole("link", { name: "Road Trip" }).first());
  await page.waitForSelector("svg[role=img]");
  await sleep(1000);
  await glideClick(page, page.getByRole("button", { name: /Find route|Drive again/ }));
  await sleep(12000);
  await glideClick(page, page.getByRole("link", { name: "PathLab" }).first());
  await sleep(3200);
} catch (error) {
  // A picture of the page makes a failed step easy to diagnose.
  await page.screenshot({ path: OUT + "failure.png" }).catch(() => {});
  console.error("Recording failed at:", page.url());
  throw error;
} finally {
  const video = page.video();
  await context.close();
  await browser.close();
  if (video) {
    renameSync(await video.path(), OUT + "demo.webm");
    console.log("saved", OUT + "demo.webm");
  }
}
