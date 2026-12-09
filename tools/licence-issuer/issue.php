<?php

/*
 * Licence issuer (VENDOR ONLY). Not part of customer distributions:
 * /tools is export-ignored, so `git archive` release builds never contain it.
 *
 * The signing key is created and kept OUTSIDE this repository. This script refuses
 * to write or read a signing key inside the repository folder.
 *
 *   php tools/licence-issuer/issue.php keygen <key-id> <path-outside-repo>/atlas-signing.key
 *       Creates a signing key (0600) and prints the public key for config/licensing.php.
 *
 *   php tools/licence-issuer/issue.php sign <signing-key-file> <key-id> <licence.json>
 *       Prints the signed licence file to give to the customer.
 *
 * licence.json example:
 *   {"format": 1, "licence_id": "L-2027-0001", "licensee": "Frag Hall Ltd",
 *    "edition": "pro", "issued_at": "2027-01-15",
 *    "entitlements": {"updates_until": "2028-01-15", "security_until": "2028-07-15",
 *                     "support_until": "2028-01-15", "modules": ["gaming.sourcebans"]},
 *    "domains": ["fraghall.example"]}
 */

if (! extension_loaded('sodium')) {
    fwrite(STDERR, "The sodium extension is required.\n");
    exit(1);
}

$repo = realpath(__DIR__.'/../..');
$insideRepo = function (string $path) use ($repo): bool {
    $dir = realpath(dirname($path)) ?: dirname($path);

    return str_starts_with(strtolower(str_replace('\\', '/', $dir)), strtolower(str_replace('\\', '/', $repo)));
};

[$script, $command] = [$argv[0], $argv[1] ?? 'help'];

switch ($command) {
    case 'keygen':
        [$keyId, $path] = [$argv[2] ?? '', $argv[3] ?? ''];
        if (! preg_match('/^[a-z0-9][a-z0-9.-]{2,40}$/', $keyId) || $path === '') {
            fwrite(STDERR, "Usage: php {$script} keygen <key-id> <path-outside-repo>\n");
            exit(1);
        }
        if ($insideRepo($path)) {
            fwrite(STDERR, "Refusing to write a signing key inside the repository ({$repo}).\n");
            exit(1);
        }
        if (file_exists($path)) {
            fwrite(STDERR, "{$path} already exists. Not overwriting a signing key.\n");
            exit(1);
        }
        $pair = sodium_crypto_sign_keypair();
        file_put_contents($path, base64_encode(sodium_crypto_sign_secretkey($pair))."\n");
        @chmod($path, 0600);
        echo "Signing key written to {$path}. Back it up offline; never commit it.\n\n";
        echo "Add to config/licensing.php 'public_keys':\n";
        echo "    '{$keyId}' => '".base64_encode(sodium_crypto_sign_publickey($pair))."',\n";
        exit(0);

    case 'sign':
        [$keyFile, $keyId, $licenceFile] = [$argv[2] ?? '', $argv[3] ?? '', $argv[4] ?? ''];
        if ($keyFile === '' || $keyId === '' || ! is_file($licenceFile)) {
            fwrite(STDERR, "Usage: php {$script} sign <signing-key-file> <key-id> <licence.json>\n");
            exit(1);
        }
        if ($insideRepo($keyFile)) {
            fwrite(STDERR, "Refusing to use a signing key stored inside the repository.\n");
            exit(1);
        }
        $secret = base64_decode(trim((string) file_get_contents($keyFile)), true);
        if ($secret === false || strlen($secret) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            fwrite(STDERR, "The signing key file is not valid.\n");
            exit(1);
        }
        $data = json_decode((string) file_get_contents($licenceFile), true);
        if (! is_array($data) || ($data['format'] ?? null) !== 1 || empty($data['entitlements']['updates_until'])) {
            fwrite(STDERR, "The licence JSON must have format 1 and entitlements.updates_until.\n");
            exit(1);
        }
        $payload = json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        echo json_encode([
            'key_id' => $keyId,
            'payload' => base64_encode($payload),
            'signature' => base64_encode(sodium_crypto_sign_detached($payload, $secret)),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
        sodium_memzero($secret);
        exit(0);

    default:
        echo "Commands: keygen <key-id> <path>, sign <key-file> <key-id> <licence.json>\n";
        exit(0);
}
