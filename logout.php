<?php
/**
 * logout.php — Encerra a sessão
 *
 * Destrói a sessão e volta ao login.
 */
require 'config.php'; session_destroy(); header('Location: login.php');
