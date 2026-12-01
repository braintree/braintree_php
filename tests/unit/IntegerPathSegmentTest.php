<?php

namespace Test\Unit;

require_once dirname(__DIR__) . '/Setup.php';

use Test\Setup;
use Test\Helper;
use Braintree;

/**
 * Integer ids (e.g. keys from a merchant's own database) must be accepted by
 * every gateway method that places an id in a request path, while the
 * path-traversal guard keeps rejecting every other non-string value.
 *
 * Each id argument of a method is exercised on its own, with every other id
 * argument set to a valid string, so one id's validation cannot mask another's.
 */
class IntegerPathSegmentTest extends Setup
{
    const VALID_ID = 'valid_id';

    /**
     * Gateway methods whose request goes through the gateway's own Http object.
     * Each entry: [gateway accessor, gateway class, method, argument template].
     * 'ID1' and 'ID2' mark the id arguments under test (nested arrays are
     * searched too); every other value is passed through unchanged.
     */
    private static function httpMethods()
    {
        return [
            ['address', 'AddressGateway', 'create', [['customerId' => 'ID1']]],
            ['address', 'AddressGateway', 'find', ['ID1', 'ID2']],
            ['address', 'AddressGateway', 'update', ['ID1', 'ID2', []]],
            ['address', 'AddressGateway', 'delete', ['ID1', 'ID2']],
            ['creditCard', 'CreditCardGateway', 'find', ['ID1']],
            ['creditCard', 'CreditCardGateway', 'fromNonce', ['ID1']],
            ['creditCard', 'CreditCardGateway', 'update', ['ID1', []]],
            ['creditCard', 'CreditCardGateway', 'delete', ['ID1']],
            ['customer', 'CustomerGateway', 'find', ['ID1']],
            ['customer', 'CustomerGateway', 'update', ['ID1', []]],
            ['customer', 'CustomerGateway', 'delete', ['ID1']],
            ['dispute', 'DisputeGateway', 'accept', ['ID1']],
            ['dispute', 'DisputeGateway', 'addFileEvidence', ['ID1', 'document_id']],
            ['dispute', 'DisputeGateway', 'addTextEvidence', ['ID1', 'some evidence']],
            ['dispute', 'DisputeGateway', 'finalize', ['ID1']],
            ['dispute', 'DisputeGateway', 'find', ['ID1']],
            ['dispute', 'DisputeGateway', 'removeEvidence', ['ID1', 'ID2']],
            ['merchantAccount', 'MerchantAccountGateway', 'find', ['ID1']],
            ['paymentMethod', 'PaymentMethodGateway', 'find', ['ID1']],
            ['paymentMethod', 'PaymentMethodGateway', 'update', ['ID1', []]],
            ['paymentMethod', 'PaymentMethodGateway', 'delete', ['ID1']],
            ['paymentMethodNonce', 'PaymentMethodNonceGateway', 'create', ['ID1']],
            ['paymentMethodNonce', 'PaymentMethodNonceGateway', 'find', ['ID1']],
            ['payPalAccount', 'PayPalAccountGateway', 'find', ['ID1']],
            ['payPalAccount', 'PayPalAccountGateway', 'update', ['ID1', []]],
            ['payPalAccount', 'PayPalAccountGateway', 'delete', ['ID1']],
            ['plan', 'PlanGateway', 'find', ['ID1']],
            ['plan', 'PlanGateway', 'update', ['ID1', []]],
            ['sepaDirectDebitAccount', 'SepaDirectDebitAccountGateway', 'find', ['ID1']],
            ['sepaDirectDebitAccount', 'SepaDirectDebitAccountGateway', 'delete', ['ID1']],
            ['subscription', 'SubscriptionGateway', 'find', ['ID1']],
            ['subscription', 'SubscriptionGateway', 'update', ['ID1', []]],
            ['subscription', 'SubscriptionGateway', 'cancel', ['ID1']],
            ['testing', 'TestingGateway', 'settle', ['ID1']],
            ['testing', 'TestingGateway', 'settlementPending', ['ID1']],
            ['testing', 'TestingGateway', 'settlementConfirm', ['ID1']],
            ['testing', 'TestingGateway', 'settlementDecline', ['ID1']],
            ['transaction', 'TransactionGateway', 'adjustAuthorization', ['ID1', '10.00']],
            ['transaction', 'TransactionGateway', 'cloneTransaction', ['ID1', []]],
            ['transaction', 'TransactionGateway', 'find', ['ID1']],
            ['transaction', 'TransactionGateway', 'packageTracking', ['ID1', []]],
            ['transaction', 'TransactionGateway', 'refund', ['ID1']],
            ['transaction', 'TransactionGateway', 'reverse', ['ID1']],
            ['transaction', 'TransactionGateway', 'submitForPartialSettlement', ['ID1', '10.00']],
            ['transaction', 'TransactionGateway', 'submitForSettlement', ['ID1']],
            ['transaction', 'TransactionGateway', 'updateDetails', ['ID1', []]],
            ['transaction', 'TransactionGateway', 'void', ['ID1']],
            ['transactionLineItem', 'TransactionLineItemGateway', 'findAll', ['ID1']],
            ['usBankAccount', 'UsBankAccountGateway', 'find', ['ID1']],
            ['usBankAccountVerification', 'UsBankAccountVerificationGateway', 'find', ['ID1']],
            ['usBankAccountVerification', 'UsBankAccountVerificationGateway', 'confirmMicroTransferAmounts', ['ID1', []]],
        ];
    }

