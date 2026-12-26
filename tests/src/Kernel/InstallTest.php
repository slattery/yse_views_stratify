<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_views_stratify\Kernel;

use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests installing and uninstalling the module.
 */
#[Group('yse_views_stratify')]
#[RunTestsInSeparateProcesses]
class InstallTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['system', 'user'];

  /**
   * Tests that Views is installed with the module.
   */
  public function testInstallUninstall(): void {
    $this->installEntitySchema('user');
    $this->installSchema('user', ['users_data']);

    $this->container->get('module_installer')->install(['yse_views_stratify']);
    $this->assertTrue(\Drupal::moduleHandler()->moduleExists('views'));
    $this->assertTrue(\Drupal::hasService('yse_views_stratify.views_stratify'));

    \Drupal::service('module_installer')->uninstall(['yse_views_stratify']);
    $this->assertFalse(\Drupal::moduleHandler()->moduleExists('yse_views_stratify'));
  }

}
