# User Manual - Procurement Management System (Built Environs Ltd)

## Signing in

Open `http://localhost/Procurement%20Management%20System/index.php?route=login`, enter your email and password, and click **Sign in**. Demo accounts are listed on the dashboard after sign-in.

## Roles

| Role | What you can do |
|---|---|
| Administrator | Everything: users, suppliers, requests, tenders, evaluation, orders, reports |
| Requester | Create procurement requests and track your own requests |
| Procurement Officer | Verify suppliers, manage tenders, approve step 1, evaluate bids, issue orders |
| Procurement Manager | Approve step 2, escalate overdue approvals, evaluate and award |
| Budget Officer / Finance | Allocate and maintain budgets, verify request budgets, track expenditure, verify invoices, view financial reports and budget alerts, and approve step 3 of requests of MWK 5,000,000 or more |
| Project Manager | Initiate project procurement requirements, verify material requirements, and approve project-related purchase requests |
| Supplier | Register, upload documents, view invitations, submit bids, track orders/deliveries |

## Supplier registration

1. From the sign-in page, open **Supplier registration** (or the registration form link on the Suppliers page).
2. Enter company details, company registration number, tax information (TIN), contact details, email and a password (at least 8 characters).
3. Select the product categories you supply.
4. Attach company documents, certificates and tax documents (PDF, image or Word, up to 5 MB each).
5. Submit. A **Procurement Officer** must approve your registration before you can participate in procurement activities; you receive a notification when approved.

### Role responsibilities

- **Procurement Officer:** open **Suppliers** and use **Approve** or **Reject** on pending registrations. Only approved suppliers can be invited to tenders. Officers also manage tenders, evaluate bids and issue purchase orders.
- **Budget Officer / Finance:** open **Budgets** to allocate and maintain departmental budgets. On each procurement request, use **Verify budget availability**. Open **Invoices** to verify or reject supplier invoices. **Reports** shows expenditure, budget utilisation, budget alerts and a financial CSV export.
- **Project Manager:** open **Projects** (admin assigns managers) and create procurement requests for a project. On a project request, use **Verify material requirements**, then approve that request when it appears in your approval queue.
- **Supplier:** after approval, sign in to view invitations, submit bids, track purchase orders and deliveries, and submit invoices against your orders.

## Creating a procurement request

1. Open **Procurement -> New request**.
2. Enter a title, select your department and budget, and add one or more line items (description, quantity, unit, unit price).
3. Submit. The system checks the budget immediately and starts the approval chain.
4. Open **Procurement** to see status; open a request to see its approval steps.

## Approving a request

1. Open **Procurement** and the request assigned to you.
2. Read the details and the approval timeline. Only the current step can make a decision.
3. Add a comment and click **Approve** or **Reject**; optionally **Escalate to manager**.
4. The requester is notified. Final approval commits the amount to the budget.

## Tenders and bidding

- **Staff:** open **Tenders & bids -> New tender**, fill in the details, save the draft, then **Publish & invite suppliers**. All verified suppliers are invited. Close bidding when the deadline passes.
- **Suppliers:** open **Tenders & bids**, open an invitation, enter your total price, lead time and items, then **Submit sealed bid**. You can submit only once per tender.
- After closing, staff open **Supplier evaluation**, choose the tender and click **Score all bids**.

## AI evaluation and award

- Scores use the 5 Rs (right quality, price, place, time, product) plus compliance and past performance. Weights are configurable in the database.
- The rationale is generated from the scores only. If a hosted LLM is configured, it may phrase the rationale; no supplier names, prices or confidential figures are sent.
- Open an evaluation to see the breakdown. **Award this bid** issues a purchase order; the system never awards automatically.

## Purchase orders and delivery

Open **Purchase orders** to see orders. Open one to see items and delivery records, and use **Partial** or **Mark complete** to update delivery status. Suppliers receive notifications.

## Reports and notifications

- **Reports** shows expenditure by department, budget utilisation, tender counts, supplier rankings, monthly statistics, and five downloadable CSV reports.
- The **Notifications** button in the header shows unread items; click **Open** to go to the related record.

## My profile

Every signed-in user can click their name or avatar in the top-right corner to open **My profile**. The page has two areas:

- **Personal details:** change your full name, email address and phone number. You can upload a JPG, PNG, GIF or WEBP picture (maximum 5 MB) or remove the current one.
- **Change password:** enter your current password, then the new password twice (at least 8 characters).

After saving, your name/email and avatar update throughout the system.

## Users, passwords and audit

- **Administrator:** open **Reports -> Users** to create accounts, change roles/departments, disable accounts or reset a password (temporary password `Temp@12345`).
- **Any user:** click your name or avatar in the header to open **My profile**. There you can edit your name, email and phone number, upload or remove a profile picture, and change your password (current password required).
- **Administrator / Finance:** open **Reports -> Audit log** to see recorded actions. Filter by action or entity (e.g. `supplier`, `tender`).

## Troubleshooting

- **Cannot sign in:** check the email and password, or ask an administrator to reset the account.
- **Insufficient budget message:** choose a different budget or reduce the request total.
- **Blank page/error:** confirm Apache and MySQL are running in XAMPP.