    /**
     * Methods that validate an id and then hand off to a static facade (e.g.
     * Transaction::sale) instead of the gateway's own Http object, so the
     * request cannot be intercepted. Their validation is checked directly.
     * Each entry: [gateway accessor, gateway class, method, validator arguments].
     */
    private static function delegatingMethods()
    {
        return [
            ['creditCard', 'CreditCardGateway', 'credit', ['ID1']],
            ['creditCard', 'CreditCardGateway', 'sale', ['ID1']],
            ['customer', 'CustomerGateway', 'credit', ['ID1']],
            ['customer', 'CustomerGateway', 'sale', ['ID1']],
            ['payPalAccount', 'PayPalAccountGateway', 'sale', ['ID1']],
            ['sepaDirectDebitAccount', 'SepaDirectDebitAccountGateway', 'sale', ['ID1']],
        ];
    }

    private static function cases($entries)
    {
        $cases = [];
        foreach ($entries as $entry) {
            list($accessor, $class, $method, $args) = $entry;
            $slots = [];
            foreach (['ID1', 'ID2'] as $marker) {
                if (self::containsMarker($args, $marker)) {
                    $slots[] = $marker;
                }
            }
            foreach ($slots as $slot) {
                $cases["$class::$method ($slot)"] = [$accessor, $class, $method, $args, $slot];
            }
        }
        return $cases;
    }

    public function httpMethodProvider()
    {
        return self::cases(self::httpMethods());
    }

    public function delegatingMethodProvider()
    {
        return self::cases(self::delegatingMethods());
    }

