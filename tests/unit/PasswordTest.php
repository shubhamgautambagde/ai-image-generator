<?php
function test_password_hashing(): void
{
    $hash = password_hash('CorrectHorseBattery9!', PASSWORD_DEFAULT);
    TestAssert::true(password_verify('CorrectHorseBattery9!', $hash), 'correct password verifies');
    TestAssert::true(!password_verify('wrong-password', $hash), 'wrong password rejected');
    TestAssert::true(password_needs_rehash($hash, PASSWORD_DEFAULT) === false, 'modern hash does not need rehash');
}
