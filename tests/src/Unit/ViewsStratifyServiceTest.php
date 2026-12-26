<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_views_stratify\Unit;

use Drupal\Tests\UnitTestCase;
use Drupal\yse_views_stratify\Service\ViewsStratifyService;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\Logger\LoggerChannelInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Unit tests for ViewsStratifyService.
 */
#[CoversClass(ViewsStratifyService::class)]
#[Group('yse_views_stratify')]
class ViewsStratifyServiceTest extends UnitTestCase {

  /**
   * The views stratify service.
   *
   * @var \Drupal\yse_views_stratify\Service\ViewsStratifyService
   */
  protected $service;

  /**
   * The logger factory mock.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $loggerFactory;

  /**
   * The request stack mock.
   *
   * @var \Symfony\Component\HttpFoundation\RequestStack|\PHPUnit\Framework\MockObject\MockObject
   */
  protected $requestStack;

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    // Mock logger factory and channel.
    $logger_channel = $this->createMock(LoggerChannelInterface::class);
    $this->loggerFactory = $this->createMock(LoggerChannelFactoryInterface::class);
    $this->loggerFactory->method('get')
      ->willReturn($logger_channel);

    // Mock request stack.
    $this->requestStack = $this->createMock(RequestStack::class);

    // Create the service.
    $this->service = new ViewsStratifyService(
      $this->loggerFactory,
      $this->requestStack
    );
  }

  /**
   * Tests isExclusiveDisplay method.
   */
  public function testIsExclusiveDisplay(): void {
    $reflection = new \ReflectionClass($this->service);
    $method = $reflection->getMethod('isExclusiveDisplay');

    // Test positive cases.
    $this->assertTrue($method->invoke($this->service, 'block_exclusive_rows_full'));
    $this->assertTrue($method->invoke($this->service, 'page_exclusive_rows_teaser'));
    $this->assertTrue($method->invoke($this->service, 'attachment_exclusive_rows_header'));

    // Test negative cases.
    $this->assertFalse($method->invoke($this->service, 'block_remainder_rows_full'));
    $this->assertFalse($method->invoke($this->service, 'page_default'));
    $this->assertFalse($method->invoke($this->service, 'embed_stratify_query'));
  }

  /**
   * Tests isRemainderDisplay method.
   */
  public function testIsRemainderDisplay(): void {
    $reflection = new \ReflectionClass($this->service);
    $method = $reflection->getMethod('isRemainderDisplay');

    // Test positive cases.
    $this->assertTrue($method->invoke($this->service, 'block_remainder_rows_full'));
    $this->assertTrue($method->invoke($this->service, 'page_remainder_rows_teaser'));
    $this->assertTrue($method->invoke($this->service, 'attachment_remainder_rows_footer'));

    // Test negative cases.
    $this->assertFalse($method->invoke($this->service, 'block_exclusive_rows_full'));
    $this->assertFalse($method->invoke($this->service, 'page_default'));
    $this->assertFalse($method->invoke($this->service, 'embed_stratify_query'));
  }

  /**
   * Tests validateDisplay method with valid displays.
   */
  public function testValidateDisplayValid(): void {
    $reflection = new \ReflectionClass($this->service);
    $method = $reflection->getMethod('validateDisplay');

    // These should not throw exceptions.
    $method->invoke($this->service, 'block_exclusive_rows_full');
    $method->invoke($this->service, 'block_remainder_rows_full');
    $method->invoke($this->service, 'page_default');

    // If we get here without exceptions, the test passes.
    $this->assertTrue(TRUE);
  }

  /**
   * Tests validateDisplay method with conflicting display name.
   */
  public function testValidateDisplayConflict(): void {
    $reflection = new \ReflectionClass($this->service);
    $method = $reflection->getMethod('validateDisplay');

    // This should throw an exception.
    $this->expectException(\InvalidArgumentException::class);
    $this->expectExceptionMessageMatches('/conflicting stratification markers/');
    $method->invoke($this->service, 'block_exclusive_rows_remainder_rows');
  }

}
