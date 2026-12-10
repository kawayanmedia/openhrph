/**
 * Camera capture and challenge-response client for face attendance.
 *
 * Recognition and liveness are verified on the server. This component only
 * captures a small burst of frames for each prompted action, then one
 * canonical frame, and posts them with the single-use challenge token.
 */

const wait = (milliseconds) => new Promise((resolve) => setTimeout(resolve, milliseconds));

export default function registerFaceCapture() {
    window.Alpine.data('faceCapture', (options = {}) => {
        let mediaStream = null;
        let restartTimer = null;

        return {
        state: 'idle',
        error: null,
        message: null,
        employee: null,
        punch: null,
        prompt: null,
        actions: [],
        actionIndex: 0,
        frames: {},
        token: null,
        cameraOn: false,
        enabled: options.enabled !== false,
        mode: options.mode || 'punch',
        challengeUrl: options.challengeUrl,
        submitUrl: options.submitUrl,
        purpose: options.purpose || null,
        csrf: options.csrf || document.querySelector('meta[name="csrf-token"]')?.content || '',
        autoStart: options.autoStart === true,
        autoRestart: options.autoRestart === true,

        init() {
            if (this.enabled && this.autoStart) {
                this.start();
            }
        },

        destroy() {
            this.clearTimers();
            this.stopStream();
        },

        async start() {
            if (!this.enabled) {
                this.fail('Face recognition is not enabled for this company.');
                return;
            }

            this.clearTimers();
            this.error = null;
            this.message = null;
            this.employee = null;
            this.punch = null;
            this.frames = {};
            this.actionIndex = 0;
            this.state = 'starting';

            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                this.fail('This browser cannot access a camera. Use HTTPS or localhost and a supported browser.');
                return;
            }

            try {
                this.stopStream();

                mediaStream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: 'user',
                        width: { ideal: 1280 },
                        height: { ideal: 720 },
                    },
                    audio: false,
                });

                const video = this.$refs.video;

                if (!video) {
                    throw new Error('The camera preview is not available.');
                }

                video.srcObject = mediaStream;
                await video.play();

                this.state = 'ready';

                await this.begin();
            } catch (exception) {
                const blocked = exception?.name === 'NotAllowedError' || exception?.name === 'SecurityError';

                this.fail(blocked
                    ? 'Camera access was blocked. Allow the camera and try again.'
                    : (exception?.message || 'The camera could not be started.'));
            }
        },

        async begin() {
            if (!mediaStream) {
                await this.start();
                return;
            }

            this.clearTimers();
            this.error = null;
            this.message = null;
            this.employee = null;
            this.punch = null;
            this.frames = {};
            this.actionIndex = 0;
            this.actions = [];
            this.token = null;
            this.state = 'challenge';
            this.prompt = 'Getting ready…';

            try {
                const challenge = await this.post(this.challengeUrl, this.purpose ? { purpose: this.purpose } : {});

                this.token = challenge.token;
                this.actions = Array.isArray(challenge.actions) ? challenge.actions : [];

                for (let index = 0; index < this.actions.length; index++) {
                    const action = this.actions[index];

                    this.actionIndex = index;
                    this.prompt = action.prompt || 'Follow the instruction.';
                    await wait(900);

                    this.frames[action.key] = [];

                    for (let frame = 0; frame < 3; frame++) {
                        await wait(260);
                        this.frames[action.key].push(this.capture(480));
                    }

                    await wait(260);
                }

                this.prompt = 'Look straight at the camera.';
                await wait(800);

                const image = this.capture(640);

                await this.submit(image);
            } catch (exception) {
                this.fail(exception?.message || 'The face check could not be completed. Please try again.');
            }
        },

        async submit(image) {
            this.state = 'submitting';
            this.prompt = 'Checking…';

            try {
                const result = await this.post(this.submitUrl, {
                    token: this.token,
                    frames: this.frames,
                    image,
                });

                if (!result.ok) {
                    this.fail(result.message || 'The face check did not pass. Please try again.');
                    return;
                }

                this.state = 'success';
                this.message = result.message || 'Recorded.';
                this.employee = result.employee || null;
                this.punch = result.punch || null;
                this.prompt = null;

                this.$dispatch('face-capture-success', result);

                if (this.mode === 'kiosk' || this.autoRestart) {
                    restartTimer = setTimeout(() => {
                        if (mediaStream) {
                            this.begin();
                        }
                    }, 4500);
                } else {
                    setTimeout(() => this.stop(), 1200);
                }
            } catch (exception) {
                this.fail(exception?.message || 'The face check could not be completed. Please try again.');
            }
        },

        async post(url, body) {
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': this.csrf,
                },
                body: JSON.stringify(body),
            });

            let payload = null;

            try {
                payload = await response.json();
            } catch (exception) {
                payload = null;
            }

            if (!response.ok) {
                throw new Error(payload?.message || 'The request could not be completed.');
            }

            if (payload === null) {
                throw new Error('The server returned an unexpected response.');
            }

            return payload;
        },

        capture(maxDimension) {
            const video = this.$refs.video;
            const width = video?.videoWidth || 0;
            const height = video?.videoHeight || 0;

            if (width === 0 || height === 0) {
                throw new Error('The camera is not ready yet.');
            }

            const scale = Math.min(1, maxDimension / Math.max(width, height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(width * scale));
            canvas.height = Math.max(1, Math.round(height * scale));
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);

            return canvas.toDataURL('image/jpeg', 0.85);
        },

        retry() {
            this.clearTimers();
            this.error = null;

            if (mediaStream) {
                this.begin();
                return;
            }

            this.start();
        },

        stop() {
            this.clearTimers();
            this.stopStream();
            this.state = 'idle';
            this.prompt = null;
            this.error = null;
            this.message = null;
            this.employee = null;
            this.punch = null;
        },

        stopStream() {
            if (mediaStream) {
                mediaStream.getTracks().forEach((track) => track.stop());
                mediaStream = null;
            }

            if (this.$refs.video) {
                this.$refs.video.srcObject = null;
            }

            this.cameraOn = false;
        },

        clearTimers() {
            if (restartTimer) {
                clearTimeout(restartTimer);
                restartTimer = null;
            }
        },

        fail(message) {
            this.state = 'error';
            this.error = message;
            this.prompt = null;
        },
        };
    });
}

document.addEventListener('alpine:init', registerFaceCapture, { once: true });
