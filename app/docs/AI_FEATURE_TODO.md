# AI Feature TODO — Procurement Management System

**Status:** Stages 1–4 and cross-cutting safeguards are implemented. Document extraction remains conditional.
**Direction:** workflow-embedded, grounded AI assistant — **not** a general chatbot.
**Last updated:** 13 December 2026.

## Guiding rules

1. AI **assists**; it never approves, rejects, awards or changes records.
2. Only **sanitized, structured data** is sent to Gemini — no supplier names, raw prices, tax IDs or confidential documents.
3. Deterministic Tier 1 scoring remains the authoritative result.
4. Every AI output is labelled **“AI-generated decision aid — verify before acting.”**
5. Every AI call is logged with user, record, model, prompt hash and response.
6. If Gemini fails, the system falls back to the existing template rationale.

---

## Already done

- [x] **Tier 1 — deterministic 5 Rs scoring** in `EvaluationService::score()`.
- [x] Per-criterion scores stored in `evaluation_scores` with snapshots.
- [x] **Tier 2 — Gemini rationale** in `EvaluationService::rationale()`.
- [x] Gemini called through Windows `curl.exe` with a temporary config file so the API key is not exposed in process arguments.
- [x] Current CA bundle configured for XAMPP at `C:\xampp\php\extras\ssl\cacert.pem`.
- [x] Template fallback when AI is disabled or fails.
- [x] Test `app/tests/gemini_flow.php` verifies a real Gemini response.
- [x] Tier 3 analytics: budget utilisation, supplier rankings and financial CSV report.

---

## Stage 1 — Bid comparison assistant *(start here)*

**Goal:** On the evaluation page, let an officer ask Gemini to compare scored bids and explain the ranking, using only scores and criterion metadata.

- [x] Add an `ai_outputs` table:
  - `id`, `user_id`, `type`, `record_type`, `record_id`, `prompt_hash`, `response`, `model`, `created_at`.
  - Migration: `app/database/migrations/006_ai_outputs.sql`.
  - Update `schema.sql`.
  - **Done when:** table exists on fresh install and after migration.

- [x] Create `App\Services\AiAssistantService`:
  - Methods: `bidComparison(int $tenderId): array`, `requestSummary(int $requestId): array`, `policyAnswer(string $question): array`.
  - Builds a sanitized payload: criterion names, weights, normalised scores, ranks, status labels — no supplier names or raw prices.
  - Calls Gemini with `responseMimeType = application/json` and a strict `responseSchema`.
  - Returns `['text' => ..., 'points' => [...], 'model' => ...]` or the template fallback.
  - Stores output in `ai_outputs` and writes an `audit_logs` entry.
  - **Done when:** unit test confirms sanitized payload, JSON schema and fallback path.

- [x] Add route `ai_bid_compare_post` to `index.php` pointing to `EvaluationController::comparePost()`.
  - Permission: `bids.evaluate`.
  - CSRF checked.
  - **Done when:** unauthorised users get a styled 403; valid users get a JSON/text result.

- [x] Add UI panel to `app/views/evaluation/show.php`:
  - Button **“Compare bids with AI”**.
  - Output area showing `AI-generated decision aid — verify before acting`.
  - Show bullet points from `points` and the `text` summary.
  - Keep the deterministic score table visible above it.
  - **Done when:** panel renders on evaluation detail and survives refresh from stored `ai_outputs`.

- [x] Test `app/tests/ai_bid_compare_flow.php`:
  - Create temp users, tender, two bids, run evaluation.
  - Call the compare endpoint.
  - Assert output stored, audit entry present, no supplier names/prices in the Gemini payload.
  - Clean up test data.
  - **Done when:** test passes repeatedly.

---

## Stage 2 — Request explainer

**Goal:** On a request detail page, summarize status, pending approvals and budget position.

- [x] Add route `ai_request_summary_post` → `RequestController::aiSummaryPost()`.
  - Permission: `requests.view_all` or owner.
- [x] Payload: request reference, status, total amount band, budget availability band, approval step names/statuses, project/category flags — **no requester name or confidential notes**.
- [x] UI button **“Explain this request”** on `app/views/request/show.php`.
- [x] Store output in `ai_outputs` with `record_type = procurement_request`.
- [x] Test: self-contained request flow plus summary endpoint.
  - **Done when:** summary matches the actual request state and never invents approvals.

---

## Stage 3 — Policy assistant

**Goal:** Answer internal questions about thresholds, required approvals and hierarchy.

- [x] Build a fixed internal knowledge base from `approval_rules`, `roles`, `designations` and the user manual — not free-form web data.
- [x] Add route `ai_policy_post` accessible to all authenticated users.
- [x] Sanitize questions: max length 300 characters, strip markup, reject empty input.
- [x] Response schema: `answer`, `rules` array, `sources` array.
- [x] UI: small help panel in the Admin console and dashboard.
- [x] Test: ask “Who approves a request of MWK 6,000,000?” and verify answer matches `approval_rules`.
  - **Done when:** answers are grounded in seeded rules and cite rule slugs.

---

## Stage 4 — Supplier performance summary

**Goal:** Combine evaluation history, delivery records and invoice status into a short assistive summary.

- [x] Add `AiAssistantService::supplierSummary(int $supplierId): array`.
- [x] Payload: average evaluation score, number of evaluations, on-time delivery rate, rejected invoices count — no supplier name or tax ID.
- [x] UI button on `app/views/supplier/view.php`.
- [x] Store output in `ai_outputs`.
- [x] Test with sample performance data.
  - **Done when:** summary matches stored figures and labels uncertainty when data is sparse.

---

## Stage 5 — Document extraction *(later / conditional)*

**Goal:** Extract key fields from uploaded certificates and tax documents.

- [ ] Only enable after confirming a paid/verified Gemini tier or strict redaction.
- [ ] Extract text locally first; send only redacted snippets.
- [ ] Fields: company name, registration number, TIN, expiry date, certificate number.
- [ ] Never overwrite verified supplier data without human review.
- [ ] UI: “Suggest fields from documents” with editable preview.
- [ ] Test: sample PDFs in `app/docs/samples/`.
  - **Done when:** no raw document is sent on the free tier and all suggestions require confirmation.

---

## Cross-cutting tasks

- [x] Add an **AI audit page** listing `ai_outputs` with user, record, model and timestamp.
- [x] Add a config switch per feature: `ai.features.bid_compare`, `request_summary`, `policy`, `supplier_summary`.
- [x] Add rate limiting per user (e.g. 20 AI calls/hour).
- [x] Add prompt/response length limits to avoid abuse and cost spikes.
- [x] Add an **AI health check** page showing last successful Gemini call and last failure.
- [x] Add unit tests for payload sanitization — assert no emails, supplier names, raw prices or tax IDs in prompts.
- [x] Document all AI features in `app/docs/TECHNICAL_DOCUMENTATION.md` and `USER_MANUAL.md`.
- [x] Add an ethics note explaining human oversight, explainability and data handling.

## Explicitly out of scope for now

- [ ] General-purpose chatbot with free text across the whole database.
- [ ] Auto-awarding tenders or auto-approving requests.
- [ ] Training a custom ML model on procurement data.
- [ ] Sending raw supplier documents to the free Gemini tier.

## Definition of done

The AI feature is complete when:

1. Each implemented assistant returns grounded output from sanitized data.
2. All outputs are stored and auditable.
3. Users can see the underlying authoritative figures alongside AI text.
4. No AI output can change a record without human action.
5. Tests cover success, fallback, permission denial and sanitization.
6. Documentation explains capabilities, limits and ethical safeguards.
