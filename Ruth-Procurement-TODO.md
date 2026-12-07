# TODO - Procurement Management System for Built Environs Ltd

**Project:** Undergraduate Final Year Project (Ruth Mbang'ombe, BSc Hons Computing Information Systems)
**Aim:** Web-based Procurement Management System with AI features to automate procurement.
**Fixed submission deadline:** 27 April 2027. **Current date:** 7 December 2026 (Analysis phase).
**Time remaining:** ~20 weeks; development window ~7 weeks (1 Feb - 22 Mar 2027).

---

## Key decision recorded: AI approach (recommended)

**Hybrid, explainable AI - weighted scoring core + optional LLM assistance. No from-scratch ML training.**

| Tier | What | Why |
|---|---|---|
| **Tier 1 - Must** | Transparent weighted multi-criteria scoring engine (5 Rs + compliance + past performance). Deterministic, unit-testable, explainable, no training data needed. | No labelled dataset exists. Meets the ethical requirement for transparent, objective AI. |
| **Tier 2 - Should (timeboxed)** | LLM via API for extracting fields from supplier documents and generating plain-language rationale, with fallback. | No local compute needed; demonstrable AI; human review retained. |
| **Tier 3 - Could** | Light budget anomaly alerts or supplier clustering; no from-scratch training. | Limited time, 4 GB Celeron, no data. |

**Rationale:** With ~7 development weeks, a fixed deadline, no labelled data, modest hardware and an ethical requirement for transparency, from-scratch ML is the highest-risk path. The hybrid design delivers demonstrable AI (ranking + document understanding + rationale) that is explainable, testable and finishable.
If the supervisor insists on real ML, use a small scikit-learn model on synthetic/sample data purely for demonstration, behind the same interface - never auto-award contracts.

**AI time allocation (1 Feb - 22 Mar 2027):**
- Week 1: agree criteria/weights; build and unit-test Tier 1 engine.
- Week 2-3: wire scoring to data; store scores and rationale.
- Week 4: timeboxed LLM extraction + rationale spike (3-4 days), with fallback.
- Week 5: evaluation UI, human approval, audit snapshots.
- Week 6-7: buffer, AI testing, fairness checks, fixes.

**Open items:** LLM API key/budget? Historical award data for Tier 3? Supervisor accepts hybrid design?

---


## STAGE 1 - Design (14 Dec 2026 - 31 Jan 2027)
- [ ] Design AI engine: criteria, normalisation, weights, score = sum(weight x normalised criterion) (0-100), rationale, snapshots; LLM JSON interface + fallback. - *Done when:* design + worked sample approved.
- [ ] Responsive UI wireframes for every role and screen. - *Done when:* mockups reviewed.
- [ ] Security: RBAC matrix, password policy, upload validation, audit log, CSRF. - *Done when:* checklist complete.
- [ ] Compile **Detailed Design Document**. - *Done when:* signed off.

## STAGE 2 - Database & foundation build
- [ ] MySQL schema, indexes, seed data. - *Done when:* loads cleanly.
- [ ] DB layer, router, base Controller/Model classes. - *Done when:* foundation tests pass.
- [ ] Auth: login/logout, hashing, session timeout, reset. - *Done when:* unauthenticated access blocked.
- [ ] RBAC per-route checks. - *Done when:* each role sees only permitted screens.
- [ ] App shell, navigation, notification centre placeholder. - *Done when:* each role's dashboard renders.

## STAGE 3 - Core module development
- [ ] **Supplier portal:** registration, document upload/validation, verification, profile, performance history, blacklist. - *Done when:* register/upload and admin verify/reject.
- [ ] **Procurement requests:** requisition, line items, attachments, submission, status timeline. - *Done when:* end-to-end requisition created.
- [ ] **Approval workflow:** multi-step approvals, delegation, SLA timers, escalation, email. - *Done when:* approved/rejected/escalated with notifications.
- [ ] **Budget module:** budgets, commitments, real-time check, utilisation. - *Done when:* insufficient budget blocked/flagged.
- [ ] **Tendering & live bidding:** notices, documents, invitations, time-stamped sealed bids, opening. - *Done when:* bid recorded immutably before deadline.
- [ ] **AI evaluation - Tier 1:** weighted scoring (5 Rs, compliance, performance), ranking, rationale, snapshots, human approval (no auto-award). - *Done when:* explainable ranking; tests pass.
- [ ] **AI evaluation - Tier 2 (timeboxed):** LLM extraction + rationale via API, fallback. - *Done when:* works with key, degrades safely without.
- [ ] **Purchase orders & delivery:** PO, acknowledgement, GRN, exceptions. - *Done when:* award produces PO; delivery completed.
- [ ] **Notifications:** email + in-app for approvals, escalations, invitations, POs, deliveries. - *Done when:* each event triggers correct notice.
- [ ] **Reports & analytics:** dashboards (expenditure, budget trends, tenders, supplier rankings, pending approvals, monthly stats) and 5 reports with CSV/PDF export. - *Done when:* reports reconcile.
- [ ] **Audit logging:** create/update/delete, approvals, AI snapshots. - *Done when:* trail shows who did what.

## STAGE 4 - Testing (23 Mar - 15 Apr 2027)
- [ ] Unit tests (PHPUnit): scoring, budget, RBAC, workflow. - *Done when:* green; coverage recorded.
- [ ] Integration tests: request->approval->budget->PO; tender->bid->evaluation. - *Done when:* pass.
- [ ] Functional tests incl. bid clock and Mailpit notifications. - *Done when:* signed module test reports.
- [ ] AI tests: deterministic scores, explainability, fairness, fallback. - *Done when:* AI report approved.
- [ ] Security tests: injection, XSS, CSRF, uploads, role escalation. - *Done when:* no critical/high findings.
- [ ] Performance/responsiveness on laptop and Samsung A16. - *Done when:* thresholds met.
- [ ] **UAT** with staff/suppliers; fix defects. - *Done when:* sign-off.
- [ ] Compile **Test Report**. - *Done when:* approved.

## STAGE 5 - Deployment & implementation
- [ ] Production: web server, HTTPS, MySQL, backups, cron. - *Done when:* staging over HTTPS.
- [ ] Migrate paper records; verify accuracy. - *Done when:* reconciled.
- [ ] **Parallel run** 1-2 weeks. - *Done when:* reconciliation acceptable.
- [ ] Train staff; record attendance. - *Done when:* complete.
- [ ] Go live with rollback plan. - *Done when:* live, backups and rollback tested.
- [ ] Post-implementation review after 2 weeks. - *Done when:* issues log captured.

## STAGE 6 - Documentation
- [ ] **User Manual:** login, each role's tasks, supplier management, budgeting, reports, notifications. - *Done when:* new user can operate system.
- [ ] **Technical Documentation:** architecture, DB schema, setup, integration, AI model/criteria/weights, maintenance. - *Done when:* another developer can install and run.
- [ ] **Final Project Report:** process, OOM, test outcomes, problems, recommendations, future work. - *Done when:* supervisor-approved.
- [ ] Rehearse final demo of full procurement cycle. - *Done when:* rehearsed.

## STAGE 7 - Submission & close-out (fixed: 27 Apr 2027)
- [ ] Proofread; check references and formatting. - *Done when:* final review passed.
- [ ] Package code, SQL, diagrams, manuals, report. - *Done when:* bundle complete.
- [ ] Submit by **27 Apr 2027**. - *Done when:* confirmation received.

## STAGE 8 - Post-delivery (optional)
- [ ] Monitor defects; fix issues. - *Done when:* support window closed cleanly.
- [ ] Hand over to Built Environs Ltd. - *Done when:* accepted.

---