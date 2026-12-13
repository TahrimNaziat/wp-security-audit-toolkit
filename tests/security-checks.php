<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../security-checks.php';
use function Portfolio\SecurityAudit\{security_evaluate, registration_setting};
function check(bool $ok, string $name): void { if (!$ok) { throw new RuntimeException($name); } echo "PASS: $name\n"; }
function statuses(array $s): array { return array_column(security_evaluate($s), 1); }
check(statuses([]) === array_fill(0, 5, 'UNKNOWN'), 'missing evidence is unknown');
check(statuses(['admin_ssl'=>true,'registration'=>false,'automatic_updater_disabled'=>false,'file_modifications_disabled'=>true]) === ['PASS','PASS','INFO','INFO','INFO'], 'intended local policies');
check(statuses(['admin_ssl'=>false,'registration'=>true,'default_role'=>'administrator','automatic_updater_disabled'=>true,'file_modifications_disabled'=>false]) === ['REVIEW','INFO','REVIEW','REVIEW','INFO'], 'review risky policy observations');
check(statuses(['registration'=>true,'default_role'=>'subscriber'])[2] === 'PASS', 'subscriber baseline');
check(statuses(['registration'=>true,'default_role'=>'custom_role'])[2] === 'REVIEW', 'custom role needs review, not assumed vulnerable');
check(statuses(['registration'=>true])[2] === 'UNKNOWN', 'missing default role');
check(statuses(['registration'=>false,'default_role'=>'administrator'])[2] === 'INFO', 'registration disabled: role finding not applicable');
check(statuses(['registration'=>'false','admin_ssl'=>'1','automatic_updater_disabled'=>1,'file_modifications_disabled'=>[]]) === array_fill(0, 5, 'UNKNOWN'), 'malformed observations not passed');
check(registration_setting('1') === true && registration_setting(1) === true && registration_setting(true) === true, 'enabled option normalization');
check(registration_setting('0') === false && registration_setting(0) === false && registration_setting(false) === false, 'disabled option normalization');
check(registration_setting(null) === null && registration_setting('yes') === null && registration_setting([]) === null, 'unsupported option values remain unknown');
check(str_contains(security_evaluate(['file_modifications_disabled'=>true])[4][2], 'external update process'), 'disabled modifications require maintenance process');
check(!str_contains(json_encode(security_evaluate(['default_role'=>'private-marker','secret'=>'private-marker'])), 'private-marker'), 'raw input values not emitted');
