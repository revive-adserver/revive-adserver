<?php

/*
+---------------------------------------------------------------------------+
| Revive Adserver                                                           |
| http://www.revive-adserver.com                                            |
|                                                                           |
| Copyright: See the COPYRIGHT.txt file.                                    |
| License: GPLv2 or later, see the LICENSE.txt file.                        |
+---------------------------------------------------------------------------+
*/

namespace RV\Tests\Unit\Plugins\OpenXDeliveryLimitations\DeliveryLimitations;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use RV\Tests\TestCase;
use Language_Loader;
use Plugins_DeliveryLimitations_Site_Variable;

require_once MAX_PATH . '/lib/max/Plugin.php';
/**
 * A class for testing the Plugins_Delivery_Site_Variable class.
 * Note: This test is for the delivery component, much easier to test,
 * since the function simply returns true/false
 *
 * Some notes:
 *  We set the $compiledlimitation string to exactly what the delivery engine would @eval
 * <b>except</b> that we pass $data in as a 3rd parameter, this overrides the plugin's data gatherer
 *
 *
 *
 * @package    OpenXPluginDelivery
 * @subpackage TestSuite
 */
#[Group('plg')]
// The integration tests install the plugin, so its code must not be loaded
// in the main process: it is required in setUp(), which only runs in the
// separate process
#[RunTestsInSeparateProcesses]
class DeliveryLimitationsSiteVariableTest extends TestCase
{
    protected function setUp(): void
    {
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Site/Variable.delivery.php';
        require_once MAX_PATH . '/plugins_repo/openXDeliveryLimitations/plugins/deliveryLimitations/Site/Variable.class.php';
    }

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Language_Loader::load();
    }
    /**
     * A method to test the _preCompile() method of the delivery limitation class
     *
     */
    public function testPreCompile(): void
    {
        $oClass = new Plugins_DeliveryLimitations_Site_Variable();

        $this->assertEquals('foo|bar', $oClass->_preCompile('foo|bar'));
        $this->assertEquals('foo|bar', $oClass->_preCompile(' foo | bar '));
        $this->assertEquals('Foo|bar', $oClass->_preCompile('Foo|Bar'));
        $this->assertEquals('FOO|bar', $oClass->_preCompile('FOO|baR'));
    }

    /**
     * Test the numeric "is greater than" functionality
     */
    public function test_numeric_greater_than(): void
    {
        /**
         * Set the compiled limitation string... we may even be able to instantiate the plugin and generate this from ACL data...
         * Testing variable "key" is greater than 10
         */
        $compiledlimitation = "MAX_checkSite_Variable('key|10', 'gt')";

        // Test that 15 is greater than 10 ;)
        $data = ['key' => '15'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test that 5 is greater than 10
        $data = ['key' => '5'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test non-numeric value is greater than 10
        $data = ['key' => 'value'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Check decimal numbers (using pi as a test)
        $compiledlimitation = "MAX_checkSite_Variable('key|3.1415926535897952384626433832795', 'gt')";

        // Test that decimal 3.14159267 is greater than 3.1415926535897952384626433832795 ;)
        $data = ['key' => '3.14159267'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test that 1.45867 is greater than 3.1415926535897952384626433832795
        $data = ['key' => '1.45867'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);
    }

    /**
     * Test the numeric "is less than" functionality
     */
    public function test_numeric_less_than(): void
    {
        /**
         * Try a new compiledlimitation string
         * Testing variable "key" is less than 10
         */
        $compiledlimitation = "MAX_checkSite_Variable('key|10', 'lt')";

        // Test 15 is less than 10
        $data = ['key' => '15'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test 5 is less than 10
        $data = ['key' => '5'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test 5 is less than non-numeric
        $data = ['key' => 'string'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Check decimal numbers (using pi as a test)
        $compiledlimitation = "MAX_checkSite_Variable('key|3.1415926535897952384626433832795', 'lt')";

        // Test that decimal 3.14159267 is greater than 3.1415926535897952384626433832795 ;)
        $data = ['key' => '3.14159267'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test that 1.45867 is greater than 3.1415926535897952384626433832795
        $data = ['key' => '1.45867'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);
    }

    /**
     * Test the "is equal to" functionality
     */
    public function test_is_equal_to(): void
    {
        /**
         * Testing "thisisequal" is equal to
         */
        $compiledlimitation = "MAX_checkSite_Variable('name|thisisequal', '==')";

        // Test "thisisequal" is equal to "thisisequal"
        $data = ['name' => 'thisisequal'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Testing "this is not equal" is equal to "thisisequal"
        $data = ['name' => 'this is not equal'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test empty is equal to "thisisequal"
        $data = ['name' => ''];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        /**
         * Testing numeric equal functions
         */
        $compiledlimitation = "MAX_checkSite_Variable('variable|123', '==')";

        // Test 123 is equal to "123"
        $data = ['variable' => '123'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test 1234 is equal to "123"
        $data = ['variable' => '1234'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test "string" is equal to "123"
        $data = ['variable' => 'string'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        /**
         * Testing decimal equal functions
         */
        $compiledlimitation = "MAX_checkSite_Variable('variable|3.1415926535897932384626433832795', '==')";

        // Test 3.1415926535897932384626433832795 is equal to "3.1415926535897932384626433832795"
        $data = ['variable' => '3.1415926535897932384626433832795'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test 1234 is equal to "3.1415926535897932384626433832795"
        $data = ['variable' => '1234'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test "string" is equal to "3.1415926535897932384626433832795"
        $data = ['variable' => 'string'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);


        /**
         * Testing numeric equal-zero functions
         */
        $compiledlimitation = "MAX_checkSite_Variable('variable|0', '==')";

        // Test "0" is equal to "0"
        $data = ['variable' => '0'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test 0 is equal to "0"
        $data = ['variable' => 0];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test "7" is equal to "0"
        $data = ['variable' => '7'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test "string" is equal to "0"
        $data = ['variable' => '7'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);
    }

    /**
     * Test the "is different from" functionality
     */
    public function test_is_different_from(): void
    {
        /**
         * Testing "thisisequal" is different from
         */
        $compiledlimitation = "MAX_checkSite_Variable('name|thisisequal', '!=')";

        // Test "thisisequal" is different from "thisisequal"
        $data = ['name' => 'thisisequal'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Testing "this is not equal" is different from "thisisequal"
        $data = ['name' => 'this is not equal'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test empty is different from "thisisequal"
        $data = ['name' => ''];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        /**
         * Testing numeric equal functions
         */
        $compiledlimitation = "MAX_checkSite_Variable('variable|123', '!=')";

        // Test 123 is different from "123"
        $data = ['variable' => '123'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test 1234 is different from "123"
        $data = ['variable' => '1234'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test "string" is different from "123"
        $data = ['variable' => 'string'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        /**
         * Testing numeric not-equal-zero functions
         */
        $compiledlimitation = "MAX_checkSite_Variable('variable|0', '!=')";

        // Test "0" is different from "0"
        $data = ['variable' => '0'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test 0 is different from "0"
        $data = ['variable' => 0];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test "7" is different from "0"
        $data = ['variable' => '7'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test "string" is different from "0"
        $data = ['variable' => '7'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);
    }

    /**
     * Test the "contains" functionality
     */
    public function test_string_contains(): void
    {
        /**
         * Try a new compiledlimitation string
         * Testing variable "key" contains test
         */
        $compiledlimitation = "MAX_checkSite_Variable('key|test', '=~')";

        // Test "toast" contains "test"
        $data = ['key' => 'toast'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test "test" contains "test"
        $data = ['key' => 'test'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test "test" contains "openadsteststring"
        $data = ['key' => 'openadsteststring'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test numeric contains test
        $data = ['key' => 15];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);
    }

    /**
     * Test the "does not contain" functionality
     */
    public function test_string_does_not_contain(): void
    {
        /**
         * Try a new compiledlimitation string
         * Testing variable "5" does not contain test
         */
        $compiledlimitation = "MAX_checkSite_Variable('5|test', '!~')";

        // Test "toast" does not contain "test"
        $data = ['5' => 'toast'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test "test" does not contain "test"
        $data = ['5' => 'test'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test "openadsteststring" does not contains "test"
        $data = ['5' => 'openadsteststring'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test numeric does not contain test
        $data = ['5' => 1561.5];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);
    }

    /**
     * Test the regular expresion matching functionality
     */
    public function test_regex_matches(): void
    {
        /**
         * Try a new compiledlimitation string
         * Testing variable "key" does not match "[number][letter][number][letter]
         */
        $compiledlimitation = "MAX_checkSite_Variable('key|[0-9][A-Za-z][0-9][A-Za-z]', '=x')";

        // Test "0a7b" matches
        $data = ['key' => '0a7b'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test "00aa75rc" does not match
        $data = ['key' => '00aa75rc'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test "aaa7e6zyah61" matches
        $data = ['key' => 'aaa7e6zyah61'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test empty does not contain match
        $data = ['key' => ''];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test | in regex
        $compiledlimitation = "MAX_checkSite_Variable('key|([0-4])|([a-z])', '=x')";
        // Test "734" matches
        $data = ['key' => '734'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test "asdfs" matches
        $data = ['key' => 'asdfs'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test "567" does not match
        $data = ['key' => '567'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);
    }

    /**
     * Test the regular expresion non-matching functionality
     */
    public function test_regex_does_not_match(): void
    {
        /**
         * Try a new compiledlimitation string
         * Testing variable "key" does not match "[number][letter][number][letter]
         */
        $compiledlimitation = "MAX_checkSite_Variable('key|[0-9][A-Za-z][0-9][A-Za-z]', '!x')";

        // Test "0a7b" matches
        $data = ['key' => '0a7b'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test "00aa75rc" does not match
        $data = ['key' => '00aa75rc'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test "aaa7e6zyah61" matches
        $data = ['key' => 'aaa7e6zyah61'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test empty does not contain match
        $data = ['key' => ''];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);
    }

    /**
     * Since the other tests would all indicate that the comparison operators are matching
     * now I'm going to test passing in an array with and without the correct key
     */
    public function test_wrong_key_name(): void
    {
        /**
         * Testing "thisisequal" is equal to
         */
        $compiledlimitation = "MAX_checkSite_Variable('name|thisisequal', '==')";

        // Test only correct is passed in
        $data = ['name' => 'thisisequal'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test only correct amongst incorrect is passed in
        $data = ['somekey' => 'nomatch', 'name' => 'thisisequal', 'someotherkey' => 'aeb'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertTrue((bool) $result);

        // Test only incorrect is passed in
        $data = ['somekey' => 'nomatch', 'name' => '1234', 'someotherkey' => 'aeb'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test empty is passed in
        $data = [];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);

        // Test right value in wrong key
        $data = ['wrongkey' => 'thisisequal'];
        $result = $this->_evalCompiledLimitation($compiledlimitation, $data);
        $this->assertFalse((bool) $result);
    }

    /**
     * A private method to take a compiledlimitation string, and some data to test with
     * evaluate the string, and return the result
     *
     * @param string $compiledlimitation    The compiledlimitation string to be tested
     * @param array $data
     * @return mixed $result                boolean on eval sucess, array on false
     *
     * I'm returning an array to allow assertTrue/assertFalse to work as expected
     */
    public function _evalCompiledLimitation($compiledlimitation, $data)
    {
        // Add the $data parameter to the end of the compiled limitation string
        $compiledlimitation = preg_replace('#\)$#', ', $data)', $compiledlimitation);

        // Set $result to something other than null/true/false so we can detect eval errors
        $result = [];

        // Eval the function
        @eval('$result = (' . $compiledlimitation . ');');

        // Return the result of the eval
        return $result;
    }
}
