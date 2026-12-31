<?php
// Liegt der ganze Ordner im Webspace, geht es hier zur Oberfläche.
header('Cache-Control: no-store');
header('Location: public/', true, 302);
