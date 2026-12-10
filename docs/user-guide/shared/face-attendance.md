---
description: "Set up and use face recognition for time in and time out at a kiosk or in the employee portal."
---

# Face attendance

Face attendance lets employees record time in and time out by looking at a camera instead of tapping a button or using a fingerprint terminal. It uses the same timesheet, attendance request and payroll cut-off rules as every other punch, so a face punch appears with the source `face_kiosk` or `face_portal` in the timesheet log.

Face attendance is optional. Each company enables it and supplies its own face recognition provider credentials. Companies that do not enable it keep using the manual buttons, devices and imports.

## Before you start

- Decide which provider account the company will use. OpenHR PH ships with an AWS Rekognition driver, and other drivers can be added by a developer.
- Have the provider region and access keys ready. The person entering them needs the **Attendance settings** permission.
- Use HTTPS. Browsers only allow camera access on HTTPS or `localhost`.
- Tell employees that their face template is stored by the provider and that captured photos are not kept.

## Enable face recognition for the company

1. Open **Time and Attendance → Attendance → Face Recognition**.
2. Turn on **Enabled**.
3. Choose the **Driver**. The default is **Rekognition**.
4. Enter the **Provider region**, for example `ap-southeast-1`.
5. Enter the **Access key ID** and **Secret access key**. Leave a secret blank when you only want to keep the saved value.
   - If the installation runs on an AWS role, tick **Use the server's default credential chain** instead of entering keys.
   - If your developer has added another driver, the page shows a **Driver credentials (JSON)** box instead. The values are encrypted and passed to that driver.
6. Adjust **Match threshold** if needed. The default `90` is deliberately strict; lower it only if employees are regularly refused in good lighting.
7. Check the **Collection prefix**. Each company gets its own provider collection named `<prefix>_company_<company id>`, so two companies never share face templates.
8. Keep **Require challenge-response** on. Employees will be asked to blink or turn their head before the punch is accepted.
9. Choose **Save & test connection**, then **Save settings** when you are happy with the values.

Credentials are encrypted with the application key and are only used for the current company. The server environment can also hold fallback credentials for installations that share one provider account; company credentials take precedence.

## Enrol an employee from the admin workspace

1. Open **Employees** and open the employee record.
2. Choose **Face ID** from the record actions.
3. Choose **Start camera**, allow camera access, and follow the prompts.
4. The capture is checked and enrolled immediately. The page shows **Face ID active** with the approval date.

Administrators can replace an active Face ID from the same page. Replacing deletes the previous provider face before indexing the new one. **Remove Face ID** stops face punches immediately and asks the employee to enrol again.

Employees without an approved Face ID cannot punch with their face.

## Employee self-enrolment and HR approval

Employees can submit their own Face ID from the portal:

1. Ask the employee to open **My Records → My Face ID** in the portal.
2. The employee starts the camera and follows the prompts.
3. The submission is stored as **Pending approval**. It is not used for punches yet.
4. HR opens **Time and Attendance → Attendance → Face Enrollments**.
5. Review the pending photo, then choose **Approve** or enter a reason and choose **Reject**.

An approved self-enrolment is indexed in the company collection and mirrored to the employee record. A rejected submission shows the reason to the employee, who can try again.

## Punch from the shared kiosk

1. HR opens **Time and Attendance → Attendance → Face Kiosk** on the terminal and leaves the page open.
2. The employee stands in front of the camera and follows the prompts.
3. The kiosk shows a green confirmation with the employee name and the punch time.
4. After a short pause the kiosk is ready for the next employee.

The kiosk records the **next** punch for the recognised employee: a time in when the day has no open punch, otherwise a time out. The usual rules still apply:

- a punch inside the duplicate window is ignored;
- a locked timesheet or a closed payroll period is refused with a clear message;
- separated or archived employees are refused.

Only one person should be in the frame. If the kiosk cannot recognise a face, the employee can use the portal timesheet or ask HR to update the Face ID.

## Punch from the employee portal

1. The employee opens **My Requests → My Timesheet**.
2. Choose **Punch with face**.
3. Follow the prompts. The modal closes and the timesheet reloads with the new punch.

The portal only accepts the signed-in employee's own face. If another employee's face is detected, the punch is refused. Employees without an approved Face ID see a link to **My Face ID** instead.

## Challenge-response prompts

The server chooses two actions for each check, for example:

- **Close your eyes and hold for a moment.**
- **Slowly turn your head to your left and hold.**

The browser captures a few frames for each action and the provider verifies them on the server. This makes a static photo or a replayed video much harder to use. If a prompt is not completed clearly, the check fails safely and the employee can try again.

## Troubleshooting

| Symptom | What to check |
| --- | --- |
| The kiosk says **Face recognition is not enabled** | Open **Face Recognition** settings and turn the feature on. |
| The camera does not start | Use HTTPS or `localhost`, allow camera access in the browser, and close other apps that are using the camera. |
| **No face was detected** | Improve lighting, remove sunglasses or face coverings, and make sure the whole face is visible. |
| **More than one face** | Ask other people to step out of the frame. |
| **Face not recognized** | Re-enrol the employee with a clear, front-facing photo. Check the match threshold with HR. |
| **The provider is busy** or **credentials were rejected** | Check the provider status and the access keys on the Face Recognition settings page, then use **Test connection**. |
| The employee says the punch was already recorded | The duplicate window is protecting against double taps. Wait a moment before trying again. |
| The punch is refused because the period is closed | The payroll cut-off is locked. Reopen the payroll or use an attendance correction instead. |

## Privacy and security

- Captured scan images are checked immediately and are not stored.
- A self-enrolment photo is kept on private storage only until HR approves or rejects it. It is deleted immediately after the decision.
- The provider stores a face template (a mathematical representation), not the original photo.
- Face recognition settings, including provider keys, are encrypted at rest.
- A face punch is written by the same attendance recorder as every other punch, so it appears in the punch ledger and the audit trail.
