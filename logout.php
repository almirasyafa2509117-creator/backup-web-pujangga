<?php
session_start();
session_destroy();
setcookie("pj_user", "", time() - 3600, "/");   // hapus cookie inisial
header("Location: index.html");