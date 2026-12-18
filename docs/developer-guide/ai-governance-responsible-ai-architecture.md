# AI Governance & Responsible AI Architecture for OpenHR PH

**Status:** Proposed architecture and planning document  
**Owner:** Kawayan Media  
**Last reviewed:** 2026-12-18  
**Reference:** Consultation Draft Zero, Implementing Guidelines of DICT-CSC JMC No. 003, s. 2026 (draft dated 11 November 2026)

> **Caution:** The referenced guideline is a consultation draft, not a final legal instrument. This is an engineering proposal, not legal advice or a declaration of compliance. Revalidate requirements against final issuances and applicable laws before government deployment.

## 1. Purpose and scope

Establish a responsible, modular approach to AI in OpenHR PH that protects government and employee data, keeps consequential decisions under authorized human control, and helps agencies document governance. This also anticipates a separate reusable open-source application, Kawayan AI Governance. Until that repository is formally established, the design is an architectural direction rather than a claim that all governance capabilities exist.

In scope: AI-assisted HR policy/document search and summarization; advisory payroll anomaly checks; aggregated workforce analytics; system inventory, risk assessments, approvals, monitoring, incident records, and audit evidence; provider/model abstraction for approved hosted or private models.

Out of scope for autonomous action: hiring/rejection, promotion, discipline, termination, eligibility or other consequential personnel decisions; changing payroll or personnel records without authorized review and approval; treating AI output as authoritative legal, HR, or payroll advice.

## 2. Design principles

1. Human accountability and review for consequential HR/payroll actions.
2. Privacy and security by design, data minimization, and purpose limitation.
3. Agency-configurable data classification, retention, and approval controls.
4. Transparency, AI-output labeling, and source citations where retrieval is used.
5. Traceability of feature, provider/model version, prompt/template version, review, and resulting action, subject to minimization and access controls.
6. No external-provider training on agency data unless expressly authorized under applicable policy, contract, and law.
7. Contextual risk classification; reassess when purpose, data, model, or impact changes.
8. Open-source interoperability and provider portability.

## 3. Proposed logical architecture

- **AI Feature Gateway:** authenticated boundary applying tenant, permissions, purpose, data-classification, and use-case policy.
- **Provider Adapter Interface:** interchangeable adapters for approved APIs, local inference, or agency-hosted models.
- **Policy & Guardrail Service:** allowed use cases, blocked data categories, prompt templates, output validation, rate limits, and review gates.
- **Retrieval Service (optional):** permission-filtered retrieval from agency-approved HR documents; include source references and dates.
- **Human Review Workflow:** approve/reject/edit/escalate, reviewer, rationale, and timestamp; required for consequential actions.
- **AI Governance Registry:** inventory, owner, purpose, users, data categories, provider/model, deployment context, risk tier, safeguards, approval, and review date.
- **Audit & Incident Service:** restricted append-oriented events, incident/near-miss records, investigation, remediation, and reporting.
- **Monitoring:** latency, errors, availability, usage, quality signals, feedback, and drift indicators when applicable.

### Request lifecycle

1. User authenticates and invokes an AI feature.
2. Gateway checks authorization, tenant boundary, purpose, and data classification.
3. Policy layer checks approved feature/provider and human review requirements.
4. Minimize input; redact or exclude sensitive fields where feasible.
5. Call approved provider/model.
6. Validate output; label AI-generated and include source/uncertainty details as appropriate.
7. Route consequential recommendations/actions to human review; never apply without approval.
8. Record governance metadata with access and retention controls.
9. Feed feedback, incidents, and changes into periodic reassessment.

## 4. Risk-tier approach

Use the consultation draft’s risk-tier concepts as a starting point only. The agency must assess and approve each use case. Classification depends on purpose, data, autonomy, users, impact, reversibility, and context—not feature name alone.

- **High risk (candidate examples):** systems materially affecting employment rights or decisions, such as automated recruitment scoring. Proposed safeguards: documented assessment, PIA, relevant fairness/bias assessment, security/vulnerability assessment, strict human oversight, contestation/redress, and deployment approval.
- **Medium risk (candidate examples):** internal summarization, document categorization, workflow support, or reversible decision assistance. Safeguards: supervisory review, disclosure, technical documentation, monitoring, and privacy controls.
- **Low/minimal risk (candidate examples):** public FAQ/search that uses no sensitive data and does not affect consequential decisions. Safeguards: disclosure, standard security, monitoring, and content controls.

Reassess after significant change, model drift, new threat, or change in operational scope.

## 5. Data protection and security

- Enforce tenant isolation and role-based access for every AI request and retrieval.
- Minimize fields sent to models; avoid sending whole personnel/payroll records unnecessarily.
- Treat employee, payroll, health, disciplinary, and other sensitive records as restricted pending agency classification.
- Block public AI tools from receiving restricted agency data by default.
- Configure provider region/residency, retention, subprocessors, and contractual protections according to agency requirements.
- Encrypt in transit and at rest; keep secrets in approved secret storage.
- Redact sensitive data from logs; never log credentials/tokens or unnecessary raw prompts.
- Define retention/deletion schedules for prompts, outputs, embeddings, retrieved content, and evidence.
- Threat model, vulnerability test, and review access before production.
- Document response for harmful outputs, data exposure, model failure, and unauthorized automated actions.

Exact residency and processing rules must be verified against final applicable issuances and agency classification.

## 6. Human oversight and redress

For output that may affect employee rights, compensation, personnel actions, or government services:
- Clearly disclose AI generation and provide explanation/source information when feasible.
- Provide approve, reject, edit, and escalate controls for authorized reviewers.
- Require explicit human approval before record mutation or workflow action.
- Record reviewer, decision, reason, timestamp, and downstream action.
- Provide a route to challenge or correct an AI-assisted result.
- Never use an AI score as the sole basis for a consequential personnel decision.

