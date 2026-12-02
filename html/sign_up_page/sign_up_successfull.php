<?php
    include ("../../php/connection.php");
    session_start();
    require_once __DIR__ . '/../../php/lib/view.php';

    auth_start('Welcome to EthioHomes', 'Your account is ready. Log in to start exploring, saving and listing homes.', null, 'woman_spreading_her_arm.webp', 'Account created');
?>
                <div class="alert alert--success" role="status" style="margin-bottom: 20px;"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Account created successfully.</div>
                <a class="btn" href="../log_in_page.php?account_created">Log in <span class="btn__icon"><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span></a>
<?php auth_end(); ?>
