<?php
function test_quota_dimensions(): void
{
    [$w, $h] = QuotaService::aspectDimensions('16:9', 1024, 2048);
    TestAssert::true($w > $h, 'landscape 16:9 is wider than tall');
    TestAssert::true($w <= 2048 && $h <= 2048, 'respects plan cap');

    [$w2, $h2] = QuotaService::aspectDimensions('9:16', 1024, 1024);
    TestAssert::true($h2 > $w2, 'portrait 9:16 is taller than wide');

    [$w3, $h3] = QuotaService::aspectDimensions('1:1', 512, 2048);
    TestAssert::true($w3 >= 256 && $h3 >= 256, 'minimum dimension enforced');
    TestAssert::equals($w3, $h3, 'square stays square');
}
