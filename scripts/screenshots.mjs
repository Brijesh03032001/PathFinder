// Captures the README screenshots in both themes into docs/media.
//   docker compose up -d && cd scripts && npm install && npm run screenshots
import { mkdirSync } from "node:fs";
import { chromium } from "playwright";
import { BASE, sleep } from "./lib.mjs";

const OUT = new URL("../docs/media/", import.meta.url).pathname;
mkdirSync(OUT, { recursive: true });

const browser = await chromium.launch();

for (const theme of ["dark", "light"]) {
  const context = await browser.newContext({ viewport: { width: 1500, height: 1000 }, colorScheme: theme });
  const page = await context.newPage();
  page.setDefaultTimeout(45_000);
  const shot = (name, opts = {}) => page.screenshot({ path: `${OUT}${name}-${theme}.png`, ...opts });
  const open = async (path) => {
    await page.goto(BASE + path);
    await page.waitForLoadState("networkidle");
    await sleep(900);
  };

  await open("/");
  await sleep(1200);
  await shot("home");

  await open("/maze");
  await page.waitForSelector("canvas");
  await page.getByRole("button", { name: /Visualize/ }).click();
  await sleep(10_000);
  await shot("maze");

  await page.getByRole("radio", { name: "Race all 5" }).click();
  await page.getByRole("button", { name: /Run again/ }).click();
  await sleep(14_000);
  await page.evaluate(() => scrollTo(0, 150));
  await sleep(400);
  await shot("race");

  await open("/roadtrip");
  await page.waitForSelector("svg[role=img]");
  await page.getByRole("button", { name: /Dallas → New Orleans/ }).click();
  await page.getByRole("button", { name: "Find route" }).click();
  await sleep(15_500);
  await shot("roadtrip");

  await open("/tutor");
  await page.getByRole("button", { name: /What is A\* and why/ }).click();
  await page.locator(".typing").first().waitFor({ state: "detached" }).catch(() => {});
  await sleep(1500);
  await shot("tutor-chat");

  await page.getByRole("tab", { name: "Quiz" }).click();
  await sleep(1200);
  await page.getByLabel("Player name").fill("Brijesh");
  await page.locator(".opt").nth(1).click();
  await sleep(1500);
  await shot("tutor-quiz");

  await page.getByRole("tab", { name: "WhatsApp bot" }).click();
  await sleep(1500);
  await page.getByRole("button", { name: "route Seattle to Miami" }).click();
  await page.locator(".wa-log .typing").first().waitFor({ state: "detached" }).catch(() => {});
  await sleep(1500);
  await shot("whatsapp");

  await open("/dashboard");
  await sleep(1800);
  await shot("dashboard");

  await context.close();
}

await browser.close();
console.log("screenshots saved to", OUT);
