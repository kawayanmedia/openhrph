# OpenHR PH — HR Technology Vision 2027

**Status:** Strategic proposal  
**Steward:** Kawayan Media  
**Last updated:** 2026-12-14

## Executive vision

OpenHR PH aims to evolve from a Philippine-focused HRIS and payroll platform into an open-source, modular Human Resource Management Platform that helps organizations administer people, understand their workforce, develop talent, and make better-informed HR decisions.

**Product direction: From employee administration to intelligent workforce management.**

This is an evolution, not a replacement, of the existing foundation: employee records, attendance, leave, payroll, statutory compliance, government HR workflows, private-sector employment processes, and employee self-service remain essential.

AI should augment HR professionals. It must not become an unaccountable decision-maker for hiring, promotion, compensation, discipline, or termination.

## Strategic context

The People Matters TechHR Singapore 2027 brochure frames the future of work around four themes:

1. **The New Blueprint:** redesigning work for human–AI teams.
2. **The Human Premium:** emphasizing judgment, creativity, problem-solving, trust, and leadership.
3. **The Value Mandate:** connecting HR activity to measurable organizational outcomes.
4. **The AI Governance Advantage:** building trust, accountability, and oversight when AI influences work.

These themes are strategic inspiration. They do not imply conference endorsement of OpenHR PH or that proposed capabilities are already implemented.

## Product principles

### Reliable HR foundations first
Payroll correctness, statutory rule traceability, data integrity, tenant isolation, auditability, security, and operational reliability take precedence over novelty.

### Philippine-first, extensible by design
Prioritize Philippine public- and private-sector workflows, including applicable SSS, PhilHealth, Pag-IBIG, GSIS, BIR, CSC, DOLE, and wage-order requirements. Regulatory content must be verified against authoritative sources, versioned, effective-dated, and reviewed before production use.

Keep country- and sector-specific rules behind clear jurisdiction and sector boundaries.

### Modular adoption
Organizations should be able to adopt core HR and payroll first, then enable talent, learning, analytics, compliance, and AI capabilities as their needs and readiness grow.

### Human-centered automation
Automate repetitive administration and surface useful evidence. Preserve human review for consequential employment decisions and provide a way to challenge or correct inaccurate data.

### Open ecosystem
Kawayan Media stewards the project and technical direction. Independent developers, software companies, HR practitioners, consultants, and implementation partners should be able to contribute, customize, host, integrate, and provide services around OpenHR PH, subject to the license and contribution policies.

### Provider independence
AI, messaging, storage, analytics, and integration capabilities should use replaceable adapters where practical. Avoid making the core product dependent on a single commercial provider.

## Product capability model

| Layer | Purpose | Capability examples |
| --- | --- | --- |
| HRIS and payroll foundation | Trusted operational records and HR processes | People, organization, attendance, leave, payroll, statutory tables, employee portal, government and private workflows |
| HR intelligence | Turn operational records into management information | Workforce metrics, trends, compliance exposure, skills and training insights, planning reports |
| AI-assisted HR | Reduce repetitive work and improve access to information | Policy Q&A, report explanations, document extraction, draft generation, natural-language analytics |
| Governance and ecosystem | Make the platform safe, extensible, sustainable | Permissions, audit trails, human approvals, provider adapters, APIs, extension points, partner enablement |

## Target users and value

- **Small and medium employers:** accessible HR administration and payroll.
- **HR teams:** less time locating information and preparing routine reports.
- **Finance and payroll teams:** traceable inputs, calculations, approvals, and statutory working papers.
- **Government HR offices:** sector-specific personnel administration and auditable workflows.
- **Employees:** access to records, payslips, requests, training, and performance information.
- **Implementers and developers:** documented extension points and an open services ecosystem.

## Differentiation

OpenHR PH should compete on Philippine HR and payroll domain knowledge; support for private and government HR processes; transparent open-source software; modular adoption; traceable compliance sources and effective-dated rules; responsible AI with human accountability; and an ecosystem that welcomes third-party implementation.

## Measures of progress

Establish baselines before setting numerical targets.

| Area | Example measure |
| --- | --- |
| Reliability | Payroll regression rate; critical defect frequency; backup-restore test success |
| Adoption | Active organizations, HR users, and employee self-service usage |
| Efficiency | Time to complete recurring HR reports and workflows |
| Data quality | Completeness and correction rates for key records |
| Compliance | Active statutory rules with verified sources, dates, and reviews |
| Analytics | Workforce report usage and documented management actions |
| AI quality | Grounded answer rate, human correction rate, unsafe-response rate |
| Ecosystem | External contributors, integrations, partners, maintained extensions |

## Non-goals and guardrails

- Do not replace payroll correctness work with speculative AI features.
- Do not present AI-generated legal or payroll interpretations as authoritative advice.
- Do not let AI directly change payroll, employee status, compensation, or statutory configuration without validated application rules and authorized human approval.
- Do not train models on customer employee data without a clear lawful basis, product controls, and appropriate agreements.
- Do not expose cross-company data through analytics, search, prompts, caches, logs, or exports.
- Do not claim compliance certification or regulatory approval without evidence.

## Strategic sequencing

1. Protect and document the existing HRIS/payroll foundation.
2. Improve data quality, report definitions, and analytics usability.
3. Introduce read-only, source-grounded AI assistance.
4. Add governed workflow assistance with explicit human approvals.
5. Expand skills, talent, and workforce planning based on validated demand.
6. Grow the open ecosystem through documentation, APIs, contribution pathways, and implementation partners.

## Decision rule

Proceed with a feature when it solves a validated user problem, has an accountable owner, can be delivered without weakening payroll or data safety, and has measurable acceptance criteria. AI features additionally require a risk assessment, data-flow review, human-oversight design, and evaluation plan.
