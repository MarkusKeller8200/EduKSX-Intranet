<?php

namespace App\Modules;

use RuntimeException;

/** Verständliche Meldung für die Administration, ohne Inhalte der Antwort. */
final class ModuleUnavailable extends RuntimeException {}
