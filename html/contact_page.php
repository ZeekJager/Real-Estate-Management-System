<?php
    include ("../php/connection.php");
    session_start();
    require_once __DIR__ . '/../php/lib/view.php';

    $user = current_user_row($connection);
    page_head('Contact');
    site_header('contact', $user, true);
?>
<main id="main">
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow" data-reveal>Get in touch</span>
            <h1 class="display display--lg" style="margin-top: 14px;" data-reveal>Let's talk<br>about <span class="accent">your place.</span></h1>
            <p class="lead" data-reveal>Questions about a listing, selling with us or your account? Send us a message and we'll reply by email.</p>
        </div>
    </section>

    <section class="section">
        <div class="container detail">
            <div class="panel" data-reveal>
                <?php alerts_from_query([
                    'message_sent'     => ['success', 'Thanks! Your message is on its way. We will reply by email.'],
                    'message_not_sent' => ['error', 'Your message could not be sent. Please try again later.'],
                ]); ?>
                <form class="form-grid" action="../php/contact_page/contact_page.php" method="post" style="margin-top: 8px;"><?= csrf_field() ?>
                    <div class="form-grid form-grid--2">
                        <div class="field">
                            <label for="contact_name">Your name</label>
                            <input id="contact_name" type="text" name="user_name" autocomplete="name" value="<?= e($user ? trim($user['first_name'] . ' ' . $user['last_name']) : '') ?>" required>
                        </div>
                        <div class="field">
                            <label for="contact_email">Email</label>
                            <input id="contact_email" type="email" name="email" autocomplete="email" value="<?= e($user['user_email'] ?? '') ?>" required>
                        </div>
                    </div>
                    <div class="field">
                        <label for="contact_subject">Subject</label>
                        <input id="contact_subject" type="text" name="subject" maxlength="150" required>
                    </div>
                    <div class="field">
                        <label for="contact_message">Message</label>
                        <textarea id="contact_message" name="message" maxlength="5000" required></textarea>
                    </div>
                    <button class="btn" type="submit" name="send" style="justify-self: start;">Send message <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></button>
                </form>
            </div>

            <div class="stack">
                <h2 class="sr-only">Contact details</h2>
                <div class="stack" data-stagger>
                <div class="feature"><i class="fa-solid fa-envelope" aria-hidden="true"></i><h3>Email</h3><p>ethiohomes5@gmail.com</p></div>
                <div class="feature"><i class="fa-solid fa-phone" aria-hidden="true"></i><h3>Phone</h3><p>+251 516 7823</p></div>
                <div class="feature"><i class="fa-solid fa-location-dot" aria-hidden="true"></i><h3>Office</h3><p>4 Kilo, Addis Ababa, Ethiopia</p></div>
                </div>
            </div>
        </div>
    </section>
</main>
<?php
site_footer();
page_end();
