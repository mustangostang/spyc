<?php

class NestingDepthTest extends PHPUnit_Framework_TestCase {

    /**
     * Deeply nested inline collections used to be parsed in time quadratic in
     * the nesting depth (each level re-scans the remaining input), letting a
     * tiny document consume a lot of CPU. Parsing such input must now abort
     * once the configured maximum nesting depth is exceeded.
     */
    public function testDeeplyNestedFlowSequenceThrows() {
        $spyc = new Spyc();
        $spyc->setting_max_nesting_depth = 50;
        $yaml = str_repeat('[', 500) . str_repeat(']', 500);
        $threw = false;
        try {
            $spyc->load($yaml);
        } catch (RuntimeException $e) {
            $threw = true;
        }
        $this->assertTrue($threw, 'Expected RuntimeException for over-deep flow sequence');
    }

    public function testDeeplyNestedInlineSequenceThrows() {
        $spyc = new Spyc();
        $spyc->setting_max_nesting_depth = 50;
        $yaml = str_repeat('- ', 500) . 'x';
        $threw = false;
        try {
            $spyc->load($yaml);
        } catch (RuntimeException $e) {
            $threw = true;
        }
        $this->assertTrue($threw, 'Expected RuntimeException for over-deep inline sequence');
    }

    /**
     * Nesting within the configured limit must still parse normally and
     * produce exactly the same result as before.
     */
    public function testNestingWithinLimitIsUnaffected() {
        $spyc = new Spyc();
        $spyc->setting_max_nesting_depth = 50;

        // A realistic mixed inline structure is unaffected.
        $result = $spyc->load('a: [1, 2, [3, 4], {k: v}]');
        $this->assertEquals(array('a' => array(1, 2, array(3, 4), array('k' => 'v'))), $result);

        // Nesting below the limit through the guarded flow-sequence path
        // still produces the exact same nested structure as before.
        $depth = 10;
        $yaml = str_repeat('[', $depth) . str_repeat(']', $depth);
        $expected = array();
        for ($i = 0; $i < $depth - 1; $i++) {
            $expected = array($expected);
        }
        $this->assertEquals($expected, $spyc->load($yaml));
    }

    /**
     * The limit is configurable: a document that exceeds the default can be
     * parsed by raising the limit, and one that exceeds the configured limit
     * is rejected.
     */
    public function testLimitIsConfigurable() {
        $yaml = str_repeat('[', 120) . str_repeat(']', 120);

        $strict = new Spyc();
        $strict->setting_max_nesting_depth = 100;
        $threw = false;
        try {
            $strict->load($yaml);
        } catch (RuntimeException $e) {
            $threw = true;
        }
        $this->assertTrue($threw, 'Expected throw when depth exceeds the configured limit');

        $lenient = new Spyc();
        $lenient->setting_max_nesting_depth = 200;
        $result = $lenient->load($yaml);
        $this->assertTrue(is_array($result), 'Raising the limit should allow the document to parse');
    }
}
