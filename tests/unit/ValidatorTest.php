<?php
function test_validator(): void
{
    $v = Validator::make(['email' => 'a@b.com', 'age' => '30', 'style' => 'oil'], [
        'email' => 'required|email',
        'age' => 'int',
        'style' => 'in:none,oil,neon',
    ])->validate();
    TestAssert::true(!$v->fails(), 'valid dataset passes');

    $v2 = Validator::make(['email' => 'not-an-email', 'style' => '3d-render'], [
        'email' => 'required|email',
        'style' => 'in:none,oil,neon',
    ])->validate();
    TestAssert::true($v2->fails(), 'invalid email and out-of-list style fail');
    TestAssert::true(isset($v2->errors()['email']), 'email error recorded');

    $v3 = Validator::make(['prompt' => str_repeat('x', 1300)], ['prompt' => 'max:1200'])->validate();
    TestAssert::true($v3->fails(), 'over-max prompt fails');

    $v4 = Validator::make([], ['name' => 'required'])->validate();
    TestAssert::true($v4->fails(), 'required field flagged when missing');
}
