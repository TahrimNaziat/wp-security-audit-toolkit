<?php
namespace Portfolio\SecurityAudit;

/** Local configuration observations only; no network, credentials or writes. */
function security_evaluate(array $s): array {
    $ssl = $s['admin_ssl'] ?? null;
    $registration = $s['registration'] ?? null;
    $role = $s['default_role'] ?? null;
    $updates = $s['automatic_updater_disabled'] ?? null;
    $mods = $s['file_modifications_disabled'] ?? null;
    return [
        ['Admin HTTPS policy', $ssl === true ? 'PASS' : ($ssl === false ? 'REVIEW' : 'UNKNOWN'), 'Review the configured admin HTTPS policy. This does not test TLS or redirect behavior.'],
        ['Public registration', $registration === false ? 'PASS' : ($registration === true ? 'INFO' : 'UNKNOWN'), 'Confirm whether public registration is intentional; this is a local site setting.'],
        ['Registration default role', $registration === false ? 'INFO' : ($registration !== true || !is_string($role) || $role === '' ? 'UNKNOWN' : ($role === 'subscriber' ? 'PASS' : 'REVIEW')), 'If registration is enabled, review the default role and its actual capabilities. Subscriber is a baseline, not proof of least privilege.'],
        ['Automatic updater policy', $updates === true ? 'REVIEW' : ($updates === false ? 'INFO' : 'UNKNOWN'), 'Review update ownership and maintenance schedule. The constant alone does not establish actual update behavior.'],
        ['Dashboard file modification policy', is_bool($mods) ? 'INFO' : 'UNKNOWN', $mods === true ? 'File modifications are disabled by configuration; verify an external update process.' : 'Review who may install or modify software and how updates are controlled.'],
    ];
}

/** Normalize the documented WordPress option representation without guessing. */
function registration_setting($value): ?bool {
    if (in_array($value, [true, 1, '1'], true)) { return true; }
    if (in_array($value, [false, 0, '0'], true)) { return false; }
    return null;
}
