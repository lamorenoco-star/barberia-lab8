<?php

declare(strict_types=1);

$file = $argv[1] ?? '';
$minimum = filter_var($argv[2] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 100],
]);

if ($minimum === false || !is_file($file)) {
    fwrite(STDERR, "Se requiere el reporte Clover y un umbral entero entre 1 y 100.\n");
    exit(2);
}

$report = simplexml_load_file($file, SimpleXMLElement::class, LIBXML_NONET);
if ($report === false || !isset($report->project->metrics)) {
    fwrite(STDERR, "Clover no contiene métricas válidas.\n");
    exit(2);
}

$project = $report->project->metrics;
$total = (int) $project['statements'];
$globalCovered = (int) $project['coveredstatements'];
if ($total <= 0 || $globalCovered < 0 || $globalCovered > $total) {
    fwrite(STDERR, "Clover no contiene métricas globales válidas.\n");
    exit(2);
}
printf("Cobertura global informativa (app/): %.2f%% (%d/%d).\n", 100 * $globalCovered / $total, $globalCovered, $total);

$moduleFiles = array_fill_keys([
    'app/Http/Controllers/AppointmentController.php',
    'app/Http/Controllers/PublicBookingController.php',
    'app/Http/Controllers/TurnController.php',
    'app/Models/Appointment.php',
    'app/Models/ReservationStatusEvent.php',
    'app/Models/Turn.php',
    'app/Services/AttendanceAutomation.php',
    'app/Services/AttendanceVerificationService.php',
    'app/Services/BusinessHours.php',
    'app/Services/ClientBookingActions.php',
    'app/Services/TurnQueueService.php',
    'app/Services/TurnService.php',
    'app/Services/WhatsApp/BookingMessenger.php',
    'app/Support/AppointmentMessages.php',
    'app/Support/AttendanceConfirmation.php',
    'app/Support/ClientServiceAccess.php',
    'app/Support/ReservationStatusHistory.php',
    'app/Support/ServiceTimeline.php',
    'app/Support/TurnSchedule.php',
], true);

$lines = 0;
$covered = 0;
foreach ($report->xpath('/coverage/project//file') as $entry) {
    $path = (string) $entry['name'];
    $base = strrpos($path, '/app/');
    $relative = $base === false ? $path : substr($path, $base + 1);
    if (!isset($moduleFiles[$relative])) {
        continue;
    }

    $statements = (int) ($entry->metrics['statements'] ?? -1);
    $coveredStatements = (int) ($entry->metrics['coveredstatements'] ?? -1);
    if ($statements < 0 || $coveredStatements < 0 || $coveredStatements > $statements) {
        fwrite(STDERR, "Métricas inválidas para $relative.\n");
        exit(2);
    }

    $lines += $statements;
    $covered += $coveredStatements;
    unset($moduleFiles[$relative]);
}

if ($moduleFiles || $lines <= 0) {
    fwrite(STDERR, "Faltan archivos del módulo en Clover: ".implode(', ', array_keys($moduleFiles))."\n");
    exit(2);
}

printf("Cobertura de citas y turnos: %.2f%% (%d/%d). Mínimo: %d%%.\n", 100 * $covered / $lines, $covered, $lines, $minimum);

if (100 * $covered < $minimum * $lines) {
    fwrite(STDERR, "La cobertura del módulo está por debajo del umbral.\n");
    exit(1);
}
