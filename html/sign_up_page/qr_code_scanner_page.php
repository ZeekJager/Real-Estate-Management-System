<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/view.php';

    $full_name = trim(($_SESSION['first_name'] ?? '') . ' ' . ($_SESSION['last_name'] ?? ''));

    auth_start('Scan your national ID', 'Hold the QR code on your ID up to the camera. The name on it must match the one you entered.', 7);
?>
                <div id="qr_code_reader" class="panel" style="padding: 0; overflow: hidden;"></div>
                <p class="muted" style="margin-top: 14px;" aria-live="polite">Result: <strong id="qr_code_result">waiting for a code…</strong></p>
                <div id="name_matching_failed" hidden style="margin-top: 12px;"><?php alert('error', "The name on your ID doesn't match the name you entered."); ?></div>
                <a class="btn" id="qr_next" href="take_picture_page.php" hidden style="margin-top: 18px;">Continue <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
                <p class="muted" style="margin-top: 18px;">Can't use a camera? You can also choose a photo of the QR code with "Scan an Image File" above, or <a href="take_picture_page.php">continue without scanning</a>.</p>

                <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js" defer></script>
                <script type="application/json" id="expected_name"><?= json_encode(strtolower($full_name), JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
                <script>
                    window.addEventListener("load", () => {
                        const expected = JSON.parse(document.getElementById("expected_name").textContent);
                        const result = document.getElementById("qr_code_result");
                        const mismatch = document.getElementById("name_matching_failed");
                        const next = document.getElementById("qr_next");
                        let last = null;
                        const scanner = new Html5QrcodeScanner("qr_code_reader", { fps: 10, qrbox: 250 });
                        scanner.render((text) => {
                            if (text === last) return;
                            last = text;
                            result.textContent = text;
                            const matches = text.trim().toLowerCase() === expected;
                            mismatch.hidden = matches;
                            next.hidden = !matches;
                        });
                    });
                </script>
<?php auth_end(); ?>
