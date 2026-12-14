# OpenHR PH — AI Governance Framework

**Status:** Proposed product and operational control framework. Obtain qualified legal/privacy review before production processing of personal data.  
**Last updated:** 2026-12-14

## Purpose

Set minimum controls for designing, procuring, deploying, and operating AI features in OpenHR PH. HR data can affect livelihoods and contains sensitive personal information. AI must therefore be transparent, bounded, reviewable, and accountable.

## Core principles

1. **Human accountability:** an authorized person remains responsible for consequential employment decisions.
2. **Purpose limitation:** use AI only for a documented, approved purpose.
3. **Data minimization:** provide only the data necessary for the task.
4. **Authorization first:** existing tenant, role, and record permissions govern AI retrieval and actions.
5. **Transparency:** identify AI-generated content and disclose material limitations.
6. **Traceability:** retain appropriate model, prompt, source, and review records without excessive personal-data retention.
7. **Contestability:** provide a route to correct inaccurate source data or challenge an AI-assisted recommendation.
8. **Security:** treat prompts, retrieved documents, and model output as untrusted input.
9. **Fairness:** test for disparate impact and avoid unsupported inferences about individuals.
10. **Reversibility:** AI-assisted changes must be reviewable and reversible through normal controls.

## Prohibited or restricted initial uses

The initial AI release must not autonomously:
- hire, reject, rank, or shortlist candidates;
- determine promotion, demotion, compensation, discipline, or termination;
- decide eligibility for benefits, leave, or statutory entitlements;
- alter payroll results or statutory tables;
- make final performance ratings;
- infer protected or sensitive traits;
- monitor employees covertly or disproportionately.

Any future decision-support use in these areas requires a separate impact assessment, legal review, documented human oversight, and executive approval. Some uses may remain unsuitable even with safeguards.

## Risk tiers

| Tier | Examples | Minimum controls |
| --- | --- | --- |
| Tier 1 — Administrative assistance | Navigation help, formatting, generic drafting | AI label, data minimization, user review |
| Tier 2 — Knowledge and reporting | Policy Q&A, aggregate report summaries | Permission-aware sources, citations, tenant tests, abstention |
| Tier 3 — Employee-data assistance | Document extraction, training suggestions | Data minimization, source comparison, human confirmation, audit, privacy assessment |
| Tier 4 — Consequential decision support | Candidate ranking, promotion or termination recommendations | Excluded from initial scope; separate impact/legal review and approval |

## Governance roles

| Role | Accountability |
| --- | --- |
| Product owner | Approved purpose, user need, acceptance criteria, release decision |
| Engineering owner | Secure implementation, authorization, testing, monitoring, rollback |
| Data/privacy lead or designated reviewer | Data inventory, lawful basis, notices, retention, processor review, rights handling |
| HR subject-matter reviewer | HR correctness, policy sources, workflow fit |
| Security owner | Threat model, access control, incident response, provider review |
| Human decision owner | Reviews and owns consequential decisions; records rationale where required |

One person may hold multiple roles in a small deployment, but responsibilities must remain explicit.

## Data and provider controls

Before enabling a provider:
- document data categories and processing purpose;
- identify hosting location, subprocessors, retention, and training-use terms;
- review contractual and security commitments;
- confirm lawful basis and required notices/agreements;
- configure secrets server-side;
- minimize or redact identifiers and sensitive fields;
- define retention and deletion behavior;
- assess cross-border data transfers where relevant;
- provide organization-level opt-in and disable controls.

Do not assume a provider's default privacy settings meet the organization's obligations.

## Retrieval and tenant isolation

- Resolve tenant context from the authenticated application session.
- Check access to each source record before retrieval.
- Never rely on prompt instructions to enforce permissions.
- Include tenant identity in cache keys and background-job context.
- Prevent cross-tenant vector search, logs, and analytics.
- Treat uploaded and retrieved content as untrusted; defend against prompt injection.
- Test deliberate attempts to retrieve another employee's or company's information.

## Human review and action controls

AI may prepare a draft or proposed change. It must not silently persist consequential changes.

1. Show the original source and proposed value.
2. Explain uncertainty and missing evidence.
3. Identify the AI-assisted nature of the suggestion.
4. Require an authorized user to confirm.
5. Validate the value using ordinary application rules.
6. Record who accepted or rejected it and when.
7. Preserve normal correction and rollback paths.

Approval must not be a meaningless one-click ritual. The reviewer needs enough information and authority to decide independently.

## Audit and monitoring

Record, as appropriate and proportionate: feature/use-case identifier; tenant and actor; provider/model; prompt version; source document or metric identifiers and versions; timestamp and outcome; human reviewer/action; feedback or incident reference.

Avoid storing full prompts or outputs containing personal data unless necessary and approved. Apply access controls and retention schedules to AI audit data.

Monitor quality, unauthorized disclosure, error rates, user corrections, latency, provider failures, and cost. Establish thresholds that disable a feature when safety or quality degrades.

## Incident response

AI incidents may include cross-tenant disclosure, fabricated legal/payroll guidance, discriminatory output, prompt injection, unauthorized record changes, provider compromise, or unexpected retention.

1. Disable or isolate the affected feature.
2. Preserve necessary evidence securely.
3. Assess affected tenants and data.
4. Notify the appropriate internal owner and follow applicable notification duties.
5. Correct or reverse affected records where possible.
6. Document root cause and remediation.
7. Require regression tests before re-enablement.

## Release checklist

- [ ] Purpose and owner documented.
- [ ] Risk tier assigned.
- [ ] Data inventory and flow diagram completed.
- [ ] Lawful basis, notices, and agreements reviewed.
- [ ] Provider and subprocessor assessment completed.
- [ ] Tenant and permission tests passed.
- [ ] Prompt-injection and output-validation tests passed.
- [ ] Evaluation results meet release thresholds.
- [ ] Human review and correction path defined.
- [ ] Logging, retention, monitoring, and kill switch configured.
- [ ] Support and incident procedures documented.
- [ ] Rollback plan tested.

## Philippine legal and regulatory review

Before production use, obtain qualified review of applicable Philippine requirements, including the Data Privacy Act of 2012 and its implementing rules, National Privacy Commission issuances, labor and employment requirements, and relevant rules for government agencies. This document is an engineering governance baseline, not legal advice or a declaration of compliance.

For statutory HR/payroll content, maintain authoritative source records and effective-dated rule versions through the existing compliance process. AI-generated explanations must not replace approved rules or professional review.
