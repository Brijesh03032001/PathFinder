# WhatsApp bot

The tutor answers WhatsApp messages through the Meta WhatsApp Cloud API. The same bot runs in the website's "WhatsApp bot" tab, so you can try every command without a phone.

## Commands

| Message | What happens |
|---|---|
| `help` | shows the command list |
| `route Seattle to Miami` | runs all five algorithms and compares them, with a short explanation |
| `route Denver to Boston using astar` | one algorithm, and lists the cities on the route |
| `route Dallas to New Orleans avoiding Houston` | closes cities first. Separate several with commas or "and". |
| `explain dijkstra` | the catalog card: data structure, complexity, optimality |
| `quiz`, then `A`, `B`, `C` or `D` | multiple-choice question, answer is revealed with an explanation |
| anything else | answered by the AI tutor (or offline answers when no model is set) |

City names are forgiving: `new york`, `NYC`, `ny`, `la`, `sf`, `dc`, `philly`, `nola`, `vegas` and unique prefixes such as `seat` all work. An ambiguous prefix (`r` matches Richmond and Raleigh) is rejected instead of guessed.

WhatsApp renders `*text*` as bold and has no escape for a literal asterisk, so the bot writes "A-star" instead of "A\*".

## Connect a real number

You need a Meta developer account and a WhatsApp Business test number (free).

1. **Create the app.** At <https://developers.facebook.com/apps> create an app of type *Business* and add the **WhatsApp** product.
2. **Collect four values** from the WhatsApp > API Setup page and the app's Basic settings:

   | Value | Where | Variable |
   |---|---|---|
   | Temporary or permanent access token | API Setup (use a System User token for production) | `WHATSAPP_TOKEN` |
   | Phone number ID | API Setup | `WHATSAPP_PHONE_ID` |
   | App secret | App settings > Basic | `WHATSAPP_APP_SECRET` |
   | Verify token | any random string you choose | `WHATSAPP_VERIFY_TOKEN` |

3. **Put them in `.env`** and recreate the tutor:

   ```bash
   docker compose up -d --force-recreate tutor
   ```

4. **Expose the tutor.** Meta must reach `/webhook/whatsapp` over HTTPS. For development use a tunnel:

   ```bash
   cloudflared tunnel --url http://localhost:8082
   # or: ngrok http 8082
   ```

5. **Register the webhook.** In WhatsApp > Configuration set the callback URL to `https://<your-host>/webhook/whatsapp` and the verify token to your `WHATSAPP_VERIFY_TOKEN`. Subscribe to the **messages** field.
6. **Allow your phone.** With a test number, add your own phone under "To" in API Setup and confirm the code Meta sends.
7. Message the test number: `route Seattle to Miami`.

When all of token, phone id and app secret are set, the Tutor page shows "WhatsApp number: connected".

## How a message is handled

1. Meta sends `POST /webhook/whatsapp` with the JSON body and an `X-Hub-Signature-256` header.
2. The tutor recomputes `HMAC-SHA256(app secret, raw body)` and compares in constant time. A wrong or missing signature gets `401`. **With no app secret configured every request is rejected**, so a half-configured deployment cannot be abused.
3. Each text message id is claimed once in Redis for 24 hours. Meta retries deliveries it thinks failed, and a retry would otherwise produce a duplicate reply.
4. The bot parses the text, calls the pathfinder if needed and replies through the Graph API.
5. Status updates, images and other non-text messages are acknowledged and ignored.
6. A failure on one message is logged and does not stop the rest of the batch. The webhook always answers `200` for a valid signature, so Meta does not keep retrying.

See the sequence diagram in [architecture.md](architecture.md#whatsapp-flow).

## Test the webhook locally

This sends a correctly signed message without involving Meta. The reply is attempted through the Graph API, so with a fake token the request still returns `200` but nothing is delivered.

```bash
export WHATSAPP_APP_SECRET=your-app-secret
BODY='{"entry":[{"changes":[{"value":{"messages":[{"id":"wamid.TEST1","from":"15551234567","type":"text","text":{"body":"help"}}]}}]}]}'
SIG=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$WHATSAPP_APP_SECRET" | sed 's/^.* //')

curl -i http://localhost:8082/webhook/whatsapp \
  -H 'content-type: application/json' \
  -H "X-Hub-Signature-256: sha256=$SIG" \
  -d "$BODY"
```

Send it twice. The second response reports `"handled":0`, which is the duplicate protection working.

Check the verification handshake:

```bash
curl "http://localhost:8082/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=$WHATSAPP_VERIFY_TOKEN&hub.challenge=12345"
# prints 12345
```

## Troubleshooting

| Symptom | Likely cause |
|---|---|
| Meta says "callback URL or verify token could not be validated" | the tunnel is down, the path is wrong, or `WHATSAPP_VERIFY_TOKEN` differs from what you typed in Meta |
| Webhook returns 401 | `WHATSAPP_APP_SECRET` is empty or wrong |
| Messages arrive but no reply | token expired (temporary tokens last 24 hours), wrong phone id, or your number is not on the test allow-list. Check `docker compose logs tutor`. |
| Reply appears twice | the dedupe store is not shared. Set `REDIS_URL` so all workers use Redis. |
| "The pathfinding engine is not reachable" reply | the pathfinder container is down |
