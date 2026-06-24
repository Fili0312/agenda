# Agenda — API per l'app del paziente (v1)

Riferimento degli endpoint REST che l'app nativa del paziente consuma.
Tutte le risposte sono JSON. Versione corrente: **v1** (prefisso `/api/v1`).

- **Base URL (test):** `http://agenda.82.165.35.168.sslip.io`
- **Esempio completo:** `http://agenda.82.165.35.168.sslip.io/api/v1/auth/login`

> In produzione la Base URL sarà il dominio reale (es. `https://agenda.metanoloreto.com`).
> L'app deve avere la Base URL configurabile per ambiente (dev/prod).

---

## 1. Autenticazione

L'app usa **token Bearer** (Laravel Sanctum). Dopo login o accettazione invito si
riceve un `token`; va inviato su ogni chiamata protetta:

```
Authorization: Bearer <token>
Accept: application/json
```

> **Importante:** inviare sempre l'header `Accept: application/json`, altrimenti gli
> errori di validazione possono non tornare in JSON.

Un paziente è sempre legato a **un medico** (il suo studio). Tutti gli endpoint
sono già limitati ai dati di quel medico: l'app non deve passare alcun id del medico.

### Ciclo di vita dell'account
1. Il medico invita il paziente → il paziente riceve un'**email** con un link
   (`/invito-app/{token}`, che apre l'app via deep link `agenda://invite/{token}`).
2. L'app legge il `token` dal link, mostra l'anteprima (`GET /invitations/{token}`)
   e fa impostare la password (`POST /invitations/{token}/accept`) → riceve il `token` Bearer.
3. Agli accessi successivi: `POST /auth/login`.

---

## 2. Endpoint pubblici (senza token)

### POST `/api/v1/auth/login`
Login del paziente già attivato.

**Body** (form o JSON):
| campo | tipo | obbligatorio | note |
|---|---|---|---|
| `email` | string | sì | |
| `password` | string | sì | |
| `device_name` | string | no | etichetta del token (es. "iPhone di Mario") |

**200 OK**
```json
{
  "token": "12|AbCd...plaintext",
  "patient": { "id": 1, "first_name": "Mario", "last_name": "Rossi",
               "full_name": "Rossi Mario", "email": "paziente@test.it", "phone": "3331112233" },
  "doctor":  { "id": 1, "name": "Operatore Studio" }
}
```
**422** credenziali errate → `{ "message": "...", "errors": { "email": ["Credenziali non valide."] } }`
**429** troppi tentativi (limite 10/min).

```bash
curl -H "Accept: application/json" \
  -d email=paziente@test.it -d password=Paziente-Pw123 -d device_name=cli \
  http://agenda.82.165.35.168.sslip.io/api/v1/auth/login
```

### GET `/api/v1/invitations/{token}`
Anteprima di un invito paziente (per la schermata "Attiva account").

**200 OK**
```json
{
  "email": "paziente2@test.it",
  "patient": { "id": 2, "first_name": "Giulia", "last_name": "Bianchi",
               "full_name": "Bianchi Giulia", "email": "paziente2@test.it", "phone": "3334445566" },
  "doctor":  { "id": 1, "name": "Operatore Studio" },
  "expires_at": "2026-06-27T18:05:30+00:00"
}
```
**404** invito non valido / scaduto / già usato.

### POST `/api/v1/invitations/{token}/accept`
Attiva l'account impostando la password; restituisce subito il token.

**Body**
| campo | tipo | obbligatorio | note |
|---|---|---|---|
| `password` | string | sì | policy: min 8, maiuscole+minuscole, numeri, non compromessa |
| `password_confirmation` | string | sì | deve coincidere |
| `device_name` | string | no | |

**201 Created** → stessa forma del login (`token`, `patient`, `doctor`).
**422** token non valido/scaduto/usato, oppure password non conforme.

---

## 3. Endpoint protetti (richiedono il token)

### GET `/api/v1/me`
Profilo del paziente e del suo medico.
```json
{ "patient": { ... }, "doctor": { "id": 1, "name": "Operatore Studio" } }
```

### POST `/api/v1/auth/logout`
Revoca il token corrente. → `{ "message": "Disconnesso." }`

### GET `/api/v1/services`
Prestazioni prenotabili del medico.
```json
{ "services": [ { "id": 4, "name": "Controllo", "duration_minutes": 15, "color": "#7c3aed" } ] }
```

### GET `/api/v1/locations`
Sedi del medico.
```json
{ "locations": [ { "id": 2, "name": "Ambulatorio 1" } ] }
```

### GET `/api/v1/availability`
Slot prenotabili per una prestazione in una data. Il calcolo è server-side
(turni + chiusure/orari speciali + durata prestazione + niente sovrapposizioni +
niente orari passati per oggi).

**Query string**
| param | tipo | note |
|---|---|---|
| `service_id` | int | prestazione del medico |
| `date` | string | `YYYY-MM-DD` |

**200 OK**
```json
{
  "date": "2026-06-26",
  "service": { "id": 4, "name": "Controllo", "duration_minutes": 15, "color": "#7c3aed" },
  "slots": [ { "start": "08:00", "end": "08:15" }, { "start": "08:10", "end": "08:25" } ]
}
```
**404** se `service_id` non appartiene al medico.

```bash
curl -H "Accept: application/json" -H "Authorization: Bearer <token>" \
  "http://agenda.82.165.35.168.sslip.io/api/v1/availability?service_id=4&date=2026-06-26"
```

### GET `/api/v1/appointments`
Appuntamenti del paziente, divisi in futuri e passati (esclusi quelli annullati).
```json
{
  "upcoming": [
    { "id": 10, "date": "2026-06-26", "start_time": "10:00", "end_time": "10:15",
      "duration_minutes": 15, "status": "booked", "source": "patient", "notes": "via app",
      "service": { "id": 4, "name": "Controllo", "duration_minutes": 15, "color": "#7c3aed" },
      "location": { "id": 2, "name": "Ambulatorio 1" } }
  ],
  "past": [ ... ]
}
```

### POST `/api/v1/appointments`
Crea una richiesta di prenotazione (self-booking). Nasce **`pending`**: sarà lo
studio a confermarla. La disponibilità è ri-verificata server-side.

**Body**
| campo | tipo | obbligatorio | note |
|---|---|---|---|
| `service_id` | int | sì | prestazione del medico |
| `location_id` | int | sì | sede del medico |
| `date` | string | sì | `YYYY-MM-DD` |
| `start_time` | string | sì | `HH:MM`, deve essere uno slot disponibile |
| `notes` | string | no | max 2000 |

**201 Created**
```json
{
  "message": "Richiesta di prenotazione inviata. In attesa di conferma dello studio.",
  "appointment": { "id": 10, "date": "2026-06-26", "start_time": "10:00", "end_time": "10:15",
    "duration_minutes": 15, "status": "pending", "source": "patient", "notes": "via app",
    "service": { ... }, "location": { ... } }
}
```
**422** slot non più disponibile, o prestazione/sede non valida.

### DELETE `/api/v1/appointments/{id}`
Annulla un proprio appuntamento (passa a `cancelled`, libera lo slot).
→ `{ "message": "Prenotazione annullata." }` · **404** se non è del paziente.

---

## 4. Stati dell'appuntamento (`status`)

| status | significato | per l'app |
|---|---|---|
| `pending` | richiesta inviata, in attesa di conferma | "In attesa" |
| `booked` | confermato dallo studio | "Confermato" |
| `done` | erogato/concluso | "Concluso" |
| `rejected` | rifiutato dallo studio | "Rifiutato" (mostrare, slot liberato) |
| `cancelled` | annullato dal paziente o dallo studio | nascosto nell'elenco |

`source` = `patient` (creato dall'app) o `staff` (creato dallo studio).

---

## 5. Errori (convenzioni)

| codice | significato |
|---|---|
| 401 | token mancante/non valido (non autenticato) |
| 404 | risorsa non trovata o non accessibile |
| 422 | validazione fallita → `{ "message": "...", "errors": { "campo": ["..."] } }` |
| 429 | troppe richieste (rate limit) |

**Rate limit:** login e accept invito 10/min; creazione prenotazione 30/min.

---

## 6. Riepilogo endpoint

| Metodo | Path | Auth | Scopo |
|---|---|---|---|
| POST | `/api/v1/auth/login` | — | login → token |
| GET | `/api/v1/invitations/{token}` | — | anteprima invito |
| POST | `/api/v1/invitations/{token}/accept` | — | attiva account → token |
| GET | `/api/v1/me` | token | profilo paziente + medico |
| POST | `/api/v1/auth/logout` | token | revoca token |
| GET | `/api/v1/services` | token | prestazioni del medico |
| GET | `/api/v1/locations` | token | sedi del medico |
| GET | `/api/v1/availability` | token | slot disponibili |
| GET | `/api/v1/appointments` | token | i miei appuntamenti |
| POST | `/api/v1/appointments` | token | self-booking (pending) |
| DELETE | `/api/v1/appointments/{id}` | token | annulla |

---

## 7. Note per lo sviluppo dell'app

- **Versioning:** non rompere `/api/v1`; per cambi incompatibili introdurre `/api/v2`.
- **Deep link invito:** `agenda://invite/{token}` (la landing web `/invito-app/{token}`
  istruisce e rilancia all'app); registrare lo schema nell'app.
- **Sicurezza token:** salvare il Bearer in secure storage (Keychain/Keystore).
- **Tenant implicito:** mai inviare l'id del medico; è derivato dal token.
- **Push (futuro, Fase 8):** conferma/rifiuto e promemoria oggi via email; le push
  native (FCM/APNs) arriveranno con la registrazione device-token.
