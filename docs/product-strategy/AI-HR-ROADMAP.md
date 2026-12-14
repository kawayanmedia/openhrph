# OpenHR PH — AI for HR Roadmap

**Status:** Proposed roadmap. A feature described here is not necessarily implemented.  
**Last updated:** 2026-12-14

## Objective

Introduce practical, safe, provider-independent AI assistance that reduces administrative effort and helps HR professionals understand authorized information.

The initial posture is **AI assistant, not autonomous HR decision-maker**.

## Guiding requirements

- Enforce tenant and user permissions in application services, not prompt instructions.
- Cite source records for answers about policy, regulations, payroll, or statutory requirements; identify effective dates.
- Abstain when sources are missing, outdated, conflicting, or insufficient.
- Never silently write AI output to employee, payroll, compensation, attendance, leave, or compliance records.
- Require a named human decision-maker for consequential decisions.
- Minimize personal data sent to external providers; support configurable providers and private deployments where feasible.
- Log enough to investigate failures without unnecessary retention of sensitive prompt content.
- Provide evaluation, monitoring, rate limits, cost controls, and a kill switch.

## Proposed phases

### Phase 0 — Readiness and controls
- Inventory use cases and classify risk.
- Map sensitive data and processing flows.
- Define provider adapter, configuration, prompt/version management, logging, retention, access, and incident procedures.
- Create synthetic or approved de-identified evaluation data.
- Define feature flags and organization-level opt-in.

**Exit gate:** security, privacy, architecture, and product owners approve the read-only pilot.

### Phase 1 — Read-only HR knowledge assistant
Candidate capabilities:
- Answer questions from organization-approved HR policy documents.
- Explain application navigation and workflows.
- Summarize approved internal guidance.
- Draft routine HR communications for review.

Requirements:
- Retrieve only documents the signed-in user can access.
- Link to document title, section, version, and effective date.
- Distinguish internal policy from law or government guidance.
- Do not infer policy when no approved source exists.

Acceptance criteria:
- Unauthorized documents are never retrieved.
- Material factual answers have traceable sources.
- Unknown or conflicting answers are escalated.
- Users can report inaccurate answers.

### Phase 2 — HR report and analytics assistant
Candidate capabilities:
- Explain existing workforce analytics metrics.
- Answer predefined, read-only questions using approved metrics.
- Summarize selected report results.
- Suggest follow-up questions and data-quality checks.

Requirements:
- Use a controlled analytics service and allowlisted metric catalog.
- Enforce tenant scope and field/row permissions before data reaches the model.
- Prevent arbitrary SQL execution by the model.
- Show metric definitions, filters, date range, and data freshness.
- Suppress small groups where disclosure risk exists.

### Phase 3 — Document and workflow assistance
Candidate capabilities:
- Extract structured fields from uploaded HR documents into a review queue.
- Draft job descriptions, onboarding checklists, training plans, and review templates.
- Prepare workflow recommendations without submitting or approving them.
- Identify missing or inconsistent records.

Requirements:
- Show extracted values beside the original document.
- Require an authorized user to confirm changes.
- Validate files and scan uploads.
- Audit accepted changes and identify AI-assisted fields.

### Phase 4 — Governed decision support
Potential capabilities, subject to separate legal, privacy, bias, and impact review:
- Skills-gap summaries.
- Training recommendations.
- Workforce scenario analysis.
- Explainable staffing and succession-planning indicators.

Do not automate hiring, rejection, promotion, pay, discipline, termination, or other consequential employment decisions. Any decision-support pilot must be advisory, explainable, contestable, tested for disparate impact, and subject to human review.

## Use-case risk posture

| Use case | Initial posture | Required control |
| --- | --- | --- |
| Navigation or approved policy explanation | Lower | Permission-aware retrieval and citations |
| Draft HR email or job description | Moderate | Human review before use |
| Aggregate report summary | Moderate | Tenant scope, metric definitions, disclosure controls |
| Employee document extraction | Elevated | Original-document comparison and confirmation |
| Training suggestion from skills data | Elevated | Explainability, data quality, review and correction |
| Candidate ranking or employment decision | High | Excluded from initial releases; separate impact/legal review |

## Reference architecture

    User interface
        |
        v
    Laravel authorization and tenant context
        |
        v
    AI application service
        |-- Use-case policy and risk checks
        |-- Prompt/template registry
        |-- Permission-aware retrieval adapter
        |-- Allowlisted analytics adapter
        |-- Provider adapter interface
        |-- Output validation and citation assembly
        |
        v
    Configured AI provider

Supporting services: audit events, minimal telemetry, evaluation and feedback, feature flags, quotas, cost controls, and human review queues.

The AI service receives only the minimum context needed. It must not bypass application policies, model scopes, tenant resolution, or permission checks.

## Provider adapter contract

Keep provider SDKs behind an application interface. Support, as appropriate: text generation, structured output, embeddings, capability metadata, timeout/retry policy, token/cost reporting, and provider-specific safety configuration.

Provider selection should be configurable where supported by deployment and data-processing agreements. Never expose provider credentials to browser clients.

## Security and privacy checklist

- [ ] Tenant boundary tests for retrieval, analytics, caching, and jobs.
- [ ] Permission checks for every source document and metric.
- [ ] Data minimization and redaction before external processing.
- [ ] Configurable retention and deletion.
- [ ] No secrets or credentials in prompts or logs.
- [ ] Prompt-injection tests for uploaded and retrieved content.
- [ ] Output validation; model output is untrusted input.
- [ ] Rate limits, budget limits, and abuse monitoring.
- [ ] Provider outage behavior and fallback.
- [ ] Incident response and feature disable switch.
- [ ] Human review for proposed record changes.
- [ ] Documented lawful basis, notices, and vendor agreements before personal-data processing.

## Evaluation

Use a versioned test set with synthetic or approved de-identified cases. Evaluate factual correctness, citation correctness, abstention, unauthorized disclosure, tenant isolation, prompt-injection resistance, harmful/discriminatory output, latency, reliability, and cost.

Every model, prompt, retrieval, or source-index change should trigger regression evaluation.

## Initial backlog

1. AI use-case register and risk classification.
2. Provider adapter interface and configuration.
3. Feature flags, quotas, and audit events.
4. Approved-document ingestion and permission-aware retrieval.
5. Read-only policy assistant UI.
6. Citation display and user feedback.
7. Evaluation harness and synthetic test corpus.
8. Read-only analytics assistant after metric catalog and tenant tests are approved.

## Release gates

No AI feature is production-ready until purpose, data sources, permissions, risk, evaluation, human oversight, monitoring, retention, and rollback are documented.
