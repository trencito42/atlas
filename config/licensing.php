<?php

return [
    /*
    | Vendor PUBLIC keys used to verify licences and update packages
    | (key_id => base64 Ed25519 public key). Rotating keys = adding a new id
    | here in a release; old ids stay until no licence uses them.
    |
    | The matching private keys live only with the licence server. They must
    | never be committed or shipped. Until the vendor publishes its first key
    | this list is empty and no licence can verify.
    */
    'public_keys' => array_filter([
        // 'atlas-2027-01' => '<base64 public key>',
        env('LICENSING_EXTRA_KEY_ID', '') => env('LICENSING_EXTRA_PUBLIC_KEY'),
    ]),

    /*
    | When false (local development and tests by default), licensed modules can be
    | enabled without a licence. Production installs enforce.
    */
    'enforce' => (bool) env('LICENSING_ENFORCE', ! in_array(env('APP_ENV', 'production'), ['local', 'testing'], true)),
];
