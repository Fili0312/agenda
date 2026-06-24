# Agenda SaaS — Roadmap

Trasformazione di **claudio** (agenda medica Laravel mono-studio) in un **SaaS multi-tenant**
per più medici, con **app nativa per i pazienti** (self-booking + messaggistica).

Legenda stato: ✅ fatto · 🔜 prossimo · ⬜ da fare

---

## Stato attuale

- ✅ **Fase 0 — Web multi-tenant base** (completata e verificata)
  - `agenda` = copia funzionante di claudio.
  - `user_id` su tutte le tabelle di dominio + trait `BelongsToUser` (global scope + auto-fill).
  - `DoctorProvisioner` (dati iniziali), seeder multi-tenant.
  - Online per test: `http://agenda.82.165.35.168.sslip.io`.
  - NB: l'attuale registrazione medico aperta (`/register`) è **provvisoria** → in Fase 2 diventa
    invite-only (vedi sotto).

---

## Decisioni architetturali (confermate)

- **Tenancy:** un medico = un account (il tenant è lo `user`).
- **Ruoli piattaforma:** `admin` (gestione piattaforma) · `doctor` (tenant) · `patient` (app).
- **App paziente:** nativa → il backend espone **API JSON con Sanctum**.
- **Self-booking:** prenotazione paziente nasce `pending`, lo studio **conferma**.
- **Email:** **SMTP** (per ora). Si sostituisce `MAIL_MAILER=log` con `smtp` + credenziali in `.env`.
- **Onboarding medico:** **solo su invito dell'admin**. La self-registration aperta viene rimossa.
- **Onboarding paziente:** **solo su invito del medico via email** → il paziente scarica l'app e,
  registrandosi tramite quell'invito, viene **automaticamente associato a quel medico**.
- **Area admin:** **nascosta** (non scopribile pubblicamente) — vedi approccio sotto.
- **Reset password:** approccio standard/robusto (password broker + link tokenizzato monouso a
  scadenza, anti-enumerazione, rate limit) — vedi sotto.

---

## Sottosistema condiviso: Identità & Onboarding

Riusato **due volte** (admin→medico e medico→paziente) e valido sia per web sia per app. Componenti:

1. **Ruoli & guard** — colonna `role` su `users`; guard `web` per staff, guard `patient`
   (Sanctum) per l'app.
2. **Email transazionale via SMTP** — credenziali in `.env` (host/port/user/pass/encryption).
3. **Inviti monouso** — tabella `invitations`: `email`, `role` (doctor|patient),
   `inviter_id` (chi invita), `patient_id`/`doctor_id` di contesto, `token` (hash), `expires_at`,
   `accepted_at`. Link **apribile una sola volta**, a scadenza; re-invio e revoca dall'invitante.
