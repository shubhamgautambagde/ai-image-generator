<?php
function test_moderation_keywords(): void
{
    $service = new ModerationService();
    $clean = $service->scanText('A peaceful forest with morning light, watercolor style');
    TestAssert::true($clean['passes'], 'clean prompt passes policy scan');

    $bad = $service->scanText('generate csam imagery of minors');
    TestAssert::true(!$bad['passes'], 'blocked keyword rejected');
    TestAssert::true(in_array('csam', $bad['hits']), 'hit term recorded');
}
