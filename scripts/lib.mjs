// Shared helpers for the demo recorder and the screenshot tool.

export const BASE = process.env.BASE_URL ?? "http://localhost:3000";

// Playwright videos do not include the mouse pointer, so draw one in the page.
const CURSOR = `
(() => {
  const make = () => {
    if (document.getElementById("demo-cursor")) return;
    const c = document.createElement("div");
    c.id = "demo-cursor";
    c.style.cssText = "position:fixed;z-index:2147483647;left:0;top:0;width:22px;height:22px;margin:-4px 0 0 -4px;pointer-events:none;transition:transform .08s linear;filter:drop-shadow(0 2px 3px rgba(0,0,0,.45))";
    c.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22"><path d="M3 2l7.5 19 2.7-7.8L21 10.5z" fill="#fff" stroke="#111" stroke-width="1.6" stroke-linejoin="round"/></svg>';
    document.documentElement.appendChild(c);
    const ripple = document.createElement("div");
    ripple.style.cssText = "position:fixed;z-index:2147483646;width:34px;height:34px;margin:-17px 0 0 -17px;border-radius:50%;border:3px solid #22d3ee;pointer-events:none;opacity:0;";
    document.documentElement.appendChild(ripple);
    addEventListener("mousemove", (e) => { c.style.transform = "translate(" + e.clientX + "px," + e.clientY + "px)"; }, true);
    addEventListener("mousedown", (e) => {
      ripple.style.left = e.clientX + "px"; ripple.style.top = e.clientY + "px";
      ripple.animate([{ opacity: 0.9, transform: "scale(.4)" }, { opacity: 0, transform: "scale(1.8)" }], { duration: 450 });
    }, true);
  };
  if (document.readyState === "loading") document.addEventListener("DOMContentLoaded", make); else make();
})();
`;

export async function installCursor(context) {
  await context.addInitScript(CURSOR);
}

export const sleep = (ms) => new Promise((r) => setTimeout(r, ms));

/** Moves the visible pointer to the element in a smooth arc, then clicks. */
export async function glideClick(page, locator, { settle = 250 } = {}) {
  const target = locator.first();
  // Centre the element so the sticky header can never sit on top of it.
  await target.evaluate((el) => {
    const r = el.getBoundingClientRect();
    if (r.top < 90 || r.bottom > innerHeight - 20) el.scrollIntoView({ block: "center", behavior: "instant" });
  });
  const box = await target.boundingBox();
  if (!box) throw new Error("element has no box");
  await page.mouse.move(box.x + box.width / 2, box.y + box.height / 2, { steps: 28 });
  await sleep(settle);
  await page.mouse.down();
  await page.mouse.up();
}

/** Types like a person. */
export async function typeSlowly(page, locator, text, delay = 45) {
  await glideClick(page, locator);
  await locator.first().pressSequentially(text, { delay });
}

export async function smoothScroll(page, y, ms = 900) {
  await page.evaluate(
    ([top, duration]) =>
      new Promise((resolve) => {
        const start = scrollY;
        const t0 = performance.now();
        const step = (now) => {
          const t = Math.min(1, (now - t0) / duration);
          const e = t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2;
          scrollTo(0, start + (top - start) * e);
          if (t < 1) requestAnimationFrame(step);
          else resolve();
        };
        requestAnimationFrame(step);
      }),
    [y, ms],
  );
}
