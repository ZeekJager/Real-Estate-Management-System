<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/view.php';

    auth_start('Take a quick selfie', 'Look at the camera. We only check that a real face is present; the picture is not stored.', 8);
?>
                <div class="panel" style="position: relative; padding: 0; overflow: hidden; aspect-ratio: 4 / 3; background: #000;">
                    <video id="video" width="640" height="480" autoplay muted playsinline aria-label="Camera preview" style="width: 100%; height: 100%; object-fit: cover;"></video>
                    <canvas id="overlay" aria-hidden="true" style="position: absolute; inset: 0; width: 100%; height: 100%;"></canvas>
                </div>
                <p class="muted" id="face_status" style="margin-top: 14px;" aria-live="polite">Loading face detection…</p>
                <form method="post" action="../../php/sign_up_page/user_recording.php"><?= csrf_field() ?>
                    <button class="btn" id="button" type="submit" hidden style="margin-top: 18px;">Create my account <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                    <p class="muted" style="margin-top: 18px;">Can't use a camera?</p>
                    <button class="btn btn--ghost" type="submit" style="margin-top: 8px;">Continue without the selfie</button>
                </form>

                <script src="face-api.min.js"></script>
                <script>
                    (async () => {
                        const video = document.getElementById("video");
                        const overlay = document.getElementById("overlay");
                        const status = document.getElementById("face_status");
                        const next = document.getElementById("button");
                        await Promise.all([
                            faceapi.nets.tinyFaceDetector.loadFromUri("models"),
                            faceapi.nets.faceLandmark68Net.loadFromUri("models"),
                        ]);
                        try {
                            video.srcObject = await navigator.mediaDevices.getUserMedia({ video: true });
                        } catch (error) {
                            status.textContent = "Camera not available. You can continue without the selfie below.";
                            return;
                        }
                        status.textContent = "Looking for your face…";
                        video.addEventListener("playing", () => {
                            const size = { width: video.videoWidth, height: video.videoHeight };
                            overlay.width = size.width;
                            overlay.height = size.height;
                            // Check a few times a second, but only touch the status text and the button
                            // when the answer changes, and stop once a face is found, so screen readers
                            // hear one message and the button never disappears under the user.
                            const timer = setInterval(async () => {
                                const detections = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions()).withFaceLandmarks();
                                const resized = faceapi.resizeResults(detections, size);
                                overlay.getContext("2d").clearRect(0, 0, size.width, size.height);
                                faceapi.draw.drawDetections(overlay, resized);
                                if (detections.length > 0) {
                                    clearInterval(timer);
                                    next.hidden = false;
                                    status.textContent = "Face detected. You're all set.";
                                }
                            }, 200);
                        });
                    })();
                </script>
<?php auth_end(); ?>
