# System diagrams (Mermaid source)

These `.mmd` files are the design deliverables for the proposal's design stage. They are plain text and can be:

- pasted into a Markdown viewer that supports Mermaid (GitHub, VS Code preview), or
- imported into draw.io via **Insert -> Advanced -> Mermaid** (or pasted into diagrams.net with Mermaid enabled).

| File | Diagram | Covers |
|---|---|---|
| `erd.mmd` | Entity Relationship Diagram | All main tables and their relationships (users, suppliers, requests, approvals, budgets, tenders, bids, evaluations, orders, deliveries, audit) |
| `use-case.mmd` | Use case diagram | Actors (six roles) and the system use cases each can perform |
| `class.mmd` | Class diagram | OOM structure: User parent class with role subclasses; core domain classes and associations |
| `sequence-registration.mmd` | Sequence | Supplier registration, document upload and officer verification |
| `sequence-request-approval.mmd` | Sequence | Request submission, budget check, sequential approvals, escalation and commitment |
| `sequence-tender-evaluation.mmd` | Sequence | Tender publishing, sealed bidding, scoring, optional Gemini rationale and award |
| `sequence-budget-check.mmd` | Sequence | Budget creation, availability check, commit and release |
| `activity-approval.mmd` | Activity | Approval workflow including rejection and SLA escalation |

The diagrams reflect the implemented system, not only the proposal.