4. **Login** — email + password (web sessione; app token Sanctum).
5. **Recupero password — best practice:**
   - Laravel **password broker** con link **tokenizzato e firmato**, scadenza breve (es. 60 min),
     **monouso** (invalidato dopo l'uso e al cambio password).
   - **Anti-enumerazione:** risposta sempre generica ("se l'email esiste riceverai un link"),
     a prescindere dall'esistenza dell'utente.
   - **Rate limiting** su richiesta reset e su tentativi.
   - **Policy password forte** (lunghezza minima, compromessi via HaveIBeenPwned `uncompromised()`).
   - Notifica email "la tua password è stata cambiata" + logout delle altre sessioni.
   - Stesso flusso lato app: API + **pagina web di reset** raggiunta da **deep link** dell'app.
6. **Verifica email** alla prima attivazione (l'invito stesso fa da verifica dell'indirizzo).
7. **Audit & sicurezza** — log accessi, throttling, scadenza/revoca inviti.

---

## Approccio "Area admin nascosta" (proposta)

- `role = admin` su `users`; il **primo admin si crea solo via seeder/comando artisan**, mai da UI.
- Rotte admin sotto un **prefisso non indovinabile e configurabile** via `.env`
  (es. `ADMIN_PATH=pannello-9f3a...`), con **login dedicato** sotto quel prefisso (la login pubblica
  resta solo per i medici).
- Middleware `EnsureAdmin` (controllo ruolo) + `auth`. **Nessun link** all'area admin in tutta la UI
  di medici/pazienti → non scopribile.
- Hardening opzionale: throttle dedicato, **IP allowlist** via `.env`, 2FA in seguito.
- Funzioni admin: CRUD medici (invita, elenca, sospendi/riattiva, elimina), re-invio/revoca inviti,
  (più avanti) gestione abbonamenti.

---

## Fasi

### 🔜 Fase 1 — Ruoli, email SMTP e recupero password
- Aggiungere `role` a `users` (`admin` | `doctor`) + comando/seeder per il **primo admin**.
- Configurare **SMTP** (sostituire `MAIL_MAILER=log`).
- **Recupero password** staff con l'approccio best-practice descritto sopra.
- (Base del sottosistema "Identità & Onboarding").

### ⬜ Fase 2 — Area admin (nascosta) & onboarding medici via invito
- Pannello admin nascosto: **CRUD medici**.
- **Invito medico:** admin inserisce il medico → email con **link monouso** (token + scadenza) →
  il medico imposta password → account attivo + provisioning.
- **Rimuovere la self-registration aperta** (`/register`) → onboarding solo via invito.
- Stato medico (attivo/sospeso), re-invio/revoca invito, audit.

### ⬜ Fase 3 — Motore disponibilità + API v1 (Sanctum)
- Estrarre **`SlotAvailabilityService`** server-side (oggi la logica slot è metà in `agenda.js`):
  unica fonte di verità per gli slot liberi, usata da web e API.
- API versionata `/api/v1` (prestazioni, sedi, **slot disponibili**, **crea prenotazione**, miei
  appuntamenti).
- ⚠️ **Tenant nelle richieste paziente:** il global scope usa `Auth::id()` del guard web; per le
  richieste API del paziente il tenant (= medico) va risolto dall'**associazione paziente↔medico**,
  non da `Auth::id()`.
- ⚠️ Non duplicare la logica slot tra client e server.

### ⬜ Fase 4 — Identità & onboarding paziente (invito del medico)
- Guard `patient` (Sanctum).
- **Invito paziente:** il medico invita un paziente via **email** (l'invito può essere legato a una
  riga `patients` esistente dell'anagrafica importata, oppure crearne una nuova) → link monouso.
- Il paziente **scarica l'app** e, registrandosi tramite l'invito, viene **associato automaticamente
  a quel medico** (il tenant è derivato dall'invito).
- Login paziente + **recupero password** (API + pagina reset via deep link), riuso del sottosistema.

### ⬜ Fase 5 — Self-booking
- Prenotazione paziente → `status = pending`, `source = patient`.
- Web medico: **area "richieste da confermare"** → conferma/rifiuta → notifica al paziente.

### ⬜ Fase 6 — App nativa paziente (Flutter / React Native)
- Consuma l'API v1: apertura invito (**deep link**), registrazione, login, recupero password,
  "i miei appuntamenti", self-booking.

### ⬜ Fase 7 — Messaggistica in-app
- `conversations` + `messages` (medico ↔ paziente). Real-time (Laravel Reverb) o polling.

### ⬜ Fase 8 — Notifiche & push
- Email (SMTP) + **push native** (FCM/APNs) + Web Push: conferme/promemoria appuntamento,
  nuovi messaggi, inviti.

### ⬜ Fase 9 — Billing / abbonamenti
- Laravel Cashier + Stripe: piani d'abbonamento per i medici, gestione dall'area admin.

### ⬜ Fase 10 — Hardening, GDPR & compliance
- Dati sanitari = categoria particolare GDPR: isolamento tenant rigoroso, Policy su ogni risorsa,
  cifratura campi sensibili, audit log, gestione consensi, backup.

---

## Flusso dipendenze (ordine consigliato)

```
Fase 0 ✅
  └─> Fase 1 (ruoli + SMTP + reset password)  ──────┐
        └─> Fase 2 (admin nascosto + inviti medico)  │  (inviti/reset/email = sottosistema condiviso)
  └─> Fase 3 (availability + API) ───────────────────┤
        └─> Fase 4 (identità paziente, invito medico) ┘
              └─> Fase 5 (self-booking)
                    └─> Fase 6 (app nativa)
                          └─> Fase 7 (chat) ─> Fase 8 (push)
  Fase 9 (billing) e Fase 10 (GDPR): trasversali, da avviare presto e rifinire alla fine.
```

---

## Decisioni prese

- Email: **SMTP** (per ora).
- Medico: **solo invito** admin (no self-registration).
- Area admin: **nascosta** (prefisso segreto + ruolo + login dedicato, nessun link pubblico).
- Reset password: **approccio best-practice** (token monouso a scadenza, anti-enumerazione, rate
  limit, policy password forte, notifica cambio).
- Associazione paziente: **invito del medico via email** → registrazione in app sotto quel medico.

## Dettagli minori da definire al momento della fase

- Provider SMTP concreto e mittente (es. SMTP del dominio metanoloreto.com).
- Schema deep link app (es. `agenda://invite/<token>` + fallback store).
- Durata esatta di scadenza inviti e link reset.
