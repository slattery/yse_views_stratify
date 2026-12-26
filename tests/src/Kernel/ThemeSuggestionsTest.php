<?php

declare(strict_types=1);

namespace Drupal\Tests\yse_views_stratify\Kernel;

use Drupal\views\Views;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests the theme suggestions and the cache tags of stratified views.
 */
#[Group('yse_views_stratify')]
#[RunTestsInSeparateProcesses]
class ThemeSuggestionsTest extends StratifyKernelTestBase {

  /**
   * Returns the module's suggestions for a display.
   */
  protected function getSuggestions(string $hook, string $display, string $view_id = 'articles'): array {
    $view = Views::getView($view_id);
    $view->setDisplay($display);
    return $this->container->get('module_handler')
      ->invoke('yse_views_stratify', 'theme_suggestions_' . $hook, [['view' => $view]]);
  }

  /**
   * Tests the suggestions for each template. The last one is used first.
   */
  public function testSuggestions(): void {
    $this->createView();
    $hooks = [
      'views_view',
      'views_view_fields',
      'views_view_unformatted',
      'views_view_table',
      'views_view_grid',
      'views_view_list',
      'views_view_yse_slider',
    ];
    foreach ($hooks as $hook) {
      $this->assertSame([$hook . '__views_stratify'], $this->getSuggestions($hook, 'plain'));
      foreach ([self::EXCLUSIVE => 'exclusive_rows', self::REMAINDER => 'remainder_rows'] as $display => $marker) {
        $this->assertSame([
          $hook . '__views_stratify',
          $hook . '__articles__' . $marker,
          $hook . '__views_stratify__' . $marker,
        ], $this->getSuggestions($hook, $display));
      }
    }

    // Single fields have another order, and no suggestion for all displays.
    $this->assertSame([], $this->getSuggestions('views_view_field', 'plain'));
    $this->assertSame([
      'views_view_field__views_stratify__exclusive_rows',
      'views_view_field__articles__exclusive_rows',
    ], $this->getSuggestions('views_view_field', self::EXCLUSIVE));
    $this->assertSame([
      'views_view_field__views_stratify__remainder_rows',
      'views_view_field__articles__remainder_rows',
    ], $this->getSuggestions('views_view_field', self::REMAINDER));
  }

  /**
   * Tests that views without a stratify query get no suggestions.
   */
  public function testOtherViews(): void {
    $view = $this->createView();
    $displays = $view->get('display');
    unset($displays['embed_stratify_query']);
    $view->set('display', $displays)->save();
    foreach (['views_view', 'views_view_fields', 'views_view_field', 'views_view_table'] as $hook) {
      $this->assertSame([], $this->getSuggestions($hook, self::EXCLUSIVE));
    }
  }

  /**
   * Tests which templates of a theme are used.
   */
  public function testTemplates(): void {
    $this->createNodes(1, ['promote' => 1]);
    $this->createView();
    $this->container->get('theme_installer')->install(['yse_views_stratify_theme']);
    $this->config('system.theme')->set('default', 'yse_views_stratify_theme')->save();

    $html = $this->renderDisplay(self::EXCLUSIVE);
    $this->assertStringContainsString('[views-view--views-stratify--exclusive-rows]', $html);
    $this->assertStringContainsString('[views-view-field--articles--exclusive-rows]', $html);

    $html = $this->renderDisplay(self::REMAINDER);
    $this->assertStringContainsString('[views-view--views-stratify]', $html);
  }

  /**
   * Renders a display.
   */
  protected function renderDisplay(string $display): string {
    $build = Views::getView('articles')->preview($display);
    return (string) $this->container->get('renderer')->renderInIsolation($build);
  }

  /**
   * Tests that a stratified display depends on the view and the content.
   */
  public function testCacheTags(): void {
    $this->createView();
    foreach ([self::EXCLUSIVE, self::REMAINDER] as $display) {
      $build = Views::getView('articles')->preview($display);
      $this->container->get('renderer')->renderInIsolation($build);
      $this->assertContains('config:views.view.articles', $build['#cache']['tags']);
      $this->assertContains('node_list', $build['#cache']['tags']);
    }
  }

}
