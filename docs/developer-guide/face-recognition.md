---
description: "Architecture, driver contract, data model, and extension points for face-based time and attendance."
---

# Face recognition

Face recognition is an optional attendance channel. It turns a captured face into a normal punch through `TimesheetLogRecorder`, so the debounce window, period locks, punch ledger, timesheet mirroring and audit trail are identical to portal, device and API punches.

## Components

| Class | Responsibility |
| --- | --- |
| `app/Services/FaceRecognition/FaceRecognitionManager.php` | Resolves the active company's settings, credentials, collection and driver. Scoped for Octane. |
| `app/Services/FaceRecognition/Contracts/FaceRecognitionDriver.php` | Driver contract: `ensureCollection`, `enroll`, `search`, `delete`, `verifyLiveness`. |
| `app/Services/FaceRecognition/RekognitionDriver.php` | AWS Rekognition implementation. |
| `app/Services/FaceRecognition/LivenessEvaluator.php` | Pure evaluator for blink and head-turn frames from `DetectFaces` output. |
| `app/Services/FaceRecognition/ImageNormalizer.php` | Validates data URLs, caps dimensions, strips metadata and re-encodes JPEG with GD. |
| `app/Services/FaceRecognition/ChallengeService.php` | HMAC-signed, single-use challenge tokens with a cache nonce. |
| `app/Services/Attendance/FaceEnrollmentService.php` | Admin enrolment, self-enrolment, approval, rejection and revocation. |
| `app/Services/Attendance/FaceAttendanceService.php` | Matches a face, validates the approved profile and records the punch. |
| `resources/js/face-capture.js` | Alpine camera component: challenge prompts, frame capture, submission. |
| `resources/views/components/face-capture.blade.php` | Reusable camera panel shared by the kiosk, enrolment pages and portal modal. |

## Data model

### `company_face_recognition_settings`

One row per company. `credentials` uses an `encrypted:array` cast and is hidden from serialization. The remaining columns are the switch, driver, region, default-credential flag, collection prefix, match threshold, liveness switch and driver options.

### `employee_face_profiles`

One row per employee. Statuses are `pending`, `approved`, `rejected` and `revoked`. Only approved profiles are matched at punch time. `face_id` is mirrored to `employees.face_image_uuid` while approved. `pending_image_path` points at a private-disk capture that is deleted on approval, rejection or revocation.

## Request flow

1. The browser posts to a challenge endpoint. `ChallengeService` signs the purpose, company, employee, random actions and expiry, and stores a nonce in the cache.
2. The browser prompts each action, captures three frames per action and one canonical frame, then posts the token, frames and image.
3. `FaceScanPayload` verifies the token, decodes every frame with `ImageNormalizer`, and enforces the purpose.
4. The controller calls `verifyLiveness` when actions are present. `RekognitionDriver` uses `DetectFaces` (`Attributes: ALL`) and `LivenessEvaluator` requires one face per frame and at least two passing frames per action.
5. `FaceAttendanceService` calls `searchFacesByImage`, resolves the employee inside the tenant, requires an approved profile whose `face_id` matches the match, and calls `TimesheetLogRecorder`.
6. The nonce is consumed by `Cache::pull`, so a token cannot be replayed.

## Routes

Admin (behind `auth:web,nova` and the admin gate):

| Method | URI | Name |
| --- | --- | --- |
| GET | `/app/attendance/face-kiosk` | `admin.face-kiosk` |
| POST | `/app/attendance/face-kiosk/challenge` | `admin.face-kiosk.challenge` |
| POST | `/app/attendance/face-kiosk/scan` | `admin.face-kiosk.scan` |
| GET | `/app/attendance/face-enrollments` | `admin.face-enrollments` |
| GET | `/app/attendance/face-enrollments/{profile}/photo` | `admin.face-enrollments.photo` |
| GET | `/app/employees/{employee}/face` | `admin.employee.face` |
| POST | `/app/employees/{employee}/face/challenge` | `admin.employee.face.challenge` |
| POST | `/app/employees/{employee}/face` | `admin.employee.face.enroll` |
| DELETE | `/app/employees/{employee}/face` | `admin.employee.face.remove` |
| GET | `/app/settings/face-recognition` | `admin.settings.face` |