    private static function containsMarker($args, $marker)
    {
        foreach ($args as $arg) {
            if ($arg === $marker || (is_array($arg) && self::containsMarker($arg, $marker))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Substitutes $value for the $slot marker and a valid string for every
     * other marker.
     */
    private static function substitute($args, $slot, $value)
    {
        return array_map(function ($arg) use ($slot, $value) {
            if (is_array($arg)) {
                return self::substitute($arg, $slot, $value);
            }
            if ($arg === 'ID1' || $arg === 'ID2') {
                return $arg === $slot ? $value : self::VALID_ID;
            }
            return $arg;
        }, $args);
    }

    /**
     * Builds a gateway whose HTTP layer aborts with an UnexpectedValueException
     * carrying the request path, which the SDK never throws itself. A test then
     * observes exactly what the gateway sends, or refuses to send.
     */
    private function gatewayWithRecordingHttp($accessor, $class)
    {
        $gateway = Helper::integrationMerchantGateway()->$accessor();

        $mock = $this->createMock('\Braintree\Http');
        foreach (['get', 'post', 'put', 'delete'] as $verb) {
            $mock->method($verb)->willReturnCallback(function ($path) {
                throw new \UnexpectedValueException($path);
            });
        }

        $prop = new \ReflectionProperty('Braintree\\' . $class, '_http');
        if (PHP_VERSION_ID < 80100) {
            $prop->setAccessible(true);
        }
        $prop->setValue($gateway, $mock);

        return $gateway;
    }

    /**
     * Calls the method and returns the request path it sent, or null if the
     * call was rejected before any request was made.
     */
    private function pathSentFor($accessor, $class, $method, $args)
    {
        $gateway = $this->gatewayWithRecordingHttp($accessor, $class);
        try {
            call_user_func_array([$gateway, $method], $args);
        } catch (\UnexpectedValueException $reached) {
            return $reached->getMessage();
        } catch (\InvalidArgumentException $rejected) {
            return null;
        } catch (Braintree\Exception\NotFound $rejected) {
            return null;
        }
        $this->fail("$class::$method completed without making a request");
    }

    /**
     * @dataProvider httpMethodProvider
     */
    public function testIntegerIdIsSentAsPathSegment($accessor, $class, $method, $args, $slot)
    {
        foreach ([12345, 7, -7, PHP_INT_MAX] as $id) {
            $path = $this->pathSentFor($accessor, $class, $method, self::substitute($args, $slot, $id));

            $this->assertNotNull($path, "$class::$method rejected integer $slot=$id before any request");
            $this->assertStringContainsString('/' . $id, $path);
            $this->assertStringNotContainsString('..', $path);
        }
    }

    /**
     * @dataProvider httpMethodProvider
     */
    public function testNonIntegerNonStringIdIsRejected($accessor, $class, $method, $args, $slot)
    {
        foreach ([1.5, true] as $id) {
            $path = $this->pathSentFor($accessor, $class, $method, self::substitute($args, $slot, $id));

            $this->assertNull($path, "$class::$method sent a request for " . var_export($id, true) . " in $slot: $path");
        }
    }

    /**
     * @dataProvider httpMethodProvider
     */
    public function testTraversalStringIsRejected($accessor, $class, $method, $args, $slot)
    {
        foreach (['../transactions/txn_123/void', '12345/..', '1/2', '12.5', '-/'] as $id) {
            $path = $this->pathSentFor($accessor, $class, $method, self::substitute($args, $slot, $id));

            $this->assertNull($path, "$class::$method sent a request for '$id' in $slot: $path");
        }
    }

    /**
     * @dataProvider httpMethodProvider
     */
    public function testValidStringIdStillSentAsPathSegment($accessor, $class, $method, $args, $slot)
    {
        $path = $this->pathSentFor($accessor, $class, $method, self::substitute($args, $slot, '12345'));

        $this->assertNotNull($path, "$class::$method rejected the string id '12345' in $slot");
        $this->assertStringContainsString('/12345', $path);
    }

    private function validate($accessor, $class, $method, $args, $slot, $id)
    {
        $gateway = Helper::integrationMerchantGateway()->$accessor();
        $validator = new \ReflectionMethod('Braintree\\' . $class, '_validateId');
        if (PHP_VERSION_ID < 80100) {
            $validator->setAccessible(true);
        }
        $validator->invoke($gateway, $id);
    }

    /**
     * @dataProvider delegatingMethodProvider
     */
    public function testDelegatingMethodsAcceptIntegerIds($accessor, $class, $method, $args, $slot)
    {
        foreach ([12345, 7, -7, PHP_INT_MAX] as $id) {
            $this->validate($accessor, $class, $method, $args, $slot, $id);
        }
        $this->addToAssertionCount(1);
    }

    /**
     * @dataProvider delegatingMethodProvider
     */
    public function testDelegatingMethodsStillRejectOtherIds($accessor, $class, $method, $args, $slot)
    {
        foreach ([1.5, true, '../x', '12345/..'] as $id) {
            try {
                $this->validate($accessor, $class, $method, $args, $slot, $id);
            } catch (\InvalidArgumentException $e) {
                $this->addToAssertionCount(1);
                continue;
            }
            $this->fail("$class::$method accepted " . var_export($id, true));
        }
    }

    /**
     * Fails when a gateway gains a public method that validates an id but is
     * not listed above, so new call sites cannot silently skip this coverage.
     */
    public function testEveryValidatingGatewayMethodIsCovered()
    {
        $covered = [];
        foreach (array_merge(self::httpMethods(), self::delegatingMethods()) as $entry) {
            $covered[$entry[1] . '::' . $entry[2]] = true;
        }

        $uncovered = [];
        foreach (glob(dirname(__DIR__, 2) . '/lib/Braintree/*Gateway.php') as $file) {
            $class = basename($file, '.php');
            $source = file_get_contents($file);
            $pattern = '/\n    (public|private|protected)( static)? function (\w+)\(/';
            preg_match_all($pattern, $source, $matches, PREG_OFFSET_CAPTURE);

            foreach ($matches[3] as $i => $name) {
                if ($matches[1][$i][0] !== 'public') {
                    continue;
                }
                $start = $matches[0][$i][1];
                $end = isset($matches[0][$i + 1]) ? $matches[0][$i + 1][1] : strlen($source);
                $body = substr($source, $start, $end - $start);

                $validates = preg_match(
                    '/isInvalidPathSegment\(|(->|::)(_validateId|_validateCustomerId|_determineCustomerId|_doTestRequest)\(/',
                    $body
                );
                if ($validates && !isset($covered[$class . '::' . $name[0]])) {
                    $uncovered[] = $class . '::' . $name[0];
                }
            }
        }

        $this->assertSame([], $uncovered, 'Gateway methods that validate an id are missing from IntegerPathSegmentTest');
    }

    public function testCustomerFindWithIntegerIdMatchesStringId()
    {
        $intPath = $this->pathSentFor('customer', 'CustomerGateway', 'find', [12345]);
        $strPath = $this->pathSentFor('customer', 'CustomerGateway', 'find', ['12345']);

        $this->assertNotNull($intPath);
        $this->assertSame($strPath, $intPath);
        $this->assertStringEndsWith('/customers/12345', $intPath);
    }

    public function testCustomerFindWithIntegerIdReturnsCustomer()
    {
        $gateway = Helper::integrationMerchantGateway()->customer();
        $mock = $this->createMock('\Braintree\Http');
        $mock->expects($this->once())
            ->method('get')
            ->with($this->stringEndsWith('/customers/12345'))
            ->willReturn(['customer' => ['id' => '12345', 'firstName' => 'John', 'lastName' => 'Smith']]);
        $prop = new \ReflectionProperty('Braintree\CustomerGateway', '_http');
        if (PHP_VERSION_ID < 80100) {
            $prop->setAccessible(true);
        }
        $prop->setValue($gateway, $mock);

        $customer = $gateway->find(12345);

        $this->assertInstanceOf('Braintree\Customer', $customer);
        $this->assertEquals('12345', $customer->id);
    }

    public function testCustomerIntegerIdStillThrowsNotFoundWhenMissing()
    {
        $this->expectException('Braintree\Exception\NotFound');
        $this->expectExceptionMessage('customer with id 12345 not found');
        $this->notFoundGateway('customer', 'CustomerGateway')->find(12345);
    }

    public function testDisputeNotFoundMessageIncludesIntegerId()
    {
        $this->expectException('Braintree\Exception\NotFound');
        $this->expectExceptionMessage('dispute with id "12345" not found');
        $this->notFoundGateway('dispute', 'DisputeGateway')->find(12345);
    }

    public function testDisputeNotFoundMessageStillOmitsRejectedValues()
    {
        $this->expectException('Braintree\Exception\NotFound');
        $this->expectExceptionMessage('dispute with id "" not found');
        $this->notFoundGateway('dispute', 'DisputeGateway')->find(1.5);
    }

    private function notFoundGateway($accessor, $class)
    {
        $gateway = Helper::integrationMerchantGateway()->$accessor();
        $mock = $this->createMock('\Braintree\Http');
        $mock->method('get')->will($this->throwException(new Braintree\Exception\NotFound()));
        $prop = new \ReflectionProperty('Braintree\\' . $class, '_http');
        if (PHP_VERSION_ID < 80100) {
            $prop->setAccessible(true);
        }
        $prop->setValue($gateway, $mock);
        return $gateway;
    }
}
