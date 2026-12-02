<?php
require_once __DIR__ . '/Server.php';

createAgoraDavServer($_SERVER['SCRIPT_NAME'])->exec();