## 7. AI governance registry and evidence

Registry fields should include:
- unique system/feature ID, name, description, agency/tenant, business and technical owners;
- intended purpose, users, workflow, and prohibited uses;
- data categories/classification and source systems;
- provider, model/version, hosting location, and retention configuration;
- risk tier and assessment rationale;
- PIA, fairness, security assessment, approvals, evidence links/status;
- human oversight and redress controls;
- monitoring metrics, review cadence, incidents/remediation, status, and change history.

## 8. Audit events

Conceptual metadata: event ID and timestamp; agency/tenant; actor and role; AI feature ID; provider/model and prompt-template version; purpose and policy result; data-classification decision; request correlation ID; minimized/redacted input/output references; reviewer decision and rationale; downstream action reference; incident/feedback reference; retention category.

Logs should be access-controlled and tamper-evident where practical. They must not become a secondary store of sensitive employee data.

## 9. Initial OpenHR PH use cases

### AI HR Policy Assistant
Retrieve only approved, permission-filtered policies and circulars. Answer with source citations and document dates; state when sources are absent or ambiguous.

### AI Payroll Auditor
Use authorized aggregate or minimized transaction fields to flag unusual changes, duplicate-like transactions, and unexpected variance. It must not independently compute authoritative statutory obligations, modify payroll, accuse people, or approve payment. Payroll officers investigate findings; capture false-positive feedback and audit metadata.

### Workforce Analytics
Prefer aggregated/de-identified data, suppress small groups, and enforce role-based access. Outputs are planning indicators, not automated employee judgments.

### Document Assistant
Extract, classify, and draft only within permitted access. Preserve sources and require review before official issuance or personnel-record changes.

### Recruitment assistance (later, high scrutiny)
Limit to administrative assistance and structured criteria support. No autonomous ranking, rejection, or decisions. Require separate risk, fairness, privacy, security, legal, and agency review before any pilot.

## 10. Laravel implementation direction

Start as a modular monolith with domain boundaries:
- AI Contracts: provider, policy, audit interfaces.
- AI Gateway: orchestration and authorization.
- AI Providers: adapters; agency-scoped configuration.
- AI Policies: data classes, permitted use cases, templates, validation.
- AI Knowledge: retrieval, document permissions, citations.
- AI Review: queue and decision workflow.
- AI Governance: registry, assessments, approvals, change reviews.
- AI Audit: event ledger, redaction, retention.
- AI Incidents: reporting, triage, remediation, closure.
- AI Monitoring: metrics and periodic review.

Use queues for long jobs, idempotency/correlation IDs, tenant-aware authorization, encrypted provider secrets, and feature flags. AI is optional; core HR/payroll must function when disabled or unavailable.

## 11. Suggested entities

- ai_systems / ai_features
- ai_risk_assessments and ai_assessment_evidence
- ai_approvals
- ai_provider_configs (reference secrets; do not store plain text)
- ai_prompt_templates and version history
- ai_requests (minimized metadata and controlled references)
- ai_review_tasks and ai_review_decisions
- ai_audit_events
- ai_incidents and ai_incident_actions
- ai_feedback
- ai_monitoring_snapshots

Entity design, retention, and access policies need detailed implementation review.

## 12. Phased delivery

### Phase 0 — Architecture and agency readiness
Inventory use cases; document data classification and provider evaluation; establish risk, PIA, security, and oversight templates; validate final applicable requirements.

### Phase 1 — Safe foundation (P0)
Provider abstraction and gateway; registry and configurable risk assessment; data handling controls, feature flags, and audit metadata; architecture documentation.

### Phase 2 — Governance workflows (P1)
PIA/evidence tracking and approvals; human review workflow; incident reporting, monitoring, and redress.

### Phase 3 — Low/medium-impact pilots (P1/P2)
HR policy assistant using approved documents; advisory-only payroll auditor; aggregated workforce analytics; evaluation, testing, user training, and agency pilot feedback.

### Phase 4 — Advanced features (P2+)
Document assistant enhancements. Recruitment assistance only after separate assessment and approvals.

## 13. Acceptance criteria for each AI feature

- Documented purpose, owners, roles, prohibited uses, and risk assessment.
- Approved data sources/classification; tenant/access tests pass.
- Provider and retention settings reviewed.
- AI output disclosed; citations/source information provided when applicable.
- Human approval gate for consequential workflows.
- Audit metadata recorded with redaction and retention controls.
- Security, privacy, and quality tests documented.
- Monitoring, incident handling, feedback, and rollback/disable path exist.
- Feature is optional and core HR/payroll remains unaffected when disabled.
- Agency/legal approval completed as required.

## 14. Proposed GitHub work

1. Publish architecture and policy principles.
2. Create AI system registry and risk assessment foundation.
3. Implement privacy/data handling controls and provider abstraction.
4. Implement audit trail and incident management.
5. Implement human review workflow.
6. Build advisory-only AI Payroll Auditor.
7. Build permission-filtered HR Policy Assistant with citations.
8. Add workforce analytics safeguards.
9. Defer recruitment AI pending high-risk assessment and approvals.

## 15. Reference

Consultation Draft Zero: Implementing Guidelines of DICT-CSC JMC No. 003, s. 2026, dated 11 November 2026 (user-provided consultation draft). Relevant subjects include governance, government data classification, risk tiers, PIA, human oversight, bias assessment, monitoring, and annexed templates. Re-check the official final issuance, applicable laws, agency policies, and counsel/DPO guidance before asserting compliance.
