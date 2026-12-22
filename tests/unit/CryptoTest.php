<?php
function test_crypto(): void
{
    $secret = 'sk-test-1234567890';
    $enc = Crypto::encrypt($secret);
    TestAssert::true($enc !== $secret, 'ciphertext differs from plaintext');
    TestAssert::equals($secret, Crypto::decrypt($enc), 'round-trip decrypt');
    TestAssert::true(Crypto::decrypt($enc . 'tamper') === null, 'tampered payload rejected');
}
