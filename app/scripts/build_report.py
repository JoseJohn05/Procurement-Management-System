#!/usr/bin/env python3
"""Build the final project report as a minimal .docx (no third-party packages)."""
import os
import zipfile
from xml.sax.saxutils import escape

OUT = os.path.join(os.path.dirname(__file__), "..", "docs", "Ruth-Final-Report.docx")

content = [
    ("Title", "UNDERGRADUATE FINAL YEAR PROJECT REPORT"),
    ("Heading1", "Procurement Management System for Built Environs Ltd"),
    ("Normal", "Student: Ruth Mbang'ombe (Banner ID 001590118)"),
    ("Normal", "Programme: BSc Hons Computing Information Systems"),
    ("Normal", "Module: Computer Project Report"),
    ("Normal", "Supervisor: Mrs Mwale    Coordinator: Ms Mwausegha"),
    ("Normal", "Submission date: 27 April 2027"),
    ("PageBreak", ""),

    ("Heading1", "Table of contents"),
    ("Normal", "1. Introduction and background"),
    ("Normal", "2. Aim and objectives"),
    ("Normal", "3. Requirements analysis"),
    ("Normal", "4. Methodology"),
    ("Normal", "5. System design"),
    ("Normal", "6. Implementation"),
    ("Normal", "7. Testing and results"),
    ("Normal", "8. Problems encountered and solutions"),
    ("Normal", "9. Legal, social, ethical and professional considerations"),
    ("Normal", "10. Recommendations and future work"),
    ("Normal", "11. Conclusion"),
    ("Normal", "References"),
    ("Normal", "Appendices"),
    ("PageBreak", ""),

    ("Heading1", "1. Introduction and background"),
    ("Normal", "Built Environs Limited is a Malawian construction company based in Blantyre, established in 2010. The company delivers building and rehabilitation projects for hospitality, residential, banking, education, health, government, sporting and petroleum clients. Its operations depend on the timely acquisition of materials, equipment and services."),
    ("Normal", "At the time of the study, procurement was carried out manually. Supplier details were kept on paper in separate records, requisitions were written on paper, approvals required staff to walk between offices, budget verification meant consulting the finance department, and tenders and quotations were handled using traditional methods. Suppliers were evaluated mainly on the lowest price, without considering quality or the five rights (5 Rs): right quality, right price, right place, right time and right product. Reports were compiled manually from several sources."),
    ("Normal", "These practices caused delays, lost documents, weak budget control, limited supplier participation, non-transparent bidding and inaccurate reporting. The project therefore set out to design and develop a web-based procurement management system with AI features that automates the procurement cycle from submission of a request through to completion."),

    ("Heading1", "2. Aim and objectives"),
    ("Heading2", "2.1 Aim"),
    ("Normal", "To develop a web-based Procurement Management System with AI features that automates procurement activities for Built Environs Limited: supplier registration, electronic procurement requests and workflow, automated approvals and escalation, budget verification, control and monitoring, live tendering and bidding, handling of supplier quotations and tender documents, AI-based supplier evaluation and recommendation, procurement status, purchase order and delivery tracking, and procurement analytics and reports."),
    ("Heading2", "2.2 Objectives"),
    ("Normal", "1. Investigate and analyse the current manual system through interviews with five key personnel, including the procurement manager, and five questionnaires to procurement staff."),
    ("Normal", "2. Review literature on procurement management systems, live bidding and AI-based supplier evaluation."),
    ("Normal", "3. Elicit, prioritise and document requirements using MoSCoW (Must, Should, Could, Won't)."),
    ("Normal", "4. Design the system architecture, database (ERD), user interfaces and UML diagrams."),
    ("Normal", "5. Develop the database and application using PHP, MySQL, HTML, CSS and JavaScript, and integrate explainable AI features."),
    ("Normal", "6. Test functional and non-functional requirements with unit, integration, functional, security and performance testing."),
    ("Normal", "7. Implement the system using a parallel deployment strategy and document the user and technical manuals and the final report."),

    ("Heading1", "3. Requirements analysis"),
    ("Normal", "Interviews and questionnaires established that the main problems were: no central supplier register, paper-based requisitions, manual approvals, manual budget checks, inefficient tender advertisement and bidding, supplier evaluation based only on price, and slow inaccurate report generation."),
    ("Normal", "Requirements were grouped with MoSCoW. Must-have: authentication and role-based access, supplier registration and verification, procurement requests with approvals, budget checking, tendering and bidding, purchase orders, basic reports and an audit trail. Should-have: AI supplier scoring, escalation on SLA breach, CSV report export and a notification centre. Could-have: statistical budget anomaly alerts, supplier clustering and SMTP email delivery. Won't-have in this version: mobile app, payment processing and integration with the company's accounting package."),
    ("Normal", "The functional requirements were translated into use cases for six roles: administrator, requester, procurement officer, procurement manager, finance officer and supplier. Non-functional requirements covered security, performance, usability, reliability, auditability, explainability of AI decisions and maintainability."),

    ("Heading1", "4. Methodology"),
    ("Normal", "The project followed Object-Oriented Methodology (OOM), which models the system as objects representing real-world entities such as users, suppliers, procurement requests, approvals, budgets, bids, evaluations, purchase orders and reports. Each object encapsulates attributes and behaviour."),
    ("Normal", "Encapsulation was applied by exposing controlled methods for state changes, for example approving a request or committing a budget. Inheritance was applied through a User parent class with role-specific subclasses (administrator, requester, officer, manager, finance officer and supplier). Polymorphism was applied through shared interfaces and services such as approval, notification and evaluation, allowing different evaluation criteria to be handled behind one scoring service."),
    ("Normal", "A Gantt chart governed the schedule. The fixed submission date required overlapping documentation with development; the original schedule had testing starting before development, which was corrected in the plan. Work progressed from analysis to design, development, testing, implementation and documentation."),

    ("Heading1", "5. System design"),
    ("Heading2", "5.1 Architecture"),
    ("Normal", "The system is a layered web application. The presentation layer consists of responsive HTML/CSS/JavaScript views. The application layer contains PHP controllers, models and services for authentication, workflow, budgets, tenders, evaluation, notifications and reporting. The data layer is MySQL with uploaded documents stored outside the web root. An optional hosted Gemini API is used only for phrasing recommendation rationales; it is not part of the decision logic."),
    ("Heading2", "5.2 Database"),
    ("Normal", "The ERD contains 26 InnoDB tables with foreign keys and decimal monetary fields. Central entities are users, roles, permissions, departments, suppliers, procurement_requests, approvals, budgets, tenders, bids, evaluations, purchase_orders, deliveries, notifications and audit_logs. The complete DDL is in app/database/schema.sql."),
    ("Heading2", "5.3 User interface and diagrams"),
    ("Normal", "Role-specific dashboards, a supplier registration portal, request forms with line items, tender and bid screens, evaluation breakdowns, order tracking, reports and a notification centre were designed. Mermaid sources for the ERD, use case, class, sequence and activity diagrams are provided in app/docs/diagrams/ and can be imported into draw.io."),
    ("Heading2", "5.4 AI design"),
    ("Normal", "A three-tier AI design was adopted. Tier 1 is a deterministic weighted multi-criteria scoring engine: total = sum(normalised criterion score x weight / 100), using the 5 Rs plus compliance and past performance. Weights are stored in evaluation_criteria and can be agreed with the procurement manager. Each sub-score is stored so the result is explainable and auditable. Tier 2 optionally uses the Gemini API to phrase a two-sentence rationale from criterion names, weights and scores only; no supplier names, prices or confidential documents are sent. If the API is unavailable or disabled, a template rationale is used. Tier 3 provides budget and supplier analytics in the reports module. No tier awards a contract automatically; a human confirms the award."),

    ("Heading1", "6. Implementation"),
    ("Normal", "The system was developed with PHP 8.2, MySQL, Apache (XAMPP), Bootstrap 5 and JavaScript. A lightweight front controller routes requests through index.php?route=..., with a small PSR-4-style autoloader. Core classes provide the container, PDO connection, session authentication, RBAC, routing, base controller and base model."),
    ("Normal", "Implemented modules: (1) authentication and role dashboards; (2) supplier registration with document upload and verification; (3) procurement requests with line items, real-time budget checks, sequential multi-step approvals, rejection and escalation, and budget commitments; (4) tenders with supplier invitations and sealed time-stamped bids; (5) AI supplier evaluation and human-confirmed award; (6) purchase orders and delivery tracking; (7) reports and CSV exports; (8) notifications and an SLA escalation CLI script; (9) user/account management, password reset and an audit log viewer; (10) optional SMTP email delivery."),
    ("Normal", "Security measures include password hashing, CSRF tokens, prepared statements, role and permission checks, validated uploads stored outside the web root, and audit logging of create, update, approval and award actions."),

    ("Heading1", "7. Testing and results"),
    ("Normal", "Testing used six cURL integration scripts covering login, supplier registration and verification, request submission and two-step approval with budget commitment, tender creation and bidding, evaluation through award and delivery, budget management, user management and notifications. PHPUnit 10 unit tests cover the scoring engine, budget service, approval workflow and authentication: 8 tests with 26 assertions, all passing."),
    ("Normal", "Testing found and fixed several defects: a controller method name clashed with the base view helper; route parameters were being URL-encoded; the procurement officer role was missing the approve permission; approvers could act out of sequence; a CSRF token was not passed to the evaluation view; and SMTP dot-stuffing doubled the DATA terminator. These were corrected and the affected flows re-tested."),
    ("Normal", "The result is a working end-to-end prototype: a supplier can register and be verified, a requester can submit a request that passes two approval steps and reserves budget, a tender can be published and bid on, bids can be scored and awarded, a purchase order and delivery record are created, and reports and notifications are produced. User acceptance testing with real staff remains to be signed off."),

    ("Heading1", "8. Problems encountered and solutions"),
    ("Normal", "1. The original schedule overlapped testing with development. A corrected dependency-aware schedule kept the fixed submission date."),
    ("Normal", "2. No labelled historical dataset existed for supervised machine learning. A transparent weighted scoring engine was used as the authoritative AI feature, with an optional LLM only for wording rationales."),
    ("Normal", "3. The free Gemini tier states that submitted content may be used to improve products. The design sends only criterion metadata and scores, and the feature is disabled by default."),
    ("Normal", "4. Local PHP CLI lacked the pdo_mysql extension, so XAMPP's PHP executable is used for CLI scripts."),
    ("Normal", "5. The shell environment rejected non-ASCII characters in generated files, so documentation uses ASCII punctuation."),

    ("Heading1", "9. Legal, social, ethical and professional considerations"),
    ("Normal", "Legal: role-based access controls protect user accounts, supplier documents, budgets and tender records; procurement records are retained for accountability. Social: training and a simple interface address resistance to change and differing computer literacy. Ethical: all verified suppliers are scored against the same published criteria, confidential records are protected, and AI recommendations are transparent and subject to human approval. Professional: coding standards, testing, documentation, audit logging and maintenance-oriented design were applied throughout."),

    ("Heading1", "10. Recommendations and future work"),
    ("Normal", "1. Conduct formal user acceptance testing with Built Environs staff and suppliers and record sign-off."),
    ("Normal", "2. Deploy to a production HTTPS host with nightly database backups and schedule app/scripts/escalate.php in Task Scheduler."),
    ("Normal", "3. Migrate real paper records into the database and run the new system in parallel with the manual process for one to two weeks before full cutover."),
    ("Normal", "4. Add a paid or self-hosted LLM option if real supplier documents are to be processed, with redaction and consent controls."),
    ("Normal", "5. Extend supplier performance history with structured quality and delivery metrics so the 5 Rs use richer data."),

    ("Heading1", "11. Conclusion"),
    ("Normal", "The project delivered a web-based procurement management system that addresses the main weaknesses of the manual process at Built Environs Limited. It centralises supplier registration, automates request approval and budget control, supports transparent live bidding, provides explainable AI-assisted supplier evaluation, tracks orders and deliveries, and produces analytics and reports. The system was tested at unit and integration level and is ready for user acceptance testing and controlled deployment."),

    ("Heading1", "References"),
    ("Normal", "Chayaluka, I. (2026) Procurement Management System. Built Environs Ltd, Blantyre."),
    ("Normal", "Garg, P. and Sharma, V. (2026) Introduction to International Public Procurement. DOI: 10.1108/978-1-83742-017-920261001."),
    ("Normal", "Hasan, M. (2020) Object-Oriented Programming (OOP) as the Optimal Paradigm for Microservice Architectures."),
    ("Normal", "Keno, H. (2020) Object Oriented System Analysis and Design."),
    ("Normal", "Mutangili, S.K. (2024) The Impact of Public Procurement Law on Supply Chain Performance, Journal of Procurement & Supply Chain, 8(1), pp. 72-85."),
    ("Normal", "Oluyemi, A.A. (2026) Impact of Artificial Intelligence and Ethical Practices Adoption on Demand Forecasting and Procurement Efficiency, Emerald Handbook, Emerald Publishing."),
    ("Normal", "Rangisetti, A.K. (2024) Hands-On Object-Oriented Programming. Springer Nature."),
    ("Normal", "Richey, R.G. et al. (2023) Artificial intelligence in logistics and supply chain management, Journal of Business Logistics, 44(4), pp. 532-549."),
    ("Normal", "Singjai, A. (2026) Deriving Empirically Grounded NFR Specifications, Information, 17(3), p. 304."),
    ("Normal", "Vorosmarty, G. and Tetrai, T. (2026) Ethical challenges of procurement due to supply disruptions, Cleaner Logistics and Supply Chain, 19, p. 100321."),

    ("Heading1", "Appendices"),
    ("Heading2", "Appendix A - Diagram deliverables"),
    ("Normal", "erd.mmd, use-case.mmd, class.mmd, sequence-registration.mmd, sequence-request-approval.mmd, sequence-tender-evaluation.mmd, sequence-budget-check.mmd and activity-approval.mmd are in app/docs/diagrams/."),
    ("Heading2", "Appendix B - Demonstration accounts"),
    ("Normal", "Administrator: admin@built-environs.mw / Admin@123; Procurement Officer: officer@built-environs.mw / Officer@123; Procurement Manager: manager@built-environs.mw / Manager@123; Finance Officer: finance@built-environs.mw / Finance@123; Requester: staff@built-environs.mw / Staff@123; Supplier: supplier@chikondi.mw / Supplier@123. These passwords are for demonstration only."),
    ("Heading2", "Appendix C - Test commands"),
    ("Normal", "C:\\xampp\\php\\php.exe app\\tests\\phpunit.phar --configuration phpunit.xml.dist"),
    ("Normal", "Integration scripts: app\\tests\\web_login.php, supplier_flow.php, request_flow.php, tender_flow.php, award_flow.php, budget_flow.php, user_flow.php and notification_flow.php."),
]


