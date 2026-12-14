# OpenHR PH — Open Ecosystem Strategy

**Status:** Strategic proposal  
**Steward:** Kawayan Media  
**Last updated:** 2026-12-14

## Vision

Build an open ecosystem in which organizations can use OpenHR PH and independent developers, software companies, HR consultants, accountants, and implementation partners can contribute, extend, deploy, customize, integrate, and provide professional services.

Kawayan Media's role is project steward and technology maintainer—not an exclusive implementation vendor.

## Ecosystem participants

| Participant | Potential contribution |
| --- | --- |
| Kawayan Media | Core maintenance, release coordination, security response, roadmap stewardship, documentation |
| Independent developers | Bug fixes, features, translations, integrations, extensions |
| Software companies and system integrators | Installation, migration, customization, hosting, support, training |
| HR practitioners and consultants | Workflow validation, policy templates, domain feedback, training |
| Accountants and payroll specialists | Payroll process feedback, reconciliation scenarios, statutory working-paper review |
| Employers and government users | Requirements, usability feedback, pilot validation, issue reporting |
| Education and research partners | Research, skills frameworks, evaluation, student contributions |

Participation does not imply endorsement, certification, or an exclusive commercial relationship.

## Project structure

Maintain a clear distinction between:

- **Upstream project:** source code, shared roadmap, issue tracking, contribution standards, releases, and security policy.
- **Partner services:** implementation, hosting, customization, migration, support, integrations, and training offered independently.
- **Optional extensions:** integrations or modules maintained by Kawayan Media or third parties, with documented compatibility expectations.

The repository license governs reuse. Partners must comply with the license, preserve required notices, and avoid implying that their services are official unless authorized.

## Governance model

### Project stewardship

Kawayan Media is responsible for maintaining the canonical repository; publishing roadmap and release notes; reviewing architecture and security-sensitive changes; coordinating maintainers and triage; publishing supported versions and deprecation notices; and maintaining contribution and security processes.

### Community participation

Community members can report bugs and propose features, submit pull requests, maintain integrations or extensions, contribute documentation and translations, and share implementation lessons without exposing customer data.

### Decision transparency

Use public issues and pull requests for routine product decisions. Document rationale for major architectural or roadmap decisions. Security-sensitive discussions may use the private disclosure process in the repository security policy.

## Partner enablement

Build partner readiness through:
1. installation and deployment documentation;
2. migration templates and data-import guidance;
3. configuration and customization guidance;
4. API and integration documentation;
5. extension points and compatibility policy;
6. administrator and end-user training material;
7. upgrade, backup, and support runbooks;
8. a partner directory with transparent criteria when demand justifies it.

Do not describe a company as a certified partner unless a formal, published certification program exists.

## Technical ecosystem priorities

- Stable, documented APIs and integration events.
- Tenant-safe extension points.
- Versioned configuration and statutory rule interfaces.
- Import/export formats with validation and auditability.
- Documented payroll engine interfaces and parity tests.
- Integration examples and a sandbox/demo environment.
- Clear compatibility and deprecation policy.
- Security review expectations for extensions handling employee data.

Third-party code must not bypass tenant scoping, permissions, payroll validation, or audit requirements.

## Sustainability

Potential models include paid implementation and customization; managed hosting and operations; migration and data-cleanup services; training and support contracts; paid integrations or optional extensions where license-compatible; and sponsorships or grants with transparent governance.

The open-source project should remain usable without requiring a paid Kawayan Media service. Commercial services should add convenience, expertise, or operational responsibility rather than artificially withholding essential functionality.

## Community health measures

Track external and repeat contributors; issue response and pull-request review time; release and security response time; maintained integrations and extensions; independent implementation partners; successful deployments and upgrades; documentation completeness; and user feedback.

Avoid optimizing for stars or downloads alone.

## First 12-month actions

### Foundation
- Publish project vision, roadmap, support policy, and governance contacts.
- Review contribution, code of conduct, security, and license documentation.
- Identify stable extension and integration boundaries.
- Add architecture decision records for major changes.

### Enablement
- Publish partner implementation guide and deployment checklist.
- Provide repeatable demo and test data.
- Document data migration and payroll reconciliation procedures.
- Create API examples and integration test fixtures.

### Community
- Invite HR practitioners and developers to review specific workflows.
- Hold structured feedback sessions with private-sector and government users.
- Publish release notes and a public roadmap.
- Highlight independent contributions and case studies with permission.

### Sustainability
- Pilot partner onboarding with independent implementers.
- Publish clear service-provider and support boundaries.
- Explore sponsorship or grant support without compromising project independence.

## Risks and mitigations

| Risk | Mitigation |
| --- | --- |
| Fragmented forks | Clear upstream contribution path and compatibility policy |
| Unsafe third-party extensions | Permission boundaries, security guidance, review and disclosure |
| Confusion about official support | Distinguish project maintenance from partner services |
| Dependence on one maintainer | Shared maintainership, documentation, release process |
| Unfunded maintenance | Transparent sponsorship and service revenue strategy |
| Regulatory errors in forks | Versioned sources, review process, release notes |

## Success definition

A healthy OpenHR PH ecosystem exists when organizations can choose their implementer, developers can contribute without becoming Kawayan Media customers, and the upstream project remains secure, coherent, documented, and sustainable.
