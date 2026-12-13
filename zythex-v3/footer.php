<?php
/* Parent footer, except while zx3-shell.php captures a page for the v3 frame (the frame has its own footer). */
if (!empty($GLOBALS['zx3_shell'])) return;
require get_template_directory() . '/footer.php';