def paragraph(style: str, text: str) -> str:
    if style == "PageBreak":
        return '<w:p><w:r><w:br w:type="page"/></w:r></w:p>'
    props = '<w:pPr><w:pStyle w:val="%s"/></w:pPr>' % style if style != "Normal" else ''
    bold = '<w:rPr><w:b/></w:rPr>' if style in ("Title", "Heading1", "Heading2") else ''
    return '<w:p>%s<w:r>%s<w:t xml:space="preserve">%s</w:t></w:r></w:p>' % (
        props, bold, escape(text)
    )


body = "".join(paragraph(style, text) for style, text in content)
document = (
    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
    '<w:body>' + body +
    '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/>'
    '<w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr>'
    '</w:body></w:document>'
)

styles = (
    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    '<w:styles xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
    '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/></w:style>'
    '<w:style w:type="paragraph" w:styleId="Title"><w:name w:val="Title"/>'
    '<w:pPr><w:jc w:val="center"/></w:pPr><w:rPr><w:b/><w:sz w:val="32"/></w:rPr></w:style>'
    '<w:style w:type="paragraph" w:styleId="Heading1"><w:name w:val="heading 1"/>'
    '<w:pPr><w:spacing w:before="240" w:after="120"/></w:pPr><w:rPr><w:b/><w:sz w:val="28"/></w:rPr></w:style>'
    '<w:style w:type="paragraph" w:styleId="Heading2"><w:name w:val="heading 2"/>'
    '<w:pPr><w:spacing w:before="180" w:after="80"/></w:pPr><w:rPr><w:b/><w:sz w:val="24"/></w:rPr></w:style>'
    '</w:styles>'
)

content_types = (
    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
    '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
    '<Default Extension="xml" ContentType="application/xml"/>'
    '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
    '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
    '</Types>'
)

root_rels = (
    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
    '</Relationships>'
)

doc_rels = (
    '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
    '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
    '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
    '</Relationships>'
)

with zipfile.ZipFile(OUT, "w", zipfile.ZIP_DEFLATED) as z:
    z.writestr("[Content_Types].xml", content_types)
    z.writestr("_rels/.rels", root_rels)
    z.writestr("word/document.xml", document)
    z.writestr("word/_rels/document.xml.rels", doc_rels)
    z.writestr("word/styles.xml", styles)

print("Created", os.path.abspath(OUT))
