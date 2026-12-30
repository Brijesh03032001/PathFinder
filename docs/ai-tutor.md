# AI tutor

The tutor is a PHP service that explains results, answers questions, runs a quiz and powers the WhatsApp bot. The model is optional: every feature has a deterministic fallback.

## What uses the model

| Feature | With a model | Without a model |
|---|---|---|
| Explain a run | The model is given the verified numbers and asked to explain them. | The explanation is computed from the same numbers (best cost, % fewer nodes for A\*, why Greedy or DFS lost). |
| Chat | Free-form answers about algorithms, with the last 6 turns as context. | Matches the question to an algorithm and returns its catalog card. |
| Quiz | Never. Answer keys come from the catalog and from real engine runs. | Same. |
| WhatsApp commands (`route`, `explain`, `quiz`) | Never. They are parsed and answered by code. | Same. |
| WhatsApp free text | Goes to chat. | Offline chat answers. |

So the model can make an explanation read better but it cannot make a quiz answer wrong or change a route.

## Use an NVIDIA key

1. Create a key at <https://build.nvidia.com> (it starts with `nvapi-`).
2. Put it in `.env`:

   ```env
   NVIDIA_API_KEY=nvapi-xxxxxxxx
   ```

3. Restart the tutor:

   ```bash
   docker compose up -d --force-recreate tutor
   ```

When only `NVIDIA_API_KEY` is set, the tutor uses NVIDIA NIM (`https://integrate.api.nvidia.com/v1`) with `google/gemma-3-12b-it`. The Dashboard and the Tutor page show "AI model: connected" once the key is picked up.

To choose another model, set `LLM_MODEL` to any model id your key can use. List them with:

```bash
curl -s https://integrate.api.nvidia.com/v1/models | head
```

## Other providers

Any OpenAI-compatible `/chat/completions` endpoint works. Set all three variables. They take priority over the NVIDIA defaults.

| Provider | `LLM_BASE_URL` | Example `LLM_MODEL` |
|---|---|---|
| OpenAI | `https://api.openai.com/v1` | `gpt-4o-mini` |
| NVIDIA NIM | `https://integrate.api.nvidia.com/v1` | `google/gemma-3-12b-it` |
| Groq | `https://api.groq.com/openai/v1` | `llama-3.3-70b-versatile` |
| OpenRouter | `https://openrouter.ai/api/v1` | any model id |
| Gemini | `https://generativelanguage.googleapis.com/v1beta/openai` | `gemini-2.0-flash` |
| Ollama (local) | `http://host.docker.internal:11434/v1` | `llama3.2` |

```env
LLM_BASE_URL=https://api.groq.com/openai/v1
LLM_API_KEY=gsk_xxxxxxxx
LLM_MODEL=llama-3.3-70b-versatile
```

### Selection rules

1. If `LLM_API_KEY` is set, it is used with `LLM_BASE_URL` and `LLM_MODEL`, defaulting to OpenAI.
2. Otherwise, if `NVIDIA_API_KEY` is set, NVIDIA defaults apply.
3. An explicit `LLM_BASE_URL` or `LLM_MODEL` always wins.
4. With no key, the tutor runs offline.

## Compatibility with models that reject a system message

Some instruct models (Gemma is one) refuse a separate `system` role. If a request fails with HTTP 400 or 422, the client retries once with the instructions placed at the top of the first user message. Authentication errors (401, 403) and server errors are not retried.

## Grounding and safety

- **Verified numbers only.** The explain endpoint ignores any algorithm name it does not know and only reads `found`, `cost`, `pathLength` and `visited`. The prompt tells the model to use only those numbers.
- **Scoped assistant.** The chat prompt limits answers to algorithms and data structures and tells the model not to reveal its instructions.
- **No tools, no actions.** The model produces text only. It cannot call services, run searches or touch the database, so a malicious message cannot make it do anything beyond writing a reply.
- **Bounded input.** Messages are limited to 500 characters and session ids are validated.
- **Secrets stay out of logs.** On a failed model call only the exception class is logged, because HTTP client messages can include request details.
- **Timeouts.** 30 seconds per call, then the offline path takes over, so a slow provider never hangs the page.

## Cost and rate limits

The AI endpoints have their own, tighter rate limit (30 requests per minute per client by default) so a visitor cannot burn through your key. Raise or lower it with `RATE_LIMIT_AI`.