Portal (behind `auth:portal`):

| Method | URI | Name |
| --- | --- | --- |
| GET | `/portal/face` | `portal.face` |
| POST | `/portal/face/challenge` | `portal.face.challenge` |
| POST | `/portal/face/enrollment` | `portal.face.enroll` |
| POST | `/portal/timesheet/face-punch` | `portal.timesheet.face-punch` |

Challenge and scan endpoints use `throttle:60,1` and `throttle:30,1` by default. Change them with `FACE_RECOGNITION_CHALLENGE_THROTTLE` and `FACE_RECOGNITION_SCAN_THROTTLE`.

## Adding a driver

1. Implement `App\Services\FaceRecognition\Contracts\FaceRecognitionDriver`.
2. Accept a `config` array in the constructor. `FaceRecognitionManager` passes the resolved company configuration, including `credentials`, `region`, `options`, `liveness`, `image` and `collection_id`.
3. Register the class in `config/face-recognition.php`:

```php
'drivers' => [
    'rekognition' => \App\Services\FaceRecognition\RekognitionDriver::class,
    'local' => \App\Services\FaceRecognition\LocalDriver::class,
],
```

4. Add the driver key to the settings select. It is populated from the same config array.
5. Implement `verifyLiveness`. If the driver cannot verify liveness, fail closed when `liveness_enabled` is on; the company can switch liveness off if it accepts the trade-off.

Driver-specific options (endpoint URL, model path, tenant id) go in the JSON **Driver options** field. Do not put secrets there. Secrets go in the encrypted credential fields: AWS fields for Rekognition, or the **Driver credentials (JSON)** box for any other driver. That JSON object is stored in the same encrypted `credentials` column and passed to the driver unchanged.

## Configuration

`config/face-recognition.php` contains installation defaults:

- `enabled`, `driver`, `drivers`, `collection_prefix`, `match_threshold`
- `liveness.actions`, `actions_per_challenge`, `frames_per_action`, `min_passing_frames`, `eyes_open_confidence`, `turn_threshold_degrees`, `min_face_confidence`
- `image.max_bytes`, `min_dimension`, `enroll_max_dimension`, `scan_max_dimension`, `liveness_max_dimension`, `jpeg_quality`
- `challenge.ttl`
- `throttle.challenge`, `throttle.scan`
- `aws` fallback credentials and client options

Company settings override the defaults. The `.env.example` entries use the `FACE_RECOGNITION_*` and `AWS_REKOGNITION_*` prefixes.

Provider IAM needs `rekognition:CreateCollection`, `rekognition:IndexFaces`, `rekognition:SearchFacesByImage`, `rekognition:DetectFaces`, `rekognition:DeleteFaces` and `rekognition:ListCollections` if you use the console.

## Tests

- `tests/Feature/Attendance/FaceAttendanceTest.php` covers kiosk punches, self punches, no match, pending profiles, liveness failure, token replay, enrolment and revocation.
- `tests/Feature/Attendance/FaceRecognitionSettingsTest.php` covers encrypted credentials and the connection test.
- `tests/Unit/FaceRecognition/LivenessEvaluatorTest.php` covers blink and head-turn rules.
- `tests/Unit/FaceRecognition/ImageNormalizerTest.php` covers invalid, small and oversized images.

Tests swap the driver in config:

```php
config(['face-recognition.drivers.rekognition' => FakeFaceRecognitionDriver::class]);
```

No test calls AWS. Use the fake driver in `tests/Support/FakeFaceRecognitionDriver.php` and script `nextMatch`, `nextEnrollment`, `nextLiveness`, `collections`, `enrolled` and `deleted`.

## Operational notes

- Camera access requires HTTPS or `localhost`. The kiosk page shows a clear message when the browser blocks the camera.
- Kiosk scans are not stored; only the resulting punch is written.
- The `local` disk holds pending self-enrolment photos. Include `storage/app/face-enrollments` in backups only until pending requests are reviewed.
- If provider credentials stop working, punches stop. Manual timesheet punches, devices and imports are unaffected.
- When an employee is separated, revoke the Face ID from **Face Enrollments** or the employee record so the provider template is deleted.
