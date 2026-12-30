/**
 * Runtime proxy to the PHP gateway. The browser only ever talks to this origin, so there is no CORS
 * and the gateway address (GATEWAY_URL) is read when the server runs, not when the image is built.
 */
const GATEWAY = (process.env.GATEWAY_URL ?? "http://localhost:8080").replace(/\/$/, "");

// Response headers worth passing back to the browser.
const PASS = ["content-type", "retry-after", "x-ratelimit-limit", "x-ratelimit-remaining", "x-cache"];

async function forward(request: Request, path: string[]): Promise<Response> {
  const url = new URL(request.url);
  const target = `${GATEWAY}/api/${path.map(encodeURIComponent).join("/")}${url.search}`;

  const headers = new Headers({ accept: "application/json" });
  const contentType = request.headers.get("content-type");
  if (contentType) headers.set("content-type", contentType);
  // A reverse proxy in front of this server (nginx, Caddy, a CDN) sets this. Pass it on for rate limiting.
  const forwarded = request.headers.get("x-forwarded-for");
  if (forwarded) headers.set("x-forwarded-for", forwarded);

  try {
    const upstream = await fetch(target, {
      method: request.method,
      headers,
      body: request.method === "GET" || request.method === "HEAD" ? undefined : await request.text(),
      cache: "no-store",
      signal: AbortSignal.timeout(30_000),
    });
    const out = new Headers();
    for (const name of PASS) {
      const value = upstream.headers.get(name);
      if (value) out.set(name, value);
    }
    return new Response(upstream.body, { status: upstream.status, headers: out });
  } catch {
    return Response.json({ error: "The API gateway is unreachable. Is the backend running?" }, { status: 502 });
  }
}

type Ctx = { params: Promise<{ path: string[] }> };

export async function GET(request: Request, { params }: Ctx) {
  return forward(request, (await params).path);
}

export async function POST(request: Request, { params }: Ctx) {
  return forward(request, (await params).path);
}
